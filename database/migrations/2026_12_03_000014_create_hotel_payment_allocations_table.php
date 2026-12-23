<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('hotel_payment_allocations')) {
            $indexes = DB::select('SHOW INDEX FROM hotel_payment_allocations');
            if (! collect($indexes)->contains(fn ($index) => $index->Key_name === 'hotel_pay_alloc_unique')) {
                Schema::table('hotel_payment_allocations', function (Blueprint $table) {
                    $table->unique(['hotel_payment_id', 'hotel_invoice_id'], 'hotel_pay_alloc_unique');
                });
            }
            foreach ([['hotel_payment_id', 'hotel_payments'], ['hotel_invoice_id', 'hotel_invoices']] as [$column, $target]) {
                $exists = DB::selectOne('SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? AND REFERENCED_TABLE_NAME = ?', ['hotel_payment_allocations', $column, $target]);
                if (! $exists) {
                    Schema::table('hotel_payment_allocations', function (Blueprint $table) use ($column, $target) {
                        $table->foreign($column)->references('id')->on($target)->restrictOnDelete();
                    });
                }
            }
            return;
        }
        Schema::create('hotel_payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_payment_id')->constrained()->restrictOnDelete();
            $table->foreignId('hotel_invoice_id')->constrained()->restrictOnDelete();
            $table->decimal('montant', 10, 2);
            $table->timestamps();
            $table->unique(['hotel_payment_id', 'hotel_invoice_id'], 'hotel_pay_alloc_unique');
        });
    }
    public function down(): void { Schema::dropIfExists('hotel_payment_allocations'); }
};
