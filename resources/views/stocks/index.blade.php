@extends('layouts.app')
@section('title', 'Stock')
@section('page_title', 'Gestion du stock')
@section('breadcrumb', 'Inventaire & mouvements')

@section('content')

@php
    $formatQuantite = fn ($quantite) => rtrim(rtrim(number_format((float) $quantite, 3, ',', ' '), '0'), ',');
    $filters = request()->only(['debut', 'fin', 'type', 'produit_id']);
    $etatFilters = array_filter([
        'recherche' => $recherche,
        'alerte' => $alerteSeulement ? '1' : null,
    ], fn ($value) => $value !== null && $value !== '');
@endphp

<div class="stk">

    {{-- EN-TÊTE --}}
    <div class="stk-head">
        <div class="stk-head-title">
            <span class="stk-head-icon"><i class="bi bi-box-seam"></i></span>
            <div>
                <h2>Stock ventes</h2>
                <p class="stk-sub">Produits, seuils d'alerte et mouvements utilisés par les ventes.</p>
            </div>
        </div>
        <div class="stk-head-actions">
            <button type="button" class="stk-btn stk-btn-in" onclick="openMouvementModal('entree')">
                <i class="bi bi-plus-lg"></i> Entrée
            </button>
            <button type="button" class="stk-btn stk-btn-out" onclick="openMouvementModal('sortie')">
                <i class="bi bi-dash-lg"></i> Sortie
            </button>
        </div>
    </div>

    {{-- ALERTE --}}
    @if($alertes > 0)
    <div class="stk-alert" id="alert-banner">
        <i class="bi bi-exclamation-circle-fill"></i>
        <span><strong>{{ $alertes }} produit(s)</strong> sous le seuil d'alerte.</span>
        <a href="{{ $alerteSeulement ? route('stocks.index', ['vue' => 'stock']) : route('stocks.index', ['vue' => 'stock', 'alerte' => 1]) }}">
            {{ $alerteSeulement ? 'Afficher tous les produits' : 'Voir les produits concernés' }}
        </a>
    </div>
    @endif

    {{-- CHIFFRES CLÉS --}}
    <div class="stk-stats">
        <div class="stk-stat">
            <small>Produits suivis</small>
            <strong>{{ $stocksTotal }}</strong>
        </div>
        <div class="stk-stat is-in">
            <small>Cumul des entrées</small>
            <strong>{{ $formatQuantite($entrees) }}</strong>
        </div>
        <div class="stk-stat is-danger">
            <small>Cumul des sorties</small>
            <strong>{{ $formatQuantite($sorties) }}</strong>
        </div>
    </div>

    {{-- ONGLETS --}}
    <div class="stk-tabs" role="tablist">
        <button type="button" id="stock-tab-stock" class="stk-tab {{ $showHistory ? '' : 'active' }}" aria-pressed="{{ $showHistory ? 'false' : 'true' }}" onclick="changerVueStock('stock')">
            Stock actuel
        </button>
        <button type="button" id="stock-tab-history" class="stk-tab {{ $showHistory ? 'active' : '' }}" aria-pressed="{{ $showHistory ? 'true' : 'false' }}" onclick="changerVueStock('history')">
            Historique
        </button>
    </div>

    {{-- STOCK ACTUEL --}}
    <div class="stk-card {{ $showHistory ? 'd-none' : '' }}" id="stock-panel">
        <div class="stk-toolbar">
            <div class="stk-toolbar-tools">
                <a class="stk-btn stk-btn-ghost stk-btn-pdf"
                   href="{{ route('stocks.etat.pdf', $etatFilters) }}"
                   title="Exporter l'état du stock ventes en PDF"
                   aria-label="Exporter l'état du stock ventes en PDF">
                    <i class="bi bi-file-earmark-pdf"></i> PDF
                </a>
                <form method="GET" action="{{ route('stocks.index') }}" class="stk-search">
                    <input type="hidden" name="vue" value="stock">
                    @if($alerteSeulement)
                        <input type="hidden" name="alerte" value="1">
                    @endif
                    <i class="bi bi-search"></i>
                    <input id="stock-search" type="search" name="recherche" value="{{ $recherche }}"
                           placeholder="Rechercher un produit ou une catégorie"
                           aria-label="Rechercher dans tous les produits suivis">
                    <button type="submit" aria-label="Rechercher"><i class="bi bi-arrow-right"></i></button>
                </form>
                <span class="stk-count"><b>{{ $stocks->total() }}</b> produit(s)</span>
            </div>
        </div>

        <div class="table-responsive">
            <table class="stk-table" id="stock-table">
                <thead>
                    <tr>
                        <th>Produit</th>
                        <th>Quantité</th>
                        <th>Seuil d'alerte</th>
                        <th>Niveau</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($stocks as $s)
                    @php
                        $alerte = $s->isEnAlerte();
                        $etat   = $s->quantite <= 0 ? 'empty' : ($alerte ? 'low' : 'ok');
                        $pct    = $s->seuil_alerte > 0
                            ? min(100, max(0, round($s->quantite / ($s->seuil_alerte * 3) * 100)))
                            : 100;
                        $label  = ['empty' => 'Épuisé', 'low' => 'Stock faible', 'ok' => 'Correct'][$etat];
                    @endphp
                    <tr id="stock-row-{{ $s->id }}" class="stock-row"
                        data-alerte="{{ $alerte ? 1 : 0 }}" data-etat="{{ $etat }}"
                        data-search="{{ strtolower($s->produit->nom.' '.$s->produit->categorie->nom) }}">
                        <td>
                            <div class="stk-product">{{ $s->produit->nom }}</div>
                            <div class="stk-cat">
                                <i class="stk-dot" style="background:{{ $s->produit->categorie->couleur }}"></i>
                                {{ $s->produit->categorie->nom }}
                            </div>
                        </td>
                        <td>
                            <span class="stk-qty is-{{ $etat }}" id="qty-{{ $s->id }}">{{ $s->quantite }}</span>
                            <span class="stk-unit">{{ $s->unite }}</span>
                        </td>
                        <td class="stk-muted">{{ $s->seuil_alerte }} {{ $s->unite }}</td>
                        <td>
                            <div class="stk-level">
                                <div class="stk-bar"><span class="is-{{ $etat }}" style="width:{{ $pct }}%"></span></div>
                                <span class="stk-chip is-{{ $etat }}">{{ $label }}</span>
                            </div>
                        </td>
                        <td>
                            <div class="stk-row-actions">
                                <button class="stk-icon is-in" title="Ajouter une entrée" aria-label="Ajouter une entrée"
                                    onclick="quickEntree({{ $s->produit_id }})"><i class="bi bi-plus-lg"></i></button>
                                <button class="stk-icon" title="Voir l'historique" aria-label="Voir l'historique"
                                    onclick="showHistorique({{ $s->id }})"><i class="bi bi-clock-history"></i></button>
                                <button class="stk-icon" title="Modifier le seuil" aria-label="Modifier le seuil"
                                    data-id="{{ $s->id }}" data-seuil="{{ $s->seuil_alerte }}" data-unite="{{ $s->unite }}"
                                    onclick="openSeuilModal(this)"><i class="bi bi-sliders"></i></button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <div class="stk-empty">
                                <i class="bi bi-box-seam"></i>
                                <strong>Aucun produit suivi</strong>
                                <span>Activez « Gérer le stock » sur un produit pour le voir ici.</span>
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($stocks->hasPages())
            <div class="stk-pagination">{{ $stocks->links() }}</div>
        @endif
    </div>

    {{-- HISTORIQUE --}}
    <div class="stk-card {{ $showHistory ? '' : 'd-none' }}" id="history-panel">
        <div class="stk-history-head">
            <div>
                <h3>Historique des mouvements</h3>
                <p>Entrées, sorties et ajustements du stock utilisé par les ventes.</p>
            </div>
            <a class="stk-btn stk-btn-ghost stk-btn-pdf" href="{{ route('stocks.mouvements.pdf', $filters) }}">
                <i class="bi bi-file-earmark-pdf"></i> Exporter en PDF
            </a>
        </div>
        <form method="GET" action="{{ route('stocks.index') }}" class="stk-filters">
            <input type="hidden" name="vue" value="historique">
            <div>
                <label for="stocks-debut">Du</label>
                <input id="stocks-debut" class="form-control" type="date" name="debut" value="{{ request('debut') }}">
            </div>
            <div>
                <label for="stocks-fin">Au</label>
                <input id="stocks-fin" class="form-control" type="date" name="fin" value="{{ request('fin') }}">
            </div>
            <div>
                <label for="stocks-produit">Produit</label>
                <select id="stocks-produit" class="form-select select2-stock" name="produit_id">
                    <option value="">Tous les produits</option>
                    @foreach($produitsSuivis as $produit)
                        <option value="{{ $produit->id }}" @selected(request('produit_id') == $produit->id)>{{ $produit->nom }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="stocks-type">Type</label>
                <select id="stocks-type" class="form-select" name="type">
                    <option value="">Tous</option>
                    <option value="entree" @selected(request('type') === 'entree')>Entrée</option>
                    <option value="sortie" @selected(request('type') === 'sortie')>Sortie</option>
                    <option value="ajustement" @selected(request('type') === 'ajustement')>Ajustement</option>
                </select>
            </div>
            <div class="stk-filters-actions">
                <button class="stk-btn stk-btn-primary">Filtrer</button>
                <a href="{{ route('stocks.index') }}" class="stk-btn stk-btn-ghost">Réinitialiser</a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="stk-table stk-history">
                <thead>
                    <tr>
                        <th>Date</th><th>Produit</th><th>Type</th><th>Quantité</th>
                        <th>Avant → Après</th><th>Motif</th><th>Utilisateur</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($mouvements as $m)
                    <tr>
                        <td>
                            <div>{{ $m->created_at->format('d/m/Y') }}</div>
                            <div class="stk-time">{{ $m->created_at->format('H:i') }}</div>
                        </td>
                        <td class="stk-product">{{ $m->stock->produit->nom }}</td>
                        <td><span class="stk-chip is-{{ $m->type }}">{{ ucfirst($m->type) }}</span></td>
                        <td class="stk-move {{ $m->type }}">
                            {{ $m->type === 'entree' ? '+' : ($m->type === 'sortie' ? '−' : '') }}{{ $m->quantite }} {{ $m->stock->unite }}
                        </td>
                        <td class="stk-muted">{{ $m->quantite_avant }} → {{ $m->quantite_apres }}</td>
                        <td class="stk-muted stk-reason">{{ $m->motif ?: '—' }}</td>
                        <td class="stk-muted">{{ $m->user->name ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7"><div class="stk-empty compact"><span>Aucun mouvement pour ces filtres.</span></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($mouvements->hasPages())
            <div class="stk-pagination">{{ $mouvements->links() }}</div>
        @endif
    </div>
</div>

{{-- MODAL ENTRÉE / SORTIE --}}
<div class="modal fade stk-modal" id="mouvementModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="mouvModalTitle">Entrée stock</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="mouv_type">
                <div class="mb-3">
                    <label class="form-label">Produit <span class="text-danger">*</span></label>
                    <select id="mouv_produit" class="form-select select2-stock" onchange="prefillUnite()">
                        <option value="">Choisir un produit…</option>
                        @foreach($stocksPourMouvement as $s)
                            <option value="{{ $s->produit_id }}" data-unite="{{ $s->unite }}">
                                {{ $s->produit->nom }} (stock : {{ $s->quantite }} {{ $s->unite }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label">Quantité <span class="text-danger">*</span></label>
                        <input type="number" id="mouv_quantite" class="form-control" placeholder="0" min="0.001" step="0.001">
                    </div>
                    <div class="col-6">
                        <label class="form-label">Unité</label>
                        <input type="text" id="mouv_unite" class="form-control" placeholder="kg, L, unité…">
                    </div>
                </div>
                <div>
                    <label class="form-label">Motif</label>
                    <input type="text" id="mouv_motif" class="form-control" placeholder="Livraison fournisseur, casse, inventaire…">
                </div>
            </div>
            <div class="modal-footer">
                <button class="stk-btn stk-btn-ghost" data-bs-dismiss="modal">Annuler</button>
                <button class="stk-btn stk-btn-primary" id="mouvSaveBtn" onclick="saveMouvement()">
                    <span id="mouvSaveTxt">Enregistrer</span>
                    <span id="mouvSaveSpin" class="spinner-border spinner-border-sm d-none"></span>
                </button>
            </div>
        </div>
    </div>
</div>

{{-- MODAL SEUIL --}}
<div class="modal fade stk-modal" id="seuilModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Paramètres du stock</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="seuil_stock_id">
                <div class="mb-3">
                    <label class="form-label">Seuil d'alerte</label>
                    <input type="number" id="seuil_val" class="form-control" min="0" step="0.1">
                </div>
                <div>
                    <label class="form-label">Unité</label>
                    <input type="text" id="seuil_unite" class="form-control" placeholder="kg, L, unité…">
                </div>
            </div>
            <div class="modal-footer">
                <button class="stk-btn stk-btn-ghost" data-bs-dismiss="modal">Annuler</button>
                <button class="stk-btn stk-btn-primary" onclick="saveSeuil()">Enregistrer</button>
            </div>
        </div>
    </div>
</div>

{{-- MODAL HISTORIQUE D'UN PRODUIT --}}
<div class="modal fade stk-modal" id="historiqueModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Historique des mouvements</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body" id="historiqueBody">
                <div class="text-center py-4"><div class="spinner-border text-secondary"></div></div>
            </div>
        </div>
    </div>
</div>

@endsection

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
<style>
.stk{
    --ink:#1f2937; --muted:#6b7280; --faint:#9ca3af; --line:#e5e7eb; --soft:#f9fafb;
    --accent:#f59e0b; --accent-soft:#fffbeb;
    --ok:#15803d; --ok-soft:#ecfdf3;
    --warn:#b45309; --warn-soft:#fffbeb;
    --danger:#b91c1c; --danger-soft:#fef2f2;
    --info:#1d4ed8; --info-soft:#eff6ff;
    color:var(--ink);
}

/* En-tête */
.stk-head{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:18px}
.stk-head-title{display:flex;align-items:center;gap:13px}
.stk-head-icon{display:grid;place-items:center;width:48px;height:48px;border-radius:13px;background:#fffbeb;color:#d98b05;font-size:21px}
.stk-head h2{margin:0 0 4px;color:var(--ink);font-size:21px;font-weight:700;letter-spacing:-.5px}
.stk-sub{margin:0;color:var(--muted);font-size:14px}
.stk-head-actions{display:flex;gap:8px}

/* Boutons */
.stk-btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;height:38px;padding:0 15px;border:1px solid var(--line);border-radius:9px;background:#fff;color:var(--ink);font-size:13px;font-weight:600;text-decoration:none;cursor:pointer;transition:background .15s,border-color .15s}
.stk-btn:hover{background:var(--soft);color:var(--ink)}
.stk-btn:focus-visible,.stk-icon:focus-visible,.stk-tab:focus-visible{outline:2px solid var(--accent);outline-offset:2px}
.stk-btn-in{background:var(--ok);border-color:var(--ok);color:#fff}.stk-btn-in:hover{background:#166534;color:#fff}
.stk-btn-out{background:#fff;border-color:#fecaca;color:var(--danger)}.stk-btn-out:hover{background:var(--danger-soft);color:var(--danger)}
.stk-btn-primary{background:var(--accent);border-color:var(--accent);color:#fff}.stk-btn-primary:hover{background:#d98b05;color:#fff}
.stk-btn-ghost{color:var(--muted)}
.stk-btn.is-in{background:var(--ok);border-color:var(--ok);color:#fff}
.stk-btn.is-out{background:var(--danger);border-color:var(--danger);color:#fff}
.stk-btn-pdf{height:34px;padding:0 10px;font-size:11px;white-space:nowrap}

/* Alerte */
.stk-alert{display:flex;align-items:center;flex-wrap:wrap;gap:8px 10px;margin-bottom:18px;padding:12px 16px;border:1px solid #fde68a;border-radius:12px;background:var(--warn-soft);color:var(--warn);font-size:14px}
.stk-alert i{font-size:16px}
.stk-alert a{margin-left:auto;color:var(--warn);font-weight:600;font-size:13px}
.stk-alert.is-filtering{background:var(--accent-soft);border-color:#c7d2fe;color:var(--accent)}
.stk-alert.is-filtering a{color:var(--accent)}

/* Chiffres clés */
.stk-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-bottom:22px}
.stk-stat{padding:15px 18px;border:1px solid var(--line);border-radius:12px;background:#fff}
.stk-stat small{display:block;margin-bottom:4px;color:var(--muted);font-size:12px}
.stk-stat strong{font-size:24px;font-weight:700;line-height:1.1}
.stk-stat.is-in strong{color:var(--ok)}
.stk-stat.is-danger strong{color:var(--danger)}

/* Onglets */
.stk-tabs{display:flex;gap:5px;width:max-content;margin-bottom:14px;padding:4px;border:1px solid var(--line);border-radius:10px;background:#fff}
.stk-tab{padding:8px 14px;border:0;border-radius:8px;background:transparent;color:var(--muted);font-size:13px;font-weight:600}
.stk-tab:hover{color:var(--ink)}
.stk-tab.active{background:var(--accent-soft);color:#a16207}

/* Carte */
.stk-card{border:1px solid var(--line);border-radius:13px;background:#fff;overflow:hidden}
.stk-toolbar{display:flex;align-items:center;justify-content:flex-end;gap:12px;padding:14px 18px;border-bottom:1px solid var(--line)}
.stk-toolbar-tools{display:flex;align-items:center;gap:9px;width:100%}
.stk-search{display:flex;align-items:center;gap:9px;width:min(100%,360px);margin:0;padding:0 12px;height:38px;border:1px solid var(--line);border-radius:9px;background:var(--soft);color:var(--faint)}
.stk-search:focus-within{border-color:var(--accent);background:#fff;box-shadow:0 0 0 3px var(--accent-soft)}
.stk-search input{flex:1;min-width:0;border:0;outline:0;background:transparent;color:var(--ink);font-size:13px}
.stk-search button{display:grid;place-items:center;width:28px;height:28px;border:0;border-radius:7px;background:#fffbeb;color:#a16207}
.stk-toolbar-tools .stk-search{flex:1;margin-left:auto}
.stk-count{color:var(--muted);font-size:13px;white-space:nowrap}
.stk-count b{color:var(--ink)}
.stk-history-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:17px 18px;border-bottom:1px solid var(--line)}
.stk-history-head h3{margin:0;font-size:14px;font-weight:700}
.stk-history-head p{margin:4px 0 0;color:var(--muted);font-size:11px}

/* Tableaux */
.stk-table{width:100%;margin:0;border-collapse:collapse;font-size:14px}
.stk-table th{padding:11px 18px;background:var(--soft);border-bottom:1px solid var(--line);color:var(--muted);font-size:12px;font-weight:600;text-align:left;white-space:nowrap}
.stk-table th.text-end{text-align:right}
.stk-table td{padding:14px 18px;border-bottom:1px solid #f1f3f5;vertical-align:middle}
.stk-table tbody tr:last-child td{border-bottom:0}
.stk-table tbody tr:hover{background:#fcfcfd}
.stk-table tr[data-alerte="1"]{box-shadow:inset 3px 0 0 #f59e0b}
.stk-table tr[data-alerte="1"][data-etat="empty"]{box-shadow:inset 3px 0 0 #ef4444}
.stk-product{font-weight:600;color:var(--ink)}
.stk-cat{display:flex;align-items:center;gap:6px;margin-top:2px;color:var(--muted);font-size:12px}
.stk-dot{width:8px;height:8px;border-radius:50%;flex:none}
.stk-muted{color:var(--muted)}
.stk-qty{font-size:17px;font-weight:700}
.stk-qty.is-low{color:var(--warn)}.stk-qty.is-empty{color:var(--danger)}
.stk-unit{margin-left:4px;color:var(--faint);font-size:12px}

/* Niveau */
.stk-level{display:flex;align-items:center;gap:12px}
.stk-bar{width:90px;height:6px;border-radius:6px;background:#eef0f3;overflow:hidden;flex:none}
.stk-bar span{display:block;height:100%;border-radius:6px}
.stk-bar .is-ok{background:#22c55e}.stk-bar .is-low{background:#f59e0b}.stk-bar .is-empty{background:#ef4444}

/* Pastilles de statut */
.stk-chip{display:inline-block;padding:3px 10px;border-radius:20px;font-size:12px;font-weight:600;white-space:nowrap}
.stk-chip.is-ok,.stk-chip.is-entree{background:var(--ok-soft);color:var(--ok)}
.stk-chip.is-low{background:var(--warn-soft);color:var(--warn)}
.stk-chip.is-empty,.stk-chip.is-sortie{background:var(--danger-soft);color:var(--danger)}
.stk-chip.is-ajustement{background:var(--info-soft);color:var(--info)}

/* Actions de ligne */
.stk-row-actions{display:flex;justify-content:flex-end;gap:6px}
.stk-icon{display:grid;place-items:center;width:32px;height:32px;border:1px solid var(--line);border-radius:8px;background:#fff;color:var(--muted);font-size:14px;transition:background .15s,color .15s,border-color .15s}
.stk-icon:hover{background:var(--accent-soft);border-color:#c7d2fe;color:var(--accent)}
.stk-icon.is-in{color:var(--ok);border-color:#bbf7d0;background:var(--ok-soft)}
.stk-icon.is-in:hover{background:#dcfce7;border-color:#86efac;color:var(--ok)}

/* États vides */
.stk-empty{display:flex;flex-direction:column;align-items:center;gap:4px;padding:44px 16px;color:var(--muted);text-align:center;font-size:13px}
.stk-empty i{font-size:30px;color:#d1d5db;margin-bottom:6px}
.stk-empty strong{color:var(--ink);font-size:14px}
.stk-empty.compact{padding:28px 16px}

/* Historique */
.stk-filters{display:grid;grid-template-columns:1fr 1fr 1.5fr 1fr auto;gap:12px;align-items:end;padding:16px 18px;border-bottom:1px solid var(--line);background:var(--soft)}
.stk-filters label{display:block;margin-bottom:5px;color:var(--muted);font-size:12px;font-weight:600}
.stk-filters .form-control,.stk-filters .form-select{height:38px;border-color:var(--line);border-radius:9px;font-size:13px}
.stk-filters-actions{display:flex;gap:8px}
.stk-time{margin-top:1px;color:var(--faint);font-size:12px}
.stk-move{font-weight:700;white-space:nowrap}
.stk-move.entree{color:var(--ok)}.stk-move.sortie{color:var(--danger)}.stk-move.ajustement{color:var(--info)}
.stk-reason{max-width:220px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.stk-pagination{padding:12px 18px;border-top:1px solid var(--line)}
.stk-pagination:empty,.stk-pagination nav:empty{display:none}
.stk-pagination .pagination{margin:0;justify-content:flex-end}

/* Fenêtres modales */
.stk-modal{--ink:#1f2937;--muted:#6b7280;--line:#e5e7eb;--soft:#f9fafb;--accent:#4f46e5;--accent-soft:#eef2ff;--ok:#15803d;--danger:#b91c1c;--danger-soft:#fef2f2}
.stk-modal .modal-content{border:0;border-radius:16px;box-shadow:0 20px 50px rgba(17,24,39,.18)}
.stk-modal .modal-header{border:0;padding:17px 22px 8px;border-radius:16px 16px 0 0;background:#fffbeb;color:var(--ink)}
.stk-modal .modal-title{font-size:17px;font-weight:700}
.stk-modal .modal-body{padding:14px 22px}
.stk-modal .modal-footer{border:0;padding:6px 22px 20px}
.stk-modal .form-label{margin-bottom:5px;color:var(--muted);font-size:13px;font-weight:600}
.stk-modal .form-control,.stk-modal .form-select{height:40px;border-color:var(--line);border-radius:9px;font-size:14px}
.stk-modal .form-control:focus,.stk-modal .form-select:focus{border-color:var(--accent);box-shadow:0 0 0 3px var(--accent-soft)}
.stk-modal .table{font-size:13px}
.stk-modal.is-sortie .modal-header{background:#c74646;color:#fff}
.stk-modal.is-sortie .modal-title{color:#fff}
.stk-modal.is-sortie .btn-close{filter:brightness(0) invert(1)}
.stk-modal.is-sortie .modal-footer .stk-btn.is-out{background:#c74646;border-color:#c74646}
.stk .select2-container{width:100%!important}
.stk .select2-container--default .select2-selection--single{height:38px;border-color:var(--line);border-radius:9px}
.stk .select2-container--default .select2-selection--single .select2-selection__rendered{padding:4px 10px;color:var(--ink);font-size:13px;line-height:28px}
.stk .select2-container--default .select2-selection--single .select2-selection__arrow{top:5px}
.select2-dropdown{border-color:var(--line);border-radius:8px;font-size:13px}
.select2-container--default .select2-results__option--highlighted[aria-selected]{background:#d98b05}

@media(max-width:900px){
    .stk-stats{grid-template-columns:repeat(2,minmax(0,1fr))}
    .stk-filters{grid-template-columns:repeat(2,minmax(0,1fr))}
    .stk-filters>div:nth-child(4),.stk-filters-actions{grid-column:span 2}
}
@media(max-width:600px){
    .stk-head{flex-direction:column;align-items:stretch}
    .stk-head-actions .stk-btn{flex:1}
    .stk-toolbar{flex-direction:column;align-items:stretch}
    .stk-toolbar-tools{flex-wrap:wrap}
    .stk-toolbar-tools .stk-search{order:3;flex-basis:100%;max-width:none}
    .stk-history-head{align-items:flex-start;flex-direction:column}
    .stk-level .stk-bar{display:none}
    .stk-table th,.stk-table td{padding-left:12px;padding-right:12px}
    .stk-history{min-width:720px}
}
@media(prefers-reduced-motion:reduce){.stk *{transition:none!important}}
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
const mouvementModal  = new bootstrap.Modal('#mouvementModal');
const seuilModal      = new bootstrap.Modal('#seuilModal');
const historiqueModal = new bootstrap.Modal('#historiqueModal');
const stkCsrf = () => document.querySelector('meta[name="csrf-token"]').content;
const stkEsc  = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

$('#stocks-produit').select2({ width: '100%' });
$('#mouv_produit').select2({
    width: '100%',
    dropdownParent: $('#mouvementModal'),
    placeholder: 'Choisir un produit'
});

function changerVueStock(vue) {
    const stock = vue === 'stock';
    document.getElementById('stock-panel').classList.toggle('d-none', !stock);
    document.getElementById('history-panel').classList.toggle('d-none', stock);
    document.getElementById('stock-tab-stock').classList.toggle('active', stock);
    document.getElementById('stock-tab-history').classList.toggle('active', !stock);
    document.getElementById('stock-tab-stock').setAttribute('aria-pressed', String(stock));
    document.getElementById('stock-tab-history').setAttribute('aria-pressed', String(!stock));

    const url = new URL(window.location.href);
    url.searchParams.set('vue', stock ? 'stock' : 'historique');
    window.history.replaceState({}, '', url);
}

function prefillUnite() {
    const opt = document.getElementById('mouv_produit').selectedOptions[0];
    document.getElementById('mouv_unite').value = opt?.dataset.unite ?? '';
}

function openMouvementModal(type, produitId = null) {
    document.getElementById('mouv_type').value     = type;
    $('#mouv_produit').val(produitId ?? '').trigger('change');
    document.getElementById('mouv_quantite').value = '';
    document.getElementById('mouv_motif').value    = '';
    document.getElementById('mouvementModal').classList.toggle('is-sortie', type === 'sortie');
    prefillUnite();
    document.getElementById('mouvModalTitle').textContent = type === 'entree' ? 'Entrée stock' : 'Sortie stock';
    document.getElementById('mouvSaveBtn').className = 'stk-btn ' + (type === 'entree' ? 'is-in' : 'is-out');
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

    const reset = () => {
        document.getElementById('mouvSaveTxt').classList.remove('d-none');
        document.getElementById('mouvSaveSpin').classList.add('d-none');
    };
    document.getElementById('mouvSaveTxt').classList.add('d-none');
    document.getElementById('mouvSaveSpin').classList.remove('d-none');

    fetch(`/stocks/${type}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': stkCsrf() },
        body: JSON.stringify({ produit_id: produit, quantite, motif, unite }),
    })
    .then(r => r.json())
    .then(d => {
        reset();
        if (d.success) {
            mouvementModal.hide();
            toastr.success(d.message);
            setTimeout(() => location.reload(), 700);
        } else {
            toastr.error(d.message);
        }
    })
    .catch(() => { reset(); toastr.error('Une erreur est survenue. Réessayez.'); });
}

function openSeuilModal(btn) {
    document.getElementById('seuil_stock_id').value = btn.dataset.id;
    document.getElementById('seuil_val').value      = btn.dataset.seuil;
    document.getElementById('seuil_unite').value    = btn.dataset.unite;
    seuilModal.show();
}

function saveSeuil() {
    const id    = document.getElementById('seuil_stock_id').value;
    const seuil = document.getElementById('seuil_val').value;
    const unite = document.getElementById('seuil_unite').value;

    fetch(`/stocks/${id}/seuil`, {
        method: 'PATCH',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': stkCsrf() },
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
    })
    .catch(() => toastr.error('Une erreur est survenue. Réessayez.'));
}

function showHistorique(stockId) {
    const body = document.getElementById('historiqueBody');
    body.innerHTML = '<div class="text-center py-4"><div class="spinner-border text-secondary"></div></div>';
    historiqueModal.show();

    fetch(`/stocks/${stockId}`, {
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(r => r.json())
    .then(d => {
        const sign = { entree: '+', sortie: '−', ajustement: '' };
        const rows = d.mouvements.map(m => `
            <tr>
                <td><span class="stk-chip is-${stkEsc(m.type)}">${stkEsc(m.type.charAt(0).toUpperCase() + m.type.slice(1))}</span></td>
                <td class="stk-move ${stkEsc(m.type)}">${sign[m.type] ?? ''}${stkEsc(m.quantite)} ${stkEsc(d.stock.unite)}</td>
                <td class="stk-muted">${stkEsc(m.quantite_avant)} → ${stkEsc(m.quantite_apres)}</td>
                <td class="stk-muted">${stkEsc(m.motif ?? '—')}</td>
                <td class="stk-muted">${stkEsc(m.user?.name ?? '—')}</td>
                <td class="stk-muted">${new Date(m.created_at).toLocaleString('fr-FR', { timeZone: 'Africa/Porto-Novo', dateStyle: 'short', timeStyle: 'short' })}</td>
            </tr>`).join('')
            || '<tr><td colspan="6" class="text-center text-muted py-3">Aucun mouvement</td></tr>';

        body.innerHTML = `
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0">${stkEsc(d.produit.nom)}</h6>
                <span class="stk-chip is-ajustement">Stock actuel : ${stkEsc(d.stock.quantite)} ${stkEsc(d.stock.unite)}</span>
            </div>
            <div class="table-responsive">
                <table class="stk-table">
                    <thead><tr><th>Type</th><th>Quantité</th><th>Avant → Après</th><th>Motif</th><th>Par</th><th>Date</th></tr></thead>
                    <tbody>${rows}</tbody>
                </table>
            </div>`;
    })
    .catch(() => { body.innerHTML = '<p class="text-center text-muted py-3 mb-0">Impossible de charger l\'historique.</p>'; });
}
</script>
@endpush