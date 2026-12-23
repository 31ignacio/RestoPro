<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('packs', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 150);
            $table->text('description')->nullable();
            $table->decimal('prix', 10, 2);
            $table->boolean('disponible')->default(true);
            $table->timestamps();
        });

        Schema::create('pack_produits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pack_id')->constrained('packs')->cascadeOnDelete();
            $table->foreignId('produit_id')->constrained('produits')->cascadeOnDelete();
            $table->decimal('quantite', 10, 2)->default(1);
            $table->timestamps();
            $table->unique(['pack_id', 'produit_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pack_produits');
        Schema::dropIfExists('packs');
    }
};
