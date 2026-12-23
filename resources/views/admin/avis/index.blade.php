@extends('layouts.app')

@section('title', 'Avis clients')

@section('content')
<div class="container-fluid py-4">
    <h1 class="h3 mb-4">Avis clients</h1>
    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Date</th><th>Client</th><th>Téléphone</th><th>Table</th><th>Note</th><th>Commentaire</th></tr></thead>
            <tbody>
            @forelse($avis as $item)
                <tr><td>{{ \Carbon\Carbon::parse($item->created_at)->format('d/m/Y H:i') }}</td><td>{{ $item->nom ?: 'Client anonyme' }}</td><td>{{ $item->telephone ?: '—' }}</td><td>{{ $item->table_numero ? 'Table '.$item->table_numero : '—' }}</td><td class="text-warning">{{ str_repeat('★', $item->etoiles) }}{{ str_repeat('☆', 5 - $item->etoiles) }}</td><td>{{ $item->commentaire ?: '—' }}</td></tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Aucun avis pour le moment.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div><div class="p-3">{{ $avis->links() }}</div></div>
</div>
@endsection
