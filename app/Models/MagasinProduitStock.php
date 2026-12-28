<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MagasinProduitStock extends Model
{
    protected $fillable = ['magasin_produit_id', 'quantite'];

    protected $casts = ['quantite' => 'decimal:3'];

    public function produit()
    {
        return $this->belongsTo(MagasinProduit::class, 'magasin_produit_id');
    }
}
