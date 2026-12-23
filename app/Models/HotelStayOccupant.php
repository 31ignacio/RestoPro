<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HotelStayOccupant extends Model
{
    protected $fillable = ['hotel_stay_id', 'nom', 'enfant', 'piece_identite'];
    protected $casts = ['enfant' => 'boolean'];
    public function stay(): BelongsTo { return $this->belongsTo(HotelStay::class, 'hotel_stay_id'); }
}
