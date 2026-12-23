<?php

namespace App\Http\Controllers;

use App\Models\HotelCustomer;
use App\Models\HotelInvoice;
use App\Models\HotelInvoiceItem;
use App\Models\HotelPayment;
use App\Models\HotelPaymentAllocation;
use App\Models\HotelStayExtension;
use App\Models\HotelStayOrder;
use App\Models\HotelStay;
use App\Models\HotelStayOccupant;
use App\Models\Reservation;
use App\Models\ReservationRoom;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ReceptionController extends Controller
{
    public function index()
    {
        $closedStays = HotelStay::with(['customer', 'room'])
            ->withSum('invoices as factures_total', 'total')
            ->withSum(['payments as paiements_total' => fn ($query) => $query->where('operation', 'paiement')], 'montant')
            ->withSum(['payments as remboursements_total' => fn ($query) => $query->where('operation', 'remboursement')], 'montant')
            ->where('statut', 'termine')->whereDate('depart_at', today())
            ->latest('depart_at')->get();
        $todayBilled = (float) $closedStays->sum('factures_total');
        $todayPaid = (float) $closedStays->sum('paiements_total') - (float) $closedStays->sum('remboursements_total');

        return view('reception-index', [
            'rooms' => Room::where('actif', true)->where('etat_operationnel', 'propre')->with('type')->orderBy('numero')->get(),
            'cleaningRooms' => Room::where('etat_operationnel', 'a_nettoyer')->with('type')->orderBy('numero')->get(),
            'reservations' => Reservation::with(['customer', 'rooms.room'])->where('statut', 'confirmee')->orderBy('arrive_at')->paginate(15),
            'stays' => HotelStay::with(['customer', 'room', 'occupants'])->where('statut', 'en_cours')->orderBy('arrive_at')->get(),
            'closedStays' => $closedStays,
            'todayClosedStats' => [
                'count' => $closedStays->count(),
                'facture' => $todayBilled,
                'encaisse' => $todayPaid,
                'du' => max(0, $todayBilled - $todayPaid),
            ],
        ]);
    }

    public function archive(Request $request)
    {
        $filters = $request->validate([
            'debut' => ['nullable', 'date_format:Y-m-d'],
            'fin' => ['nullable', 'date_format:Y-m-d'],
            'q' => ['nullable', 'string', 'max:120'],
            'solde' => ['nullable', 'in:tous,du,paye'],
        ]);
        $fin = $filters['fin'] ?? today()->subDay()->format('Y-m-d');
        $debut = $filters['debut'] ?? null;
        if ($debut && $debut > $fin) {
            throw ValidationException::withMessages(['debut' => 'La date de début doit précéder la date de fin.']);
        }

        $invoiceSql = '(SELECT COALESCE(SUM(total),0) FROM hotel_invoices WHERE hotel_invoices.hotel_stay_id = hotel_stays.id)';
        $paidSql = "(SELECT COALESCE(SUM(CASE WHEN operation = 'paiement' THEN montant ELSE -montant END),0) FROM hotel_payments WHERE hotel_payments.hotel_stay_id = hotel_stays.id)";
        $query = HotelStay::query()
            ->where('statut', 'termine')->whereDate('depart_at', '<', today())->whereDate('depart_at', '<=', $fin)
            ->when($debut, fn ($q) => $q->whereDate('depart_at', '>=', $debut))
            ->when(!empty($filters['q']), function ($q) use ($filters) {
                $term = '%'.$filters['q'].'%';
                $q->where(fn ($sub) => $sub->where('reference', 'like', $term)
                    ->orWhereHas('customer', fn ($customer) => $customer->where('nom', 'like', $term)->orWhere('telephone', 'like', $term))
                    ->orWhereHas('room', fn ($room) => $room->where('numero', 'like', $term)));
            })
            ->when(($filters['solde'] ?? 'tous') === 'du', fn ($q) => $q->whereRaw("$invoiceSql - $paidSql > 0.009"))
            ->when(($filters['solde'] ?? 'tous') === 'paye', fn ($q) => $q->whereRaw("$invoiceSql - $paidSql <= 0.009"));

        $stats = (clone $query)->selectRaw("COUNT(*) as sejours, COALESCE(SUM($invoiceSql),0) as factures, COALESCE(SUM($paidSql),0) as encaisse")->first();
        $stats->du = max(0, (float) $stats->factures - (float) $stats->encaisse);

        $stays = $query->with(['customer', 'room', 'invoices'])
            ->withSum('invoices as factures_total', 'total')
            ->withSum(['payments as paiements_total' => fn ($payment) => $payment->where('operation', 'paiement')], 'montant')
            ->withSum(['payments as remboursements_total' => fn ($payment) => $payment->where('operation', 'remboursement')], 'montant')
            ->latest('depart_at')->paginate(20)->withQueryString();

        return view('hotel-archive', compact('stays', 'stats', 'filters', 'debut', 'fin'));
    }

    public function housekeeping()
    {
        return view('housekeeping-index', [
            'cleaningRooms' => Room::where('etat_operationnel', 'a_nettoyer')->with('type')->orderBy('numero')->get(),
            'maintenanceRooms' => Room::whereIn('etat_operationnel', ['en_maintenance', 'hors_service'])->with('type')->orderBy('numero')->get(),
        ]);
    }

    public function storeReservation(Request $request)
    {
        $data = $request->validate([
            'room_id' => ['required', 'exists:rooms,id'], 'nom' => ['required', 'string', 'max:255'],
            'telephone' => ['nullable', 'string', 'max:40'], 'email' => ['nullable', 'email', 'max:255'],
            'piece_identite' => ['nullable', 'string', 'max:100'], 'adresse' => ['nullable', 'string', 'max:2000'],
            'arrive_at' => ['required', 'date'], 'depart_at' => ['required', 'date', 'after:arrive_at'],
            'adultes' => ['required', 'integer', 'min:1', 'max:100'], 'enfants' => ['required', 'integer', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $arrival = Carbon::parse($data['arrive_at']);
        $departure = Carbon::parse($data['depart_at']);
        $nights = max(1, (int) ceil($arrival->diffInMinutes($departure) / 1440));

        $reservation = DB::transaction(function () use ($data, $arrival, $departure, $nights) {
            $room = Room::whereKey($data['room_id'])->lockForUpdate()->firstOrFail();
            if (! $room->actif || in_array($room->etat_operationnel, ['en_maintenance', 'hors_service'], true)) {
                throw ValidationException::withMessages(['room_id' => 'Cette chambre est inactive ou indisponible pour maintenance.']);
            }
            if ($data['adultes'] + $data['enfants'] > $room->capacite) {
                throw ValidationException::withMessages(['adultes' => 'Le nombre de personnes dépasse la capacité de la chambre.']);
            }
            $overlap = ReservationRoom::where('room_id', $room->id)
                ->whereHas('reservation', fn ($q) => $q->where('statut', 'confirmee')
                    ->where('arrive_at', '<', $departure)->where('depart_at', '>', $arrival))
                ->exists();
            $stayOverlap = HotelStay::where('room_id', $room->id)->where('statut', 'en_cours')
                ->where('arrive_at', '<', $departure)->where('depart_prevu_at', '>', $arrival)->exists();
            if ($overlap || $stayOverlap) {
                throw ValidationException::withMessages(['room_id' => 'La chambre est déjà réservée ou occupée sur cette période.']);
            }

            $customer = HotelCustomer::create(array_intersect_key($data, array_flip(['nom', 'telephone', 'email', 'piece_identite', 'adresse'])));
            $total = round((float) $room->prix_nuit * $nights, 2);
            $reservation = Reservation::create([
                'reference' => 'RES-'.now()->format('ymd').'-'.strtoupper(bin2hex(random_bytes(3))),
                'hotel_customer_id' => $customer->id, 'created_by' => auth()->id(),
                'arrive_at' => $arrival, 'depart_at' => $departure,
                'adultes' => $data['adultes'], 'enfants' => $data['enfants'], 'nuits' => $nights,
                'total' => $total, 'notes' => $data['notes'] ?? null,
            ]);
            ReservationRoom::create(['reservation_id' => $reservation->id, 'room_id' => $room->id, 'prix_nuit' => $room->prix_nuit, 'montant' => $total]);
            return $reservation;
        });

        return response()->json(['success' => true, 'message' => 'Réservation enregistrée : '.$reservation->reference, 'reservation_id' => $reservation->id]);
    }

    public function cancelReservation(Reservation $reservation)
    {
        if ($reservation->statut !== 'confirmee' || $reservation->stays()->exists()) {
            return response()->json(['message' => 'Cette réservation ne peut plus être annulée.'], 422);
        }
        $reservation->update(['statut' => 'annulee']);
        return response()->json(['success' => true, 'message' => 'Réservation annulée.']);
    }

    public function extendStay(Request $request, HotelStay $stay)
    {
        $data = $request->validate(['depart_prevu_at' => ['required', 'date']]);
        $newDeparture = Carbon::parse($data['depart_prevu_at']);
        DB::transaction(function () use ($stay, $newDeparture) {
            $stay = HotelStay::whereKey($stay->id)->lockForUpdate()->firstOrFail();
            if ($stay->statut !== 'en_cours') throw ValidationException::withMessages(['stay' => 'Seul un séjour en cours peut être prolongé.']);
            $room = Room::whereKey($stay->room_id)->lockForUpdate()->firstOrFail();
            $oldDeparture = $stay->depart_prevu_at;
            if ($newDeparture->lessThanOrEqualTo($oldDeparture)) throw ValidationException::withMessages(['depart_prevu_at' => 'Choisissez une date postérieure au départ prévu actuel.']);
            $reservationConflict = ReservationRoom::where('room_id', $room->id)
                ->whereHas('reservation', fn ($q) => $q->where('statut', 'confirmee')
                    ->when($stay->reservation_id, fn ($q) => $q->where('id', '!=', $stay->reservation_id))
                    ->where('arrive_at', '<', $newDeparture)->where('depart_at', '>', $oldDeparture))->exists();
            $stayConflict = HotelStay::where('room_id', $room->id)->where('id', '!=', $stay->id)->where('statut', 'en_cours')
                ->where('arrive_at', '<', $newDeparture)->where('depart_prevu_at', '>', $oldDeparture)->exists();
            if ($reservationConflict || $stayConflict) throw ValidationException::withMessages(['depart_prevu_at' => 'La prolongation chevauche une autre réservation ou un autre séjour.']);
            $oldNights = $stay->nuits;
            $newNights = max($oldNights + 1, (int) ceil($stay->arrive_at->diffInMinutes($newDeparture) / 1440));
            $oldTotal = (float) $stay->hebergement_total;
            $newTotal = round((float) $stay->prix_nuit * $newNights, 2);
            $stay->update(['depart_prevu_at' => $newDeparture, 'nuits' => $newNights, 'hebergement_total' => $newTotal]);
            HotelStayExtension::create([
                'hotel_stay_id' => $stay->id, 'user_id' => auth()->id(), 'ancien_depart_at' => $oldDeparture,
                'nouveau_depart_at' => $newDeparture, 'anciennes_nuits' => $oldNights, 'nouvelles_nuits' => $newNights,
                'montant_supplementaire' => round($newTotal - $oldTotal, 2),
            ]);
            if ($stay->reservation_id) {
                $reservation = Reservation::whereKey($stay->reservation_id)->lockForUpdate()->firstOrFail();
                $reservation->update(['depart_at' => $newDeparture, 'nuits' => $newNights, 'total' => $newTotal]);
                $reservation->rooms()->update(['montant' => $newTotal]);
            }
        });
        return response()->json(['success' => true, 'message' => 'Séjour prolongé. Le tarif initial par nuit a été conservé.']);
    }

    public function account(HotelStay $stay)
    {
        $stay->load(['room', 'customer', 'restaurantOrders.commande.items.produit', 'invoices.items', 'payments.user', 'extensions.user']);
        $orders = $stay->restaurantOrders->map(fn ($link) => $link->commande)->filter(fn ($order) => $order && $order->statut !== 'annulee');
        $pending = $orders->whereNotIn('statut', ['servie', 'payee'])->values();
        $served = $orders->whereIn('statut', ['servie', 'payee'])->values();
        $restaurantTotal = (float) $served->sum(fn ($order) => (float) $order->total);
        $total = (float) $stay->hebergement_total + $restaurantTotal;
        $paid = (float) $stay->payments->sum(fn ($payment) => $payment->operation === 'remboursement' ? -$payment->montant : $payment->montant);
        return response()->json([
            'stay' => ['reference' => $stay->reference, 'client' => $stay->customer->nom, 'room' => $stay->room->numero, 'nights' => $stay->nuits, 'rate' => $stay->prix_nuit, 'accommodation' => $stay->hebergement_total, 'status' => $stay->statut],
            'orders' => $served->map(fn ($order) => ['id' => $order->id, 'reference' => $order->numero, 'total' => $order->total, 'status' => $order->statut, 'items' => $order->items->map(fn ($item) => ['name' => $item->produit->nom, 'quantity' => $item->quantite, 'amount' => $item->sous_total])]),
            'pending_orders' => $pending->pluck('numero')->values(),
            'pending_order_details' => $pending->map(fn ($order) => [
                'id' => $order->id,
                'reference' => $order->numero,
                'statut' => $order->statut,
            ])->values(),
            'restaurant_total' => round($restaurantTotal, 2), 'total' => round($total, 2), 'paid' => round($paid, 2), 'balance' => round($total - $paid, 2),
            'payments' => $stay->payments->map(fn ($payment) => ['reference' => $payment->reference, 'mode' => $payment->mode, 'amount' => $payment->montant, 'operation' => $payment->operation, 'date' => $payment->date_operation->format('d/m/Y H:i'), 'user' => $payment->user->name]),
            'invoices' => $stay->invoices->map(fn ($invoice) => ['id' => $invoice->id, 'reference' => $invoice->reference, 'type' => $invoice->type, 'total' => $invoice->total, 'issued_at' => $invoice->issued_at->format('d/m/Y H:i')]),
            'extensions' => $stay->extensions->map(fn ($extension) => ['from' => $extension->ancien_depart_at->format('d/m/Y H:i'), 'to' => $extension->nouveau_depart_at->format('d/m/Y H:i'), 'nights' => $extension->nouvelles_nuits - $extension->anciennes_nuits, 'amount' => $extension->montant_supplementaire, 'user' => $extension->user->name]),
        ]);
    }

    public function showInvoice(HotelInvoice $invoice)
    {
        $invoice->load(['stay.customer', 'stay.room', 'items', 'allocations.payment.user']);
        $paid = (float) $invoice->allocations->sum('montant');
        $restaurant = [
            'nom' => \App\Models\Parametre::get('restaurant_nom', 'OASIS LOUNGE BAR'),
            'adresse' => \App\Models\Parametre::get('restaurant_adresse', ''),
            'tel' => \App\Models\Parametre::get('restaurant_tel', ''),
        ];
        return view('hotel-invoice-print', compact('invoice', 'paid', 'restaurant'));
    }

    public function showStayTicket(HotelStay $stay)
    {
        $stay->load(['customer', 'room', 'reservation']);
        $paid = (float) ($stay->reservation?->avance ?? 0)
            + (float) $stay->payments()->where('operation', 'paiement')->sum('montant')
            - (float) $stay->payments()->where('operation', 'remboursement')->sum('montant');
        $paid = max(0, $paid);
        $balance = max(0, (float) $stay->hebergement_total - $paid);

        $logo = \App\Models\Parametre::get('logo');
        $restaurant = [
            'nom' => \App\Models\Parametre::get('restaurant_nom', 'OASIS LOUNGE BAR'),
            'adresse' => \App\Models\Parametre::get('restaurant_adresse', ''),
            'tel' => \App\Models\Parametre::get('restaurant_tel', ''),
            'email' => \App\Models\Parametre::get('restaurant_email', ''),
            'logo' => \App\Models\Parametre::get('ticket_logo', '1') === '1'
                && $logo
                && Storage::disk('public')->exists($logo) ? asset('storage/'.$logo) : null,
            'entete' => \App\Models\Parametre::get('ticket_entete', 'Bienvenue !'),
            'message' => \App\Models\Parametre::get('ticket_message', ''),
            'note' => \App\Models\Parametre::get('ticket_note', ''),
        ];

        return view('hotel-stay-ticket', compact('stay', 'paid', 'balance', 'restaurant'));
    }

    public function collectPayment(Request $request, HotelStay $stay)
    {
        if ($request->filled('request_key') && ($existing = HotelPayment::where('request_key', $request->input('request_key'))->first())) {
            return response()->json(['success' => true, 'duplicate' => true, 'message' => 'Ce paiement a déjà été enregistré.', 'payment_id' => $existing->id]);
        }
        $data = $request->validate([
            'mode' => ['required', 'in:especes,mtn_money,moov_money,carte'],
            'montant' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
            'reference' => ['nullable', 'string', 'max:100', 'unique:hotel_payments,reference'], 'request_key' => ['required', 'uuid'],
        ]);
        $result = DB::transaction(function () use ($stay, $data) {
            $existing = HotelPayment::where('request_key', $data['request_key'])->first();
            if ($existing) return ['payment' => $existing, 'duplicate' => true];
            $locked = HotelStay::whereKey($stay->id)->lockForUpdate()->firstOrFail();
            if ($locked->invoices()->exists()) {
                $invoices = $locked->invoices()->withSum('allocations', 'montant')->get();
                $balance = (float) $invoices->sum(fn ($invoice) => (float) $invoice->total - (float) ($invoice->allocations_sum_montant ?? 0));
            } else {
                $orders = HotelStayOrder::with('commande')->where('hotel_stay_id', $locked->id)->get()->pluck('commande')->filter(fn ($order) => $order && in_array($order->statut, ['servie', 'payee'], true));
                $balance = (float) $locked->hebergement_total + (float) $orders->sum('total') - (float) $locked->payments()->where('operation', 'paiement')->sum('montant') + (float) $locked->payments()->where('operation', 'remboursement')->sum('montant');
            }
            if ((float) $data['montant'] > $balance + 0.001) throw ValidationException::withMessages(['montant' => 'Le montant dépasse le solde restant ('.number_format(max(0, $balance), 2, ',', ' ').').']);
            $payment = HotelPayment::create([
                'hotel_stay_id' => $locked->id, 'user_id' => auth()->id(), 'operation' => 'paiement', 'mode' => $data['mode'],
                'montant' => round((float) $data['montant'], 2), 'reference' => ($data['reference'] ?? '') ?: null,
                'request_key' => $data['request_key'], 'date_operation' => now(),
            ]);
            $this->allocatePayment($payment, $locked);
            return ['payment' => $payment, 'duplicate' => false];
        });
        return response()->json(['success' => true, 'duplicate' => $result['duplicate'], 'message' => $result['duplicate'] ? 'Ce paiement a déjà été enregistré.' : 'Paiement de séjour enregistré.', 'payment_id' => $result['payment']->id]);
    }

    private function allocatePayment(HotelPayment $payment, HotelStay $stay): void
    {
        if ($payment->operation !== 'paiement') return;
        $remaining = (float) $payment->montant;
        foreach ($stay->invoices()->withSum('allocations', 'montant')->orderBy('id')->get() as $invoice) {
            $due = max(0, (float) $invoice->total - (float) ($invoice->allocations_sum_montant ?? 0));
            $amount = min($remaining, $due);
            if ($amount > 0) {
                HotelPaymentAllocation::create(['hotel_payment_id' => $payment->id, 'hotel_invoice_id' => $invoice->id, 'montant' => round($amount, 2)]);
                $remaining -= $amount;
            }
            if ($remaining <= 0) break;
        }
    }

    public function checkIn(Request $request, Reservation $reservation)
    {
        $data = $request->validate(['occupants' => ['nullable', 'array'], 'occupants.*' => ['nullable', 'string', 'max:255']]);
        $stay = DB::transaction(function () use ($reservation, $data) {
            $reservation = Reservation::whereKey($reservation->id)->lockForUpdate()->firstOrFail();
            if ($reservation->statut !== 'confirmee' || $reservation->stays()->exists()) {
                throw ValidationException::withMessages(['reservation' => 'Cette réservation ne peut pas être enregistrée en arrivée.']);
            }
            $reservationRoom = $reservation->rooms()->firstOrFail();
            $room = Room::whereKey($reservationRoom->room_id)->lockForUpdate()->firstOrFail();
            if (! $room->actif || ! in_array($room->etat_operationnel, ['propre'], true)) {
                throw ValidationException::withMessages(['room' => 'La chambre doit être active et propre avant le check-in.']);
            }
            if (HotelStay::where('room_id', $room->id)->where('statut', 'en_cours')->exists()) {
                throw ValidationException::withMessages(['room' => 'Cette chambre a déjà un séjour actif.']);
            }
            $stay = HotelStay::create([
                'reference' => 'SEJ-'.now()->format('ymd').'-'.strtoupper(bin2hex(random_bytes(3))),
                'reservation_id' => $reservation->id, 'hotel_customer_id' => $reservation->hotel_customer_id,
                'room_id' => $room->id, 'checked_in_by' => auth()->id(), 'arrive_at' => now(),
                'depart_prevu_at' => $reservation->depart_at, 'adultes' => $reservation->adultes,
                'enfants' => $reservation->enfants, 'nuits' => $reservation->nuits,
                'prix_nuit' => $reservationRoom->prix_nuit, 'hebergement_total' => $reservationRoom->montant,
            ]);
            HotelStayOccupant::create(['hotel_stay_id' => $stay->id, 'nom' => $reservation->customer->nom]);
            foreach (array_filter($data['occupants'] ?? []) as $name) {
                HotelStayOccupant::create(['hotel_stay_id' => $stay->id, 'nom' => $name]);
            }
            $room->update(['disponibilite' => 'occupee']);
            return $stay;
        });
        return response()->json([
            'success' => true,
            'message' => 'Arrivée validée. Séjour '.$stay->reference.' créé.',
            'ticket_url' => route('hotel.stays.ticket', $stay),
        ]);
    }

    public function walkIn(Request $request)
    {
        $data = $request->validate([
            'room_id' => ['required', 'exists:rooms,id'], 'nom' => ['required', 'string', 'max:255'],
            'telephone' => ['nullable', 'string', 'max:40'], 'email' => ['nullable', 'email', 'max:255'],
            'piece_identite' => ['nullable', 'string', 'max:100'], 'adresse' => ['nullable', 'string', 'max:2000'],
            'arrive_at' => ['required', 'date'], 'depart_at' => ['required', 'date', 'after:arrive_at'],
            'adultes' => ['required', 'integer', 'min:1', 'max:100'], 'enfants' => ['required', 'integer', 'min:0', 'max:100'],
        ]);
        $arrival = Carbon::parse($data['arrive_at']); $departure = Carbon::parse($data['depart_at']);
        $nights = max(1, (int) ceil($arrival->diffInMinutes($departure) / 1440));
        $stay = DB::transaction(function () use ($data, $arrival, $departure, $nights) {
            $room = Room::whereKey($data['room_id'])->lockForUpdate()->firstOrFail();
            if (! $room->actif || $room->etat_operationnel !== 'propre' || $room->disponibilite === 'occupee') {
                throw ValidationException::withMessages(['room_id' => 'La chambre doit être active, propre et libre.']);
            }
            if ($data['adultes'] + $data['enfants'] > $room->capacite) {
                throw ValidationException::withMessages(['adultes' => 'Le nombre de personnes dépasse la capacité de la chambre.']);
            }
            $overlap = ReservationRoom::where('room_id', $room->id)->whereHas('reservation', fn ($q) => $q->where('statut', 'confirmee')->where('arrive_at', '<', $departure)->where('depart_at', '>', $arrival))->exists();
            if ($overlap || HotelStay::where('room_id', $room->id)->where('statut', 'en_cours')->exists()) {
                throw ValidationException::withMessages(['room_id' => 'La chambre est réservée ou déjà occupée sur cette période.']);
            }
            $customer = HotelCustomer::create(array_intersect_key($data, array_flip(['nom', 'telephone', 'email', 'piece_identite', 'adresse'])));
            $total = round((float) $room->prix_nuit * $nights, 2);
            $reservation = Reservation::create([
                'reference' => 'RES-'.now()->format('ymd').'-'.strtoupper(bin2hex(random_bytes(3))),
                'hotel_customer_id' => $customer->id, 'created_by' => auth()->id(), 'arrive_at' => $arrival,
                'depart_at' => $departure, 'adultes' => $data['adultes'], 'enfants' => $data['enfants'],
                'nuits' => $nights, 'total' => $total,
            ]);
            $reservationRoom = ReservationRoom::create(['reservation_id' => $reservation->id, 'room_id' => $room->id, 'prix_nuit' => $room->prix_nuit, 'montant' => $total]);
            $stay = HotelStay::create([
                'reference' => 'SEJ-'.now()->format('ymd').'-'.strtoupper(bin2hex(random_bytes(3))), 'reservation_id' => $reservation->id,
                'hotel_customer_id' => $customer->id, 'room_id' => $room->id, 'checked_in_by' => auth()->id(),
                'arrive_at' => now(), 'depart_prevu_at' => $departure, 'adultes' => $data['adultes'], 'enfants' => $data['enfants'],
                'nuits' => $nights, 'prix_nuit' => $reservationRoom->prix_nuit, 'hebergement_total' => $total,
            ]);
            HotelStayOccupant::create(['hotel_stay_id' => $stay->id, 'nom' => $customer->nom]);
            $room->update(['disponibilite' => 'occupee']);
            return $stay;
        });
        return response()->json([
            'success' => true,
            'message' => 'Client de passage enregistré, séjour '.$stay->reference.' ouvert.',
            'ticket_url' => route('hotel.stays.ticket', $stay),
        ]);
    }

    public function checkOut(Request $request, HotelStay $stay)
    {
        $data = $request->validate(['billing_mode' => ['required', 'in:globale,separee']]);
        DB::transaction(function () use ($stay, $data) {
            $stay = HotelStay::whereKey($stay->id)->lockForUpdate()->firstOrFail();
            if ($stay->statut !== 'en_cours') throw ValidationException::withMessages(['stay' => 'Ce séjour est déjà terminé.']);
            $orders = HotelStayOrder::with('commande')->where('hotel_stay_id', $stay->id)->get()->pluck('commande')->filter(fn ($order) => $order && $order->statut !== 'annulee');
            $orders->each(fn ($order) => $order->load('items.produit'));
            $pending = $orders->first(fn ($order) => ! in_array($order->statut, ['servie', 'payee'], true));
            if ($pending) {
                $label = ['en_attente' => 'en attente de préparation', 'en_cuisson' => 'en préparation', 'prete' => 'prête mais pas marquée servie'][$pending->statut] ?? $pending->statut;
                throw ValidationException::withMessages(['orders' => 'La commande '.$pending->numero.' est '.$label.'. Le serveur doit la marquer « Servie » dans Commandes avant de finaliser la facture de chambre.']);
            }
            $this->issueInvoices($stay, $data['billing_mode'], $orders->whereIn('statut', ['servie', 'payee']));
            foreach ($stay->payments()->where('operation', 'paiement')->get() as $payment) {
                if (! $payment->allocations()->exists()) $this->allocatePayment($payment, $stay);
            }
            $room = Room::whereKey($stay->room_id)->lockForUpdate()->firstOrFail();
            $stay->update(['statut' => 'termine', 'depart_at' => now(), 'checked_out_by' => auth()->id()]);
            if ($stay->reservation_id) {
                Reservation::whereKey($stay->reservation_id)->update(['statut' => 'terminee']);
            }
            $room->update(['disponibilite' => 'reservee', 'etat_operationnel' => 'a_nettoyer']);
        });
        return response()->json(['success' => true, 'message' => 'Départ validé. Chambre envoyée au nettoyage.']);
    }

    private function issueInvoices(HotelStay $stay, string $mode, $orders): void
    {
        if ($stay->billing_mode && $stay->billing_mode !== $mode) {
            throw ValidationException::withMessages(['billing_mode' => 'Le mode de facturation a déjà été fixé pour ce séjour.']);
        }
        $stay->update(['billing_mode' => $mode]);
        $groups = $mode === 'globale'
            ? [['type' => 'globale', 'hebergement' => true, 'restaurant' => true]]
            : [['type' => 'hebergement', 'hebergement' => true, 'restaurant' => false], ['type' => 'restaurant', 'hebergement' => false, 'restaurant' => true]];

        foreach ($groups as $group) {
            $restaurantAmount = $group['restaurant'] ? (float) $orders->sum('total') : 0;
            $total = ($group['hebergement'] ? (float) $stay->hebergement_total : 0) + $restaurantAmount;
            if ($total <= 0 || $stay->invoices()->where('type', $group['type'])->exists()) continue;
            $invoice = HotelInvoice::create([
                'reference' => 'FAC-'.now()->format('ymd').'-'.strtoupper(bin2hex(random_bytes(4))),
                'hotel_stay_id' => $stay->id, 'issued_by' => auth()->id(), 'type' => $group['type'],
                'total' => round($total, 2), 'issued_at' => now(),
            ]);
            if ($group['hebergement']) {
                HotelInvoiceItem::create([
                    'hotel_invoice_id' => $invoice->id, 'categorie' => 'hebergement',
                    'description' => 'Hébergement — '.$stay->nuits.' nuit(s), chambre '.$stay->room->numero,
                    'quantite' => $stay->nuits, 'prix_unitaire' => $stay->prix_nuit,
                    'montant' => $stay->hebergement_total, 'source_type' => 'hotel_stay', 'source_id' => $stay->id,
                ]);
            }
            if ($group['restaurant']) {
                foreach ($orders as $order) {
                    $lineTotal = 0.0;
                    foreach ($order->items as $orderItem) {
                        $lineTotal += (float) $orderItem->sous_total;
                        HotelInvoiceItem::create([
                            'hotel_invoice_id' => $invoice->id, 'categorie' => 'restaurant',
                            'description' => $order->numero.' — '.$orderItem->produit->nom,
                            'quantite' => $orderItem->quantite, 'prix_unitaire' => $orderItem->prix_unitaire,
                            'montant' => $orderItem->sous_total, 'source_type' => 'commande_item', 'source_id' => $orderItem->id,
                        ]);
                    }
                    $difference = round((float) $order->total - $lineTotal, 2);
                    if (abs($difference) >= 0.01) {
                        HotelInvoiceItem::create([
                            'hotel_invoice_id' => $invoice->id, 'categorie' => 'restaurant',
                            'description' => 'Remise / ajustement — '.$order->numero,
                            'quantite' => 1, 'prix_unitaire' => $difference, 'montant' => $difference,
                            'source_type' => 'commande', 'source_id' => $order->id,
                        ]);
                    }
                }
            }
        }
        $stay->refresh();
    }

    public function clean(Room $room)
    {
        if ($room->etat_operationnel !== 'a_nettoyer') return response()->json(['message' => 'Cette chambre n’attend pas de validation de nettoyage.'], 422);
        if (HotelStay::where('room_id', $room->id)->where('statut', 'en_cours')->exists()) return response()->json(['message' => 'Un séjour est encore actif dans cette chambre.'], 422);
        $reservedToday = ReservationRoom::where('room_id', $room->id)->whereHas('reservation', fn ($q) => $q->where('statut', 'confirmee')->whereDate('arrive_at', today()))->exists();
        $room->update(['etat_operationnel' => 'propre', 'disponibilite' => $reservedToday ? 'reservee' : 'disponible']);
        return response()->json(['success' => true, 'message' => 'Nettoyage validé. Chambre propre.']);
    }
}
