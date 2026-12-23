<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Reservation extends Model
{
    protected $fillable = ['reference', 'hotel_customer_id', 'created_by', 'arrive_at', 'depart_at', 'adultes', 'enfants', 'nuits', 'total', 'avance', 'statut', 'notes'];
    protected $casts = ['arrive_at' => 'datetime', 'depart_at' => 'datetime', 'total' => 'decimal:2', 'avance' => 'decimal:2'];
    public function customer(): BelongsTo { return $this->belongsTo(HotelCustomer::class, 'hotel_customer_id'); }
    public function rooms(): HasMany { return $this->hasMany(ReservationRoom::class); }
    public function stays(): HasMany { return $this->hasMany(HotelStay::class); }
}
