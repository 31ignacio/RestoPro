<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HotelPayment extends Model
{
    protected $fillable = ['hotel_stay_id', 'user_id', 'operation', 'mode', 'montant', 'reference', 'request_key', 'date_operation'];
    protected $casts = ['montant' => 'decimal:2', 'date_operation' => 'datetime'];
    public function stay(): BelongsTo { return $this->belongsTo(HotelStay::class, 'hotel_stay_id'); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function allocations(): HasMany { return $this->hasMany(HotelPaymentAllocation::class); }
}
