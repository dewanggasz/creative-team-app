<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class RoleAndAdminSeeder extends Seeder
{
    public function run(): void
    {
        // Membersihkan cache permission bawaan Spatie
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Daftar Role
        $roles = [
            'Super Admin',
            'CEO',
            'Manager',
            'HR',
            'GA',
            'Supervisor',
            'Trainer',
            'Finance',
            'IT',
            'Content Creator',
            'Video Editor',
            'Graphic Designer',
            'Copywriter',
            'Social Media Specialist'
        ];

        foreach ($roles as $role) {
            Role::firstOrCreate(['name' => $role]);
        }

        // 1.5 Daftar Permissions (Ditambah 'Edit Semua Misi')
        $permissions = [
            'Buat Misi', 
            'Ambil Misi', 
            'Minta Revisi', 
            'Approve Misi', 
            'Lihat Analytics', 
            'Kelola Crew',
            'Edit Semua Misi' // <-- Permission Baru!
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // 2. Membuat 1 Akun Default untuk Super Admin
        $admin = User::firstOrCreate(
            ['email' => 'admin@creative.test'], 
            [
                'name' => 'Super Administrator',
                'password' => Hash::make('password123'), 
                'email_verified_at' => now(),
            ]
        );

        if (!$admin->hasRole('Super Admin')) {
            $admin->assignRole('Super Admin');
        }
    }
}