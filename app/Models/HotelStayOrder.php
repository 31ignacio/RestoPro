<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HotelStayOrder extends Model
{
    protected $fillable = ['hotel_stay_id', 'commande_id', 'imputed_by'];
    public function stay(): BelongsTo { return $this->belongsTo(HotelStay::class, 'hotel_stay_id'); }
    public function commande(): BelongsTo { return $this->belongsTo(Commande::class); }
}
