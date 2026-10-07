<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class RoleAndAdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Membersihkan cache permission bawaan Spatie
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Daftar Role untuk Tim Kreatif kita
        $roles = [
            'Super Admin',
            'Content Creator',
            'Video Editor',
            'Graphic Designer',
            'Copywriter',
            'Social Media Specialist'
        ];

        // Looping untuk membuat role di database jika belum ada
        foreach ($roles as $role) {
            Role::firstOrCreate(['name' => $role]);
        }

        // 2. Membuat 1 Akun Default untuk Super Admin
        $admin = User::firstOrCreate(
            ['email' => 'admin@creative.test'], // Cek berdasarkan email
            [
                'name' => 'Super Administrator',
                'password' => Hash::make('password123'), // Password default
                'email_verified_at' => now(),
            ]
        );

        // 3. Memberikan role 'Super Admin' ke akun yang baru dibuat
        if (!$admin->hasRole('Super Admin')) {
            $admin->assignRole('Super Admin');
        }
    }
}