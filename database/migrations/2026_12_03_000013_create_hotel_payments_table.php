<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('hotel_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_stay_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->enum('operation', ['paiement', 'remboursement'])->default('paiement');
            $table->enum('mode', ['especes', 'mtn_money', 'moov_money', 'carte']);
            $table->decimal('montant', 10, 2);
            $table->string('reference', 100)->nullable()->unique();
            $table->uuid('request_key')->unique();
            $table->dateTime('date_operation');
            $table->timestamps();
            $table->index(['hotel_stay_id', 'date_operation']);
        });
    }
    public function down(): void { Schema::dropIfExists('hotel_payments'); }
};
