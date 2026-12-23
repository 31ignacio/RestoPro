<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('hotel_stay_extensions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_stay_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->dateTime('ancien_depart_at');
            $table->dateTime('nouveau_depart_at');
            $table->unsignedSmallInteger('anciennes_nuits');
            $table->unsignedSmallInteger('nouvelles_nuits');
            $table->decimal('montant_supplementaire', 10, 2);
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('hotel_stay_extensions'); }
};
