<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Remove the unused Filament Shield "panel_user" role on every environment.
 *
 * We don't use panel_user: panel access is governed by User::canAccessPanel()
 * (is_active) and our own roles (super_admin / faculty / head). The Shield
 * auto-assignment of panel_user is already turned off in config/filament-shield.php
 * ('panel_user.enabled' => false); this migration cleans the role + its
 * assignments out of databases that already have it (e.g. other developers').
 */
return new class extends Migration
{
    public function up(): void
    {
        $roleIds = DB::table('roles')->where('name', 'panel_user')->pluck('id');

        if ($roleIds->isEmpty()) {
            return;
        }

        // Detach the role from users and strip any permissions, then delete it.
        DB::table('model_has_roles')->whereIn('role_id', $roleIds)->delete();
        DB::table('role_has_permissions')->whereIn('role_id', $roleIds)->delete();
        DB::table('roles')->whereIn('id', $roleIds)->delete();

        // Drop Spatie's cached permission map so the change takes effect at once.
        if (app()->bound(\Spatie\Permission\PermissionRegistrar::class)) {
            app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        // Recreate an empty panel_user role (no permissions, no assignments).
        $exists = DB::table('roles')->where('name', 'panel_user')->exists();

        if (! $exists) {
            DB::table('roles')->insert([
                'name' => 'panel_user',
                'guard_name' => 'web',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (app()->bound(\Spatie\Permission\PermissionRegistrar::class)) {
            app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }
};
