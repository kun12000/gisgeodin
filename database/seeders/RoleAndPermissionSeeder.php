<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class RoleAndPermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cache roles/permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // ---------------------------------------------------------------
        // Permissions dengan format Shield: {action}_{resource}
        // Shield menggunakan snake_case dan underscore, BUKAN spasi.
        // Contoh: 'view_basemap', bukan 'view basemap'
        // ---------------------------------------------------------------
        $permissions = [
            // Basemap
            'view_basemap',
            'view_any_basemap',
            'create_basemap',
            'update_basemap',
            'delete_basemap',
            'delete_any_basemap',

            // Layer
            'view_layer',
            'view_any_layer',
            'create_layer',
            'update_layer',
            'delete_layer',
            'delete_any_layer',

            // User
            'view_user',
            'view_any_user',
            'create_user',
            'update_user',
            'delete_user',
            'delete_any_user',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate([
                'name'       => $perm,
                'guard_name' => 'web', // Shield default guard
            ]);
        }

        // ---------------------------------------------------------------
        // Role: viewer
        // Hanya bisa melihat (view & view_any)
        // ---------------------------------------------------------------
        $viewerRole = Role::firstOrCreate([
            'name'       => 'viewer',
            'guard_name' => 'web',
        ]);
        $viewerRole->syncPermissions([
            'view_basemap',
            'view_any_basemap',
            'view_layer',
            'view_any_layer',
        ]);

        // ---------------------------------------------------------------
        // Role: admin
        // Bisa CRUD basemap & layer, tapi tidak bisa kelola user
        // ---------------------------------------------------------------
        $adminRole = Role::firstOrCreate([
            'name'       => 'admin',
            'guard_name' => 'web',
        ]);
        $adminRole->syncPermissions([
            'view_basemap',     'view_any_basemap',
            'create_basemap',   'update_basemap',
            'delete_basemap',   'delete_any_basemap',

            'view_layer',       'view_any_layer',
            'create_layer',     'update_layer',
            'delete_layer',     'delete_any_layer',
        ]);

        // ---------------------------------------------------------------
        // Role: super_admin
        // Shield sudah otomatis bypass semua Gate check untuk role ini
        // via config shield.super_admin.role_name = 'super_admin'.
        // TIDAK perlu syncPermissions — cukup role-nya saja ada.
        // ---------------------------------------------------------------
        Role::firstOrCreate([
            'name'       => 'super_admin',
            'guard_name' => 'web',
        ]);

        // ---------------------------------------------------------------
        // Default Users
        // ---------------------------------------------------------------
        $seedPassword = env('SEED_PASSWORD', \Illuminate\Support\Str::random(32));

        $sa = User::firstOrCreate(
            ['email' => 'superadmin@example.com'],
            [
                'name'     => 'Super Admin',
                'password' => Hash::make($seedPassword),
            ]
        );
        $sa->syncRoles('super_admin');

        $adm = User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name'     => 'Admin GIS',
                'password' => Hash::make($seedPassword),
            ]
        );
        $adm->syncRoles('admin');

        $viewer = User::firstOrCreate(
            ['email' => 'viewer@example.com'],
            [
                'name'     => 'Viewer',
                'password' => Hash::make($seedPassword),
            ]
        );
        $viewer->syncRoles('viewer');
    }
}