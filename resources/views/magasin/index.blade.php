
@extends('layouts.app')
@section('title', 'Gestion magasin')
@section('page_title', 'Gestion magasin')
@section('breadcrumb', 'Suivi indépendant des stocks de vente')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">

<style>
.magasin, .mg-modal {
    --accent: #f59e0b;
    --accent-light: #fffbeb;
    --ink: #1f2937;
    --muted: #8490a0;
    --line: #edf0f2;
    --green: #16a34a;
    --green-light: #f0fdf4;
    --red: #dc5555;
    --red-light: #fef2f2;
    color: var(--ink);
}

/* EN-TETE */
.mg-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 18px;
    margin-bottom: 24px;
}

.mg-head-title {
    display: flex;
    align-items: center;
    gap: 13px;
}

.mg-head-icon {
    display: grid;
    place-items: center;
    width: 48px;
    height: 48px;
    border-radius: 13px;
    background: var(--accent-light);
    color: var(--accent);
    font-size: 21px;
}

.mg-head h2 {
    margin: 0 0 4px;
    font-size: 21px;
    font-weight: 700;
    letter-spacing: -.5px;
    color: var(--ink);
}

.mg-head p {
    margin: 0;
    font-size: 12px;
    color: var(--muted);
}

.mg-actions, .mg-filter-buttons {
    display: flex;
    gap: 9px;
}

/* BOUTONS */
.mg-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    min-height: 39px;
    padding: 0 15px;
    border: 1px solid transparent;
    border-radius: 9px;
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
    transition: .2s ease;
}

.mg-button-primary {
    background: var(--accent);
    color: #fff;
}

.mg-button-primary:hover {
    background: #d98b05;
    color: #fff;
    transform: translateY(-1px);
}

.mg-button-danger {
    background: #fff;
    border-color: #f0dede;
    color: var(--red);
}

.mg-button-danger:hover {
    background: var(--red-light);
    color: var(--red);
}

.mg-button-secondary {
    background: #fff;
    border-color: var(--line);
    color: #475467;
}

.mg-button-secondary:hover {
    background: #f9fafb;
    color: var(--ink);
}

.mg-button-pdf {
    min-height: 34px;
    padding: 0 10px;
    gap: 6px;
    font-size: 11px;
    white-space: nowrap;
}

/* STATISTIQUES */
.mg-stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 14px;
    margin-bottom: 25px;
}

.mg-stat {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 18px;
    border: 1px solid var(--line);
    border-radius: 13px;
    background: #fff;
    transition: .2s ease;
}

.mg-stat:hover {
    border-color: #e4e7ec;
    box-shadow: 0 5px 15px rgba(0,0,0,.035);
}

.mg-stat-icon {
    display: grid;
    place-items: center;
    width: 43px;
    height: 43px;
    flex-shrink: 0;
    border-radius: 11px;
    background: var(--accent-light);
    color: var(--accent);
    font-size: 19px;
}

.mg-stat.in .mg-stat-icon {
    background: var(--green-light);
    color: var(--green);
}

.mg-stat.out .mg-stat-icon {
    background: var(--red-light);
    color: var(--red);
}

.mg-stat small {
    display: block;
    margin-bottom: 5px;
    color: var(--muted);
    font-size: 11px;
}

.mg-stat strong {
    font-size: 22px;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
}

/* NAVIGATION */
.mg-view-switch {
    display: flex;
    gap: 5px;
    width: max-content;
    margin-bottom: 17px;
    padding: 4px;
    border: 1px solid var(--line);
    border-radius: 10px;
    background: #fff;
}

.mg-view-button {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 9px 17px;
    border: 0;
    border-radius: 7px;
    background: transparent;
    color: var(--muted);
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
}

.mg-view-button.active {
    background: var(--accent-light);
    color: #a16207;
}

/* PANELS */
.mg-panel {
    overflow: hidden;
    margin-bottom: 18px;
    border: 1px solid var(--line);
    border-radius: 13px;
    background: #fff;
}

.mg-panel-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    padding: 18px 20px;
    border-bottom: 1px solid var(--line);
}

.mg-panel-tools {
    display: flex;
    align-items: center;
    gap: 9px;
}

.mg-panel-title {
    margin: 0;
    font-size: 14px;
    font-weight: 700;
}

.mg-panel-subtitle {
    margin: 4px 0 0;
    color: var(--muted);
    font-size: 11px;
}

/* RECHERCHE */
.mg-search {
    position: relative;
    width: min(100%, 270px);
    margin: 0;
}

.mg-search > i {
    position: absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--muted);
}

.mg-search input {
    width: 100%;
    height: 38px;
    padding: 0 40px 0 34px;
    border: 1px solid var(--line);
    border-radius: 8px;
    outline: none;
    font-size: 12px;
}

.mg-search input:focus,
.mg-filters .form-control:focus,
.mg-filters .form-select:focus,
.mg-modal .form-control:focus,
.mg-modal .form-select:focus {
    border-color: var(--accent);
    box-shadow: 0 0 0 3px rgba(245,158,11,.12);
}

.mg-search button {
    position: absolute;
    right: 4px;
    top: 4px;
    width: 30px;
    height: 30px;
    border: 0;
    border-radius: 6px;
    background: var(--accent-light);
    color: #a16207;
}

/* TABLEAUX */
.mg-table {
    width: 100%;
    border-collapse: collapse;
}

.mg-table th {
    padding: 12px 20px;
    background: #fafafa;
    color: #778294;
    font-size: 10px;
    font-weight: 700;
    text-align: left;
    text-transform: uppercase;
    letter-spacing: .4px;
}

.mg-table td {
    padding: 14px 20px;
    border-top: 1px solid #f1f2f4;
    vertical-align: middle;
    font-size: 12px;
}

.mg-table tbody tr {
    transition: background .15s;
}

.mg-table tbody tr:hover {
    background: #fdfcf9;
}

.mg-item {
    display: flex;
    align-items: center;
    gap: 11px;
}

.mg-avatar {
    display: grid;
    place-items: center;
    width: 36px;
    height: 36px;
    flex-shrink: 0;
    border-radius: 9px;
    background: var(--accent-light);
    color: #a16207;
    font-size: 13px;
    font-weight: 700;
}

.mg-product {
    font-size: 12px;
    font-weight: 600;
}

.mg-category {
    margin-top: 3px;
    color: var(--muted);
    font-size: 10px;
}

.mg-quantity {
    font-size: 14px;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
}

.mg-stock-status,
.mg-movement-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 600;
}

.mg-stock-status {
    background: var(--green-light);
    color: var(--green);
}

.mg-stock-status.empty {
    background: #f3f4f6;
    color: #667085;
}

.mg-movement-badge.entry {
    background: var(--green-light);
    color: var(--green);
}

.mg-movement-badge.exit {
    background: var(--red-light);
    color: var(--red);
}

.mg-motif {
    max-width: 210px;
    color: var(--muted);
}

/* FILTRES */
.mg-filters {
    display: grid;
    grid-template-columns: repeat(4, minmax(120px, 1fr)) auto;
    align-items: end;
    gap: 11px;
    padding: 16px 20px;
    border-bottom: 1px solid var(--line);
}

.mg-filters label,
.mg-modal label {
    display: block;
    margin-bottom: 6px;
    color: #475467;
    font-size: 11px;
    font-weight: 600;
}

.mg-filters .form-control,
.mg-filters .form-select {
    height: 38px;
    border-color: var(--line);
    border-radius: 8px;
    font-size: 11px;
}

/* VIDE ET PAGINATION */
.mg-empty {
    padding: 45px 15px !important;
    color: var(--muted);
    text-align: center;
}

.mg-empty i {
    display: block;
    margin-bottom: 10px;
    font-size: 27px;
    color: #c4cbd4;
}

.mg-empty strong {
    display: block;
    margin-bottom: 4px;
    color: var(--ink);
    font-size: 13px;
}

.mg-pagination {
    padding: 12px 20px;
    border-top: 1px solid var(--line);
}

.mg-pagination nav {
    display: flex;
    justify-content: flex-end;
}

/* MODALE */
.mg-modal .modal-content {
    border: 1px solid var(--line);
    border-radius: 14px;
    box-shadow: 0 15px 45px rgba(0,0,0,.12);
}

.mg-modal .modal-header {
    gap: 12px;
    padding: 18px 20px;
    border-bottom: 1px solid var(--line);
}

.mg-modal-icon {
    display: grid;
    place-items: center;
    width: 40px;
    height: 40px;
    flex-shrink: 0;
    border-radius: 10px;
    background: var(--accent-light);
    color: var(--accent);
    font-size: 18px;
}

.mg-modal-kicker {
    color: var(--muted);
    font-size: 10px;
}

.mg-modal .modal-title {
    font-size: 15px;
    font-weight: 700;
}

.mg-modal .modal-body {
    padding: 20px;
}

.mg-modal .form-control,
.mg-modal .form-select {
    min-height: 40px;
    border-color: var(--line);
    border-radius: 8px;
    font-size: 12px;
}

.mg-modal .modal-footer {
    padding: 0 20px 18px;
    border: 0;
}

.mg-modal.is-sortie .mg-modal-icon {
    background: var(--red-light);
    color: var(--red);
}

.mg-modal.is-sortie .modal-footer .mg-button-primary {
    background: var(--red);
}

/* SELECT2 */
.magasin .select2-container,
.mg-modal .select2-container {
    width: 100% !important;
}

.magasin .select2-selection--single,
.mg-modal .select2-selection--single {
    height: 40px !important;
    border: 1px solid var(--line) !important;
    border-radius: 8px !important;
}

.magasin .select2-selection__rendered,
.mg-modal .select2-selection__rendered {
    padding: 0 12px !important;
    font-size: 12px;
    line-height: 38px !important;
}

.magasin .select2-selection__arrow,
.mg-modal .select2-selection__arrow {
    top: 6px !important;
    right: 5px !important;
}

.select2-dropdown {
    border-color: var(--line);
    border-radius: 8px;
    font-size: 12px;
}

.select2-container--default .select2-results__option--highlighted[aria-selected] {
    background: var(--accent);
}

/* RESPONSIVE */
@media(max-width: 900px) {
    .mg-filters {
        grid-template-columns: 1fr 1fr;
    }

    .mg-filter-buttons {
        grid-column: 1/-1;
    }
}

@media(max-width: 650px) {
    .mg-head {
        align-items: flex-start;
    }

    .mg-actions {
        width: 100%;
    }

    .mg-actions .mg-button {
        flex: 1;
        padding: 0 8px;
    }

    .mg-stats {
        grid-template-columns: 1fr;
        gap: 9px;
    }

    .mg-stat {
        padding: 13px;
    }

    .mg-stat strong {
        font-size: 19px;
    }

    .mg-panel-head {
        padding: 14px;
    }

    .mg-search {
        width: 100%;
    }

    .mg-panel-tools {
        width: 100%;
    }

    .mg-panel-tools .mg-search {
        flex: 1;
        min-width: 140px;
    }

    .mg-table {
        min-width: 640px;
    }

    .mg-filters {
        grid-template-columns: 1fr 1fr;
        padding: 14px;
    }

    .mg-view-button {
        padding: 8px 12px;
    }
}
</style>
@endpush

@section('content')
@php
    $formatQuantite = fn ($quantite) => rtrim(rtrim(number_format((float) $quantite, 3, ',', ' '), '0'), ',');
    $filters = request()->only(['debut', 'fin', 'type', 'produit_id']);
@endphp

<div class="magasin">

    {{-- EN-TETE --}}
    <header class="mg-head">
        <div class="mg-head-title">
            <span class="mg-head-icon">
                <i class="bi bi-boxes"></i>
            </span>
            <div>
                <h2>Gestion magasin</h2>
                <p>Suivi indépendant des stocks de vente.</p>
            </div>
        </div>

        <div class="mg-actions">
            <button type="button" class="mg-button mg-button-secondary"
                    data-bs-toggle="modal" data-bs-target="#produitMagasinModal">
                <i class="bi bi-box-seam"></i> Nouveau produit
            </button>

            <button type="button" class="mg-button mg-button-primary"
                    onclick="ouvrirMouvementMagasin('entree')">
                <i class="bi bi-plus-lg"></i> Nouvelle entrée
            </button>

            <button type="button" class="mg-button mg-button-danger"
                    onclick="ouvrirMouvementMagasin('sortie')">
                <i class="bi bi-dash-lg"></i> Nouvelle sortie
            </button>
        </div>
    </header>

    {{-- STATISTIQUES --}}
    <section class="mg-stats">
        <div class="mg-stat">
            <span class="mg-stat-icon">
                <i class="bi bi-box-seam"></i>
            </span>
            <div>
                <small>Produits référencés</small>
                <strong>{{ $produitsSuivis }}</strong>
            </div>
        </div>

        <div class="mg-stat in">
            <span class="mg-stat-icon">
                <i class="bi bi-box-arrow-in-down"></i>
            </span>
            <div>
                <small>Cumul des entrées</small>
                <strong>{{ $formatQuantite($entrees) }}</strong>
            </div>
        </div>

        <div class="mg-stat out">
            <span class="mg-stat-icon">
                <i class="bi bi-box-arrow-up"></i>
            </span>
            <div>
                <small>Cumul des sorties</small>
                <strong>{{ $formatQuantite($sorties) }}</strong>
            </div>
        </div>
    </section>

    {{-- ONGLETS --}}
    <div class="mg-view-switch" role="tablist" aria-label="Vue gestion magasin">
        <button type="button" id="magasin-tab-produits"
                class="mg-view-button {{ $showHistory ? '' : 'active' }}"
                aria-pressed="{{ $showHistory ? 'false' : 'true' }}"
                onclick="afficherVueMagasin('produits')">
            <i class="bi bi-grid"></i> Produits
        </button>

        <button type="button" id="magasin-tab-historique"
                class="mg-view-button {{ $showHistory ? 'active' : '' }}"
                aria-pressed="{{ $showHistory ? 'true' : 'false' }}"
                onclick="afficherVueMagasin('historique')">
            <i class="bi bi-clock-history"></i> Historique
        </button>
    </div>

    {{-- PRODUITS --}}
    <section class="mg-panel {{ $showHistory ? 'd-none' : '' }}"
             id="magasin-produits-panel">

        <div class="mg-panel-head">
            <div>
                <h3 class="mg-panel-title">État du magasin</h3>
                <p class="mg-panel-subtitle">
                    {{ $produits->total() }}
                    {{ $recherche ? 'résultat(s)' : 'produits au catalogue' }}
                </p>
            </div>

            <div class="mg-panel-tools">
                <a class="mg-button mg-button-secondary mg-button-pdf"
                   href="{{ route('magasin.etat.pdf', ['recherche' => $recherche]) }}"
                   title="Télécharger l'état du magasin en PDF"
                   aria-label="Télécharger l'état du magasin en PDF">
                    <i class="bi bi-file-earmark-pdf"></i> PDF
                </a>
                <form method="GET" action="{{ route('magasin.index') }}" class="mg-search">
                    <input type="hidden" name="vue" value="produits">
                    <i class="bi bi-search"></i>
                    <input id="magasin-recherche" type="search"
                           name="recherche" value="{{ $recherche }}"
                           placeholder="Rechercher un produit..."
                           aria-label="Rechercher dans tous les produits">
                    <button type="submit" aria-label="Rechercher">
                        <i class="bi bi-arrow-right"></i>
                    </button>
                </form>
            </div>
        </div>

        <div class="table-responsive">
            <table class="mg-table">
                <thead>
                    <tr>
                        <th>Produit</th>
                        <th>Quantité magasin</th>
                        <th>État</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>

                <tbody id="magasin-produits">
                    @forelse($produits as $produit)
                        @php
                            $quantite = $produit->stock?->quantite ?? 0;
                            $enStock = (float) $quantite > 0;
                            $recherche = mb_strtolower($produit->nom);
                        @endphp

                        <tr data-recherche="{{ $recherche }}">
                            <td>
                                <div class="mg-item">
                                    <span class="mg-avatar">
                                        {{ mb_strtoupper(mb_substr($produit->nom, 0, 1)) }}
                                    </span>
                                    <div>
                                        <div class="mg-product">{{ $produit->nom }}</div>
                                        <div class="mg-category">Produit magasin</div>
                                    </div>
                                </div>
                            </td>

                            <td>
                                <span class="mg-quantity">
                                    {{ $formatQuantite($quantite) }}
                                </span>
                            </td>

                            <td>
                                <span class="mg-stock-status {{ $enStock ? '' : 'empty' }}">
                                    <i class="bi {{ $enStock ? 'bi-check-circle' : 'bi-dash-circle' }}"></i>
                                    {{ $enStock ? 'En magasin' : 'Aucun stock' }}
                                </span>
                            </td>

                            <td class="text-end">
                                <button type="button" class="mg-button mg-button-secondary"
                                        onclick="ouvrirMouvementMagasin('entree', {{ $produit->id }})">
                                    <i class="bi bi-arrow-left-right"></i> Mouvement
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="mg-empty">
                                <i class="bi bi-inbox"></i>
                                <strong>{{ $recherche ? 'Aucun résultat' : 'Aucun produit au catalogue' }}</strong>
                                {{ $recherche ? 'Essayez un autre nom de produit.' : 'Ajoutez des produits pour commencer le suivi du magasin.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($produits->hasPages())
            <div class="mg-pagination">{{ $produits->links() }}</div>
        @endif
    </section>

    {{-- HISTORIQUE --}}
    <section class="mg-panel {{ $showHistory ? '' : 'd-none' }}"
             id="magasin-historique-panel">

        <div class="mg-panel-head">
            <div>
                <h3 class="mg-panel-title">Historique des mouvements</h3>
                <p class="mg-panel-subtitle">
                    Chaque opération, son auteur et l'évolution du stock.
                </p>
            </div>

            <a class="mg-button mg-button-secondary"
               href="{{ route('magasin.export.pdf', $filters) }}">
                <i class="bi bi-file-earmark-pdf"></i> Exporter en PDF
            </a>
        </div>

        <form method="GET" action="{{ route('magasin.index') }}" class="mg-filters">
            <input type="hidden" name="vue" value="historique">

            <div>
                <label for="mg-debut">Du</label>
                <input id="mg-debut" class="form-control" type="date"
                       name="debut" value="{{ request('debut') }}">
            </div>

            <div>
                <label for="mg-fin">Au</label>
                <input id="mg-fin" class="form-control" type="date"
                       name="fin" value="{{ request('fin') }}">
            </div>

            <div>
                <label for="mg-produit">Produit</label>
                <select id="mg-produit" class="form-select select2-magasin"
                        name="produit_id">
                    <option value="">Tous les produits</option>
                    @foreach($produitsListe as $produit)
                        <option value="{{ $produit->id }}"
                            @selected(request('produit_id') == $produit->id)>
                            {{ $produit->nom }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="mg-type">Mouvement</label>
                <select id="mg-type" class="form-select" name="type">
                    <option value="">Entrées et sorties</option>
                    <option value="entree" @selected(request('type') === 'entree')>Entrées</option>
                    <option value="sortie" @selected(request('type') === 'sortie')>Sorties</option>
                </select>
            </div>

            <div class="mg-filter-buttons">
                <button class="mg-button mg-button-primary" type="submit">
                    <i class="bi bi-funnel"></i> Filtrer
                </button>
                <a class="mg-button mg-button-secondary"
                   href="{{ route('magasin.index') }}">Effacer</a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="mg-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Produit</th>
                        <th>Mouvement</th>
                        <th>Quantité</th>
                        <th>Avant → Après</th>
                        <th>Motif</th>
                        <th>Par</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($mouvements as $mouvement)
                        <tr>
                            <td>
                                <div>{{ $mouvement->created_at->format('d/m/Y') }}</div>
                                <div class="mg-category">{{ $mouvement->created_at->format('H:i') }}</div>
                            </td>

                            <td>
                                <div class="mg-product">{{ $mouvement->produit->nom }}</div>
                                <div class="mg-category">Produit magasin</div>
                            </td>

                            <td>
                                <span class="mg-movement-badge {{ $mouvement->type === 'entree' ? 'entry' : 'exit' }}">
                                    <i class="bi {{ $mouvement->type === 'entree' ? 'bi-arrow-down-left' : 'bi-arrow-up-right' }}"></i>
                                    {{ $mouvement->type === 'entree' ? 'Entrée' : 'Sortie' }}
                                </span>
                            </td>

                            <td class="mg-quantity {{ $mouvement->type === 'entree' ? 'text-success' : 'text-danger' }}">
                                {{ $mouvement->type === 'entree' ? '+' : '−' }}{{ $formatQuantite($mouvement->quantite) }}
                            </td>

                            <td>
                                {{ $formatQuantite($mouvement->quantite_avant) }}
                                <span class="text-muted">→</span>
                                {{ $formatQuantite($mouvement->quantite_apres) }}
                            </td>

                            <td class="mg-motif">{{ $mouvement->motif ?: '—' }}</td>
                            <td>{{ $mouvement->user->name }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="mg-empty">
                                <i class="bi bi-clock-history"></i>
                                <strong>Aucun mouvement trouvé</strong>
                                Les opérations effectuées apparaîtront ici.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($mouvements->hasPages())
            <div class="mg-pagination">{{ $mouvements->links() }}</div>
        @endif
    </section>
</div>

{{-- MODALE CREATION PRODUIT MAGASIN --}}
<div class="modal fade mg-modal" id="produitMagasinModal"
     tabindex="-1" aria-labelledby="produitMagasinTitre" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('magasin.produits.store') }}" class="modal-content">
            @csrf

            <div class="modal-header">
                <span class="mg-modal-icon"><i class="bi bi-box-seam"></i></span>
                <div>
                    <div class="mg-modal-kicker">Catalogue indépendant</div>
                    <h5 class="modal-title mb-0" id="produitMagasinTitre">Nouveau produit magasin</h5>
                </div>
                <button type="button" class="btn-close"
                        data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>

            <div class="modal-body">
                <p class="text-muted small mb-3">
                    Ce produit appartient uniquement au catalogue Stock magasin.
                </p>

                <div>
                    <label for="magasin-nom">Nom du produit</label>
                    <input class="form-control @error('nom') is-invalid @enderror"
                           type="text" name="nom" id="magasin-nom" maxlength="150"
                           value="{{ old('nom') }}" placeholder="Ex. Sac de riz" required>
                    @error('nom')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="mg-button mg-button-secondary"
                        data-bs-dismiss="modal">Annuler</button>
                <button type="submit" class="mg-button mg-button-primary">
                    <i class="bi bi-check2"></i> Créer le produit
                </button>
            </div>
        </form>
    </div>
</div>

{{-- MODALE MOUVEMENT --}}
<div class="modal fade mg-modal" id="mouvementMagasinModal"
     tabindex="-1" aria-labelledby="mouvementMagasinTitre" aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('magasin.mouvements.store') }}"
              class="modal-content">
            @csrf

            <div class="modal-header">
                <span class="mg-modal-icon">
                    <i id="magasin-mouvement-icone" class="bi bi-box-arrow-in-down"></i>
                </span>

                <div>
                    <div class="mg-modal-kicker" id="magasin-mouvement-kicker">
                        Entrée en magasin
                    </div>
                    <h5 class="modal-title mb-0" id="mouvementMagasinTitre">
                        Nouvelle entrée
                    </h5>
                </div>

                <button type="button" class="btn-close"
                        data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>

            <div class="modal-body">
                <input type="hidden" name="type" id="magasin-type"
                       value="{{ old('type', 'entree') }}">

                <div class="mb-3">
                    <label for="magasin-produit">Produit</label>
                    <select class="form-select select2-magasin @error('produit_id') is-invalid @enderror"
                            name="produit_id" id="magasin-produit" required>
                        <option value="">Choisir un produit</option>
                        @foreach($produitsListe as $produit)
                            <option value="{{ $produit->id }}"
                                @selected(old('produit_id') == $produit->id)>
                                {{ $produit->nom }}
                            </option>
                        @endforeach
                    </select>
                    @error('produit_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="magasin-quantite">Quantité</label>
                    <input class="form-control @error('quantite') is-invalid @enderror"
                           type="number" name="quantite" id="magasin-quantite"
                           min="0.001" max="999999999.999" step="0.001"
                           value="{{ old('quantite') }}"
                           placeholder="Ex. 12" required>
                    @error('quantite')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div>
                    <label for="magasin-motif">
                        Motif <span class="fw-normal text-muted">(facultatif)</span>
                    </label>
                    <input class="form-control @error('motif') is-invalid @enderror"
                           type="text" name="motif" id="magasin-motif"
                           maxlength="200" value="{{ old('motif') }}"
                           placeholder="Ex. Réception fournisseur">
                    @error('motif')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                @error('type')
                    <div class="alert alert-danger mt-3 mb-0">{{ $message }}</div>
                @enderror
            </div>

            <div class="modal-footer">
                <button type="button" class="mg-button mg-button-secondary"
                        data-bs-dismiss="modal">Annuler</button>

                <button type="submit" class="mg-button mg-button-primary">
                    <i class="bi bi-check2"></i> Enregistrer le mouvement
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function () {
    $('#mg-produit').select2({
        width: '100%'
    });

    $('#magasin-produit').select2({
        width: '100%',
        dropdownParent: $('#mouvementMagasinModal'),
        placeholder: 'Choisir un produit'
    });
});

function afficherVueMagasin(vue) {
    const historique = vue === 'historique';

    document.getElementById('magasin-produits-panel')
        .classList.toggle('d-none', historique);

    document.getElementById('magasin-historique-panel')
        .classList.toggle('d-none', !historique);

    document.getElementById('magasin-tab-produits')
        .classList.toggle('active', !historique);

    document.getElementById('magasin-tab-historique')
        .classList.toggle('active', historique);

    document.getElementById('magasin-tab-produits')
        .setAttribute('aria-pressed', String(!historique));

    document.getElementById('magasin-tab-historique')
        .setAttribute('aria-pressed', String(historique));

    const url = new URL(window.location.href);
    url.searchParams.set('vue', vue);
    window.history.replaceState({}, '', url);
}

function preparerMouvementMagasin(type) {
    const estSortie = type === 'sortie';
    const modal = document.getElementById('mouvementMagasinModal');

    modal.classList.toggle('is-sortie', estSortie);

    document.getElementById('mouvementMagasinTitre').textContent =
        estSortie ? 'Nouvelle sortie' : 'Nouvelle entrée';

    document.getElementById('magasin-mouvement-kicker').textContent =
        estSortie ? 'Sortie de stock' : 'Entrée en magasin';

    document.getElementById('magasin-mouvement-icone').className =
        estSortie ? 'bi bi-box-arrow-up-right' : 'bi bi-box-arrow-in-down';
}

function ouvrirMouvementMagasin(type, produitId) {
    const typeInput = document.getElementById('magasin-type');

    typeInput.value = type;
    preparerMouvementMagasin(type);

    if (produitId) {
        $('#magasin-produit').val(String(produitId)).trigger('change');
    }

    bootstrap.Modal.getOrCreateInstance(
        document.getElementById('mouvementMagasinModal')
    ).show();
}

@if($errors->hasAny(['quantite', 'motif', 'type', 'produit_id']))
document.addEventListener('DOMContentLoaded', () => {
    preparerMouvementMagasin(
        document.getElementById('magasin-type').value
    );

    bootstrap.Modal.getOrCreateInstance(
        document.getElementById('mouvementMagasinModal')
    ).show();
});
@endif

@if($errors->has('nom'))
document.addEventListener('DOMContentLoaded', () => {
    bootstrap.Modal.getOrCreateInstance(
        document.getElementById('produitMagasinModal')
    ).show();
});
@endif
</script>
@endpush
@endsection
