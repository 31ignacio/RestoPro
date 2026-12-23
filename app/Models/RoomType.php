<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RoomType extends Model
{
    protected $fillable = ['nom', 'description', 'capacite', 'prix_nuit', 'actif'];

    protected $casts = ['capacite' => 'integer', 'prix_nuit' => 'decimal:2', 'actif' => 'boolean'];

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }
}
