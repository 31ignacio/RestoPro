<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MagasinProduit extends Model
{
    protected $fillable = ['nom'];

    public function stock()
    {
        return $this->hasOne(MagasinProduitStock::class);
    }

    public function mouvements()
    {
        return $this->hasMany(MouvementMagasinProduit::class);
    }
}
