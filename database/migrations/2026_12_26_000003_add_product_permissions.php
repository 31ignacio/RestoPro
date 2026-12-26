<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        DB::table('permissions')->updateOrInsert(
            ['name' => 'products.view'],
            [
                'label' => 'Consulter la liste des produits',
                'category' => 'Produits',
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );
        DB::table('permissions')->updateOrInsert(
            ['name' => 'products.manage'],
            [
                'label' => 'Créer, modifier et supprimer les produits',
                'category' => 'Produits',
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        $permissionIds = DB::table('permissions')
            ->whereIn('name', ['products.view', 'products.manage'])
            ->pluck('id', 'name');

        $roleIds = DB::table('role_permission')
            ->join('permissions', 'permissions.id', '=', 'role_permission.permission_id')
            ->where('permissions.name', 'catalogue.manage')
            ->pluck('role_permission.role_id');

        foreach ($roleIds as $roleId) {
            foreach ($permissionIds as $permissionId) {
                DB::table('role_permission')->insertOrIgnore([
                    'role_id' => $roleId,
                    'permission_id' => $permissionId,
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('permissions')->whereIn('name', ['products.view', 'products.manage'])->delete();
    }
};
