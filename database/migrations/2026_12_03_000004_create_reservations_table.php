<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 30)->unique();
            $table->foreignId('hotel_customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->dateTime('arrive_at');
            $table->dateTime('depart_at');
            $table->unsignedSmallInteger('adultes')->default(1);
            $table->unsignedSmallInteger('enfants')->default(0);
            $table->unsignedSmallInteger('nuits');
            $table->decimal('total', 10, 2);
            $table->decimal('avance', 10, 2)->default(0);
            $table->enum('statut', ['confirmee', 'annulee', 'terminee'])->default('confirmee');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['statut', 'arrive_at', 'depart_at']);
        });
    }
    public function down(): void { Schema::dropIfExists('reservations'); }
};
