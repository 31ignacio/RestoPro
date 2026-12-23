<?php

namespace App\Http\Controllers;

use App\Models\TableRestaurant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AvisController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'table_uuid' => 'nullable|string|exists:tables_restaurant,uuid',
            'etoiles' => 'required|integer|between:1,5',
            'nom' => 'nullable|string|max:120',
            'telephone' => 'nullable|string|max:30',
            'commentaire' => 'nullable|string|max:2000',
        ]);

        DB::table('avis')->insert([
            'table_id' => isset($data['table_uuid']) ? TableRestaurant::where('uuid', $data['table_uuid'])->value('id') : null,
            'nom' => $data['nom'] ?? null,
            'telephone' => $data['telephone'] ?? null,
            'etoiles' => $data['etoiles'],
            'commentaire' => $data['commentaire'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['success' => true, 'message' => 'Merci pour votre avis !']);
    }

    public function index()
    {
        $avis = DB::table('avis')->leftJoin('tables_restaurant', 'avis.table_id', '=', 'tables_restaurant.id')
            ->select('avis.*', 'tables_restaurant.numero as table_numero')
            ->latest('avis.created_at')->paginate(25);

        return view('admin.avis.index', compact('avis'));
    }
}
