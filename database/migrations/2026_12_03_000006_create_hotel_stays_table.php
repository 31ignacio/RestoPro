<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('hotel_stays', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 30)->unique();
            $table->foreignId('reservation_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('hotel_customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->foreignId('checked_in_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('checked_out_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('arrive_at');
            $table->dateTime('depart_prevu_at');
            $table->dateTime('depart_at')->nullable();
            $table->unsignedSmallInteger('adultes')->default(1);
            $table->unsignedSmallInteger('enfants')->default(0);
            $table->unsignedSmallInteger('nuits');
            $table->decimal('prix_nuit', 10, 2);
            $table->decimal('hebergement_total', 10, 2);
            $table->enum('statut', ['en_cours', 'termine'])->default('en_cours');
            $table->timestamps();
            $table->index(['room_id', 'statut']);
        });
    }
    public function down(): void { Schema::dropIfExists('hotel_stays'); }
};
