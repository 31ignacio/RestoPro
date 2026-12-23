<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('hotel_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 40)->unique();
            $table->foreignId('hotel_stay_id')->constrained()->restrictOnDelete();
            $table->foreignId('issued_by')->constrained('users')->restrictOnDelete();
            $table->enum('type', ['globale', 'hebergement', 'restaurant', 'services']);
            $table->decimal('total', 10, 2);
            $table->dateTime('issued_at');
            $table->timestamps();
            $table->index(['hotel_stay_id', 'type']);
        });
    }
    public function down(): void { Schema::dropIfExists('hotel_invoices'); }
};
