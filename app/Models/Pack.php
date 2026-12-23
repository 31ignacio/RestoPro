<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pack extends Model
{
    protected $fillable = ['nom', 'description', 'prix', 'disponible'];

    protected $casts = [
        'prix' => 'decimal:2',
        'disponible' => 'boolean',
    ];

    public function produits()
    {
        return $this->belongsToMany(Produit::class, 'pack_produits')
            ->withPivot('quantite')
            ->withTimestamps();
    }
}
