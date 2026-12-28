<?php

namespace Tests\Feature;

use App\Models\MagasinProduit;
use App\Models\MagasinProduitStock;
use App\Models\Categorie;
use App\Models\Produit;
use App\Models\Role;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MagasinInventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_magasin_movements_do_not_change_sales_stock_and_can_be_exported(): void
    {
        $user = $this->admin();
        $produit = $this->produit();
        $produitMagasin = $this->magasinProduit();
        $stockVentes = Stock::create([
            'produit_id' => $produit->id,
            'quantite' => 18,
            'unite' => 'unité',
            'seuil_alerte' => 4,
        ]);

        $this->actingAs($user)
            ->get(route('magasin.index'))
            ->assertOk()
            ->assertSee('Gestion magasin')
            ->assertSee('Suivi indépendant des stocks de vente.')
            ->assertSee('mg-button-pdf', false)
            ->assertSee('Jus de gingembre magasin')
            ->assertDontSee('<div class="mg-product">Jus de gingembre</div>', false);

        $this->actingAs($user)
            ->post(route('magasin.mouvements.store'), [
                'produit_id' => $produitMagasin->id,
                'type' => 'entree',
                'quantite' => '6.500',
                'motif' => 'Réception fournisseur',
            ])
            ->assertRedirect(route('magasin.index'))
            ->assertSessionHas('success');

        $this->actingAs($user)
            ->post(route('magasin.mouvements.store'), [
                'produit_id' => $produitMagasin->id,
                'type' => 'sortie',
                'quantite' => '1.500',
                'motif' => 'Utilisation magasin',
            ])
            ->assertRedirect(route('magasin.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('magasin_produit_stocks', [
            'magasin_produit_id' => $produitMagasin->id,
            'quantite' => '5.000',
        ]);
        $this->assertDatabaseHas('stocks', [
            'id' => $stockVentes->id,
            'quantite' => '18.000',
        ]);
        $this->assertDatabaseCount('mouvements_magasin_produits', 2);

        $this->actingAs($user)
            ->get(route('magasin.index', ['vue' => 'historique']))
            ->assertViewHas('entrees', fn ($quantite) => (float) $quantite === 6.5)
            ->assertViewHas('sorties', fn ($quantite) => (float) $quantite === 1.5);

        $this->actingAs($user)
            ->get(route('magasin.export.pdf', ['produit_id' => $produitMagasin->id]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($user)
            ->get(route('magasin.etat.pdf', ['recherche' => 'Jus de gingembre']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($user)
            ->get(route('magasin.etat.pdf'))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_magasin_rejects_a_stock_out_larger_than_its_balance(): void
    {
        $user = $this->admin();
        $produit = $this->magasinProduit();
        MagasinProduitStock::create(['magasin_produit_id' => $produit->id, 'quantite' => 2]);

        $this->actingAs($user)
            ->from(route('magasin.index'))
            ->post(route('magasin.mouvements.store'), [
                'produit_id' => $produit->id,
                'type' => 'sortie',
                'quantite' => '3',
            ])
            ->assertRedirect(route('magasin.index'))
            ->assertSessionHasErrors('quantite');

        $this->assertDatabaseHas('magasin_produit_stocks', [
            'magasin_produit_id' => $produit->id,
            'quantite' => '2.000',
        ]);
        $this->assertDatabaseCount('mouvements_magasin_produits', 0);
    }

    public function test_magasin_can_create_products_without_exposing_them_to_orders(): void
    {
        $user = $this->admin();

        $this->actingAs($user)
            ->post(route('magasin.produits.store'), [
                'nom' => 'Riz magasin',
            ])
            ->assertRedirect(route('magasin.index'))
            ->assertSessionHas('success');

        $produit = MagasinProduit::where('nom', 'Riz magasin')->firstOrFail();
        $this->assertDatabaseHas('magasin_produits', [
            'id' => $produit->id,
            'nom' => 'Riz magasin',
        ]);
        $this->assertDatabaseMissing('produits', ['nom' => 'Riz magasin']);

        $this->actingAs($user)
            ->get(route('magasin.index'))
            ->assertOk()
            ->assertSee('Riz magasin')
            ->assertSee('value="'.$produit->id.'"', false);

        $this->actingAs($user)
            ->post(route('magasin.mouvements.store'), [
                'produit_id' => $produit->id,
                'type' => 'entree',
                'quantite' => '4',
            ])
            ->assertRedirect(route('magasin.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('magasin_produit_stocks', [
            'magasin_produit_id' => $produit->id,
            'quantite' => '4.000',
        ]);

        $this->actingAs($user)
            ->get(route('commandes.create'))
            ->assertOk()
            ->assertDontSee('Riz magasin')
            ->assertSee('pairing-toggle', false);
    }

    public function test_product_list_is_paginated_and_history_can_open_with_a_date_range(): void
    {
        $user = $this->admin();

        for ($index = 1; $index <= 13; $index++) {
            MagasinProduit::create(['nom' => sprintf('Produit %02d', $index)]);
        }

        $this->actingAs($user)
            ->get(route('magasin.index'))
            ->assertOk()
            ->assertSee('produits_page=2')
            ->assertSee('select2-magasin', false)
            ->assertSee('Historique')
            ->assertDontSee('<div class="mg-product">Produit 13</div>', false);

        $this->actingAs($user)
            ->get(route('magasin.index', ['vue' => 'produits', 'produits_page' => 2]))
            ->assertOk()
            ->assertSee('<div class="mg-product">Produit 13</div>', false);

        $this->actingAs($user)
            ->get(route('magasin.index', ['vue' => 'produits', 'recherche' => 'Produit 13']))
            ->assertOk()
            ->assertSee('<div class="mg-product">Produit 13</div>', false)
            ->assertDontSee('<div class="mg-product">Produit 01</div>', false)
            ->assertViewHas('produits', fn ($produits) => $produits->total() === 1);

        $this->actingAs($user)
            ->get(route('magasin.index', [
                'vue' => 'historique',
                'debut' => '2026-12-01',
                'fin' => '2026-12-26',
            ]))
            ->assertOk()
            ->assertViewHas('showHistory', true)
            ->assertSee('2026-12-01')
            ->assertSee('2026-12-26');
    }

    private function admin(): User
    {
        $role = Role::create(['nom' => 'admin', 'label' => 'Administrateur']);

        return User::create([
            'name' => 'Administrateur',
            'email' => 'admin-magasin@example.test',
            'password' => bcrypt('password'),
            'role_id' => $role->id,
            'actif' => true,
        ]);
    }

    private function produit(): Produit
    {
        $categorie = Categorie::create([
            'nom' => 'Boissons',
            'ordre' => 1,
            'actif' => true,
        ]);

        return Produit::create([
            'categorie_id' => $categorie->id,
            'nom' => 'Jus de gingembre',
            'prix' => 1200,
            'disponible' => true,
            'gerer_stock' => true,
            'ordre' => 1,
        ]);
    }

    private function magasinProduit(): MagasinProduit
    {
        return MagasinProduit::create(['nom' => 'Jus de gingembre magasin']);
    }
}
