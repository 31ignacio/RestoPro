<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        DB::table('permissions')->updateOrInsert(
            ['name' => 'magasin.manage'],
            [
                'label' => 'Gérer le magasin',
                'category' => 'Gestion',
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );
        DB::table('permissions')
            ->where('name', 'stocks.manage')
            ->update(['label' => 'Gérer le stock des ventes', 'updated_at' => $now]);

        $magasinPermissionId = DB::table('permissions')->where('name', 'magasin.manage')->value('id');
        $stockPermissionId = DB::table('permissions')->where('name', 'stocks.manage')->value('id');
        $roleIds = DB::table('role_permission')
            ->where('permission_id', $stockPermissionId)
            ->pluck('role_id');

        foreach ($roleIds as $roleId) {
            DB::table('role_permission')->insertOrIgnore([
                'role_id' => $roleId,
                'permission_id' => $magasinPermissionId,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('permissions')->where('name', 'magasin.manage')->delete();
        DB::table('permissions')
            ->where('name', 'stocks.manage')
            ->update(['label' => 'Gérer les stocks', 'updated_at' => now()]);
    }
};
