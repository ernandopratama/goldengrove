<?php

namespace Database\Seeders;

use App\Domain\Users\Models\Permission;
use App\Domain\Users\Models\Role;
use Illuminate\Database\Seeder;

/**
 * Seed role dan permission (D-032, BR-103, BR-104). Aman dijalankan ulang: tidak menimpa matriks
 * yang sudah diubah Superadmin; hanya menambah role/permission yang belum ada dan memberi
 * permission baru ke Superadmin (Superadmin selalu memegang semua).
 *
 * Permission baru ditambahkan di sini saat modulnya dibuat. Matriks Admin/Owner/Finance menunggu
 * modul dan keputusan pemilik; sementara kosong (tidak diisi dengan karangan).
 */
class RolePermissionSeeder extends Seeder
{
    /** @var array<string, string> nama permission => grup */
    private const PERMISSIONS = [
        'user.manage' => 'users',
        'role.manage' => 'users',
        'master.manage' => 'master',
        'player.manage' => 'players',
        'settings.manage' => 'settings',
        'activity-log.view' => 'activity',
    ];

    /** @var array<string, string> nama role => label (id) */
    private const ROLES = [
        'superadmin' => 'Superadmin',
        'admin_1' => 'Admin 1',
        'admin_2' => 'Admin 2',
        'admin_3' => 'Admin 3',
        'owner' => 'Owner',
        'finance' => 'Finance',
        'customer' => 'Pelanggan',
    ];

    public function run(): void
    {
        foreach (self::PERMISSIONS as $name => $group) {
            Permission::firstOrCreate(['name' => $name], ['group' => $group]);
        }

        foreach (self::ROLES as $name => $label) {
            $role = Role::firstOrCreate(['name' => $name], ['label' => $label, 'is_system' => true]);
            // Owner melihat log aktivitas (FR-65). Hanya saat role baru dibuat: tidak menimpa perubahan Superadmin.
            if ($role->wasRecentlyCreated && $name === 'owner') {
                $role->permissions()->attach(Permission::where('name', 'activity-log.view')->value('id'));
            }
        }

        Role::where('name', 'superadmin')->firstOrFail()
            ->permissions()->syncWithoutDetaching(Permission::pluck('id'));
    }
}
