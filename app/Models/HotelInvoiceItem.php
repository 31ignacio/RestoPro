<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HotelInvoiceItem extends Model
{
    protected $fillable = ['hotel_invoice_id', 'categorie', 'description', 'quantite', 'prix_unitaire', 'montant', 'source_type', 'source_id'];
    protected $casts = ['quantite' => 'decimal:2', 'prix_unitaire' => 'decimal:2', 'montant' => 'decimal:2'];
    public function invoice(): BelongsTo { return $this->belongsTo(HotelInvoice::class, 'hotel_invoice_id'); }
}
