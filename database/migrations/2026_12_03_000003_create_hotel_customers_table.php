<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('hotel_customers', function (Blueprint $table) {
            $table->id();
            $table->string('nom');
            $table->string('telephone', 40)->nullable()->index();
            $table->string('email')->nullable()->index();
            $table->string('piece_identite', 100)->nullable();
            $table->text('adresse')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void { Schema::dropIfExists('hotel_customers'); }
};
