<?php

namespace App\Models;

use App\BusinessDay;
use Illuminate\Database\Eloquent\Model;

class Paiement extends Model
{
    protected $fillable = ['commande_id','user_id','mode','montant_recu','montant_du','monnaie_rendue','reference'];
    protected $casts    = ['montant_recu' => 'decimal:2', 'montant_du' => 'decimal:2', 'monnaie_rendue' => 'decimal:2'];
    protected $appends  = ['business_date'];

    public function getBusinessDateAttribute(): string
    {
        return BusinessDay::dateFor($this->created_at ?? now())->toDateString();
    }

    public function commande() { return $this->belongsTo(Commande::class); }
    public function caissier() { return $this->belongsTo(User::class, 'user_id'); }
}