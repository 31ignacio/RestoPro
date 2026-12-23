<?php
namespace App\Http\Controllers;
use App\BusinessDay;
use App\Models\{Commande, TableRestaurant, Paiement, Depense, Produit};
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller {

    public function index() {
        $user = auth()->user();
        if ($user->hasRole('serveur')) {
            return redirect()->route('commandes.index');
        }
        if ($user->hasRole('cuisinier')) {
            return redirect()->route('cuisine.index');
        }
        if ($user->hasRole('caissier')) {
            return redirect()->route('caisse.index');
        }

        $today = BusinessDay::today()->toDateString();

        $stats = [
            'ca_jour'          => BusinessDay::constrain(Paiement::query(), 'created_at', $today)->sum('montant_du'),
            'commandes_jour'   => BusinessDay::constrain(Commande::query(), 'created_at', $today)->count(),
            'tables_occupees'  => TableRestaurant::whereIn('statut', ['occupee'])->count(),
            'tables_total'     => TableRestaurant::where('actif', true)->count(),
            'ticket_moyen'     => BusinessDay::constrain(Paiement::query(), 'created_at', $today)->avg('montant_du') ?? 0,
            'commandes_actives'=> Commande::whereNotIn('statut', ['payee','annulee'])->with(['table','items'])->latest()->take(10)->get(),
            'ventes_semaine'   => $this->ventesSemaine(),
            'top_produits'     => $this->topProduits(),
        ];

        return view('dashboard', compact('stats'));
    }

    private function ventesSemaine(): array {
        $data = [];
        $today = BusinessDay::today();
        for ($i = 6; $i >= 0; $i--) {
            $date = $today->subDays($i);
            $businessDate = $date->toDateString();
            $data[] = [
                'jour'   => $date->locale('fr')->isoFormat('ddd'),
                'total'  => BusinessDay::constrain(Paiement::query(), 'created_at', $businessDate)->sum('montant_du'),
                'active' => $i === 0,
            ];
        }
        return $data;
    }

    private function topProduits(): \Illuminate\Support\Collection {
        $query = DB::table('commande_items')
            ->join('produits', 'produits.id', '=', 'commande_items.produit_id')
            ->join('commandes', 'commandes.id', '=', 'commande_items.commande_id');

        BusinessDay::constrain($query, 'commandes.created_at', BusinessDay::today()->toDateString());

        return $query
            ->select('produits.nom', 'produits.description', DB::raw('SUM(commande_items.quantite) as total_vendu'))
            ->groupBy('produits.id', 'produits.nom', 'produits.description')
            ->orderByDesc('total_vendu')
            ->limit(5)
            ->get();
    }
}
