<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('commande_items', function (Blueprint $table) {
            $table->string('pack_nom', 150)->nullable()->after('notes');
            $table->uuid('pack_instance')->nullable()->after('pack_nom')->index();
        });
    }

    public function down(): void
    {
        Schema::table('commande_items', function (Blueprint $table) {
            $table->dropIndex(['pack_instance']);
            $table->dropColumn(['pack_nom', 'pack_instance']);
        });
    }
};
