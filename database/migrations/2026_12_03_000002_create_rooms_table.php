<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_type_id')->constrained()->restrictOnDelete();
            $table->string('numero', 30)->unique();
            $table->unsignedSmallInteger('etage')->default(0);
            $table->unsignedSmallInteger('capacite')->default(2);
            $table->json('equipements')->nullable();
            $table->decimal('prix_nuit', 10, 2);
            $table->enum('disponibilite', ['disponible', 'reservee', 'occupee'])->default('disponible');
            $table->enum('etat_operationnel', ['propre', 'a_nettoyer', 'en_nettoyage', 'en_maintenance', 'hors_service'])->default('propre');
            $table->boolean('actif')->default(true);
            $table->timestamps();
            $table->index(['disponibilite', 'etat_operationnel', 'actif']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
