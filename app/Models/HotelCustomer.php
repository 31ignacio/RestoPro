<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HotelCustomer extends Model
{
    protected $fillable = ['nom', 'telephone', 'email', 'piece_identite', 'adresse'];
    public function reservations(): HasMany { return $this->hasMany(Reservation::class); }
    public function stays(): HasMany { return $this->hasMany(HotelStay::class); }
}
