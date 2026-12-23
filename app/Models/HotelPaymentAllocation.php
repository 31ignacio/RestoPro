<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HotelPaymentAllocation extends Model
{
    protected $fillable = ['hotel_payment_id', 'hotel_invoice_id', 'montant'];
    protected $casts = ['montant' => 'decimal:2'];
    public function payment(): BelongsTo { return $this->belongsTo(HotelPayment::class, 'hotel_payment_id'); }
    public function invoice(): BelongsTo { return $this->belongsTo(HotelInvoice::class, 'hotel_invoice_id'); }
}
