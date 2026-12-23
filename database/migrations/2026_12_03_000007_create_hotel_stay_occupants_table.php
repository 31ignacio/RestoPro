<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('hotel_stay_occupants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_stay_id')->constrained()->cascadeOnDelete();
            $table->string('nom');
            $table->boolean('enfant')->default(false);
            $table->string('piece_identite', 100)->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('hotel_stay_occupants'); }
};
