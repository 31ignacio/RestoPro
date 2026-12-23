<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HotelStay extends Model
{
    protected $fillable = ['reference', 'reservation_id', 'hotel_customer_id', 'room_id', 'checked_in_by', 'checked_out_by', 'arrive_at', 'depart_prevu_at', 'depart_at', 'adultes', 'enfants', 'nuits', 'prix_nuit', 'hebergement_total', 'statut', 'billing_mode'];
    protected $casts = ['arrive_at' => 'datetime', 'depart_prevu_at' => 'datetime', 'depart_at' => 'datetime', 'prix_nuit' => 'decimal:2', 'hebergement_total' => 'decimal:2'];
    public function customer(): BelongsTo { return $this->belongsTo(HotelCustomer::class, 'hotel_customer_id'); }
    public function room(): BelongsTo { return $this->belongsTo(Room::class); }
    public function reservation(): BelongsTo { return $this->belongsTo(Reservation::class); }
    public function occupants(): HasMany { return $this->hasMany(HotelStayOccupant::class); }
    public function restaurantOrders(): HasMany { return $this->hasMany(HotelStayOrder::class, 'hotel_stay_id'); }
    public function extensions(): HasMany { return $this->hasMany(HotelStayExtension::class, 'hotel_stay_id'); }
    public function invoices(): HasMany { return $this->hasMany(HotelInvoice::class, 'hotel_stay_id'); }
    public function payments(): HasMany { return $this->hasMany(HotelPayment::class, 'hotel_stay_id'); }
}
