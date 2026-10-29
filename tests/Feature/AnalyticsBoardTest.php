<?php

namespace Tests\Feature;

use App\Livewire\AnalyticsBoard;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class AnalyticsBoardTest extends TestCase
{
    use RefreshDatabase;

    public function test_saving_metrics_preserves_server_managed_drive_metadata(): void
    {
        $analyst = User::factory()->create();
        $analyst->givePermissionTo(Permission::create([
            'name' => 'Lihat Analytics',
            'guard_name' => 'web',
        ]));

        $task = $this->createCompletedTask([
            'platform_metrics' => [
                'Instagram' => ['views' => 10, 'likes' => 2, 'comments' => 1],
                'gdrive_main_folder' => 'trusted-folder-id',
                'gdrive_result_folder' => 'trusted-results-id',
                'telegram_message_id' => 123,
            ],
        ]);

        Livewire::actingAs($analyst)
            ->test(AnalyticsBoard::class)
            ->set('metrics', [
                $task->id => [
                    'Instagram' => ['views' => 100, 'likes' => 12, 'comments' => 4],
                    'gdrive_main_folder' => 'attacker-folder-id',
                    'telegram_message_id' => 999,
                ],
            ])
            ->call('saveMetrics', $task->id)
            ->assertHasNoErrors();

        $savedMetrics = $task->fresh()->platform_metrics;
        $this->assertSame(100, $savedMetrics['Instagram']['views']);
        $this->assertSame('trusted-folder-id', $savedMetrics['gdrive_main_folder']);
        $this->assertSame('trusted-results-id', $savedMetrics['gdrive_result_folder']);
        $this->assertSame(123, $savedMetrics['telegram_message_id']);
    }

    public function test_analytics_component_keeps_metric_state_to_the_current_page(): void
    {
        $analyst = User::factory()->create();
        $analyst->givePermissionTo(Permission::create([
            'name' => 'Lihat Analytics',
            'guard_name' => 'web',
        ]));

        for ($index = 0; $index < 12; $index++) {
            $this->createCompletedTask(['title' => "Completed mission {$index}"]);
        }

        $component = Livewire::actingAs($analyst)->test(AnalyticsBoard::class);

        $this->assertCount(10, $component->get('metrics'));
    }

    private function createCompletedTask(array $attributes = []): Task
    {
        return Task::create(array_merge([
            'title' => 'Completed mission',
            'platform' => ['Instagram'],
            'due_date' => now()->toDateString(),
            'reward_coins' => 10,
            'status' => 'Completed',
            'file_path' => [],
            'submission_file_path' => [],
            'platform_metrics' => [],
        ], $attributes));
    }
}
