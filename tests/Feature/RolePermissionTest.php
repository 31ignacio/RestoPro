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

        $this->get(route('admin.roles.index'))->assertOk()->assertSee('Rôles et permissions');

        $permission = Permission::where('name', 'stocks.manage')->firstOrFail();
        $orderPermission = Permission::where('name', 'orders.manage')->firstOrFail();
        $this->post(route('admin.roles.store'), [
            'nom' => 'gestionnaire_stock',
            'label' => 'Gestionnaire de stock',
            'permissions' => [$permission->id, $orderPermission->id],
        ])->assertRedirect(route('admin.roles.index'));

        $role = Role::where('nom', 'gestionnaire_stock')->firstOrFail();
        $this->assertTrue($role->permissions_configured);
        $this->assertTrue($role->hasPermission('stocks.manage'));
        $this->assertTrue($role->hasPermission('orders.view'));
        $this->assertFalse($role->hasPermission('cash.manage'));

        $this->put(route('admin.roles.update', $role), [
            'label' => 'Stock en lecture seule',
            'permissions' => [],
        ])->assertRedirect(route('admin.roles.index'));

        $this->assertFalse($role->fresh()->hasPermission('stocks.manage'));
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

    private function userWithPermissions(array $permissionNames): User
    {
        $role = Role::create([
            'nom' => 'gestionnaire',
            'label' => 'Gestionnaire',
            'permissions_configured' => true,
        ]);
        $permissionIds = Permission::whereIn('name', $permissionNames)->pluck('id');
        $role->permissions()->sync($permissionIds);

        return User::create([
            'name' => 'Gestionnaire test',
            'email' => 'gestionnaire@example.test',
            'password' => bcrypt('password'),
            'role_id' => $role->id,
            'actif' => true,
        ]);
    }
}
