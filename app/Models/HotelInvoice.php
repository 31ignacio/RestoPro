<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HotelInvoice extends Model
{
    protected $fillable = ['reference', 'hotel_stay_id', 'issued_by', 'type', 'total', 'issued_at'];
    protected $casts = ['total' => 'decimal:2', 'issued_at' => 'datetime'];
    public function stay(): BelongsTo { return $this->belongsTo(HotelStay::class, 'hotel_stay_id'); }
    public function items(): HasMany { return $this->hasMany(HotelInvoiceItem::class); }
    public function allocations(): HasMany { return $this->hasMany(HotelPaymentAllocation::class); }
}
