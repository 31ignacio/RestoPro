<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('magasin_stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('produit_id')->unique()->constrained('produits')->cascadeOnDelete();
            $table->decimal('quantite', 12, 3)->default(0);
            $table->timestamps();
        });

        Schema::create('mouvements_magasin', function (Blueprint $table) {
            $table->id();
            $table->foreignId('produit_id')->constrained('produits')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->enum('type', ['entree', 'sortie']);
            $table->decimal('quantite', 12, 3);
            $table->decimal('quantite_avant', 12, 3);
            $table->decimal('quantite_apres', 12, 3);
            $table->string('motif', 200)->nullable();
            $table->timestamps();

            $table->index(['created_at', 'type']);
            $table->index(['produit_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mouvements_magasin');
        Schema::dropIfExists('magasin_stocks');
    }
};
