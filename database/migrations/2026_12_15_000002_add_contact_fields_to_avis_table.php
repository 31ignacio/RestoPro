<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('avis', function (Blueprint $table) {
            $table->string('nom', 120)->nullable()->after('table_id');
            $table->string('telephone', 30)->nullable()->after('nom');
        });
    }

    public function down(): void
    {
        Schema::table('avis', function (Blueprint $table) {
            $table->dropColumn(['nom', 'telephone']);
        });
    }
};
