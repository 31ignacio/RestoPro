@extends('layouts.app')
@section('title', 'Stock')
@section('page_title', 'Gestion du stock')
@section('breadcrumb', 'Inventaire & mouvements')

@section('content')

{{-- ALERTES --}}
@if($alertes > 0)
<div class="alert alert-warning d-flex align-items-center gap-2 mb-4" role="alert">
    <i class="bi bi-exclamation-triangle-fill fs-5"></i>
    <div>
        <strong>{{ $alertes }} produit(s)</strong> en dessous du seuil d'alerte.
        <a href="#" onclick="return filtrerAlertes()" class="alert-link ms-2">Voir uniquement les alertes →</a>
    </div>
</div>
@endif

<div class="d-flex align-items-center justify-content-between mb-4 stock-header">
    <div>
        <h5 class="mb-0 fw-bold">Stock</h5>
        <small class="text-muted">{{ $stocks->count() }} produit(s) suivis</small>
    </div>
    <div class="d-flex gap-2">
        <button class="btn btn-outline-success" onclick="openMouvementModal('entree')">
            <i class="bi bi-box-arrow-in-down me-1"></i>Entrée stock
        </button>
        <button class="btn btn-outline-danger" onclick="openMouvementModal('sortie')">
            <i class="bi bi-box-arrow-up me-1"></i>Sortie stock
        </button>
    </div>
</div>

<div class="stock-stats">
    <div class="stock-stat"><span class="stock-stat-icon violet"><i class="bi bi-boxes"></i></span><div><small>Produits suivis</small><strong>{{ $stocks->count() }}</strong></div></div>
    <div class="stock-stat"><span class="stock-stat-icon amber"><i class="bi bi-exclamation-triangle"></i></span><div><small>Sous le seuil</small><strong>{{ $alertes }}</strong></div></div>
    <div class="stock-stat"><span class="stock-stat-icon rose"><i class="bi bi-box2-heart"></i></span><div><small>Épuisés</small><strong>{{ $stocks->filter(fn($s) => $s->quantite <= 0)->count() }}</strong></div></div>
    <div class="stock-stat"><span class="stock-stat-icon blue"><i class="bi bi-arrow-left-right"></i></span><div><small>Mouvements</small><strong>{{ $mouvements->total() }}</strong></div></div>
</div>

@php $showHistory = request()->hasAny(['debut', 'fin', 'type', 'produit_id', 'mouvements_page']); @endphp
<div class="stock-tabs" role="tablist">
    <button type="button" class="stock-tab {{ $showHistory ? '' : 'active' }}" onclick="changerVueStock('stock')"><i class="bi bi-grid me-2"></i>Stock actuel <span>{{ $stocks->count() }}</span></button>
    <button type="button" class="stock-tab {{ $showHistory ? 'active' : '' }}" onclick="changerVueStock('history')"><i class="bi bi-clock-history me-2"></i>Historique <span>{{ $mouvements->total() }}</span></button>
</div>

<div class="card stock-panel {{ $showHistory ? 'd-none' : '' }}" id="stock-panel">
    <div class="card-body p-0">
        <div class="stock-toolbar"><div class="stock-search"><i class="bi bi-search"></i><input id="stock-search" type="search" placeholder="Rechercher un produit ou une catégorie…" oninput="filtrerStocks()"></div><span class="text-muted small"><b id="stock-visible-count">{{ $stocks->count() }}</b> produits</span></div>
        <table class="table table-hover mb-0 stock-table" id="stock-table">
            <thead>
                <tr>
                    <th class="ps-4">Produit</th>
                    <th>Catégorie</th>
                    <th>Quantité</th>
                    <th>Seuil alerte</th>
                    <th>Niveau</th>
                    <th>Unité</th>
                    <th class="text-end pe-4">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($stocks as $s)
                @php
                    $pct    = $s->seuil_alerte > 0
                        ? min(100, round($s->quantite / ($s->seuil_alerte * 3) * 100))
                        : 100;
                    $color  = $s->isEnAlerte()
                        ? ($s->quantite <= 0 ? 'danger' : 'warning')
                        : ($pct < 60 ? 'info' : 'success');
                @endphp
                <tr id="stock-row-{{ $s->id }}" class="stock-row {{ $s->isEnAlerte() ? 'table-warning' : '' }}" data-search="{{ strtolower($s->produit->nom.' '.$s->produit->categorie->nom) }}">
                    <td class="ps-4">
                        <div class="fw-bold">{{ $s->produit->nom }}</div>
                        @if($s->isEnAlerte())
                            <small class="text-danger">
                                <i class="bi bi-exclamation-triangle me-1"></i>Stock faible
                            </small>
                        @endif
                    </td>
                    <td>
                        <span class="badge rounded-pill"
                            style="background:{{ $s->produit->categorie->couleur }}20;color:{{ $s->produit->categorie->couleur }}">
                            {{ $s->produit->categorie->nom }}
                        </span>
                    </td>
                    <td>
                        <span class="fw-bold fs-5 {{ $s->isEnAlerte() ? 'text-danger' : 'text-dark' }}"
                            id="qty-{{ $s->id }}">
                            {{ $s->quantite }}
                        </span>
                        <span class="text-muted ms-1" style="font-size:12px">{{ $s->unite }}</span>
                    </td>
                    <td class="text-muted">{{ $s->seuil_alerte }} {{ $s->unite }}</td>
                    <td style="width:140px">
                        <div class="progress" style="height:6px;border-radius:3px">
                            <div class="progress-bar bg-{{ $color }}"
                                style="width:{{ $pct }}%;border-radius:3px"></div>
                        </div>
                        <small class="text-muted">{{ $pct }}%</small>
                    </td>
                    <td style="font-size:12px;color:#9299a8">{{ $s->unite }}</td>
                    <td class="text-end pe-4">
                        <button class="btn btn-sm btn-outline-success me-1"
                            onclick="quickEntree({{ $s->produit_id }})">
                            <i class="bi bi-plus"></i>
                        </button>
                        <button class="btn btn-sm btn-outline-secondary me-1"
                            onclick="showHistorique({{ $s->id }})">
                            <i class="bi bi-clock-history"></i>
                        </button>
                        <button class="btn btn-sm btn-outline-dark"
                            onclick="openSeuilModal({{ $s->id }}, {{ $s->seuil_alerte }}, '{{ $s->unite }}')">
                            <i class="bi bi-sliders"></i>
                        </button>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="text-center py-5 text-muted">
                        <i class="bi bi-box-seam fs-1 d-block mb-2 opacity-25"></i>
                        Aucun produit suivi en stock.<br>
                        <small>Activez "Gérer le stock" sur un produit pour le voir ici.</small>
                    </td>
                </tr>
                @endforelse
                @if($stocks->isNotEmpty())
                <tr id="stock-no-match" class="d-none"><td colspan="7" class="text-center py-4 text-muted">Aucun produit ne correspond à ces filtres.</td></tr>
                @endif
            </tbody>
        </table>
    </div>
</div>

<div class="card border-0 shadow-sm mt-4 stock-panel {{ $showHistory ? '' : 'd-none' }}" id="history-panel">
    <div class="card-header bg-white border-0 pt-4 px-4">
        <h5 class="fw-bold mb-3">Historique des entrées et sorties</h5>
        <form method="GET" action="{{ route('stocks.index') }}" class="row g-2 align-items-end mb-2 history-filters">
            <div class="col-md-2"><label class="form-label small">Du</label><input class="form-control" type="date" name="debut" value="{{ request('debut') }}"></div>
            <div class="col-md-2"><label class="form-label small">Au</label><input class="form-control" type="date" name="fin" value="{{ request('fin') }}"></div>
            <div class="col-md-3"><label class="form-label small">Produit</label><select class="form-select" name="produit_id"><option value="">Tous les produits</option>@foreach($produitsSuivis as $produit)<option value="{{ $produit->id }}" @selected(request('produit_id') == $produit->id)>{{ $produit->nom }}</option>@endforeach</select></div>
            <div class="col-md-2"><label class="form-label small">Type</label><select class="form-select" name="type"><option value="">Tous</option><option value="entree" @selected(request('type')==='entree')>Entrée</option><option value="sortie" @selected(request('type')==='sortie')>Sortie</option><option value="ajustement" @selected(request('type')==='ajustement')>Ajustement</option></select></div>
            <div class="col-md-3 d-flex gap-2"><button class="btn btn-dark">Filtrer</button><a href="{{ route('stocks.index') }}" class="btn btn-light">Réinitialiser</a></div>
        </form>
    </div>
    <div class="table-responsive"><table class="table table-hover mb-0 stock-table history-table">
        <thead><tr><th class="ps-4">Date</th><th>Produit</th><th>Type</th><th>Quantité</th><th>Avant → Après</th><th>Motif</th><th>Utilisateur</th></tr></thead>
        <tbody>@forelse($mouvements as $m)
            <tr><td class="ps-4">{{ $m->created_at->format('d/m/Y H:i') }}</td><td>{{ $m->stock->produit->nom }}</td><td>{{ ucfirst($m->type) }}</td><td>{{ $m->quantite }} {{ $m->stock->unite }}</td><td>{{ $m->quantite_avant }} → {{ $m->quantite_apres }}</td><td>{{ $m->motif ?: '—' }}</td><td>{{ $m->user->name ?? '—' }}</td></tr>
        @empty<tr><td colspan="7" class="text-center text-muted py-4">Aucun mouvement pour ces filtres.</td></tr>@endforelse</tbody>
    </table><div class="p-3">{{ $mouvements->links() }}</div></div>
</div>

{{-- MODAL ENTRÉE / SORTIE --}}
<div class="modal fade" id="mouvementModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="mouvModalTitle">Entrée stock</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="mouv_type">
                <div class="mb-3">
                    <label class="form-label fw-500">Produit <span class="text-danger">*</span></label>
                    <select id="mouv_produit" class="form-select">
                        <option value="">Choisir un produit...</option>
                        @foreach($stocks as $s)
                            <option value="{{ $s->produit_id }}">
                                {{ $s->produit->nom }}
                                (stock actuel : {{ $s->quantite }} {{ $s->unite }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-500">Quantité <span class="text-danger">*</span></label>
                        <input type="number" id="mouv_quantite" class="form-control"
                            placeholder="0" min="0.001" step="0.001">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-500">Unité</label>
                        <input type="text" id="mouv_unite" class="form-control" placeholder="kg, L, unité...">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-500">Motif</label>
                    <input type="text" id="mouv_motif" class="form-control"
                        placeholder="Livraison fournisseur, ajustement...">
                </div>
            </div>
            <div class="modal-footer border-0">
                <button class="btn btn-light" data-bs-dismiss="modal">Annuler</button>
                <button class="btn btn-dark px-4" id="mouvSaveBtn" onclick="saveMouvement()">
                    <span id="mouvSaveTxt"><i class="bi bi-check2 me-1"></i>Enregistrer</span>
                    <span id="mouvSaveSpin" class="spinner-border spinner-border-sm d-none"></span>
                </button>
            </div>
        </div>
    </div>
</div>

{{-- MODAL SEUIL --}}
<div class="modal fade" id="seuilModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Paramètres stock</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="seuil_stock_id">
                <div class="mb-3">
                    <label class="form-label fw-500">Seuil d'alerte</label>
                    <input type="number" id="seuil_val" class="form-control" min="0" step="0.1">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-500">Unité</label>
                    <input type="text" id="seuil_unite" class="form-control" placeholder="kg, L, unité...">
                </div>
            </div>
            <div class="modal-footer border-0">
                <button class="btn btn-light" data-bs-dismiss="modal">Annuler</button>
                <button class="btn btn-dark px-4" onclick="saveSeuil()">
                    <i class="bi bi-check2 me-1"></i>Enregistrer
                </button>
            </div>
        </div>
    </div>
</div>

{{-- MODAL HISTORIQUE --}}
<div class="modal fade" id="historiqueModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold">Historique des mouvements</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="historiqueBody">
                <div class="text-center py-4"><div class="spinner-border text-secondary"></div></div>
            </div>
        </div>
    </div>
</div>

@endsection

@push('styles')
<style>
.fw-500{font-weight:500}
.stock-header{padding:22px 24px;background:linear-gradient(115deg,#fff 0%,#f7f8ff 100%);border:1px solid #e9edf5;border-radius:18px;box-shadow:0 8px 24px rgba(22,34,65,.045)}
.stock-header h5{font-size:20px;letter-spacing:-.35px;color:#172033}.stock-header small{color:#778198!important}
.stock-header .btn{border-radius:11px;padding:10px 15px;font-weight:600;font-size:13px}
.stock-header .btn-outline-success{border-color:#c9eadb;color:#188354;background:#f4fbf7}.stock-header .btn-outline-danger{border-color:#f2d2d4;color:#c5444d;background:#fff8f8}
.stock-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin:0 0 22px}
.stock-stat{display:flex;align-items:center;gap:13px;background:#fff;border:1px solid #e9edf4;border-radius:15px;padding:16px 18px;box-shadow:0 5px 18px rgba(22,34,65,.035)}
.stock-stat-icon{width:42px;height:42px;display:grid;place-items:center;border-radius:13px;font-size:18px;flex:none}.stock-stat-icon.violet{background:#f0edff;color:#7258d7}.stock-stat-icon.amber{background:#fff5df;color:#cb8a12}.stock-stat-icon.rose{background:#fff0f0;color:#d45a62}.stock-stat-icon.blue{background:#eaf4ff;color:#397ac0}
.stock-stat small{display:block;color:#8992a5;font-size:11px;font-weight:600;margin-bottom:3px}.stock-stat strong{font-size:21px;line-height:1;color:#202a3b}
.stock-tabs{display:flex;gap:6px;border-bottom:1px solid #e5e9f1;margin-bottom:16px;padding-left:8px}
.stock-tab{position:relative;border:0;background:none;padding:11px 15px;color:#818ba0;font-size:13px;font-weight:600}.stock-tab.active{color:#4d43b6}.stock-tab.active:after{content:"";position:absolute;height:2px;background:#6959d4;left:12px;right:12px;bottom:-1px;border-radius:3px}.stock-tab span{margin-left:5px;padding:2px 7px;border-radius:12px;background:#f0f2f7;color:#657087;font-size:10px}.stock-tab.active span{background:#eeebff;color:#5c4cc3}
.stock-panel{background:#fff;border:1px solid #e8ecf3;border-radius:17px;overflow:hidden;box-shadow:0 8px 25px rgba(22,34,65,.045)}
.stock-toolbar{display:flex;align-items:center;justify-content:space-between;gap:15px;padding:15px 20px;border-bottom:1px solid #edf0f5}.stock-search{display:flex;align-items:center;gap:10px;width:min(100%,390px);padding:9px 12px;border:1px solid #e6eaf1;border-radius:10px;background:#fafbfe;color:#96a0b2}.stock-search input{width:100%;border:0;outline:0;background:transparent;color:#263248;font-size:13px}.stock-toolbar>span{white-space:nowrap}.stock-toolbar b{color:#273249}
.stock-table{font-size:13px;vertical-align:middle}.stock-table thead th{padding:13px 16px;background:#f8f9fc;border-bottom:1px solid #edf0f5;color:#7a8498;font-size:10px;text-transform:uppercase;letter-spacing:.055em;font-weight:700;white-space:nowrap}.stock-table thead th:first-child,.stock-table tbody td:first-child{padding-left:22px}.stock-table tbody td{padding:14px 16px;border-color:#f0f2f6;color:#4b5568}.stock-table tbody tr:last-child td{border-bottom:0}.stock-row:hover{background:#fbfcff}.stock-product{display:flex;align-items:center;gap:11px;min-width:180px}.stock-product-icon{width:36px;height:36px;display:grid;place-items:center;border-radius:11px;background:#f2f3fb;color:#7064c4;font-size:15px}.stock-product strong{display:block;color:#273249;font-size:13px;font-weight:650}.stock-product small{display:block;margin-top:3px;color:var(--cat-color,#8490a4);font-size:11px}
#stock-table th:nth-child(2),#stock-table td:nth-child(2),#stock-table th:nth-child(6),#stock-table td:nth-child(6){display:none}#stock-table tbody td:first-child .fw-bold{font-size:13px;color:#273249}#stock-table tbody td:first-child .text-danger{font-size:10px}#stock-table tbody .btn{width:31px;height:31px;padding:0;border-radius:9px;background:#fff;border-color:#e8ebf1;color:#758097}#stock-table tbody .btn-outline-success{background:#f2faf5;border-color:#dcefe4;color:#25885c}#stock-table tbody .btn:hover{box-shadow:0 3px 9px rgba(25,35,65,.08)}#history-panel .card-header{padding:20px 20px 0!important;background:#fff;border:0}#history-panel .card-header h5{font-size:16px;color:#273249}
.stock-quantity{font-size:17px;font-weight:750;color:#263248}.stock-quantity.is-low{color:#c58616}.stock-quantity.is-empty{color:#d14f59}.stock-unit,.stock-threshold{color:#929bad;font-size:11px;margin-left:5px}.stock-level-cell{min-width:135px}.stock-progress{height:6px;width:100px;border-radius:9px;background:#edf0f5;overflow:hidden}.stock-progress span{display:block;height:100%;border-radius:9px}.stock-level-cell small{display:block;margin-top:5px;color:#9099aa;font-size:10px}.stock-row-actions{display:flex;justify-content:flex-end;gap:6px}.stock-icon-btn{width:32px;height:32px;border:1px solid #e8ebf1;border-radius:9px;background:#fff;color:#778298;display:grid;place-items:center;transition:.16s}.stock-icon-btn:hover{background:#f5f4ff;border-color:#d9d3ff;color:#5d50bd}.stock-icon-btn.success{color:#21875d;background:#f5fbf7;border-color:#dcefe4}.stock-icon-btn.success:hover{background:#e8f7ee}
.stock-empty{display:flex;align-items:center;justify-content:center;flex-direction:column;gap:6px;padding:54px 20px;color:#7e899d;text-align:center}.stock-empty>span{width:48px;height:48px;display:grid;place-items:center;border-radius:15px;background:#f3f4fa;color:#8d84cf;font-size:21px;margin-bottom:5px}.stock-empty strong{color:#364158;font-size:14px}.stock-empty small{font-size:12px}.stock-empty.compact{padding:35px 15px}
.history-filters{display:grid;grid-template-columns:1fr 1fr 1.4fr 1fr auto;gap:11px;align-items:end;padding:18px 20px;border-bottom:1px solid #edf0f5;background:#fcfcfe}.history-filter-field label{display:block;margin-bottom:6px;color:#7b8598;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.045em}.history-filter-field .form-control,.history-filter-field .form-select{height:39px;border-color:#e5e9f0;border-radius:9px;font-size:12px;color:#374258}.history-filter-actions{display:flex;gap:7px}.history-filter-actions .btn{height:39px;border-radius:9px;font-size:12px;font-weight:600;white-space:nowrap}.stock-btn-primary{background:#5e51c5;color:#fff;border:1px solid #5e51c5}.stock-btn-primary:hover{background:#5144b5;color:#fff}.stock-reset-btn{background:#fff;border:1px solid #e5e9f0;color:#68738a}.history-table thead th{padding-top:12px;padding-bottom:12px}.history-table tbody td{font-size:12px}.history-time,.history-user{display:block;color:#99a1b1;font-size:10px;margin-top:3px}.movement-pill{display:inline-flex;align-items:center;gap:5px;border-radius:20px;padding:5px 9px;font-size:10px;font-weight:700}.movement-pill.entree{background:#eaf7ef;color:#248454}.movement-pill.sortie{background:#fff0ef;color:#c95255}.movement-pill.ajustement{background:#edf5ff;color:#397bc2}.movement-qty{font-weight:700;white-space:nowrap}.movement-qty.positive{color:#248454}.movement-qty.negative{color:#c95255}.history-reason{display:block;max-width:210px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:#526077}.stock-pagination{padding:13px 18px;border-top:1px solid #f0f2f6}.stock-pagination .pagination{margin:0;justify-content:flex-end}
.history-filters>div{width:auto;padding:0}.history-filters .form-label{display:block;margin-bottom:6px;color:#7b8598;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.045em}.history-filters .form-control,.history-filters .form-select{height:39px;border-color:#e5e9f0;border-radius:9px;font-size:12px;color:#374258}.history-filters .col-md-3:last-child{display:flex;gap:7px}.history-filters .col-md-3:last-child .btn{height:39px;border-radius:9px;font-size:12px;font-weight:600;white-space:nowrap}
@media(max-width:900px){.stock-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.history-filters{grid-template-columns:repeat(2,minmax(0,1fr))}.history-filters>div:nth-child(3){grid-column:span 2}.history-filters>div:last-child{grid-column:span 2}}
@media(max-width:600px){.stock-header{align-items:flex-start!important;flex-direction:column;padding:18px}.stock-header .d-flex{width:100%}.stock-header .btn{flex:1}.stock-stats{gap:9px}.stock-stat{padding:12px;gap:9px}.stock-stat-icon{width:35px;height:35px}.stock-stat small{font-size:10px}.stock-stat strong{font-size:18px}.stock-tabs{padding-left:0}.stock-tab{padding:10px 9px;font-size:12px}.stock-toolbar{padding:12px;align-items:flex-start;flex-direction:column}.stock-search{width:100%}.stock-level-head,.stock-level-cell{display:none}.stock-table thead th,.stock-table tbody td{padding-left:10px;padding-right:10px}.stock-table thead th:first-child,.stock-table tbody td:first-child{padding-left:13px}.history-filters{grid-template-columns:1fr 1fr;padding:13px}.history-filters .form-control,.history-filters .form-select{font-size:11px}.history-filters>div:last-child{grid-column:span 2}.history-table{min-width:760px}}
</style>
@endpush

@push('scripts')
<script>
const mouvementModal  = new bootstrap.Modal('#mouvementModal');
const seuilModal      = new bootstrap.Modal('#seuilModal');
const historiqueModal = new bootstrap.Modal('#historiqueModal');

function filtrerAlertes() {
    changerVueStock('stock');
    window.alertesSeulement = !window.alertesSeulement;
    document.getElementById('alert-filter-btn')?.classList.toggle('active', window.alertesSeulement);
    filtrerStocks();
    return false;
}

function filtrerStocks() {
    const terme = (document.getElementById('stock-search')?.value ?? '').toLowerCase().trim();
    const lignes = [...document.querySelectorAll('#stock-table .stock-row')];
    let visibles = 0;
    lignes.forEach(ligne => {
        const okTexte = !terme || ligne.dataset.search.includes(terme);
        const okAlerte = !window.alertesSeulement || ligne.classList.contains('table-warning');
        ligne.classList.toggle('d-none', !(okTexte && okAlerte));
        if (okTexte && okAlerte) visibles++;
    });
    document.getElementById('stock-visible-count').textContent = visibles;
    document.getElementById('stock-no-match')?.classList.toggle('d-none', visibles !== 0);
}

function changerVueStock(vue) {
    const stock = vue === 'stock';
    document.getElementById('stock-panel').classList.toggle('d-none', !stock);
    document.getElementById('history-panel').classList.toggle('d-none', stock);
    const tabs = document.querySelectorAll('.stock-tab');
    tabs[0].classList.toggle('active', stock);
    tabs[1].classList.toggle('active', !stock);
}

function openMouvementModal(type, produitId = null) {
    document.getElementById('mouv_type').value     = type;
    document.getElementById('mouv_produit').value  = produitId ?? '';
    document.getElementById('mouv_quantite').value = '';
    document.getElementById('mouv_motif').value    = '';
    document.getElementById('mouv_unite').value    = '';
    document.getElementById('mouvModalTitle').textContent =
        type === 'entree' ? 'Entrée stock' : 'Sortie stock';
    document.getElementById('mouvSaveBtn').className =
        'btn px-4 ' + (type === 'entree' ? 'btn-success' : 'btn-danger');
    mouvementModal.show();
}

function quickEntree(produitId) {
    openMouvementModal('entree', produitId);
}

function saveMouvement() {
    const type     = document.getElementById('mouv_type').value;
    const produit  = document.getElementById('mouv_produit').value;
    const quantite = document.getElementById('mouv_quantite').value;
    const motif    = document.getElementById('mouv_motif').value;
    const unite    = document.getElementById('mouv_unite').value;

    if (!produit || !quantite) {
        toastr.warning('Produit et quantité obligatoires.');
        return;
    }

    document.getElementById('mouvSaveTxt').classList.add('d-none');
    document.getElementById('mouvSaveSpin').classList.remove('d-none');

    fetch(`/stocks/${type}`, {
        method: 'POST',
        headers: {
            'Content-Type':  'application/json',
            'Accept':        'application/json',
            'X-CSRF-TOKEN':  document.querySelector('meta[name="csrf-token"]').content,
        },
        body: JSON.stringify({ produit_id: produit, quantite, motif, unite }),
    })
    .then(r => r.json())
    .then(d => {
        document.getElementById('mouvSaveTxt').classList.remove('d-none');
        document.getElementById('mouvSaveSpin').classList.add('d-none');
        if (d.success) {
            mouvementModal.hide();
            toastr.success(d.message);
            setTimeout(() => location.reload(), 700);
        } else {
            toastr.error(d.message);
        }
    });
}

function openSeuilModal(stockId, seuil, unite) {
    document.getElementById('seuil_stock_id').value = stockId;
    document.getElementById('seuil_val').value      = seuil;
    document.getElementById('seuil_unite').value    = unite;
    seuilModal.show();
}

function saveSeuil() {
    const id    = document.getElementById('seuil_stock_id').value;
    const seuil = document.getElementById('seuil_val').value;
    const unite = document.getElementById('seuil_unite').value;

    fetch(`/stocks/${id}/seuil`, {
        method: 'PATCH',
        headers: {
            'Content-Type': 'application/json',
            'Accept':       'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
        },
        body: JSON.stringify({ seuil_alerte: seuil, unite }),
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) {
            seuilModal.hide();
            toastr.success(d.message);
            setTimeout(() => location.reload(), 600);
        } else {
            toastr.error(d.message);
        }
    });
}

function showHistorique(stockId) {
    document.getElementById('historiqueBody').innerHTML =
        '<div class="text-center py-4"><div class="spinner-border text-secondary"></div></div>';
    historiqueModal.show();

    fetch(`/stocks/${stockId}`, {
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(r => r.json())
    .then(d => {
        const rows = d.mouvements.map(m => {
            const icons = { entree:'bi-box-arrow-in-down text-success', sortie:'bi-box-arrow-up text-danger', ajustement:'bi-arrow-repeat text-info' };
            return `<tr>
                <td><i class="bi ${icons[m.type] ?? 'bi-circle'} me-1"></i>${m.type}</td>
                <td class="fw-bold ${m.type==='entree'?'text-success':'text-danger'}">
                    ${m.type==='entree'?'+':'−'}${m.quantite} ${d.stock.unite}
                </td>
                <td>${m.quantite_avant} → ${m.quantite_apres}</td>
                <td>${m.motif ?? '—'}</td>
                <td style="font-size:11px;color:#9299a8">${m.user?.name ?? '—'}</td>
                <td style="font-size:11px;color:#9299a8">${new Date(m.created_at).toLocaleString('fr-FR', { timeZone: 'Europe/Paris' })}</td>
            </tr>`;
        }).join('') || '<tr><td colspan="6" class="text-center text-muted py-3">Aucun mouvement</td></tr>';

        document.getElementById('historiqueBody').innerHTML = `
            <div class="d-flex justify-content-between mb-3">
                <h6 class="fw-bold mb-0">${d.produit.nom}</h6>
                <span class="badge bg-secondary-subtle text-secondary fs-6">
                    Stock actuel : ${d.stock.quantite} ${d.stock.unite}
                </span>
            </div>
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>Type</th><th>Quantité</th><th>Avant → Après</th>
                        <th>Motif</th><th>Par</th><th>Date</th>
                    </tr>
                </thead>
                <tbody>${rows}</tbody>
            </table>`;
    });
}
</script>
@endpush
