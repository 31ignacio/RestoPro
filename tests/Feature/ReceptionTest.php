<?php

namespace Tests\Feature;

use App\Models\HotelStay;
use App\Models\HotelCustomer;
use App\Models\HotelInvoice;
use App\Models\HotelPayment;
use App\Models\Categorie;
use App\Models\Commande;
use App\Models\Produit;
use App\Models\Reservation;
use App\Models\Role;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReceptionTest extends TestCase
{
    use RefreshDatabase;

    private function receptionist(): User
    {
        $role = Role::create(['nom' => 'receptionniste', 'label' => 'Réceptionniste']);
        return User::create(['name' => 'Réception', 'email' => 'reception@example.test', 'password' => bcrypt('password'), 'role_id' => $role->id, 'actif' => true]);
    }

    private function room(): Room
    {
        $type = RoomType::create(['nom' => 'Standard', 'capacite' => 2, 'prix_nuit' => 25000, 'actif' => true]);
        return Room::create(['room_type_id' => $type->id, 'numero' => '101', 'etage' => 1, 'capacite' => 2, 'prix_nuit' => 25000, 'disponibilite' => 'disponible', 'etat_operationnel' => 'propre', 'actif' => true]);
    }

    public function test_reservations_reject_overlaps_and_cancellation_releases_the_dates(): void
    {
        $user = $this->receptionist(); $room = $this->room(); $this->actingAs($user);
        $payload = ['room_id' => $room->id, 'nom' => 'Awa Test', 'telephone' => '70000000', 'arrive_at' => '2027-01-10 14:00', 'depart_at' => '2027-01-12 11:00', 'adultes' => 1, 'enfants' => 0];

        $this->postJson(route('hotel.reservations.store'), $payload)->assertOk()->assertJsonPath('success', true);
        $this->postJson(route('hotel.reservations.store'), array_merge($payload, ['nom' => 'Autre Client']))->assertUnprocessable();

        $reservation = Reservation::firstOrFail();
        $this->patchJson(route('hotel.reservations.cancel', $reservation))->assertOk();
        $this->postJson(route('hotel.reservations.store'), array_merge($payload, ['nom' => 'Autre Client']))->assertOk();
    }

    public function test_walk_in_stay_checkout_requires_cleaning_before_room_is_available(): void
    {
        $user = $this->receptionist(); $room = $this->room(); $this->actingAs($user);
        $this->postJson(route('hotel.walkin'), [
            'room_id' => $room->id, 'nom' => 'Client Passage', 'telephone' => '71111111',
            'arrive_at' => now()->format('Y-m-d H:i'), 'depart_at' => now()->addDay()->format('Y-m-d H:i'), 'adultes' => 1, 'enfants' => 0,
        ])->assertOk();

        $stay = HotelStay::firstOrFail();
        $this->postJson(route('hotel.stays.checkout', $stay), ['billing_mode' => 'globale'])->assertOk();
        $this->assertDatabaseHas('rooms', ['id' => $room->id, 'disponibilite' => 'reservee', 'etat_operationnel' => 'a_nettoyer']);
        $this->postJson(route('hotel.rooms.clean', $room))->assertOk();
        $this->assertDatabaseHas('rooms', ['id' => $room->id, 'disponibilite' => 'disponible', 'etat_operationnel' => 'propre']);
    }

    public function test_receptionist_can_open_reception_screen(): void
    {
        $this->actingAs($this->receptionist());
        config(['view.compiled' => sys_get_temp_dir()]);
        $this->get(route('hotel.reception'))->assertOk()->assertSee('Séjours en cours')->assertSee('invoicePreviewModal');
    }

    public function test_check_in_returns_a_printable_80mm_ticket_with_stay_and_payment_details(): void
    {
        $this->actingAs($this->receptionist());
        $room = $this->room();
        $reservationResponse = $this->postJson(route('hotel.reservations.store'), [
            'room_id' => $room->id, 'nom' => 'Awa Ticket', 'telephone' => '70000000',
            'arrive_at' => '2027-01-10 14:00', 'depart_at' => '2027-01-12 11:00',
            'adultes' => 1, 'enfants' => 0,
        ])->assertOk();
        $reservation = Reservation::findOrFail($reservationResponse->json('reservation_id'));
        $reservation->update(['avance' => 5000]);

        $checkIn = $this->postJson(route('hotel.reservations.checkin', $reservation))->assertOk();
        $this->assertNotEmpty($checkIn->json('ticket_url'));
        $stay = HotelStay::firstOrFail();
        config(['view.compiled' => sys_get_temp_dir()]);

        $this->get($checkIn->json('ticket_url'))->assertOk()
            ->assertSee('TICKET DE RÉCEPTION')
            ->assertSee('TKT-'.$stay->created_at->format('Ymd').'-'.str_pad((string) $stay->id, 6, '0', STR_PAD_LEFT))
            ->assertSee($reservation->reference)
            ->assertSee($stay->reference)
            ->assertSee('Awa Ticket')
            ->assertSee($stay->arrive_at->format('d/m/Y à H:i'))
            ->assertSee('12/01/2027 à 11:00')
            ->assertSee('50 000 F')
            ->assertSee('5 000 F')
            ->assertSee('45 000 F')
            ->assertSee('size: 80mm auto');

        $serverRole = Role::create(['nom' => 'serveur', 'label' => 'Serveur']);
        $server = User::create(['name' => 'Serveur', 'email' => 'serveur-ticket@example.test', 'password' => bcrypt('password'), 'role_id' => $serverRole->id, 'actif' => true]);
        $this->actingAs($server)->get(route('hotel.stays.ticket', $stay))->assertForbidden();
    }

    private function activeStay(User $user, Room $room, string $reference = 'SEJ-TEST-001'): HotelStay
    {
        $customer = HotelCustomer::create(['nom' => 'Client séjour', 'telephone' => '72222222']);
        return HotelStay::create([
            'reference' => $reference, 'hotel_customer_id' => $customer->id, 'room_id' => $room->id,
            'checked_in_by' => $user->id, 'arrive_at' => now(), 'depart_prevu_at' => now()->addDay(),
            'adultes' => 1, 'enfants' => 0, 'nuits' => 1, 'prix_nuit' => 25000,
            'hebergement_total' => 25000, 'statut' => 'en_cours',
        ]);
    }

    public function test_stay_can_be_extended_and_keeps_the_snapshotted_nightly_rate(): void
    {
        $user = $this->receptionist(); $room = $this->room(); $this->actingAs($user);
        $stay = $this->activeStay($user, $room); $newDeparture = now()->addDays(3)->format('Y-m-d H:i');
        $this->patchJson(route('hotel.stays.extend', $stay), ['depart_prevu_at' => $newDeparture])->assertOk();
        $this->assertDatabaseHas('hotel_stays', ['id' => $stay->id, 'nuits' => 3, 'prix_nuit' => 25000, 'hebergement_total' => 75000]);
        $this->assertDatabaseHas('hotel_stay_extensions', ['hotel_stay_id' => $stay->id, 'anciennes_nuits' => 1, 'nouvelles_nuits' => 3, 'montant_supplementaire' => 50000]);
    }

    public function test_checkout_creates_immutable_global_invoice_and_payment_is_idempotent(): void
    {
        $user = $this->receptionist(); $room = $this->room(); $this->actingAs($user);
        $stay = $this->activeStay($user, $room);
        $this->postJson(route('hotel.stays.checkout', $stay), ['billing_mode' => 'globale'])->assertOk();
        $this->assertDatabaseHas('hotel_invoices', ['hotel_stay_id' => $stay->id, 'type' => 'globale', 'total' => 25000]);
        $this->assertDatabaseHas('hotel_invoice_items', ['categorie' => 'hebergement', 'montant' => 25000]);

        $payload = ['mode' => 'especes', 'montant' => 25000, 'request_key' => '11111111-1111-4111-8111-111111111111'];
        $this->postJson(route('hotel.stays.payments.store', $stay), $payload)->assertOk();
        $this->postJson(route('hotel.stays.payments.store', $stay), $payload)->assertOk()->assertJsonPath('duplicate', true);
        $this->assertDatabaseCount('hotel_payments', 1);
        $this->assertDatabaseHas('hotel_payment_allocations', ['hotel_invoice_id' => 1, 'montant' => 25000]);
        config(['view.compiled' => sys_get_temp_dir()]);
        $this->get(route('hotel.invoices.show', 1))->assertOk()->assertSee('Imprimer / enregistrer en PDF');
    }

    public function test_existing_restaurant_order_is_linked_to_stay_and_blocked_from_cashier(): void
    {
        $serverRole = Role::create(['nom' => 'serveur', 'label' => 'Serveur']);
        $server = User::create(['name' => 'Serveur', 'email' => 'serveur-order@example.test', 'password' => bcrypt('password'), 'role_id' => $serverRole->id, 'actif' => true]);
        $room = $this->room(); $stay = $this->activeStay($server, $room); $this->actingAs($server);
        $category = Categorie::create(['nom' => 'Plats', 'ordre' => 1]);
        $product = Produit::create(['categorie_id' => $category->id, 'nom' => 'Plat client chambre', 'prix' => 8000, 'disponible' => true, 'gerer_stock' => false, 'ordre' => 1]);

        $response = $this->postJson(route('commandes.store'), [
            'type' => 'sur_place', 'hotel_stay_id' => $stay->id,
            'items' => [['produit_id' => $product->id, 'quantite' => 1]],
        ])->assertOk();
        $order = Commande::findOrFail($response->json('commande_id'));
        $this->assertDatabaseHas('hotel_stay_orders', ['hotel_stay_id' => $stay->id, 'commande_id' => $order->id]);
        config(['view.compiled' => sys_get_temp_dir()]);
        $this->get(route('commandes.show', $order))->assertOk()->assertSee('Facturation sur chambre')->assertSee('Ne l’encaissez pas à la caisse restaurant.');

        $receptionRole = Role::create(['nom' => 'receptionniste', 'label' => 'Réceptionniste']);
        $receptionist = User::create(['name' => 'Réception', 'email' => 'reception-account@example.test', 'password' => bcrypt('password'), 'role_id' => $receptionRole->id, 'actif' => true]);
        $this->actingAs($receptionist)->getJson(route('hotel.stays.account', $stay))
            ->assertOk()->assertJsonPath('pending_order_details.0.statut', 'en_attente');
        $this->postJson(route('hotel.stays.checkout', $stay), ['billing_mode' => 'globale'])
            ->assertUnprocessable()->assertJsonValidationErrors('orders');

        $order->update(['statut' => 'servie']);

        $adminRole = Role::create(['nom' => 'admin', 'label' => 'Administrateur']);
        $admin = User::create(['name' => 'Admin', 'email' => 'admin-order@example.test', 'password' => bcrypt('password'), 'role_id' => $adminRole->id, 'actif' => true]);
        $this->actingAs($admin)->postJson(route('caisse.encaisser', $order), ['mode' => 'especes', 'montant_recu' => 8000])->assertUnprocessable();
        $this->assertDatabaseCount('paiements', 0);
        $this->postJson(route('hotel.stays.checkout', $stay), ['billing_mode' => 'separee'])->assertOk();
        $this->assertDatabaseHas('hotel_invoices', ['hotel_stay_id' => $stay->id, 'type' => 'restaurant', 'total' => 8000]);
        $this->assertDatabaseHas('hotel_invoice_items', ['categorie' => 'restaurant', 'source_type' => 'commande_item', 'source_id' => $order->items()->value('id'), 'montant' => 8000]);
    }

    public function test_server_sees_active_room_stay_selector_on_order_form(): void
    {
        $role = Role::create(['nom' => 'serveur', 'label' => 'Serveur']);
        $server = User::create(['name' => 'Serveur', 'email' => 'serveur-selector@example.test', 'password' => bcrypt('password'), 'role_id' => $role->id, 'actif' => true]);
        $room = $this->room();
        $stay = $this->activeStay($server, $room);
        config(['view.compiled' => sys_get_temp_dir()]);
        $this->actingAs($server)->get(route('commandes.create'))->assertOk()
            ->assertSee('Imputer au séjour d’un client hébergé')
            ->assertSee('Ch. 101')
            ->assertSee($stay->reference);
    }

    public function test_reception_shows_only_today_departures_and_archive_shows_prior_days_with_filtered_stats(): void
    {
        $user = $this->receptionist(); $room = $this->room();
        $today = $this->activeStay($user, $room, 'SEJ-TODAY-001');
        $today->update(['statut' => 'termine', 'depart_at' => now(), 'checked_out_by' => $user->id]);
        $old = $this->activeStay($user, $room, 'SEJ-OLD-001');
        $old->update(['statut' => 'termine', 'depart_at' => today()->subDay()->setTime(15, 0), 'checked_out_by' => $user->id]);
        HotelInvoice::create(['reference' => 'FAC-OLD-001', 'hotel_stay_id' => $old->id, 'issued_by' => $user->id, 'type' => 'globale', 'total' => 25000, 'issued_at' => now()]);
        HotelPayment::create(['hotel_stay_id' => $old->id, 'user_id' => $user->id, 'operation' => 'paiement', 'mode' => 'especes', 'montant' => 10000, 'request_key' => '22222222-2222-4222-8222-222222222222', 'date_operation' => now()]);
        config(['view.compiled' => sys_get_temp_dir()]);

        $this->actingAs($user)->get(route('hotel.reception'))->assertOk()->assertSee($today->reference)->assertDontSee($old->reference);
        $this->get(route('hotel.archive', ['debut' => today()->subDay()->format('Y-m-d'), 'fin' => today()->subDay()->format('Y-m-d'), 'q' => 'SEJ-OLD', 'solde' => 'du']))
            ->assertOk()->assertSee($old->reference)->assertDontSee($today->reference)->assertSee('25 000 F')->assertSee('15 000 F');
    }
}
