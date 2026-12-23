<?php

namespace Tests\Feature;

use App\Models\Commande;
use App\Models\CommandeItem;
use App\Models\Categorie;
use App\Models\Produit;
use App\Models\Role;
use App\Models\TableRestaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CaisseCommandesPretesTest extends TestCase
{
    use RefreshDatabase;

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
