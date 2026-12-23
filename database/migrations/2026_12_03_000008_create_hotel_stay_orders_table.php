<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('hotel_stay_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_stay_id')->constrained()->restrictOnDelete();
            $table->foreignId('commande_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('imputed_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['hotel_stay_id', 'created_at']);
        });
    }
    public function down(): void { Schema::dropIfExists('hotel_stay_orders'); }
};
