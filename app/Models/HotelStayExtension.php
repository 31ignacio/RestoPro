<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HotelStayExtension extends Model
{
    protected $fillable = ['hotel_stay_id', 'user_id', 'ancien_depart_at', 'nouveau_depart_at', 'anciennes_nuits', 'nouvelles_nuits', 'montant_supplementaire'];
    protected $casts = ['ancien_depart_at' => 'datetime', 'nouveau_depart_at' => 'datetime', 'montant_supplementaire' => 'decimal:2'];
    public function stay(): BelongsTo { return $this->belongsTo(HotelStay::class, 'hotel_stay_id'); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
