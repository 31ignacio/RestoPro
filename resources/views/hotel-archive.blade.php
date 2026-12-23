@extends('layouts.app')
@section('title', 'Archives des séjours')
@section('page_title', 'Archives Hébergement')
@section('breadcrumb', 'Séjours clôturés')

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700&family=Instrument+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
/* ═══════════ TOKENS (identiques à la Réception) ═══════════ */
.rcp {
    --rcp-card:   var(--bs-body-bg, #fff);
    --rcp-soft:   var(--bs-tertiary-bg, #f5f7f7);
    --rcp-line:   var(--bs-border-color, #e3e8e8);
    --rcp-ink:    var(--bs-body-color, #16282c);
    --rcp-mute:   var(--bs-secondary-color, #66787c);
    --rcp-accent: #0f766e;
    --rcp-accent-strong: #0b5f59;
    --rcp-green:  #15803d;
    --rcp-red:    #b91c1c;
    --rcp-amber:  #b45309;
    --rcp-r:      14px;
    --rcp-r-sm:   10px;
    --rcp-gap:    clamp(.75rem, .5rem + 1vw, 1.5rem);
    --rcp-pad:    clamp(.85rem, .7rem + .6vw, 1.25rem);
    --rcp-display: 'Bricolage Grotesque', 'Instrument Sans', system-ui, sans-serif;
    font-family: 'Instrument Sans', system-ui, -apple-system, 'Segoe UI', sans-serif;
    color: var(--rcp-ink); padding: .25rem 0 3.5rem;
}
.rcp .min-w-0 { min-width: 0; }
.rcp :is(a, button, input, select):focus-visible { outline: 2px solid var(--rcp-accent); outline-offset: 2px; }

/* ═══════════ EN-TÊTE ═══════════ */
.rcp-head {
    display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between;
    gap: .9rem 1.25rem; margin: .25rem 0 var(--rcp-gap);
}
.rcp-eyebrow { font-size: .74rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--rcp-accent); margin-bottom: .3rem; }
.rcp-title {
    font-family: var(--rcp-display); font-weight: 700; margin: 0;
    font-size: clamp(1.5rem, 1.1rem + 1.6vw, 2.2rem); letter-spacing: -.03em; line-height: 1.08;
}
.rcp-sub { color: var(--rcp-mute); margin: .3rem 0 0; font-size: clamp(.88rem, .84rem + .15vw, .96rem); }
.rcp-back { display: inline-flex; align-items: center; gap: .45rem; font-weight: 600; min-height: 40px; }
@media (max-width: 575.98px) { .rcp-back { width: 100%; justify-content: center; min-height: 46px; } }

/* ═══════════ CHIFFRES ═══════════ */
.rcp-board { border: 1px solid var(--rcp-line); border-radius: var(--rcp-r); background: var(--rcp-card); overflow: hidden; margin-bottom: var(--rcp-gap); }
.rcp-ledger { display: grid; gap: 1px; background: var(--rcp-line); grid-template-columns: repeat(auto-fit, minmax(min(100%, 170px), 1fr)); }
.rcp-ledger-item { padding: .95rem var(--rcp-pad); min-width: 0; background: var(--rcp-card); }
.rcp-ledger-lbl { font-size: .82rem; color: var(--rcp-mute); font-weight: 500; }
.rcp-ledger-val {
    font-family: var(--rcp-display); font-weight: 700; letter-spacing: -.02em; margin-top: .25rem;
    font-size: clamp(1.25rem, 1rem + 1vw, 1.8rem); line-height: 1.15;
    font-variant-numeric: tabular-nums; overflow-wrap: anywhere;
}
.rcp-ledger-val small { font-family: 'Instrument Sans', sans-serif; font-size: .5em; font-weight: 600; color: var(--rcp-mute); margin-left: .2rem; }
.rcp-ledger-val.is-ok  { color: var(--rcp-green); }
.rcp-ledger-val.is-due { color: var(--rcp-red); }

/* ═══════════ PANNEAUX ═══════════ */
.rcp-panel {
    background: var(--rcp-card); border: 1px solid var(--rcp-line); border-radius: var(--rcp-r);
    overflow: hidden; container-type: inline-size; container-name: rcp-panel;
}
.rcp-panel + .rcp-panel { margin-top: var(--rcp-gap); }
.rcp-panel-head {
    display: flex; align-items: center; justify-content: space-between; gap: .75rem;
    padding: .8rem var(--rcp-pad); border-bottom: 1px solid var(--rcp-line);
}
.rcp-panel-title { font-family: var(--rcp-display); font-size: 1.02rem; font-weight: 700; margin: 0; letter-spacing: -.01em; }
.rcp-count {
    font-size: .78rem; font-weight: 700; padding: .15rem .6rem; border-radius: 999px; flex-shrink: 0;
    background: color-mix(in srgb, var(--rcp-accent) 12%, transparent); color: var(--rcp-accent);
}
.rcp-panel-body { padding: var(--rcp-pad); }
.rcp-panel-foot {
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .6rem 1rem;
    padding: .75rem var(--rcp-pad); border-top: 1px solid var(--rcp-line);
}
.rcp-panel-foot .pagination { flex-wrap: wrap; margin: 0; }
.rcp-panel-foot nav { overflow-x: auto; max-width: 100%; }

/* ═══════════ FILTRES ═══════════ */
.rcp-filters { display: grid; gap: .85rem; grid-template-columns: repeat(auto-fit, minmax(min(100%, 150px), 1fr)); align-items: end; }
.rcp-filters .rcp-f-search { grid-column: span 2; }
@media (max-width: 575.98px) { .rcp-filters .rcp-f-search { grid-column: 1 / -1; } }
.rcp-filters .form-label { font-size: .82rem; font-weight: 600; margin-bottom: .3rem; }
.rcp-filters .form-control, .rcp-filters .form-select { min-height: 42px; }
.rcp-f-actions { display: flex; gap: .5rem; }
.rcp-f-actions .btn { min-height: 42px; display: inline-flex; align-items: center; justify-content: center; gap: .4rem; font-weight: 600; }
.rcp-btn-primary { background: var(--rcp-accent); border-color: var(--rcp-accent); color: #fff; }
.rcp-btn-primary:hover, .rcp-btn-primary:focus { background: var(--rcp-accent-strong); border-color: var(--rcp-accent-strong); color: #fff; }
.rcp-note { font-size: .82rem; color: var(--rcp-mute); margin-top: .8rem; }
@media (max-width: 575.98px) {
    .rcp .form-control, .rcp .form-select { font-size: 16px; }
    .rcp-f-actions .btn:first-child { flex: 1; }
}

/* ═══════════ TABLEAU → FICHES ═══════════ */
.rcp-table { width: 100%; border-collapse: collapse; font-size: .9rem; }
.rcp-table th {
    font-size: .78rem; font-weight: 600; color: var(--rcp-mute); background: var(--rcp-soft);
    padding: .6rem .9rem; text-align: left; white-space: nowrap; border-bottom: 1px solid var(--rcp-line);
}
.rcp-table td { padding: .75rem .9rem; border-bottom: 1px solid var(--rcp-line); vertical-align: middle; }
.rcp-table tbody tr:last-child td { border-bottom: 0; }
.rcp-table tbody tr:hover td { background: var(--rcp-soft); }
.rcp-table .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
.rcp-empty-cell { text-align: center; color: var(--rcp-mute); padding: 2.5rem 1rem !important; }
.rcp-due { color: var(--rcp-red); font-weight: 700; }
.rcp-ok  { color: var(--rcp-green); font-weight: 600; }
.rcp-strong { font-weight: 700; overflow-wrap: anywhere; }
.rcp-meta { font-size: .8rem; color: var(--rcp-mute); line-height: 1.35; }
.rcp-nowrap { white-space: nowrap; }

.rcp-client { display: flex; align-items: center; gap: .7rem; min-width: 0; }
.rcp-av {
    width: 38px; height: 38px; border-radius: 50%; flex-shrink: 0; display: grid; place-items: center;
    background: color-mix(in srgb, var(--rcp-accent) 12%, transparent); color: var(--rcp-accent); font-weight: 700; font-size: .9rem;
}
.rcp-chip {
    display: inline-flex; align-items: center; gap: .3rem; font-size: .76rem; font-weight: 700;
    padding: .18rem .62rem; border-radius: 999px; white-space: nowrap;
}
.chip-green { background: color-mix(in srgb, var(--rcp-green) 13%, transparent); color: var(--rcp-green); }
.chip-amber { background: color-mix(in srgb, #d97706 16%, transparent); color: var(--rcp-amber); }
.chip-slate { background: var(--rcp-soft); color: var(--rcp-ink); border: 1px solid var(--rcp-line); }

.rcp-invoices { display: flex; flex-direction: column; gap: .25rem; align-items: flex-start; }
.rcp-invoice-link {
    display: inline-flex; align-items: center; gap: .35rem; font-size: .82rem; font-weight: 600;
    color: var(--rcp-accent); text-decoration: none; padding: .12rem .5rem; border-radius: 6px;
    border: 1px solid var(--rcp-line); background: var(--rcp-card);
}
.rcp-invoice-link:hover { border-color: var(--rcp-accent); color: var(--rcp-accent-strong); }

@container rcp-panel (max-width: 820px) {
    .rcp-table thead { display: none; }
    .rcp-table, .rcp-table tbody, .rcp-table tr, .rcp-table td { display: block; width: 100%; }
    .rcp-table tbody tr {
        width: auto; margin: .7rem; padding: .1rem .95rem .45rem;
        border: 1px solid var(--rcp-line); border-radius: var(--rcp-r-sm); background: var(--rcp-card);
    }
    .rcp-table tbody tr:hover td { background: transparent; }
    .rcp-table td {
        display: flex; align-items: center; justify-content: space-between; gap: 1rem;
        padding: .5rem 0; border-bottom: 1px dashed var(--rcp-line); text-align: right;
    }
    .rcp-table td::before {
        content: attr(data-label); flex-shrink: 0; text-align: left;
        font-size: .78rem; font-weight: 600; color: var(--rcp-mute);
    }
    .rcp-table td:last-child { border-bottom: 0; }
    .rcp-table td.rcp-cell-main { justify-content: flex-start; text-align: left; padding-top: .85rem; border-bottom: 1px solid var(--rcp-line); }
    .rcp-table td.rcp-cell-main::before { display: none; }
    .rcp-invoices { align-items: flex-end; }
    .rcp-table tbody tr.rcp-empty-row { margin: 0; padding: 0; border: 0; border-radius: 0; background: transparent; }
    .rcp-table td.rcp-empty-cell { display: block; text-align: center; border: 0; }
    .rcp-table td.rcp-empty-cell::before { display: none; }
}
@media (prefers-reduced-motion: reduce) { .rcp * { transition: none !important; } }
</style>
@endpush

@section('content')
@php
    $fmt = fn ($v) => number_format((float) $v, 0, ',', "\u{00A0}");
@endphp

<div class="rcp">
<div class="container-fluid">

    {{-- ═══════════ EN-TÊTE ═══════════ --}}
    <header class="rcp-head">
        <div class="min-w-0">
            <div class="rcp-eyebrow">Hébergement</div>
            <h1 class="rcp-title">Archives des séjours clôturés</h1>
            <p class="rcp-sub">Séjours des jours précédents, statistiques selon les filtres</p>
        </div>
        <a href="{{ route('hotel.reception') }}" class="btn btn-outline-secondary rcp-back">
            <i class="bi bi-arrow-left"></i> Retour à la réception
        </a>
    </header>

    {{-- ═══════════ STATISTIQUES ═══════════ --}}
    <section class="rcp-board" aria-label="Statistiques selon les filtres">
        <div class="rcp-ledger">
            <div class="rcp-ledger-item">
                <div class="rcp-ledger-lbl">Séjours trouvés</div>
                <div class="rcp-ledger-val">{{ number_format((int) $stats->sejours, 0, ',', "\u{00A0}") }}</div>
            </div>
            <div class="rcp-ledger-item">
                <div class="rcp-ledger-lbl">Montant facturé</div>
                <div class="rcp-ledger-val">{{ $fmt($stats->factures) }}<small>F</small></div>
            </div>
            <div class="rcp-ledger-item">
                <div class="rcp-ledger-lbl">Encaissé net</div>
                <div class="rcp-ledger-val is-ok">{{ $fmt($stats->encaisse) }}<small>F</small></div>
            </div>
            <div class="rcp-ledger-item">
                <div class="rcp-ledger-lbl">Solde restant dû</div>
                <div class="rcp-ledger-val {{ (float) $stats->du > 0 ? 'is-due' : '' }}">{{ $fmt($stats->du) }}<small>F</small></div>
            </div>
        </div>
    </section>

    {{-- ═══════════ FILTRES ═══════════ --}}
    <section class="rcp-panel" aria-label="Filtres">
        <div class="rcp-panel-body">
            <form method="GET" action="{{ route('hotel.archive') }}" class="rcp-filters">
                <div>
                    <label class="form-label" for="fDebut">Du</label>
                    <input id="fDebut" type="date" name="debut" class="form-control" value="{{ $debut ?? '' }}">
                </div>
                <div>
                    <label class="form-label" for="fFin">Au</label>
                    <input id="fFin" type="date" name="fin" class="form-control" value="{{ $fin }}" max="{{ today()->subDay()->format('Y-m-d') }}">
                </div>
                <div class="rcp-f-search">
                    <label class="form-label" for="fQ">Client, téléphone, chambre ou référence</label>
                    <input id="fQ" type="search" name="q" class="form-control" value="{{ $filters['q'] ?? '' }}" placeholder="Ex. Awa, 101, SEJ-…">
                </div>
                <div>
                    <label class="form-label" for="fSolde">État du solde</label>
                    <select id="fSolde" name="solde" class="form-select">
                        <option value="tous" @selected(($filters['solde'] ?? 'tous') === 'tous')>Tous</option>
                        <option value="du" @selected(($filters['solde'] ?? '') === 'du')>Reste dû</option>
                        <option value="paye" @selected(($filters['solde'] ?? '') === 'paye')>Soldé</option>
                    </select>
                </div>
                <div class="rcp-f-actions">
                    <button class="btn rcp-btn-primary"><i class="bi bi-funnel"></i> Filtrer</button>
                    <a href="{{ route('hotel.archive') }}" class="btn btn-light" title="Effacer les filtres" aria-label="Effacer les filtres">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </form>
            <div class="rcp-note">Les départs du jour restent sur la page Réception.</div>
        </div>
    </section>

    {{-- ═══════════ LISTE ═══════════ --}}
    <section class="rcp-panel">
        <div class="rcp-panel-head">
            <h2 class="rcp-panel-title">Séjours clôturés</h2>
            <span class="rcp-count">{{ $stays->total() }}</span>
        </div>

        <table class="rcp-table">
            <thead>
                <tr>
                    <th scope="col">Client / séjour</th>
                    <th scope="col">Départ</th>
                    <th scope="col">Chambre</th>
                    <th scope="col">Factures</th>
                    <th scope="col" class="num">Facturé</th>
                    <th scope="col" class="num">Encaissé net</th>
                    <th scope="col" class="num">Dû</th>
                    <th scope="col">État</th>
                </tr>
            </thead>
            <tbody>
                @forelse($stays as $stay)
                    @php
                        $billed = (float) ($stay->factures_total ?? 0);
                        $paid   = (float) ($stay->paiements_total ?? 0) - (float) ($stay->remboursements_total ?? 0);
                        $due    = max(0, $billed - $paid);
                    @endphp
                    <tr>
                        <td class="rcp-cell-main" data-label="Client">
                            <div class="rcp-client">
                                <span class="rcp-av">{{ mb_strtoupper(mb_substr($stay->customer->nom ?? '?', 0, 1)) }}</span>
                                <div class="min-w-0">
                                    <div class="rcp-strong">{{ $stay->customer->nom }}</div>
                                    <div class="rcp-meta">{{ $stay->reference }} · {{ $stay->nuits }} nuit(s)</div>
                                </div>
                            </div>
                        </td>
                        <td class="rcp-nowrap" data-label="Départ">{{ $stay->depart_at?->format('d/m/Y H:i') }}</td>
                        <td data-label="Chambre"><span class="rcp-chip chip-slate"><i class="bi bi-door-open"></i> {{ $stay->room->numero }}</span></td>
                        <td data-label="Factures">
                            <div class="rcp-invoices">
                                @forelse($stay->invoices as $invoice)
                                    <a class="rcp-invoice-link" href="{{ route('hotel.invoices.show', $invoice) }}" target="_blank" rel="noopener">
                                        <i class="bi bi-file-earmark-text"></i>{{ $invoice->reference }} — {{ ucfirst($invoice->type) }}
                                    </a>
                                @empty
                                    <span class="rcp-meta">Aucune facture</span>
                                @endforelse
                            </div>
                        </td>
                        <td class="num" data-label="Facturé">{{ $fmt($billed) }} F</td>
                        <td class="num rcp-ok" data-label="Encaissé net">{{ $fmt($paid) }} F</td>
                        <td class="num {{ $due > 0 ? 'rcp-due' : '' }}" data-label="Dû">{{ $fmt($due) }} F</td>
                        <td data-label="État">
                            <span class="rcp-chip {{ $due > 0 ? 'chip-amber' : 'chip-green' }}">{{ $due > 0 ? 'Reste dû' : 'Soldé' }}</span>
                        </td>
                    </tr>
                @empty
                    <tr class="rcp-empty-row">
                        <td colspan="8" class="rcp-empty-cell">Aucun séjour clôturé ne correspond à ces filtres.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="rcp-panel-foot">
            <span class="rcp-meta">{{ $stays->firstItem() ?? 0 }}–{{ $stays->lastItem() ?? 0 }} sur {{ $stays->total() }} séjour(s)</span>
            {{ $stays->links() }}
        </div>
    </section>

</div>
</div>
@endsection