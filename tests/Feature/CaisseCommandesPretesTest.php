<?php

namespace Tests\Feature;

use App\BusinessDay;
use App\Models\Commande;
use App\Models\CommandeItem;
use App\Models\Categorie;
use App\Models\Paiement;
use App\Models\Produit;
use App\Models\Role;
use App\Models\TableRestaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CaisseCommandesPretesTest extends TestCase
{
    use RefreshDatabase;

    public function test_cash_history_totals_and_sold_products_can_be_filtered_by_period_and_product(): void
    {
        $cashierRole = Role::create(['nom' => 'caissier', 'label' => 'Caissier']);
        $cashier = User::create([
            'name' => 'Caissier ventes',
            'email' => 'cashier-sales@example.test',
            'password' => bcrypt('password'),
            'role_id' => $cashierRole->id,
            'actif' => true,
        ]);
        $repas = Categorie::create(['nom' => 'Repas', 'ordre' => 1, 'actif' => true]);
        $boissons = Categorie::create(['nom' => 'Cocktails', 'ordre' => 2, 'actif' => true]);
        $chawarma = Produit::create([
            'categorie_id' => $repas->id,
            'nom' => 'Chawarma',
            'prix' => 500,
            'disponible' => true,
            'gerer_stock' => false,
            'ordre' => 1,
        ]);
        $beaufort = Produit::create([
            'categorie_id' => $boissons->id,
            'nom' => 'Beaufort',
            'prix' => 1000,
            'disponible' => true,
            'gerer_stock' => false,
            'ordre' => 2,
        ]);
        $businessDate = BusinessDay::today()->toDateString();
        $paidAt = BusinessDay::startAt($businessDate)->addHours(2);

        $createSale = function (string $numero, string $mode, int $total, array $items) use ($cashier, $paidAt): void {
            $commande = Commande::create([
                'numero' => $numero,
                'user_id' => $cashier->id,
                'statut' => 'payee',
                'type' => 'sur_place',
                'sous_total' => $total,
                'remise' => 0,
                'total' => $total,
            ]);

            foreach ($items as [$produit, $quantite]) {
                CommandeItem::create([
                    'commande_id' => $commande->id,
                    'produit_id' => $produit->id,
                    'quantite' => $quantite,
                    'prix_unitaire' => $produit->prix,
                    'sous_total' => $produit->prix * $quantite,
                ]);
            }

            Paiement::create([
                'commande_id' => $commande->id,
                'user_id' => $cashier->id,
                'mode' => $mode,
                'montant_recu' => $total,
                'montant_du' => $total,
                'monnaie_rendue' => 0,
                'created_at' => $paidAt,
                'updated_at' => $paidAt,
            ]);
        };

        $createSale('CMD-VENTE-ESPECES', 'especes', 2000, [
            [$chawarma, 2],
            [$beaufort, 1],
        ]);
        $createSale('CMD-VENTE-MOBILE', 'mobile_money', 1500, [
            [$chawarma, 3],
        ]);

        $this->actingAs($cashier)
            ->getJson("/caisse/historique?debut={$businessDate}&fin={$businessDate}&json=1")
            ->assertOk()
            ->assertJsonPath('stats.total_especes', 2000)
            ->assertJsonPath('stats.total_mobile_money', 1500);

        $this->actingAs($cashier)
            ->getJson("/caisse/produits-vendus?debut={$businessDate}&fin={$businessDate}")
            ->assertOk()
            ->assertJsonPath('stats.quantite', 6)
            ->assertJsonPath('stats.produits', 2)
            ->assertJsonPath('stats.ca', 3500)
            ->assertJsonPath('stats.ca_repas', 2500)
            ->assertJsonPath('stats.ca_boissons', 1000)
            ->assertJsonPath('produits.0.nom', 'Beaufort')
            ->assertJsonPath('produits.0.quantite', 1)
            ->assertJsonPath('produits.0.ca', 1000)
            ->assertJsonPath('produits.1.nom', 'Chawarma')
            ->assertJsonPath('produits.1.quantite', 5)
            ->assertJsonPath('produits.1.ca', 2500)
            ->assertJsonPath('produits.1.commandes', 2)
            ->assertJsonMissingPath('categories');

        $this->actingAs($cashier)
            ->getJson("/caisse/produits-vendus?debut={$businessDate}&fin={$businessDate}&categorie_id={$repas->id}")
            ->assertOk()
            ->assertJsonPath('stats.quantite', 5)
            ->assertJsonPath('stats.produits', 1)
            ->assertJsonPath('produits.0.nom', 'Chawarma')
            ->assertJsonCount(1, 'produits');

        $this->actingAs($cashier)
            ->get("/caisse/produits-vendus/pdf?debut={$businessDate}&fin={$businessDate}&categorie_id={$repas->id}")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'attachment; filename=ventes-produits-'.$businessDate.'-'.$businessDate.'.pdf');
    }

    public function test_ready_orders_include_the_responsible_server_for_the_cashier_filter(): void
    {
        $cashierRole = Role::create(['nom' => 'caissier', 'label' => 'Caissier']);
        $serverRole = Role::create(['nom' => 'serveur', 'label' => 'Serveur']);
        $cashier = User::create([
            'name' => 'Caissier test',
            'email' => 'cashier-ready@example.test',
            'password' => bcrypt('password'),
            'role_id' => $cashierRole->id,
            'actif' => true,
        ]);
        $server = User::create([
            'name' => 'Serveur responsable',
            'email' => 'server-ready@example.test',
            'password' => bcrypt('password'),
            'role_id' => $serverRole->id,
            'actif' => true,
        ]);
        $table = TableRestaurant::create(['numero' => 'T-12']);
        $category = Categorie::create(['nom' => 'Plats', 'ordre' => 1, 'actif' => true]);
        $product = Produit::create([
            'categorie_id' => $category->id,
            'nom' => 'Plat test',
            'prix' => 1000,
            'disponible' => true,
            'gerer_stock' => false,
            'ordre' => 1,
        ]);
        $commande = Commande::create([
            'numero' => 'CMD-CAISSE-SERVEUR',
            'table_id' => $table->id,
            'user_id' => $server->id,
            'statut' => 'prete',
            'type' => 'sur_place',
            'sous_total' => 1000,
            'remise' => 0,
            'total' => 1000,
        ]);
        CommandeItem::create([
            'commande_id' => $commande->id,
            'produit_id' => $product->id,
            'quantite' => 1,
            'prix_unitaire' => 1000,
            'sous_total' => 1000,
        ]);

        $this->actingAs($cashier)
            ->getJson('/caisse/pretes')
            ->assertOk()
            ->assertJsonPath('0.id', $commande->id)
            ->assertJsonPath('0.table', 'T-12')
            ->assertJsonPath('0.nb_items', 1)
            ->assertJsonPath('0.type', 'sur_place')
            ->assertJsonPath('0.serveur_id', $server->id)
            ->assertJsonPath('0.serveur', 'Serveur responsable');

        $this->actingAs($cashier)
            ->get(route('caisse.index'))
            ->assertOk()
            ->assertSee('id="filtre-serveur"', false)
            ->assertSeeText('Serveur responsable')
            ->assertSeeText('Table T-12')
            ->assertSeeText('1 article(s)');
    }
}
