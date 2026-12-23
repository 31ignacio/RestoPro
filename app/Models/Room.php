<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Room extends Model
{
    protected $fillable = [
        'room_type_id', 'numero', 'etage', 'capacite', 'equipements', 'prix_nuit',
        'disponibilite', 'etat_operationnel', 'actif',
    ];

    protected $casts = [
        'etage' => 'integer', 'capacite' => 'integer', 'equipements' => 'array',
        'prix_nuit' => 'decimal:2', 'actif' => 'boolean',
    ];

    public function type(): BelongsTo
    {
        return $this->belongsTo(RoomType::class, 'room_type_id');
    }
}
