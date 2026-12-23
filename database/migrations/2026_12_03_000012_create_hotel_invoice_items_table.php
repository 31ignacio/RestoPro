<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('hotel_invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_invoice_id')->constrained()->cascadeOnDelete();
            $table->string('categorie', 30);
            $table->string('description');
            $table->decimal('quantite', 10, 2)->default(1);
            $table->decimal('prix_unitaire', 10, 2);
            $table->decimal('montant', 10, 2);
            $table->string('source_type', 50)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->timestamps();
            $table->index(['source_type', 'source_id']);
        });
    }
    public function down(): void { Schema::dropIfExists('hotel_invoice_items'); }
};
