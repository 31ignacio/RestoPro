<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('reservation_rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->decimal('prix_nuit', 10, 2);
            $table->decimal('montant', 10, 2);
            $table->timestamps();
            $table->index(['room_id', 'reservation_id']);
        });
    }
    public function down(): void { Schema::dropIfExists('reservation_rooms'); }
};
