<?php

namespace Tests\Feature;

use App\Models\Categorie;
use App\Models\Commande;
use App\Models\Pack;
use App\Models\Produit;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommandePackTest extends TestCase
{
    use RefreshDatabase;

    public function test_pack_creates_component_lines_with_the_exact_pack_price(): void
    {
        $roleServeur = Role::create(['nom' => 'serveur', 'label' => 'Serveur']);
        $server = User::create([
            'name' => 'Pack Server',
            'email' => 'pack-server@example.com',
            'password' => bcrypt('password'),
            'role_id' => $roleServeur->id,
            'actif' => true,
        ]);
        $category = Categorie::create(['nom' => 'Plats', 'ordre' => 1, 'actif' => true]);
        $firstProduct = Produit::create([
            'categorie_id' => $category->id,
            'nom' => 'Produit un',
            'prix' => 1000,
            'disponible' => true,
            'gerer_stock' => false,
            'ordre' => 1,
        ]);
        $secondProduct = Produit::create([
            'categorie_id' => $category->id,
            'nom' => 'Produit deux',
            'prix' => 500,
            'disponible' => true,
            'gerer_stock' => false,
            'ordre' => 2,
        ]);
        $pack = Pack::create([
            'nom' => 'Pack déjeuner',
            'prix' => 1200,
            'disponible' => true,
        ]);
        $pack->produits()->attach([
            $firstProduct->id => ['quantite' => 1],
            $secondProduct->id => ['quantite' => 1],
        ]);

        $response = $this->actingAs($server)->postJson('/commandes', [
            'type' => 'emporter',
            'packs' => [[
                'pack_id' => $pack->id,
                'quantite' => 1,
            ]],
        ]);

        $response->assertOk()->assertJson(['success' => true]);
        $commande = Commande::with('items')->findOrFail($response->json('commande_id'));

        $this->assertSame(1200, (int) $commande->sous_total);
        $this->assertCount(2, $commande->items);
        $this->assertSame(1200, (int) $commande->items->sum('sous_total'));
        $this->assertSame(['Pack déjeuner'], $commande->items->pluck('pack_nom')->unique()->values()->all());
        $this->assertCount(1, $commande->items->pluck('pack_instance')->unique());

        $this->deleteJson('/commandes/'.$commande->id.'/items/'.$commande->items->first()->id)
            ->assertOk()
            ->assertJson(['success' => true, 'message' => 'Pack retiré.']);

        $this->assertDatabaseCount('commande_items', 0);
        $this->assertDatabaseHas('commandes', [
            'id' => $commande->id,
            'sous_total' => 0,
            'total' => 0,
        ]);
    }
}
