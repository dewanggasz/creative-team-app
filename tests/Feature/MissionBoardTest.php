<?php

namespace Tests\Feature;

use App\Livewire\MissionBoard;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MissionBoardTest extends TestCase
{
    use RefreshDatabase;

    public function test_another_user_cannot_open_a_submission_modal(): void
    {
        $assignee = User::factory()->create();
        $otherUser = User::factory()->create();
        $task = $this->createTask([
            'assignee_id' => $assignee->id,
            'status' => 'In Progress',
            'submission_notes' => 'Private submission notes',
            'platform_metrics' => ['Email' => ['sent' => 23]],
        ]);

        Livewire::actingAs($otherUser)
            ->test(MissionBoard::class)
            ->call('openSubmitModal', $task->id)
            ->assertForbidden();
    }

    public function test_approval_credits_a_submission_only_once(): void
    {
        $approver = User::factory()->create();
        $approver->givePermissionTo(Permission::create([
            'name' => 'Approve Misi',
            'guard_name' => 'web',
        ]));

        $assignee = User::factory()->create(['coins' => 50]);
        $task = $this->createTask([
            'assignee_id' => $assignee->id,
            'status' => 'Submitted',
            'reward_coins' => 25,
        ]);

        Livewire::actingAs($approver)
            ->test(MissionBoard::class)
            ->call('approveMission', $task->id)
            ->call('approveMission', $task->id)
            ->assertHasNoErrors();

        $this->assertSame(75, $assignee->fresh()->coins);
        $this->assertSame('Completed', $task->fresh()->status);
    }

    public function test_mission_creation_rejects_rewards_above_the_configured_limit(): void
    {
        $creator = User::factory()->create();
        $creator->givePermissionTo(Permission::create([
            'name' => 'Buat Misi',
            'guard_name' => 'web',
        ]));

        Livewire::actingAs($creator)
            ->test(MissionBoard::class)
            ->set('title', 'Reward cap test')
            ->set('platform', ['Instagram'])
            ->set('due_date', now()->addDay()->toDateString())
            ->set('reward_coins', 100001)
            ->call('createMission')
            ->assertHasErrors(['reward_coins' => 'max']);

        $this->assertDatabaseMissing('tasks', ['title' => 'Reward cap test']);
    }

    public function test_assignee_can_submit_a_file_and_save_its_drive_reference(): void
    {
        config(['filesystems.disks.google.folder' => 'configured-root']);

        $assignee = User::factory()->create();
        $task = $this->createTask([
            'assignee_id' => $assignee->id,
            'status' => 'In Progress',
        ]);

        Http::preventStrayRequests();
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'test-access-token',
            ]),
            'https://www.googleapis.com/upload/drive/v3/files*' => Http::response([
                'id' => 'uploaded-file-id',
                'webViewLink' => 'https://drive.google.com/file/d/uploaded-file-id',
            ]),
        ]);

        Livewire::actingAs($assignee)
            ->test(MissionBoard::class)
            ->set('selectedTaskId', $task->id)
            ->set('submissionFiles', [UploadedFile::fake()->create('result.txt', 1, 'text/plain')])
            ->call('submitMission')
            ->assertHasNoErrors();

        $savedTask = $task->fresh();
        $this->assertSame('Submitted', $savedTask->status);
        $this->assertSame('uploaded-file-id', $savedTask->submission_file_path[0]['path']);
        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/upload/drive/v3/files'));
    }

    public function test_delete_does_not_remove_a_drive_folder_outside_the_configured_root(): void
    {
        config(['filesystems.disks.google.folder' => 'configured-root']);

        $admin = User::factory()->create();
        $admin->assignRole(Role::create([
            'name' => 'Super Admin',
            'guard_name' => 'web',
        ]));

        $task = $this->createTask([
            'gdrive_main_folder_id' => 'forged-folder',
        ]);

        Http::preventStrayRequests();
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'test-access-token',
            ]),
            'https://www.googleapis.com/drive/v3/files/forged-folder*' => Http::response([
                'id' => 'forged-folder',
                'mimeType' => 'application/vnd.google-apps.folder',
                'parents' => ['outside-root'],
                'trashed' => false,
            ]),
            'https://www.googleapis.com/drive/v3/files/outside-root*' => Http::response([
                'id' => 'outside-root',
                'mimeType' => 'application/vnd.google-apps.folder',
                'parents' => [],
                'trashed' => false,
            ]),
        ]);

        Livewire::actingAs($admin)
            ->test(MissionBoard::class)
            ->call('deleteMission', $task->id)
            ->assertHasNoErrors();

        $this->assertModelExists($task->fresh());
        Http::assertNotSent(fn (Request $request) => $request->method() === 'DELETE');
    }

    private function createTask(array $attributes = []): Task
    {
        return Task::create(array_merge([
            'title' => 'Test mission',
            'platform' => ['Instagram'],
            'due_date' => now()->toDateString(),
            'reward_coins' => 10,
            'status' => 'Available',
            'file_path' => [],
            'submission_file_path' => [],
            'platform_metrics' => [],
        ], $attributes));
    }
}
