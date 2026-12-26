<?php

namespace Tests\Feature;

use App\Models\Categorie;
use App\Models\Produit;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockSalesManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_sales_stock_has_global_search_pagination_and_pdf_exports(): void
    {
        $user = $this->admin();
        $categorie = Categorie::create([
            'nom' => 'Boissons',
            'ordre' => 1,
            'actif' => true,
        ]);

        for ($index = 1; $index <= 13; $index++) {
            Produit::create([
                'categorie_id' => $categorie->id,
                'nom' => sprintf('Produit %02d', $index),
                'prix' => 500,
                'disponible' => true,
                'gerer_stock' => true,
                'ordre' => $index,
            ]);
        }

        $this->actingAs($user)
            ->get(route('stocks.index'))
            ->assertOk()
            ->assertSee('Stock ventes')
            ->assertSee('stocks_page=2')
            ->assertSee('stocks/etat/pdf', false);

        $this->actingAs($user)
            ->get(route('stocks.index', ['recherche' => 'Produit 13']))
            ->assertOk()
            ->assertViewHas('stocks', fn ($stocks) => $stocks->total() === 1);

        $produit = Produit::where('nom', 'Produit 13')->firstOrFail();
        $stock = $produit->stock;

        $this->actingAs($user)
            ->postJson(route('stocks.entree'), [
                'produit_id' => $produit->id,
                'quantite' => 7,
                'motif' => 'Réception fournisseur',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->actingAs($user)
            ->get(route('stocks.etat.pdf', ['recherche' => 'Produit 13']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($user)
            ->get(route('stocks.mouvements.pdf', ['produit_id' => $produit->id, 'type' => 'entree']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->assertSame(7.0, (float) $stock->fresh()->quantite);
    }

    private function admin(): User
    {
        $role = Role::create(['nom' => 'admin', 'label' => 'Administrateur']);

        return User::create([
            'name' => 'Administrateur Stock',
            'email' => 'admin-stock-sales@example.test',
            'password' => bcrypt('password'),
            'role_id' => $role->id,
            'actif' => true,
        ]);
    }
}
