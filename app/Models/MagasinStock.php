<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MagasinStock extends Model
{
    protected $table = 'magasin_stocks';

    protected $fillable = ['produit_id', 'quantite'];

    protected $casts = ['quantite' => 'decimal:3'];

    public function produit()
    {
        return $this->belongsTo(Produit::class);
    }
}
