<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MouvementMagasinProduit extends Model
{
    protected $table = 'mouvements_magasin_produits';

    protected $fillable = [
        'magasin_produit_id',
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
        return $this->belongsTo(MagasinProduit::class, 'magasin_produit_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
