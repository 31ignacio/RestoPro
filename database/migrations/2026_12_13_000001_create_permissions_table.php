<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('label');
            $table->string('category');
            $table->timestamps();
        });

        Schema::create('role_permission', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->primary(['role_id', 'permission_id']);
        });

        $now = now();
        DB::table('permissions')->insert([
            ['name' => 'dashboard.financials.view', 'label' => 'Voir les indicateurs financiers', 'category' => 'Tableau de bord', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'orders.view', 'label' => 'Consulter les commandes', 'category' => 'Commandes', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'orders.manage', 'label' => 'Créer et modifier les commandes', 'category' => 'Commandes', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'tables.manage', 'label' => 'Gérer les tables', 'category' => 'Service', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'kitchen.manage', 'label' => 'Gérer la cuisine', 'category' => 'Service', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'cash.manage', 'label' => 'Gérer la caisse', 'category' => 'Gestion', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'catalogue.manage', 'label' => 'Gérer le catalogue, les clients et dépenses', 'category' => 'Gestion', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'stocks.manage', 'label' => 'Gérer les stocks', 'category' => 'Gestion', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'reports.view', 'label' => 'Consulter les rapports', 'category' => 'Gestion', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'hotel.view', 'label' => 'Consulter l’hébergement et la réception', 'category' => 'Hébergement', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'hotel.manage', 'label' => 'Gérer les réservations et séjours', 'category' => 'Hébergement', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'hotel.housekeeping', 'label' => 'Gérer le ménage des chambres', 'category' => 'Hébergement', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'rooms.manage', 'label' => 'Gérer les chambres et leurs types', 'category' => 'Hébergement', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'admin.users.manage', 'label' => 'Gérer les utilisateurs', 'category' => 'Administration', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'admin.roles.manage', 'label' => 'Gérer les rôles et permissions', 'category' => 'Administration', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'admin.settings.manage', 'label' => 'Gérer les paramètres', 'category' => 'Administration', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('role_permission');
        Schema::dropIfExists('permissions');
    }
};
