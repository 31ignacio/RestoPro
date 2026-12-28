<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('magasin_produits', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 150);
            $table->timestamps();
        });

        Schema::create('magasin_produit_stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('magasin_produit_id')->unique()
                ->constrained('magasin_produits')->cascadeOnDelete();
            $table->decimal('quantite', 12, 3)->default(0);
            $table->timestamps();
        });

        Schema::create('mouvements_magasin_produits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('magasin_produit_id')
                ->constrained('magasin_produits')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->enum('type', ['entree', 'sortie']);
            $table->decimal('quantite', 12, 3);
            $table->decimal('quantite_avant', 12, 3);
            $table->decimal('quantite_apres', 12, 3);
            $table->string('motif', 200)->nullable();
            $table->timestamps();

            $table->index(['created_at', 'type']);
            $table->index(['magasin_produit_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mouvements_magasin_produits');
        Schema::dropIfExists('magasin_produit_stocks');
        Schema::dropIfExists('magasin_produits');
    }
};
