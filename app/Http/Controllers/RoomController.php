<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\RoomType;
use App\Models\Reservation;
use App\Models\HotelStay;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RoomController extends Controller
{
    public function index(Request $request)
    {
        $rooms = Room::with('type')
            ->when($request->filled('q'), fn ($query) => $query->where('numero', 'like', '%'.$request->string('q').'%'))
            ->when($request->filled('type'), fn ($query) => $query->where('room_type_id', $request->integer('type')))
            ->when($request->filled('etat'), fn ($query) => $query->where('etat_operationnel', $request->string('etat')))
            ->orderBy('numero')->paginate(15)->withQueryString();

        return view('rooms-index', [
            'rooms' => $rooms,
            'types' => RoomType::orderBy('nom')->get(),
            'bookableRooms' => Room::with('type')->where('actif', true)->where('etat_operationnel', 'propre')->orderBy('numero')->get(),
            'reservations' => Reservation::with(['customer', 'rooms.room'])->where('statut', 'confirmee')->orderBy('arrive_at')->paginate(10, ['*'], 'reservations_page'),
            'stays' => HotelStay::with(['customer', 'room'])->where('statut', 'en_cours')->orderBy('arrive_at')->get(),
            'filters' => $request->only('q', 'type', 'etat'),
        ]);
    }

    public function storeType(Request $request)
    {
        $data = $request->validate([
            'nom' => ['required', 'string', 'max:100', 'unique:room_types,nom'],
            'description' => ['nullable', 'string', 'max:2000'],
            'capacite' => ['required', 'integer', 'min:1', 'max:100'],
            'prix_nuit' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
        ]);
        RoomType::create($data);
        return response()->json(['success' => true, 'message' => 'Catégorie créée.']);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'room_type_id' => ['required', \Illuminate\Validation\Rule::exists('room_types', 'id')->where('actif', true)],
            'numero' => ['required', 'string', 'max:30', 'unique:rooms,numero'],
            'etage' => ['required', 'integer', 'min:0', 'max:500'],
            'capacite' => ['required', 'integer', 'min:1', 'max:100'],
            'prix_nuit' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'equipements' => ['nullable', 'string', 'max:2000'],
        ]);
        $data['equipements'] = collect(preg_split('/[,\n]+/', $data['equipements'] ?? ''))
            ->map(fn ($item) => trim($item))->filter()->unique()->values()->all();
        Room::create($data);
        return response()->json(['success' => true, 'message' => 'Chambre créée.']);
    }

    public function update(Request $request, Room $room)
    {
        $data = $request->validate([
            'room_type_id' => ['required', \Illuminate\Validation\Rule::exists('room_types', 'id')->where('actif', true)],
            'numero' => ['required', 'string', 'max:30', Rule::unique('rooms', 'numero')->ignore($room->id)],
            'etage' => ['required', 'integer', 'min:0', 'max:500'],
            'capacite' => ['required', 'integer', 'min:1', 'max:100'],
            'prix_nuit' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'equipements' => ['nullable', 'string', 'max:2000'],
        ]);
        $data['equipements'] = collect(preg_split('/[,\n]+/', $data['equipements'] ?? ''))
            ->map(fn ($item) => trim($item))->filter()->unique()->values()->all();
        $room->update($data);
        return response()->json(['success' => true, 'message' => 'Chambre mise à jour.']);
    }

    public function updateType(Request $request, RoomType $roomType)
    {
        $data = $request->validate([
            'nom' => ['required', 'string', 'max:100', Rule::unique('room_types', 'nom')->ignore($roomType->id)],
            'description' => ['nullable', 'string', 'max:2000'],
            'capacite' => ['required', 'integer', 'min:1', 'max:100'],
            'prix_nuit' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
        ]);
        $roomType->update($data);
        return response()->json(['success' => true, 'message' => 'Catégorie mise à jour.']);
    }

    public function toggle(Room $room)
    {
        $room->update(['actif' => ! $room->actif]);
        return response()->json(['success' => true, 'message' => $room->actif ? 'Chambre activée.' : 'Chambre désactivée.']);
    }

    public function toggleType(RoomType $roomType)
    {
        $roomType->update(['actif' => ! $roomType->actif]);
        return response()->json(['success' => true, 'message' => $roomType->actif ? 'Catégorie activée.' : 'Catégorie désactivée.']);
    }
}
