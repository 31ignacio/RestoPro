<?php

namespace Tests\Feature;

use App\Models\Categorie;
use App\Models\Commande;
use App\Models\Produit;
use App\Models\Role;
use App\Models\TableRestaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuPublicTest extends TestCase
{
    use RefreshDatabase;

    public function test_qr_order_needs_no_customer_name_and_uses_the_scanned_table(): void
    {
        $table = TableRestaurant::create(['numero' => 'QR-7']);
        $categorie = Categorie::create(['nom' => 'Plats', 'ordre' => 1]);
        $produit = Produit::create([
            'categorie_id' => $categorie->id,
            'nom' => 'Plat du jour',
            'prix' => 1000,
            'disponible' => true,
            'gerer_stock' => false,
            'ordre' => 1,
        ]);
        $role = Role::create(['nom' => 'serveur', 'label' => 'Serveur']);
        User::create([
            'name' => 'Serveur',
            'email' => 'serveur-qr@example.com',
            'password' => bcrypt('password'),
            'role_id' => $role->id,
            'actif' => true,
        ]);

        $this->get('/menu/table/'.$table->uuid)
            ->assertOk()
            ->assertSee('Table '.$table->numero)
            ->assertDontSee('Prénom et nom')
            ->assertDontSee('client-nom');

        $response = $this->postJson('/menu/commander', [
            'table_uuid' => $table->uuid,
            'items' => [['produit_id' => $produit->id, 'quantite' => 1]],
        ])->assertOk()->assertJson(['success' => true]);

        $commande = Commande::where('numero', $response->json('numero'))->firstOrFail();
        $this->assertSame($table->id, $commande->table_id);
        $this->assertNull($commande->client_id);
        $this->assertSame('occupee', $table->fresh()->statut);
    }
}
