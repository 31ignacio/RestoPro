<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MouvementMagasin extends Model
{
    protected $table = 'mouvements_magasin';

    protected $fillable = [
        'produit_id',
        'user_id',
        'type',
        'quantite',
        'quantite_avant',
        'quantite_apres',
        'motif',
    ];

    protected $casts = [
        'quantite' => 'decimal:3',
        'quantite_avant' => 'decimal:3',
        'quantite_apres' => 'decimal:3',
    ];

    public function produit()
    {
        return $this->belongsTo(Produit::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
