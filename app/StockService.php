<?php

namespace App;

use App\Models\{CommandeItem, MouvementStock, Produit, Stock};

class StockService
{
    /** Réserve une quantité. À appeler dans une transaction. Retourne le stock restant ou null si insuffisant. */
    public function reserver(Produit $produit, float $quantite, ?int $commandeId, ?int $userId, string $motif): ?float
    {
        if (! $produit->gerer_stock) return null;

        $stock = Stock::where('produit_id', $produit->id)->lockForUpdate()->first();
        if (! $stock) return null;

        // Les commandes actives créées avant l’activation des réservations restent
        // comptées pour éviter qu’une nouvelle commande ne prenne leur stock.
        $dejaAttendu = CommandeItem::where('produit_id', $produit->id)
            ->where('stock_reserve', false)
            ->whereHas('commande', fn ($q) => $q->whereNotIn('statut', ['payee', 'annulee']))
            ->when($commandeId, fn ($q) => $q->where('commande_id', '!=', $commandeId))
            ->sum('quantite');
        if ((float) $stock->quantite - (float) $dejaAttendu < $quantite) return null;

        $avant = (float) $stock->quantite;
        $stock->decrement('quantite', $quantite);
        $stock->refresh();
        MouvementStock::create([
            'stock_id' => $stock->id,
            'user_id' => $userId,
            'type' => 'sortie',
            'quantite' => $quantite,
            'quantite_avant' => $avant,
            'quantite_apres' => $stock->quantite,
            'motif' => $motif,
            'commande_id' => $commandeId,
        ]);

        return (float) $stock->quantite;
    }

    /** Libère une réservation existante. À appeler dans une transaction. */
    public function liberer(CommandeItem $item, ?int $userId, string $motif): void
    {
        if (! $item->stock_reserve) return;

        $stock = Stock::where('produit_id', $item->produit_id)->lockForUpdate()->first();
        if ($stock) {
            $avant = (float) $stock->quantite;
            $stock->increment('quantite', $item->quantite);
            $stock->refresh();
            MouvementStock::create([
                'stock_id' => $stock->id,
                'user_id' => $userId,
                'type' => 'entree',
                'quantite' => $item->quantite,
                'quantite_avant' => $avant,
                'quantite_apres' => $stock->quantite,
                'motif' => $motif,
                'commande_id' => $item->commande_id,
            ]);
        }

        $item->update(['stock_reserve' => false]);
    }
}
