@extends('layouts.app')
@section('title', 'Packs')
@section('page_title', 'Gestion des packs')
@section('breadcrumb', 'Gestion du catalogue')

@section('content')
<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
    <div>
        <h4 class="mb-1 fw-bold">Packs</h4>
        <p class="text-muted mb-0">Associez plusieurs produits et définissez un prix unique.</p>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

<div class="row g-4">
    <div class="col-xl-5">
        <div class="card">
            <div class="card-header py-3">
                <strong>{{ $editingPack ? 'Modifier le pack' : 'Créer un pack' }}</strong>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ $editingPack ? route('packs.update', $editingPack) : route('packs.store') }}">
                    @csrf
                    @if($editingPack) @method('PUT') @endif

                    <div class="mb-3">
                        <label class="form-label">Nom du pack</label>
                        <input class="form-control" name="nom" required maxlength="150"
                            value="{{ old('nom', $editingPack?->nom) }}" placeholder="Ex. Pack découverte">
                        @error('nom') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Description <span class="text-muted">(facultatif)</span></label>
                        <textarea class="form-control" name="description" rows="2" maxlength="2000"
                            placeholder="Courte description du pack">{{ old('description', $editingPack?->description) }}</textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Prix du pack (F)</label>
                        <input class="form-control" type="number" name="prix" min="0" step="1" required
                            value="{{ old('prix', $editingPack?->prix) }}">
                        @error('prix') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label d-block">Produits inclus <small class="text-muted">(au moins 2)</small></label>
                        <div class="input-group input-group-sm mb-2">
                            <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                            <input type="search" class="form-control" id="pack-product-search"
                                placeholder="Rechercher un produit..." autocomplete="off">
                        </div>
                        <div class="border rounded-3 p-2" style="max-height:360px;overflow:auto">
                            @forelse($produits as $produit)
                                @php
                                    $selected = collect(old('produits', $editingPack?->produits->pluck('id')->all() ?? []))->contains($produit->id);
                                    $quantity = old("quantites.{$produit->id}", $editingPack?->produits->firstWhere('id', $produit->id)?->pivot->quantite ?? 1);
                                @endphp
                                <div class="pack-product-row d-flex align-items-center gap-2 py-2 border-bottom">
                                    <input class="form-check-input m-0" type="checkbox" name="produits[]"
                                        value="{{ $produit->id }}" id="pack-product-{{ $produit->id }}"
                                        @checked($selected)>
                                    <label class="form-check-label flex-grow-1" for="pack-product-{{ $produit->id }}">
                                        {{ $produit->nom }}
                                        @if(!$produit->disponible || !$produit->categorie?->actif)
                                            <small class="text-danger">(indisponible)</small>
                                        @endif
                                    </label>
                                    <input class="form-control form-control-sm" style="width:92px" type="number"
                                        name="quantites[{{ $produit->id }}]" min="0.5" max="99" step="0.5"
                                        value="{{ $quantity }}" aria-label="Quantité de {{ $produit->nom }}">
                                </div>
                            @empty
                                <div class="text-muted small p-2">Aucun produit au catalogue.</div>
                            @endforelse
                            @if($produits->isNotEmpty())
                                <div id="pack-product-no-results" class="text-muted small p-2" hidden>Aucun produit trouvé.</div>
                            @endif
                        </div>
                        @error('produits') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        @error('quantites.*') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>

                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" name="disponible" value="1"
                            id="pack-disponible" @checked(old('disponible', $editingPack?->disponible ?? true))>
                        <label class="form-check-label" for="pack-disponible">Pack disponible à la commande</label>
                    </div>

                    <div class="d-flex gap-2">
                        <button class="btn btn-dark">{{ $editingPack ? 'Enregistrer' : 'Créer le pack' }}</button>
                        @if($editingPack)
                            <a class="btn btn-outline-secondary" href="{{ route('packs.index') }}">Annuler</a>
                        @endif
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-xl-7">
        <div class="card">
            <div class="card-header py-3"><strong>Mes packs ({{ $packs->count() }})</strong></div>
            <div class="list-group list-group-flush">
                @forelse($packs as $pack)
                    <div class="list-group-item p-3">
                        <div class="d-flex align-items-start justify-content-between gap-3">
                            <div class="min-w-0">
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <strong>{{ $pack->nom }}</strong>
                                    <span class="badge {{ $pack->disponible ? 'text-bg-success' : 'text-bg-secondary' }}">
                                        {{ $pack->disponible ? 'Disponible' : 'Masqué' }}
                                    </span>
                                </div>
                                @if($pack->description)<div class="small text-muted mt-1">{{ $pack->description }}</div>@endif
                                <div class="small mt-2">
                                    @foreach($pack->produits as $produit)
                                        <span class="badge text-bg-light border text-dark me-1 mb-1">
                                            {{ $produit->nom }} × {{ rtrim(rtrim(number_format((float) $produit->pivot->quantite, 2, '.', ''), '0'), '.') }}
                                        </span>
                                    @endforeach
                                </div>
                            </div>
                            <div class="text-end flex-shrink-0">
                                <div class="fw-bold">{{ number_format(\App\Montant::entierSuperieur($pack->prix), 0, ',', ' ') }} F</div>
                                <div class="d-flex gap-1 mt-2">
                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('packs.edit', $pack) }}" aria-label="Modifier {{ $pack->nom }}">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form method="POST" action="{{ route('packs.destroy', $pack) }}"
                                        onsubmit="return confirm('Supprimer le pack {{ addslashes($pack->nom) }} ?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" aria-label="Supprimer {{ $pack->nom }}">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="text-center text-muted p-5">Aucun pack créé pour le moment.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const packProductSearch = document.getElementById('pack-product-search');
    packProductSearch?.addEventListener('input', () => {
        const normalize = value => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase().trim();
        const query = normalize(packProductSearch.value);
        const rows = [...document.querySelectorAll('.pack-product-row')];
        let visible = 0;

        rows.forEach(row => {
            const matches = normalize(row.querySelector('label').textContent).includes(query);
            row.style.display = matches ? '' : 'none';
            if (matches) visible++;
        });

        const noResults = document.getElementById('pack-product-no-results');
        if (noResults) noResults.hidden = visible > 0;
    });
</script>
@endpush
