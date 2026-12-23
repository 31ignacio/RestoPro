<?php
namespace App\Http\Controllers;

use App\BusinessDay;
use App\Models\{Paiement, Commande, Depense, Produit};
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RapportController extends Controller
{
    public function index(Request $request)
    {
        $periode = $request->get('periode', 'mois');
        $now = CarbonImmutable::now(config('app.timezone'));
        $businessDate = BusinessDay::today();
        $debutDate = match($periode) {
            'jour'    => $businessDate,
            'semaine' => $businessDate->startOfWeek(),
            'mois'    => $businessDate->startOfMonth(),
            'annee'   => $businessDate->startOfYear(),
            default   => $businessDate->startOfMonth(),
        };
        $debut = BusinessDay::startAt($debutDate->toDateString());
        $fin = $now;
        $debutDepenses = $debutDate->toDateString();
        $finDepenses = $businessDate->toDateString();

        // CA et paiements
        $ca_total    = Paiement::where('created_at', '>=', $debut)->where('created_at', '<=', $fin)->sum('montant_du');
        $nb_commandes= Commande::where('created_at', '>=', $debut)->where('created_at', '<=', $fin)
            ->where('statut','payee')->count();
        $ticket_moyen= $nb_commandes > 0 ? $ca_total / $nb_commandes : 0;

        // Dépenses
        $total_depenses = Depense::whereBetween('date_depense', [$debutDepenses, $finDepenses])
            ->sum('montant');
        $benefice = $ca_total - $total_depenses;

        // Modes de paiement
        $modes = Paiement::where('created_at', '>=', $debut)->where('created_at', '<=', $fin)
            ->selectRaw('mode, SUM(montant_du) as total, COUNT(*) as nb')
            ->groupBy('mode')
            ->get();

        // Ventes par jour (30 derniers jours)
        $ventes_par_jour = collect();
        for ($offset = 29; $offset >= 0; $offset--) {
            $date = $businessDate->subDays($offset);
            $journee = $date->toDateString();
            $ventes_par_jour->push((object) [
                'date' => $journee,
                'total' => BusinessDay::constrain(Paiement::query(), 'created_at', $journee)->sum('montant_du'),
            ]);
        }

        // Top produits
        $top_produits = DB::table('commande_items')
            ->join('produits',  'produits.id',  '=', 'commande_items.produit_id')
            ->join('commandes', 'commandes.id', '=', 'commande_items.commande_id')
            ->where('commandes.created_at', '>=', $debut)
            ->where('commandes.created_at', '<=', $fin)
            ->where('commandes.statut', 'payee')
            ->selectRaw('produits.nom, produits.description, SUM(commande_items.quantite) as total_vendu, SUM(commande_items.sous_total) as ca')
            ->groupBy('produits.id','produits.nom','produits.description')
            ->orderByDesc('total_vendu')
            ->limit(10)
            ->get();

        // Dépenses par catégorie
        $depenses_cat = Depense::whereBetween('date_depense', [$debutDepenses, $finDepenses])
            ->selectRaw('categorie, SUM(montant) as total')
            ->groupBy('categorie')
            ->orderByDesc('total')
            ->get();

        // Commandes par heure (pic d'activité)
        $par_heure = Commande::where('created_at', '>=', $debut)->where('created_at', '<=', $fin)
            ->selectRaw('HOUR(created_at) as heure, COUNT(*) as nb')
            ->groupBy('heure')
            ->orderBy('heure')
            ->get();

        return view('rapports.index', compact(
            'periode','ca_total','nb_commandes','ticket_moyen',
            'total_depenses','benefice','modes','ventes_par_jour',
            'top_produits','depenses_cat','par_heure'
        ));
    }
}
