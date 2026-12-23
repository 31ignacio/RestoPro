<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardRoleRedirectTest extends TestCase
{
    use RefreshDatabase;

    public function test_service_roles_are_redirected_to_their_work_screen_instead_of_the_dashboard(): void
    {
        $destinations = [
            'serveur' => 'commandes.index',
            'cuisinier' => 'cuisine.index',
            'caissier' => 'caisse.index',
        ];

        foreach ($destinations as $roleName => $destination) {
            $role = Role::create(['nom' => $roleName, 'label' => ucfirst($roleName)]);
            $user = User::create([
                'name' => ucfirst($roleName).' test',
                'email' => $roleName.'-dashboard@example.test',
                'password' => bcrypt('password'),
                'role_id' => $role->id,
                'actif' => true,
            ]);

            $this->actingAs($user)
                ->get(route('dashboard'))
                ->assertRedirect(route($destination));
        }
    }
}
