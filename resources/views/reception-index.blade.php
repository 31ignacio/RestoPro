@extends('layouts.app')
@section('title', 'Réception Hébergement')

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700&family=Instrument+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
/* ═══════════════════════════════════════════
   TOKENS  (thème clair / sombre via variables Bootstrap)
═══════════════════════════════════════════ */
.rcp, .rcp-modal {
    --rcp-card:   var(--bs-body-bg, #fff);
    --rcp-soft:   var(--bs-tertiary-bg, #f5f7f7);
    --rcp-line:   var(--bs-border-color, #e3e8e8);
    --rcp-ink:    var(--bs-body-color, #16282c);
    --rcp-mute:   var(--bs-secondary-color, #66787c);
    --rcp-accent: #0f766e;
    --rcp-accent-strong: #0b5f59;
    --rcp-green:  #15803d;
    --rcp-amber:  #b45309;
    --rcp-red:    #b91c1c;
    --rcp-blue:   #1d4ed8;
    --rcp-r:      14px;
    --rcp-r-sm:   10px;
    --rcp-gap:    clamp(.75rem, .5rem + 1vw, 1.5rem);
    --rcp-pad:    clamp(.85rem, .7rem + .6vw, 1.25rem);
    --rcp-display: 'Bricolage Grotesque', 'Instrument Sans', system-ui, sans-serif;
    font-family: 'Instrument Sans', system-ui, -apple-system, 'Segoe UI', sans-serif;
}
.rcp { color: var(--rcp-ink); padding: .25rem 0 3.5rem; }
.rcp .min-w-0, .rcp-modal .min-w-0 { min-width: 0; }
.rcp :is(a, button):focus-visible, .rcp-modal :is(a, button, input, select, textarea):focus-visible {
    outline: 2px solid var(--rcp-accent); outline-offset: 2px;
}
.rcp-anchor { scroll-margin-top: 4.5rem; }

/* ═══════════════════════════════════════════
   EN-TÊTE
═══════════════════════════════════════════ */
.rcp-head {
    display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between;
    gap: .9rem 1.25rem; margin: .25rem 0 var(--rcp-gap);
}
.rcp-title {
    font-family: var(--rcp-display); font-weight: 700; margin: 0;
    font-size: clamp(1.6rem, 1.15rem + 1.8vw, 2.4rem); letter-spacing: -.03em; line-height: 1.05;
}
.rcp-sub { color: var(--rcp-mute); margin: .3rem 0 0; font-size: clamp(.88rem, .84rem + .15vw, .96rem); }
.rcp-actions { display: flex; flex-wrap: wrap; gap: .5rem; }
.rcp-actions .btn { display: inline-flex; align-items: center; justify-content: center; gap: .45rem; font-weight: 600; min-height: 40px; }
.rcp-btn-primary { background: var(--rcp-accent); border-color: var(--rcp-accent); color: #fff; }
.rcp-btn-primary:hover, .rcp-btn-primary:focus { background: var(--rcp-accent-strong); border-color: var(--rcp-accent-strong); color: #fff; }
.rcp-btn-outline { border-color: var(--rcp-accent); color: var(--rcp-accent); background: transparent; }
.rcp-btn-outline:hover { background: var(--rcp-accent); color: #fff; }

@media (max-width: 575.98px) {
    .rcp-actions { display: grid; grid-template-columns: 1fr 1fr; width: 100%; }
    .rcp-actions .rcp-act-wide { grid-column: 1 / -1; order: 3; }
    .rcp-actions .btn { min-height: 46px; }
}

/* ═══════════════════════════════════════════
   NAVIGATION RAPIDE (sous xl)
═══════════════════════════════════════════ */
.rcp-jump {
    position: sticky; top: var(--rcp-sticky-top, 0px); z-index: 5;
    display: flex; gap: .45rem; overflow-x: auto; margin: 0 calc(var(--rcp-gap) * -.5) var(--rcp-gap);
    padding: .5rem calc(var(--rcp-gap) * .5); scrollbar-width: none; -webkit-overflow-scrolling: touch;
    background: color-mix(in srgb, var(--rcp-card) 88%, transparent);
    -webkit-backdrop-filter: blur(8px); backdrop-filter: blur(8px);
    border-bottom: 1px solid var(--rcp-line);
}
.rcp-jump::-webkit-scrollbar { display: none; }
.rcp-jump a {
    flex-shrink: 0; display: inline-flex; align-items: center; gap: .4rem; min-height: 36px;
    padding: .3rem .8rem; border: 1px solid var(--rcp-line); border-radius: 999px;
    background: var(--rcp-card); color: var(--rcp-ink); text-decoration: none; font-size: .84rem; font-weight: 600;
}
.rcp-jump a b { color: var(--rcp-accent); font-weight: 700; }
.rcp-jump a:hover { border-color: var(--rcp-accent); }

/* ═══════════════════════════════════════════
   BLOCS DE CHIFFRES  (grille fluide, sans media query)
═══════════════════════════════════════════ */
.rcp-summary {
    display: grid; gap: var(--rcp-gap); margin-bottom: var(--rcp-gap);
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 420px), 1fr));
}
.rcp-block-head { display: flex; align-items: baseline; justify-content: space-between; gap: .75rem; margin-bottom: .55rem; }
.rcp-block-title { font-family: var(--rcp-display); font-size: 1.05rem; font-weight: 700; margin: 0; letter-spacing: -.01em; }
.rcp-link { font-size: .86rem; font-weight: 600; color: var(--rcp-accent); text-decoration: underline; text-underline-offset: 3px; }
.rcp-link:hover { color: var(--rcp-accent-strong); }

.rcp-board { border: 1px solid var(--rcp-line); border-radius: var(--rcp-r); background: var(--rcp-card); overflow: hidden; }
.rcp-ledger {
    display: grid; gap: 1px; background: var(--rcp-line);
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 150px), 1fr));
}
.rcp-ledger-item { padding: .9rem var(--rcp-pad); min-width: 0; background: var(--rcp-card); }
.rcp-ledger-lbl { display: flex; align-items: center; gap: .45rem; font-size: .82rem; color: var(--rcp-mute); font-weight: 500; }
.rcp-ledger-val {
    font-family: var(--rcp-display); font-weight: 700; letter-spacing: -.02em; margin-top: .25rem;
    font-size: clamp(1.25rem, 1rem + 1vw, 1.8rem); line-height: 1.15;
    font-variant-numeric: tabular-nums; overflow-wrap: anywhere;
}
.rcp-ledger-val small { font-family: 'Instrument Sans', sans-serif; font-size: .5em; font-weight: 600; color: var(--rcp-mute); margin-left: .2rem; }
.rcp-ledger-val.is-ok  { color: var(--rcp-green); }
.rcp-ledger-val.is-due { color: var(--rcp-red); }
.rcp-dot { width: 9px; height: 9px; border-radius: 50%; flex-shrink: 0; background: var(--rcp-mute); }
.dot-ready { background: #16a34a; } .dot-busy { background: #2563eb; } .dot-clean { background: #d97706; } .dot-book { background: var(--rcp-accent); }

.rcp-bar { display: flex; height: 8px; gap: 2px; border-top: 1px solid var(--rcp-line); }
.rcp-bar span { display: block; min-width: 6px; }
.rcp-bar .seg-ready { background: #16a34a; } .rcp-bar .seg-busy { background: #2563eb; } .rcp-bar .seg-clean { background: #d97706; }

/* ═══════════════════════════════════════════
   PANNEAUX
═══════════════════════════════════════════ */
.rcp-panel {
    background: var(--rcp-card); border: 1px solid var(--rcp-line); border-radius: var(--rcp-r);
    overflow: hidden; height: 100%; container-type: inline-size; container-name: rcp-panel;
}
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
.rcp-pager { padding: .75rem 1rem; border-top: 1px solid var(--rcp-line); overflow-x: auto; }
.rcp-pager .pagination { flex-wrap: wrap; justify-content: center; margin: 0; }

.rcp-split { display: grid; gap: var(--rcp-gap); margin-bottom: var(--rcp-gap); grid-template-columns: minmax(0, 1fr); }
@media (min-width: 1200px) {
    .rcp-split.is-even { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .rcp-split.is-wide { grid-template-columns: minmax(0, 7fr) minmax(0, 5fr); }
}

/* ═══════════════════════════════════════════
   TABLEAUX  → fiches quand le panneau est étroit
═══════════════════════════════════════════ */
.rcp-table { width: 100%; border-collapse: collapse; font-size: .9rem; }
.rcp-table th {
    font-size: .78rem; font-weight: 600; color: var(--rcp-mute); background: var(--rcp-soft);
    padding: .6rem .9rem; text-align: left; white-space: nowrap; border-bottom: 1px solid var(--rcp-line);
}
.rcp-table td { padding: .75rem .9rem; border-bottom: 1px solid var(--rcp-line); vertical-align: middle; }
.rcp-table tbody tr:last-child td { border-bottom: 0; }
.rcp-table tbody tr:hover td { background: var(--rcp-soft); }
.rcp-table .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
.rcp-empty-cell { text-align: center; color: var(--rcp-mute); padding: 2.25rem 1rem !important; }
.rcp-due { color: var(--rcp-red); font-weight: 700; }
.rcp-ok  { color: var(--rcp-green); font-weight: 600; }

.rcp-client { display: flex; align-items: center; gap: .7rem; min-width: 0; }
.rcp-av {
    width: 38px; height: 38px; border-radius: 50%; flex-shrink: 0; display: grid; place-items: center;
    background: color-mix(in srgb, var(--rcp-accent) 12%, transparent); color: var(--rcp-accent); font-weight: 700; font-size: .9rem;
}
.rcp-client-name { font-weight: 700; line-height: 1.2; overflow-wrap: anywhere; }
.rcp-meta { font-size: .8rem; color: var(--rcp-mute); line-height: 1.35; }
.rcp-btns { display: inline-flex; gap: .35rem; white-space: nowrap; }
.rcp-btn-txt { display: none; }

.rcp-chip {
    display: inline-flex; align-items: center; gap: .3rem; font-size: .76rem; font-weight: 700;
    padding: .18rem .58rem; border-radius: 999px; white-space: nowrap;
}
.chip-green { background: color-mix(in srgb, var(--rcp-green) 13%, transparent); color: var(--rcp-green); }
.chip-amber { background: color-mix(in srgb, #d97706 16%, transparent); color: var(--rcp-amber); }
.chip-red   { background: color-mix(in srgb, var(--rcp-red) 13%, transparent); color: var(--rcp-red); }
.chip-slate { background: var(--rcp-soft); color: var(--rcp-ink); border: 1px solid var(--rcp-line); }

@container rcp-panel (max-width: 760px) {
    .rcp-table thead { display: none; }
    .rcp-table, .rcp-table tbody, .rcp-table tr, .rcp-table td { display: block; width: 100%; }
    .rcp-table tbody tr {
        width: auto; margin: .7rem; padding: .1rem .95rem .6rem;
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
    .rcp-table td.rcp-cell-main::before, .rcp-table td.rcp-cell-actions::before { display: none; }
    .rcp-table td.rcp-cell-actions { padding-top: .8rem; }
    .rcp-cell-actions .rcp-btns { width: 100%; }
    .rcp-cell-actions .rcp-btns .btn { flex: 1; min-height: 42px; }
    .rcp-btn-txt { display: inline; }
    .rcp-table tbody tr.rcp-empty-row { margin: 0; padding: 0; border: 0; border-radius: 0; background: transparent; }
    .rcp-table td.rcp-empty-cell { display: block; text-align: center; border: 0; }
    .rcp-table td.rcp-empty-cell::before { display: none; }
}

/* ═══════════════════════════════════════════
   CHAMBRES
═══════════════════════════════════════════ */
.rcp-rooms { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 140px), 1fr)); gap: .65rem; }
.rcp-room {
    border: 1px solid var(--rcp-line); border-radius: var(--rcp-r-sm); padding: .75rem .8rem;
    background: var(--rcp-card); display: flex; flex-direction: column; gap: .25rem;
}
.rcp-room-top { display: flex; align-items: center; justify-content: space-between; gap: .5rem; }
.rcp-room-num { font-family: var(--rcp-display); font-weight: 700; font-size: 1.15rem; line-height: 1; }
.rcp-room-price { font-weight: 700; font-size: .9rem; margin-top: .1rem; }
.rcp-room-price small { color: var(--rcp-mute); font-weight: 500; }
.rcp-room .btn { margin-top: .5rem; }
.rcp-empty-state { grid-column: 1 / -1; color: var(--rcp-mute); font-size: .92rem; padding: .25rem 0; }

/* ═══════════════════════════════════════════
   MODALES
═══════════════════════════════════════════ */
.rcp-modal .modal-content { border: 0; border-radius: 16px; box-shadow: 0 24px 64px rgba(15, 30, 34, .25); }
.rcp-modal .modal-header { border-bottom: 1px solid var(--rcp-line); padding: .95rem 1.25rem; }
.rcp-modal .modal-title { font-family: var(--rcp-display); font-weight: 700; letter-spacing: -.01em; }
.rcp-modal .modal-footer { border-top: 1px solid var(--rcp-line); padding: .8rem 1.25rem; gap: .5rem; }
.rcp-modal .form-label { font-size: .85rem; font-weight: 600; margin-bottom: .3rem; }
.rcp-form-sec {
    font-family: var(--rcp-display); font-size: .95rem; font-weight: 700;
    margin: 1.15rem 0 .6rem; padding-bottom: .4rem; border-bottom: 1px solid var(--rcp-line);
}
.rcp-form-sec:first-child { margin-top: 0; }
.rcp-hint { font-size: .84rem; color: var(--rcp-mute); margin-top: 1rem; }
.rcp-billing-select { flex: 1 1 200px; max-width: 260px; }
.rcp-invoice-content { height: 90vh; height: 90dvh; }

@media (max-width: 575.98px) {
    .rcp-modal .modal-content { border-radius: 0; }
    .rcp-modal .form-control, .rcp-modal .form-select { font-size: 16px; min-height: 44px; }
    .rcp-modal .modal-footer { position: sticky; bottom: 0; background: var(--rcp-card); }
    .rcp-modal .modal-footer .btn { flex: 1 1 auto; min-height: 44px; }
    .rcp-billing-select { max-width: none; flex-basis: 100%; }
}

/* ── Compte du séjour ── */
.acc-loading { color: var(--rcp-mute); display: flex; align-items: center; gap: .6rem; padding: 1rem 0; }
.acc-line { display: flex; justify-content: space-between; align-items: baseline; gap: 1rem; padding: .5rem 0; border-bottom: 1px dashed var(--rcp-line); }
.acc-line:last-child { border-bottom: 0; }
.acc-line > strong { white-space: nowrap; font-variant-numeric: tabular-nums; }
.acc-sub { font-size: .82rem; color: var(--rcp-mute); }
.acc-totals { background: var(--rcp-soft); border-radius: var(--rcp-r-sm); padding: .4rem 1rem; margin-top: .9rem; }
.acc-totals .acc-line { border-bottom: 0; }
.acc-balance { font-family: var(--rcp-display); font-size: 1.3rem; font-weight: 700; }
.acc-balance.due { color: var(--rcp-red); }
.acc-balance.ok  { color: var(--rcp-green); }
.acc-alert { margin: .9rem 0 0; font-size: .88rem; }
.acc-sec { margin-top: 1.15rem; padding-top: 1.1rem; border-top: 1px solid var(--rcp-line); }
.acc-sec-title { font-family: var(--rcp-display); font-size: .98rem; font-weight: 700; margin-bottom: .4rem; }
.acc-row {
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
    gap: .4rem .9rem; padding: .55rem 0; border-bottom: 1px dashed var(--rcp-line); font-size: .9rem;
}
.acc-row:last-child { border-bottom: 0; }

@media (prefers-reduced-motion: reduce) { .rcp *, .rcp-modal * { transition: none !important; animation: none !important; } }
</style>
@endpush

@section('content')
@php
    $fmt     = fn ($v) => number_format((float) $v, 0, ',', "\u{00A0}");
    $toClean = \App\Models\Room::where('etat_operationnel', 'a_nettoyer')->count();
    $nbReady = $rooms->count();
    $nbBusy  = $stays->count();
@endphp

<div class="rcp">
<div class="container-fluid">

    {{-- ═══════════ EN-TÊTE ═══════════ --}}
    <header class="rcp-head">
        <div class="min-w-0">
            <h1 class="rcp-title">Réception</h1>
            <p class="rcp-sub">Réservations, arrivées, séjours et départs</p>
        </div>
        <div class="rcp-actions">
            <a href="{{ route('rooms.index') }}" class="btn btn-outline-secondary rcp-act-wide">
                <i class="bi bi-door-open"></i> Voir les chambres
            </a>
            <button type="button" class="btn rcp-btn-outline" onclick="openBooking(false)">
                <i class="bi bi-calendar-plus"></i> Réserver
            </button>
            <button type="button" class="btn rcp-btn-primary" onclick="openBooking(true)">
                <i class="bi bi-person-plus"></i> Client de passage
            </button>
        </div>
    </header>

    {{-- ═══════════ NAVIGATION RAPIDE (mobile / tablette) ═══════════ --}}
    <nav class="rcp-jump d-xl-none" aria-label="Sections de la page">
        <a href="#sec-reservations">Réservations <b>{{ $reservations->total() }}</b></a>
        <a href="#sec-stays">Séjours en cours <b>{{ $nbBusy }}</b></a>
        <a href="#sec-rooms">Chambres prêtes <b>{{ $nbReady }}</b></a>
        <a href="#sec-cleaning">Nettoyage <b>{{ $cleaningRooms->count() }}</b></a>
        <a href="#sec-closed">Clôturés <b>{{ $closedStays->count() }}</b></a>
    </nav>

    {{-- ═══════════ AUJOURD'HUI + EN CE MOMENT ═══════════ --}}
    <div class="rcp-summary">
        <section>
            <div class="rcp-block-head">
                <h2 class="rcp-block-title">Aujourd’hui</h2>
                <a href="{{ route('hotel.archive') }}" class="rcp-link">Archives et statistiques</a>
            </div>
            <div class="rcp-board">
                <div class="rcp-ledger">
                    <div class="rcp-ledger-item">
                        <div class="rcp-ledger-lbl">Séjours clôturés</div>
                        <div class="rcp-ledger-val">{{ $todayClosedStats['count'] }}</div>
                    </div>
                    <div class="rcp-ledger-item">
                        <div class="rcp-ledger-lbl">Facturé</div>
                        <div class="rcp-ledger-val">{{ $fmt($todayClosedStats['facture']) }}<small>F</small></div>
                    </div>
                    <div class="rcp-ledger-item">
                        <div class="rcp-ledger-lbl">Encaissé</div>
                        <div class="rcp-ledger-val is-ok">{{ $fmt($todayClosedStats['encaisse']) }}<small>F</small></div>
                    </div>
                    <div class="rcp-ledger-item">
                        <div class="rcp-ledger-lbl">Reste dû</div>
                        <div class="rcp-ledger-val {{ $todayClosedStats['du'] > 0 ? 'is-due' : '' }}">{{ $fmt($todayClosedStats['du']) }}<small>F</small></div>
                    </div>
                </div>
            </div>
        </section>

        <section>
            <div class="rcp-block-head">
                <h2 class="rcp-block-title">En ce moment</h2>
            </div>
            <div class="rcp-board">
                <div class="rcp-ledger">
                    <div class="rcp-ledger-item">
                        <div class="rcp-ledger-lbl"><i class="rcp-dot dot-book"></i> Réservations</div>
                        <div class="rcp-ledger-val">{{ $reservations->total() }}</div>
                    </div>
                    <div class="rcp-ledger-item">
                        <div class="rcp-ledger-lbl"><i class="rcp-dot dot-busy"></i> Séjours en cours</div>
                        <div class="rcp-ledger-val">{{ $nbBusy }}</div>
                    </div>
                    <div class="rcp-ledger-item">
                        <div class="rcp-ledger-lbl"><i class="rcp-dot dot-ready"></i> Chambres prêtes</div>
                        <div class="rcp-ledger-val">{{ $nbReady }}</div>
                    </div>
                    <div class="rcp-ledger-item">
                        <div class="rcp-ledger-lbl"><i class="rcp-dot dot-clean"></i> À nettoyer</div>
                        <div class="rcp-ledger-val">{{ $toClean }}</div>
                    </div>
                </div>
                @if ($nbReady + $nbBusy + $toClean > 0)
                    <div class="rcp-bar" role="img"
                         aria-label="{{ $nbReady }} chambres prêtes, {{ $nbBusy }} occupées, {{ $toClean }} à nettoyer">
                        @if ($nbReady) <span class="seg-ready" style="flex: {{ $nbReady }}"></span> @endif
                        @if ($nbBusy)  <span class="seg-busy"  style="flex: {{ $nbBusy }}"></span>  @endif
                        @if ($toClean) <span class="seg-clean" style="flex: {{ $toClean }}"></span> @endif
                    </div>
                @endif
            </div>
        </section>
    </div>

    {{-- ═══════════ RÉSERVATIONS + SÉJOURS ═══════════ --}}
    <div class="rcp-split is-even">

        {{-- Réservations --}}
        <div class="rcp-anchor" id="sec-reservations">
            <div class="rcp-panel">
                <div class="rcp-panel-head">
                    <h2 class="rcp-panel-title">Réservations</h2>
                    <span class="rcp-count">{{ $reservations->total() }}</span>
                </div>
                <table class="rcp-table">
                    <thead>
                        <tr>
                            <th scope="col">Client</th>
                            <th scope="col">Chambre</th>
                            <th scope="col">Séjour</th>
                            <th scope="col" class="num">Total</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($reservations as $reservation)
                            @php
                                $cust    = $reservation->customer;
                                $roomNum = $reservation->rooms->first()?->room?->numero;
                            @endphp
                            <tr>
                                <td class="rcp-cell-main" data-label="Client">
                                    <div class="rcp-client">
                                        <span class="rcp-av">{{ mb_strtoupper(mb_substr($cust->nom ?? '?', 0, 1)) }}</span>
                                        <div class="min-w-0">
                                            <div class="rcp-client-name">{{ $cust->nom }}</div>
                                            <div class="rcp-meta">{{ $reservation->reference }}</div>
                                            @if ($cust->telephone)
                                                <div class="rcp-meta">{{ $cust->telephone }}</div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td data-label="Chambre">
                                    <span class="rcp-chip chip-slate"><i class="bi bi-door-open"></i> {{ $roomNum ?? '—' }}</span>
                                </td>
                                <td data-label="Séjour">
                                    <div>
                                        <div class="fw-semibold">{{ $reservation->arrive_at->format('d/m H:i') }}</div>
                                        <div class="rcp-meta">au {{ $reservation->depart_at->format('d/m H:i') }}</div>
                                        <div class="rcp-meta">{{ $reservation->nuits }} nuit(s), {{ $reservation->adultes }} adulte(s), {{ $reservation->enfants }} enfant(s)</div>
                                        @if ($reservation->arrive_at->isToday())
                                            <span class="rcp-chip chip-green mt-1">Arrive aujourd’hui</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="num" data-label="Total"><strong>{{ $fmt($reservation->total) }} F</strong></td>
                                <td class="rcp-cell-actions" data-label="Actions">
                                    <div class="rcp-btns">
                                        <button type="button" class="btn btn-sm btn-success"
                                                onclick="checkIn({{ $reservation->id }}, this)"
                                                title="Valider l’arrivée" aria-label="Valider l’arrivée">
                                            <i class="bi bi-box-arrow-in-right"></i><span class="rcp-btn-txt"> Valider l’arrivée</span>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-danger"
                                                onclick="cancelReservation({{ $reservation->id }}, this)"
                                                title="Annuler" aria-label="Annuler la réservation">
                                            <i class="bi bi-x-lg"></i><span class="rcp-btn-txt"> Annuler</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr class="rcp-empty-row">
                                <td colspan="5" class="rcp-empty-cell">Aucune réservation active.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                @if ($reservations->hasPages())
                    <div class="rcp-pager">{{ $reservations->links() }}</div>
                @endif
            </div>
        </div>

        {{-- Séjours en cours --}}
        <div class="rcp-anchor" id="sec-stays">
            <div class="rcp-panel">
                <div class="rcp-panel-head">
                    <h2 class="rcp-panel-title">Séjours en cours</h2>
                    <span class="rcp-count">{{ $nbBusy }}</span>
                </div>
                <table class="rcp-table">
                    <thead>
                        <tr>
                            <th scope="col">Client</th>
                            <th scope="col">Chambre</th>
                            <th scope="col">Arrivée</th>
                            <th scope="col">Départ prévu</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($stays as $stay)
                            <tr>
                                <td class="rcp-cell-main" data-label="Client">
                                    <div class="rcp-client">
                                        <span class="rcp-av">{{ mb_strtoupper(mb_substr($stay->customer->nom ?? '?', 0, 1)) }}</span>
                                        <div class="min-w-0">
                                            <div class="rcp-client-name">{{ $stay->customer->nom }}</div>
                                            <div class="rcp-meta">{{ $stay->reference }}</div>
                                            <div class="rcp-meta">{{ $stay->adultes + $stay->enfants }} occupant(s)</div>
                                            @if ($stay->customer->telephone)
                                                <div class="rcp-meta">{{ $stay->customer->telephone }}</div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td data-label="Chambre">
                                    <div>
                                        <strong>{{ $stay->room->numero }}</strong>
                                        <div class="rcp-meta">{{ $stay->room->type->nom ?? '' }}</div>
                                    </div>
                                </td>
                                <td data-label="Arrivée">{{ $stay->arrive_at->format('d/m H:i') }}</td>
                                <td data-label="Départ prévu">
                                    <div>
                                        {{ $stay->depart_prevu_at->format('d/m H:i') }}
                                        @if ($stay->depart_prevu_at->isPast())
                                            <div><span class="rcp-chip chip-red mt-1">Heure dépassée</span></div>
                                        @endif
                                    </div>
                                </td>
                                <td class="rcp-cell-actions" data-label="Actions">
                                    <div class="rcp-btns">
                                        <button type="button" class="btn btn-sm btn-outline-primary"
                                                onclick="openExtension({{ $stay->id }},'{{ $stay->depart_prevu_at->format('Y-m-d\\TH:i') }}')"
                                                title="Prolonger" aria-label="Prolonger le séjour">
                                            <i class="bi bi-calendar-plus"></i><span class="rcp-btn-txt"> Prolonger</span>
                                        </button>
                                        <a class="btn btn-sm btn-outline-secondary"
                                           href="{{ route('hotel.stays.ticket', $stay) }}" target="_blank" rel="noopener"
                                           onclick="return confirm('Réimprimer le ticket du séjour {{ $stay->reference }} ?')"
                                           title="Réimprimer le ticket" aria-label="Réimprimer le ticket du séjour {{ $stay->reference }}">
                                            <i class="bi bi-printer"></i><span class="rcp-btn-txt"> Ticket</span>
                                        </a>
                                        <button type="button" class="btn btn-sm btn-warning" onclick="openAccount({{ $stay->id }})">
                                            <i class="bi bi-receipt me-1"></i>Compte / départ
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr class="rcp-empty-row">
                                <td colspan="5" class="rcp-empty-cell">Aucun séjour actif. Un check-in apparaîtra ici.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- ═══════════ CHAMBRES PRÊTES + NETTOYAGE ═══════════ --}}
    <div class="rcp-split is-wide">
        <div class="rcp-anchor" id="sec-rooms">
            <div class="rcp-panel">
                <div class="rcp-panel-head">
                    <h2 class="rcp-panel-title">Chambres prêtes à accueillir un client</h2>
                    <span class="rcp-count">{{ $nbReady }}</span>
                </div>
                <div class="rcp-panel-body">
                    <div class="rcp-rooms">
                        @forelse($rooms as $room)
                            <div class="rcp-room">
                                <div class="rcp-room-top">
                                    <span class="rcp-room-num">{{ $room->numero }}</span>
                                    <span class="rcp-chip chip-green">Propre</span>
                                </div>
                                <div class="rcp-meta">{{ $room->type->nom }}, {{ $room->capacite }} pers.</div>
                                <div class="rcp-room-price">{{ $fmt($room->prix_nuit) }} F <small>/ nuit</small></div>
                            </div>
                        @empty
                            <div class="rcp-empty-state">Aucune chambre propre pour le moment.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <div class="rcp-anchor" id="sec-cleaning">
            <div class="rcp-panel">
                <div class="rcp-panel-head">
                    <h2 class="rcp-panel-title">Nettoyage à valider</h2>
                    <span class="rcp-count">{{ $cleaningRooms->count() }}</span>
                </div>
                <div class="rcp-panel-body">
                    <div class="rcp-rooms">
                        @forelse($cleaningRooms as $room)
                            <div class="rcp-room">
                                <div class="rcp-room-top">
                                    <span class="rcp-room-num">{{ $room->numero }}</span>
                                    <span class="rcp-chip chip-amber">À nettoyer</span>
                                </div>
                                <div class="rcp-meta">{{ $room->type->nom }}</div>
                                <button type="button" class="btn btn-sm btn-success" onclick="validateCleaning({{ $room->id }}, this)">
                                    <i class="bi bi-check2-circle me-1"></i>Valider propre
                                </button>
                            </div>
                        @empty
                            <div class="rcp-empty-state">Aucune chambre en attente de nettoyage.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ═══════════ CLÔTURÉS AUJOURD'HUI ═══════════ --}}
    <div class="rcp-anchor" id="sec-closed">
        <div class="rcp-panel">
            <div class="rcp-panel-head">
                <h2 class="rcp-panel-title">Séjours clôturés aujourd’hui</h2>
                <span class="rcp-count">{{ $closedStays->count() }}</span>
            </div>
            <table class="rcp-table">
                <thead>
                    <tr>
                        <th scope="col">Client</th>
                        <th scope="col">Chambre</th>
                        <th scope="col">Départ</th>
                        <th scope="col" class="num">Facturé</th>
                        <th scope="col" class="num">Encaissé</th>
                        <th scope="col" class="num">Dû</th>
                        <th scope="col"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($closedStays as $stay)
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
                                        <div class="rcp-client-name">{{ $stay->customer->nom }}</div>
                                        <div class="rcp-meta">{{ $stay->reference }}</div>
                                    </div>
                                </div>
                            </td>
                            <td data-label="Chambre">{{ $stay->room->numero }}</td>
                            <td data-label="Départ">{{ $stay->depart_at?->format('H:i') }}</td>
                            <td class="num" data-label="Facturé">{{ $fmt($billed) }} F</td>
                            <td class="num rcp-ok" data-label="Encaissé">{{ $fmt($paid) }} F</td>
                            <td class="num {{ $due > 0 ? 'rcp-due' : '' }}" data-label="Dû">{{ $fmt($due) }} F</td>
                            <td class="rcp-cell-actions" data-label="Actions">
                                <div class="rcp-btns">
                                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="openAccount({{ $stay->id }})">
                                        <i class="bi bi-receipt me-1"></i>Compte / encaisser
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr class="rcp-empty-row">
                            <td colspan="7" class="rcp-empty-cell">Aucun séjour clôturé aujourd’hui.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
</div>

{{-- ═══════════════════════════════════════════
     MODALE : RÉSERVATION / CLIENT DE PASSAGE
═══════════════════════════════════════════ --}}
<div class="modal fade rcp-modal" id="bookingModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <form id="bookingForm" class="modal-content" autocomplete="off">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="bookingTitle">Réserver une chambre</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info py-2" id="walkinHint" hidden>
                    Un séjour sera ouvert immédiatement après l’enregistrement.
                </div>

                <div class="rcp-form-sec">Client</div>
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="bkNom">Nom complet</label>
                        <input id="bkNom" name="nom" class="form-control" required>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="bkTel">Téléphone</label>
                        <input id="bkTel" name="telephone" type="tel" inputmode="tel" class="form-control">
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="bkMail">E-mail</label>
                        <input id="bkMail" name="email" type="email" class="form-control">
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="bkPiece">Pièce d’identité</label>
                        <input id="bkPiece" name="piece_identite" class="form-control">
                    </div>
                </div>

                <div class="rcp-form-sec">Séjour</div>
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="roomSelect">Chambre</label>
                        <select name="room_id" id="roomSelect" class="form-select" required>
                            @foreach ($rooms as $room)
                                <option value="{{ $room->id }}">{{ $room->numero }} — {{ $room->type->nom }}
                                    ({{ $fmt($room->prix_nuit) }} F/nuit)</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label" for="bkAdultes">Adultes</label>
                        <input id="bkAdultes" name="adultes" type="number" inputmode="numeric" min="1" value="1" class="form-control" required>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label" for="bkEnfants">Enfants</label>
                        <input id="bkEnfants" name="enfants" type="number" inputmode="numeric" min="0" value="0" class="form-control" required>
                    </div>
                    <div class="col-12 col-sm-6">
                        <label class="form-label" for="bkArrive">Arrivée</label>
                        <input id="bkArrive" name="arrive_at" type="datetime-local" class="form-control" required>
                    </div>
                    <div class="col-12 col-sm-6">
                        <label class="form-label" for="bkDepart">Départ</label>
                        <input id="bkDepart" name="depart_at" type="datetime-local" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="bkAdresse">Adresse / notes</label>
                        <textarea id="bkAdresse" name="adresse" class="form-control" rows="2"></textarea>
                    </div>
                </div>

                <div class="rcp-hint" id="pricePreview">
                    Le montant est calculé à partir du tarif enregistré de la chambre et du nombre de nuits.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Fermer</button>
                <button class="btn rcp-btn-primary">Confirmer</button>
            </div>
        </form>
    </div>
</div>

{{-- ═══════════════════════════════════════════
     MODALE : PROLONGATION
═══════════════════════════════════════════ --}}
<div class="modal fade rcp-modal" id="extensionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="extensionForm" class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5">Prolonger le séjour</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="stay_id">
                <label class="form-label" for="extDepart">Nouvelle date et heure de départ</label>
                <input id="extDepart" type="datetime-local" name="depart_prevu_at" class="form-control" required>
                <div class="form-text">Le nouveau départ doit être postérieur à l’heure actuelle prévue et ne pas chevaucher une réservation.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button>
                <button class="btn rcp-btn-primary">Confirmer la prolongation</button>
            </div>
        </form>
    </div>
</div>

{{-- ═══════════════════════════════════════════
     MODALE : COMPTE DU SÉJOUR
═══════════════════════════════════════════ --}}
<div class="modal fade rcp-modal" id="accountModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <div class="min-w-0">
                    <h2 class="modal-title fs-5">Compte du séjour</h2>
                    <div class="rcp-meta" id="accountSubtitle"></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <div id="accountContent"></div>

                <section class="acc-sec">
                    <div class="acc-sec-title">Encaisser un paiement</div>
                    <div class="row g-2 g-md-3">
                        <div class="col-12 col-sm-6 col-md-4">
                            <label class="form-label" for="hotelPayMode">Mode de paiement</label>
                            <select id="hotelPayMode" class="form-select">
                                <option value="especes">Espèces</option>
                                <option value="mtn_money">MTN Mobile Money</option>
                                <option value="moov_money">Moov Money</option>
                                <option value="carte">Carte bancaire</option>
                            </select>
                        </div>
                        <div class="col-12 col-sm-6 col-md-4">
                            <label class="form-label" for="hotelPayAmount">Montant versé</label>
                            <input id="hotelPayAmount" type="number" inputmode="decimal" class="form-control" min="0.01" step="0.01">
                            <button type="button" class="btn btn-link btn-sm p-0 mt-1" onclick="fillBalance()">Régler tout le solde</button>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label" for="hotelPayReference">Référence transaction</label>
                            <input id="hotelPayReference" class="form-control" maxlength="100">
                        </div>
                    </div>
                    <div class="d-grid d-md-flex justify-content-md-end mt-3">
                        <button type="button" class="btn btn-success" onclick="collectStayPayment(this)">
                            <i class="bi bi-cash-coin me-1"></i>Enregistrer le paiement
                        </button>
                    </div>
                </section>
            </div>
            <div class="modal-footer">
                <select id="billingMode" class="form-select rcp-billing-select" aria-label="Mode de facturation">
                    <option value="globale">Facture globale</option>
                    <option value="separee">Factures séparées</option>
                </select>
                <button type="button" class="btn btn-warning" id="checkoutButton" onclick="checkoutFromAccount(this)">
                    <i class="bi bi-box-arrow-right me-1"></i>Facturer et valider le départ
                </button>
            </div>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════
     MODALE : APERÇU FACTURE
═══════════════════════════════════════════ --}}
<div class="modal fade rcp-modal" id="invoicePreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable modal-fullscreen-md-down" style="max-width:1100px">
        <div class="modal-content rcp-invoice-content">
            <div class="modal-header py-2">
                <h2 class="modal-title fs-6">Aperçu de la facture</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body p-0 flex-grow-1">
                <iframe id="invoicePreviewFrame" title="Aperçu et impression de la facture"
                        style="width:100%;height:100%;border:0"></iframe>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const byId = id => document.getElementById(id);

const bookingModal        = bootstrap.Modal.getOrCreateInstance(byId('bookingModal'));
const extensionModal      = bootstrap.Modal.getOrCreateInstance(byId('extensionModal'));
const accountModal        = bootstrap.Modal.getOrCreateInstance(byId('accountModal'));
const invoicePreviewModal = bootstrap.Modal.getOrCreateInstance(byId('invoicePreviewModal'));

const headers = {
    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
    'Accept': 'application/json',
    'Content-Type': 'application/json'
};

let walkinMode      = false;
let reloading       = false;
let activeAccountId = null;
let currentAccount  = null;
let payKey          = null;   // clé d'idempotence du paiement en cours

/* ═══════════ UTILITAIRES ═══════════ */
const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, c => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
}[c]));

const money = value => Number(value || 0).toLocaleString('fr-FR', {
    minimumFractionDigits: 0, maximumFractionDigits: 2
}) + ' F';

function toLocal(d) {
    const z = n => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${z(d.getMonth() + 1)}-${z(d.getDate())}T${z(d.getHours())}:${z(d.getMinutes())}`;
}

function newKey() {
    return crypto.randomUUID ? crypto.randomUUID()
        : 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, c => {
            const r = Math.random() * 16 | 0;
            return (c === 'x' ? r : (r & 3 | 8)).toString(16);
        });
}

async function post(url, method = 'POST', body = {}) {
    const r = await fetch(url, {
        method,
        headers,
        body: method === 'GET' ? undefined : JSON.stringify(body)
    });
    const d = await r.json();
    if (!r.ok) throw new Error(Object.values(d.errors || {}).flat().join(' ') || d.message || 'Une erreur est survenue.');
    return d;
}

function reloadPage() { reloading = true; location.reload(); }

/* Verrouille le bouton pendant la requête (évite les doubles clics) */
async function runLocked(btn, task) {
    if (btn && btn.dataset.busy) return;
    if (btn) { btn.dataset.busy = '1'; btn.disabled = true; }
    try {
        await task();
    } catch (e) {
        toastr.error(e.message);
    } finally {
        if (btn && !reloading) { btn.disabled = false; delete btn.dataset.busy; }
    }
}

/* ═══════════ RÉSERVATION / CLIENT DE PASSAGE ═══════════ */
function openBooking(walkin) {
    walkinMode = walkin;
    const f = document.querySelector('#bookingForm');
    f.reset();
    byId('bookingTitle').textContent = walkin ? 'Client de passage — check-in' : 'Nouvelle réservation';
    byId('walkinHint').hidden = !walkin;
    const now = new Date(), out = new Date(now.getTime() + 86400000);
    f.elements.arrive_at.value = toLocal(now);
    f.elements.depart_at.value = toLocal(out);
    bookingModal.show();
}

byId('bookingForm').addEventListener('submit', e => {
    e.preventDefault();
    const form = e.currentTarget;
    const ticketWindow = walkinMode ? window.open('about:blank', '_blank') : null;
    return runLocked(e.submitter, async () => {
        try {
            const d = await post(
                walkinMode ? '{{ route('hotel.walkin') }}' : '{{ route('hotel.reservations.store') }}',
                'POST',
                Object.fromEntries(new FormData(form))
            );
            if (ticketWindow && d.ticket_url) ticketWindow.location = d.ticket_url;
            else if (walkinMode && d.ticket_url) toastr.warning('Séjour enregistré. Autorisez les fenêtres contextuelles pour imprimer le ticket.');
            toastr.success(d.message);
            bookingModal.hide();
            reloadPage();
        } catch (error) {
            if (ticketWindow) ticketWindow.close();
            throw error;
        }
    });
});

function checkIn(id, btn) {
    const ticketWindow = window.open('about:blank', '_blank');
    return runLocked(btn, async () => {
        try {
            const d = await post(`{{ url('hebergement/reservations') }}/${id}/check-in`);
            if (ticketWindow && d.ticket_url) ticketWindow.location = d.ticket_url;
            else toastr.warning('Arrivée validée. Autorisez les fenêtres contextuelles pour imprimer le ticket.');
            toastr.success(d.message);
            reloadPage();
        } catch (error) {
            if (ticketWindow) ticketWindow.close();
            throw error;
        }
    });
}

function cancelReservation(id, btn) {
    if (!window.confirm('Annuler cette réservation ?')) return;
    return runLocked(btn, async () => {
        const d = await post(`{{ url('hebergement/reservations') }}/${id}/annuler`, 'PATCH');
        toastr.success(d.message);
        reloadPage();
    });
}

/* ═══════════ PROLONGATION ═══════════ */
function openExtension(id, current) {
    const f = document.querySelector('#extensionForm');
    f.reset();
    f.elements.stay_id.value = id;
    f.elements.depart_prevu_at.value = current;
    f.elements.depart_prevu_at.min = current;
    extensionModal.show();
}

byId('extensionForm').addEventListener('submit', e => {
    e.preventDefault();
    const f = e.currentTarget, id = f.elements.stay_id.value;
    return runLocked(e.submitter, async () => {
        const d = await post(`{{ url('hebergement/sejours') }}/${id}/prolonger`, 'PATCH', {
            depart_prevu_at: f.elements.depart_prevu_at.value
        });
        toastr.success(d.message);
        extensionModal.hide();
        reloadPage();
    });
});

/* ═══════════ COMPTE DU SÉJOUR ═══════════ */
const PENDING_LABELS = {
    en_attente: 'en attente de préparation',
    en_cuisson: 'en préparation',
    prete: 'prête, mais pas encore marquée servie'
};

async function openAccount(id) {
    activeAccountId = id;
    payKey = null;
    byId('accountSubtitle').textContent = '';
    byId('hotelPayAmount').value = '';
    byId('hotelPayReference').value = '';
    byId('accountContent').innerHTML =
        '<div class="acc-loading"><span class="spinner-border spinner-border-sm"></span> Chargement…</div>';
    accountModal.show();
    await refreshAccount();
}

function accSection(title, inner) {
    return `<section class="acc-sec"><div class="acc-sec-title">${title}</div>${inner}</section>`;
}

async function refreshAccount() {
    const box = byId('accountContent');
    try {
        const r = await fetch(`{{ url('hebergement/sejours') }}/${activeAccountId}/compte`, {
            headers: { 'Accept': 'application/json' }
        });
        const d = await r.json();
        if (!r.ok) throw new Error(d.message || 'Impossible de charger le compte.');
        currentAccount = d;
        const s = d.stay;

        byId('accountSubtitle').textContent = `${s.reference} — ${s.client} — Chambre ${s.room}`;

        /* Détail de la facturation */
        let html = `<div>
            <div class="acc-line">
                <div><div class="fw-semibold">Hébergement</div>
                <div class="acc-sub">${escapeHtml(s.nights)} nuit(s) × ${money(s.rate)}</div></div>
                <strong>${money(s.accommodation)}</strong>
            </div>`;
        (d.orders || []).forEach(o => {
            html += `<div class="acc-line">
                <div class="min-w-0"><div class="fw-semibold">Restaurant, ${escapeHtml(o.reference)}</div>
                ${(o.items || []).map(i => `<div class="acc-sub">${escapeHtml(i.quantity)} × ${escapeHtml(i.name)} — ${money(i.amount)}</div>`).join('')}</div>
                <strong>${money(o.total)}</strong>
            </div>`;
        });
        html += `</div>`;

        /* Totaux */
        html += `<div class="acc-totals">
            <div class="acc-line"><span>Total facturable</span><strong>${money(d.total)}</strong></div>
            <div class="acc-line"><span>Déjà encaissé</span><strong class="rcp-ok">${money(d.paid)}</strong></div>
            <div class="acc-line"><strong>Solde restant</strong>
                <strong class="acc-balance ${Number(d.balance) > 0 ? 'due' : 'ok'}">${money(d.balance)}</strong></div>
        </div>`;

        /* Commandes restaurant à servir */
        const details = d.pending_order_details || [];
        const pending = d.pending_orders || [];
        if (details.length || pending.length) {
            const list = details.length
                ? details.map(o => `${escapeHtml(o.reference)} (${escapeHtml(PENDING_LABELS[o.statut] || o.statut)})`).join(', ')
                : pending.map(escapeHtml).join(', ');
            html += `<div class="alert alert-warning acc-alert"><strong>Commandes à servir avant le départ :</strong> ${list}.
                Le serveur doit ouvrir la commande dans Commandes et cliquer « Marquer servie ».
                Revenez ensuite au compte du séjour : ces produits seront ajoutés à la facture de chambre.</div>`;
        }

        /* Factures émises */
        if ((d.invoices || []).length) {
            html += accSection('Factures émises', d.invoices.map(i => `
                <div class="acc-row">
                    <div class="min-w-0"><div class="fw-semibold">${escapeHtml(i.reference)}</div>
                    <div class="acc-sub">${escapeHtml(i.type)}, émise le ${escapeHtml(i.issued_at)}</div></div>
                    <div class="d-flex align-items-center gap-2">
                        <strong>${money(i.total)}</strong>
                        <button type="button" class="btn btn-sm btn-primary" data-invoice="${escapeHtml(i.id)}">
                            <i class="bi bi-printer me-1"></i>Imprimer
                        </button>
                    </div>
                </div>`).join(''));
        }

        /* Historique des paiements */
        if ((d.payments || []).length) {
            html += accSection('Historique des paiements', d.payments.map(p => `
                <div class="acc-row">
                    <div class="min-w-0"><div class="fw-semibold">${money(p.amount)}</div>
                    <div class="acc-sub">${escapeHtml(p.date)}, ${escapeHtml(p.user)}${p.reference ? ', réf. ' + escapeHtml(p.reference) : ''}</div></div>
                    <span class="rcp-chip chip-slate">${escapeHtml(p.mode)}</span>
                </div>`).join(''));
        }

        /* Historique des prolongations */
        if ((d.extensions || []).length) {
            html += accSection('Historique des prolongations', d.extensions.map(x => `
                <div class="acc-row">
                    <div class="min-w-0"><div class="fw-semibold">${escapeHtml(x.from)} au ${escapeHtml(x.to)}</div>
                    <div class="acc-sub">+${escapeHtml(x.nights)} nuit(s), ${escapeHtml(x.user)}</div></div>
                    <strong>${money(x.amount)}</strong>
                </div>`).join(''));
        }

        box.innerHTML = html;

        byId('checkoutButton').hidden   = s.status !== 'en_cours';
        byId('billingMode').disabled    = !!s.billing_mode;
        if (s.billing_mode) byId('billingMode').value = s.billing_mode;
        byId('checkoutButton').disabled = pending.length > 0;
        byId('hotelPayAmount').max      = Math.max(0, d.balance).toFixed(2);
    } catch (e) {
        box.textContent = e.message;
        toastr.error(e.message);
    }
}

/* Impression d'une facture (délégation sur le contenu du compte) */
byId('accountContent').addEventListener('click', e => {
    const b = e.target.closest('[data-invoice]');
    if (b) openInvoiceModal(b.dataset.invoice);
});

function openInvoiceModal(id) {
    byId('invoicePreviewFrame').src = `{{ url('hebergement/factures') }}/${id}`;
    invoicePreviewModal.show();
}
byId('invoicePreviewModal').addEventListener('hidden.bs.modal', () => {
    byId('invoicePreviewFrame').src = 'about:blank';
});

/* Paiement : la clé d'idempotence est conservée tant que les champs ne changent pas,
   un nouvel envoi après erreur réseau ne peut donc pas créer un doublon. */
['hotelPayMode', 'hotelPayAmount', 'hotelPayReference'].forEach(id =>
    byId(id).addEventListener('input', () => { payKey = null; })
);

function fillBalance() {
    if (!currentAccount) return;
    const v = Math.max(0, Number(currentAccount.balance) || 0);
    byId('hotelPayAmount').value = v ? v.toFixed(2) : '';
    payKey = null;
}

function collectStayPayment(btn) {
    return runLocked(btn, async () => {
        payKey = payKey || newKey();
        const d = await post(`{{ url('hebergement/sejours') }}/${activeAccountId}/paiements`, 'POST', {
            mode: byId('hotelPayMode').value,
            montant: byId('hotelPayAmount').value,
            reference: byId('hotelPayReference').value,
            request_key: payKey
        });
        toastr.success(d.message);
        byId('hotelPayAmount').value = '';
        byId('hotelPayReference').value = '';
        payKey = null;
        await refreshAccount();
    });
}

function checkoutFromAccount(btn) {
    return runLocked(btn, async () => {
        const d = await post(`{{ url('hebergement/sejours') }}/${activeAccountId}/check-out`, 'POST', {
            billing_mode: byId('billingMode').value
        });
        toastr.success(d.message);
        reloadPage();
    });
}

/* ═══════════ NETTOYAGE ═══════════ */
function validateCleaning(id, btn) {
    return runLocked(btn, async () => {
        const d = await post(`{{ url('hebergement/chambres') }}/${id}/nettoyage-valide`);
        toastr.success(d.message);
        reloadPage();
    });
}
</script>
@endpush