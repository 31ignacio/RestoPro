<?php

namespace App\Models;

use App\Montant;
use App\BusinessDay;
use Illuminate\Database\Eloquent\Model;

class Commande extends Model
{
    protected $fillable = ['numero','table_id','client_id','user_id','cuisinier_id','livreur_id','frais_livraison','type','statut','sous_total','remise','total','notes','prise_en_charge_at','prete_at','motif_annulation','public_edit_token'];
    protected $casts    = ['prise_en_charge_at' => 'datetime', 'prete_at' => 'datetime', 'frais_livraison' => 'decimal:2'];
    protected $appends  = ['business_date'];

    public function getBusinessDateAttribute(): string
    {
        return BusinessDay::dateFor($this->created_at ?? now())->toDateString();
    }

    public function table()   { return $this->belongsTo(TableRestaurant::class, 'table_id'); }
    public function client()  { return $this->belongsTo(Client::class); }
    public function serveur() { return $this->belongsTo(User::class, 'user_id'); }
    public function cuisinier() { return $this->belongsTo(User::class, 'cuisinier_id'); }
    public function livreur() { return $this->belongsTo(User::class, 'livreur_id'); }
    public function items()   { return $this->hasMany(CommandeItem::class); }
    public function paiement(){ return $this->hasOne(Paiement::class); }
    public function hotelStayOrder(){ return $this->hasOne(\App\Models\HotelStayOrder::class, 'commande_id'); }

    public function canBeManagedBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->hasPermission('orders.manage')) {
            return true;
        }

        if (! $user->hasPermission('kitchen.manage')) {
            return false;
        }

        if (empty($this->cuisinier_id)) {
            return true;
        }

        return (int) $this->cuisinier_id === (int) $user->id;
    }

    public function calculerTotal(): void {
        $this->sous_total = $this->items->sum(
            fn ($item) => Montant::entierSuperieur($item->sous_total)
        );
        $this->frais_livraison = Montant::entierSuperieur($this->frais_livraison ?? 0);
        $this->remise = Montant::entierSuperieur($this->remise ?? 0);
        $this->total = max(0, Montant::entierSuperieur(
            $this->sous_total + $this->frais_livraison - $this->remise
        ));
        $this->save();
    }

    public static function genererNumero(): string {
        $date = BusinessDay::today()->format('Ymd');
        return 'CMD-'.$date.'-'.strtoupper(\Illuminate\Support\Str::random(8));
    }
    
}
