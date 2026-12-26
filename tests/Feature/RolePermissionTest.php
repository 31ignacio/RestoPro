<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RolePermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_manager_can_view_and_create_roles_with_permissions(): void
    {
        $user = $this->userWithPermissions(['admin.roles.manage']);
        $this->actingAs($user);
        config(['view.compiled' => sys_get_temp_dir()]);

        $this->get(route('admin.roles.index'))
            ->assertOk()
            ->assertSee('Rôles et permissions')
            ->assertSee('Gérer le stock des ventes')
            ->assertSee('Gérer le magasin')
            ->assertSee('Consulter la liste des produits')
            ->assertSee('Créer, modifier et supprimer les produits');

        $permission = Permission::where('name', 'stocks.manage')->firstOrFail();
        $magasinPermission = Permission::where('name', 'magasin.manage')->firstOrFail();
        $orderPermission = Permission::where('name', 'orders.manage')->firstOrFail();
        $this->post(route('admin.roles.store'), [
            'nom' => 'gestionnaire_stock',
            'label' => 'Gestionnaire de stock',
            'permissions' => [$permission->id, $magasinPermission->id, $orderPermission->id],
        ])->assertRedirect(route('admin.roles.index'));

        $role = Role::where('nom', 'gestionnaire_stock')->firstOrFail();
        $this->assertTrue($role->permissions_configured);
        $this->assertTrue($role->hasPermission('stocks.manage'));
        $this->assertTrue($role->hasPermission('magasin.manage'));
        $this->assertTrue($role->hasPermission('orders.view'));
        $this->assertFalse($role->hasPermission('cash.manage'));

        $this->put(route('admin.roles.update', $role), [
            'label' => 'Stock en lecture seule',
            'permissions' => [],
        ])->assertRedirect(route('admin.roles.index'));

        $this->assertFalse($role->fresh()->hasPermission('stocks.manage'));
        $this->assertFalse($role->fresh()->hasPermission('magasin.manage'));
    }

    public function test_sales_stock_and_magasin_permissions_grant_separate_access(): void
    {
        $stockManager = $this->userWithPermissions(['stocks.manage'], 'gestionnaire_stock');
        $storeManager = $this->userWithPermissions(['magasin.manage'], 'gestionnaire_magasin');

        $this->actingAs($stockManager)->get(route('stocks.index'))->assertOk();
        $this->actingAs($stockManager)->get(route('magasin.index'))->assertForbidden();
        $this->actingAs($storeManager)->get(route('magasin.index'))->assertOk();
        $this->actingAs($storeManager)->get(route('stocks.index'))->assertForbidden();

        $cashierRole = Role::create(['nom' => 'caissier', 'label' => 'Caissier']);
        $this->assertTrue($cashierRole->hasPermission('stocks.manage'));
        $this->assertTrue($cashierRole->hasPermission('magasin.manage'));
    }

    public function test_magasin_permission_migration_preserves_existing_stock_managers(): void
    {
        $role = Role::create([
            'nom' => 'gestionnaire_stock',
            'label' => 'Gestionnaire de stock',
            'permissions_configured' => true,
        ]);
        $role->permissions()->sync([Permission::where('name', 'stocks.manage')->value('id')]);

        $migration = require base_path('database/migrations/2026_12_26_000002_add_magasin_management_permission.php');
        $migration->up();

        $this->assertTrue($role->fresh()->hasPermission('magasin.manage'));
    }

    public function test_product_list_and_management_permissions_are_separate(): void
    {
        $viewer = $this->userWithPermissions(['products.view'], 'lecteur_produits');
        $manager = $this->userWithPermissions(['products.manage'], 'gestionnaire_produits');

        $this->actingAs($viewer)
            ->get(route('Recette.index'))
            ->assertOk()
            ->assertSee(route('Recette.index'));
        $this->postJson(route('Recette.store'), [])->assertForbidden();

        $this->actingAs($manager)
            ->get(route('Recette.index'))
            ->assertOk();
        $this->postJson(route('Recette.store'), [])->assertUnprocessable();
        $this->assertTrue($manager->role->hasPermission('products.view'));
    }

    public function test_product_permissions_migration_preserves_existing_catalogue_managers(): void
    {
        $role = Role::create([
            'nom' => 'catalogue',
            'label' => 'Catalogue',
            'permissions_configured' => true,
        ]);
        $role->permissions()->sync([Permission::where('name', 'catalogue.manage')->value('id')]);

        $migration = require base_path('database/migrations/2026_12_26_000003_add_product_permissions.php');
        $migration->up();

        $this->assertTrue($role->fresh()->hasPermission('products.view'));
        $this->assertTrue($role->fresh()->hasPermission('products.manage'));
    }

    public function test_configured_role_cannot_use_a_permission_that_was_not_granted(): void
    {
        $user = $this->userWithPermissions([]);

        $this->actingAs($user)
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }

    public function test_user_creation_accepts_any_password_with_five_characters_and_reports_short_passwords(): void
    {
        $manager = $this->userWithPermissions(['admin.users.manage']);
        $role = Role::create(['nom' => 'caissier', 'label' => 'Caissier']);

        $this->actingAs($manager)
            ->postJson(route('admin.users.store'), [
                'name' => 'Nouveau caissier',
                'email' => 'caissier@example.test',
                'role_id' => $role->id,
                'password' => 'abc!5',
                'password_confirmation' => 'abc!5',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertTrue(Hash::check('abc!5', User::where('email', 'caissier@example.test')->firstOrFail()->password));

        $this->postJson(route('admin.users.store'), [
            'name' => 'Autre caissier',
            'email' => 'autre@example.test',
            'role_id' => $role->id,
            'password' => '1234',
            'password_confirmation' => '1234',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');
    }

    private function userWithPermissions(array $permissionNames, string $roleName = 'gestionnaire'): User
    {
        $role = Role::create([
            'nom' => $roleName,
            'label' => ucfirst(str_replace('_', ' ', $roleName)),
            'permissions_configured' => true,
        ]);
        $permissionIds = Permission::whereIn('name', $permissionNames)->pluck('id');
        $role->permissions()->sync($permissionIds);

        return User::create([
            'name' => 'Gestionnaire test',
            'email' => $roleName.'@example.test',
            'password' => bcrypt('password'),
            'role_id' => $role->id,
            'actif' => true,
        ]);
    }
}
