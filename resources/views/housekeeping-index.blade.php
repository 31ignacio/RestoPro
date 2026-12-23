@extends('layouts.app')
@section('title', 'Ménage des chambres')
@section('content')
    <div class="container-fluid py-3">
        <div class="mb-4">
            <div class="small text-uppercase text-secondary fw-semibold">Hébergement</div>
            <h1 class="h3 mb-0">Ménage et disponibilité</h1>
            <div class="text-secondary">Validez le nettoyage après chaque départ.</div>
        </div>
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card">
                    <div class="card-header py-3">
                        <h2 class="h6 mb-0">Chambres à nettoyer ({{ $cleaningRooms->count() }})</h2>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            @forelse($cleaningRooms as $room)
                                <div class="col-sm-6">
                                    <div class="border rounded-3 p-3 d-flex justify-content-between align-items-center">
                                        <div><strong>Chambre {{ $room->numero }}</strong>
                                            <div class="small text-secondary">{{ $room->type->nom }} · Étage
                                                {{ $room->etage }}</div>
                                        </div><button class="btn btn-sm btn-success"
                                            onclick="validateCleaning({{ $room->id }})"><i
                                                class="bi bi-check2-circle me-1"></i>Propre</button>
                                    </div>
                            </div>@empty<div class="col-12 text-center text-secondary py-5"><i
                                        class="bi bi-check-circle fs-3 d-block mb-2"></i>Aucune chambre à nettoyer.</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card">
                    <div class="card-header py-3">
                        <h2 class="h6 mb-0">Maintenance / hors service</h2>
                    </div>
                    <div class="list-group list-group-flush">
                        @forelse($maintenanceRooms as $room)
                            <div class="list-group-item d-flex justify-content-between"><span>Chambre {{ $room->numero }}
                                    <small class="text-secondary">{{ $room->type->nom }}</small></span><span
                                    class="badge text-bg-warning">{{ str_replace('_', ' ', $room->etat_operationnel) }}</span>
                        </div>@empty<div class="p-4 text-center text-secondary">Aucune chambre signalée.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
@push('scripts')
    <script>
        async function validateCleaning(id) {
            try {
                const response = await fetch(`{{ url('hebergement/chambres') }}/${id}/nettoyage-valide`, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json'
                        }
                    }),
                    data = await response.json();
                if (!response.ok) throw new Error(data.message || 'Erreur.');
                toastr.success(data.message);
                location.reload()
            } catch (e) {
                toastr.error(e.message)
            }
        }
    </script>
@endpush
