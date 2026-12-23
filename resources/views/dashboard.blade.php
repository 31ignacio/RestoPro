@extends('layouts.app')

@section('title', 'Tableau de bord')
@section('page_title', 'Tableau de bord')
@section('breadcrumb', 'Vue d\'ensemble du service')

@section('content')
@php
    $heure = now()->format('H');
    $salut = $heure < 12 ? 'Bonjour' : ($heure < 18 ? 'Bon après-midi' : 'Bonsoir');
    $pct   = $stats['tables_total'] > 0
        ? round(($stats['tables_occupees'] / $stats['tables_total']) * 100)
        : 0;
@endphp

<div class="dash">

    {{-- ══ EN-TÊTE ══ --}}
    <header class="dash-header">
        <div class="dash-header-left">
            <div class="dash-avatar" aria-hidden="true">{{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}</div>
            <div class="min-w-0">
                <h1 class="dash-title">{{ $salut }}, {{ auth()->user()->name }}</h1>
                <p class="dash-sub">{{ now()->locale('fr')->translatedFormat('l d F Y') }} — Une belle journée s'annonce !</p>
            </div>
        </div>
        <div class="dash-live" role="timer" aria-label="Heure actuelle">
            <span class="live-dot" aria-hidden="true"></span>
            <span class="live-label" id="liveClock"></span>
        </div>
    </header>

    {{-- ══ INDICATEURS ══ --}}
    <section class="dash-kpis" aria-label="Indicateurs du jour">

        <article class="kpi-card">
            <div class="kpi-top">
                <div class="kpi-icon" style="--ic:#c9a96e;--icbg:#c9a96e1f">
                    <i class="bi bi-graph-up-arrow"></i>
                </div>
                <span class="kpi-badge up"><i class="bi bi-arrow-up-right"></i> Aujourd'hui</span>
            </div>
            @if (auth()->user()->hasPermission('dashboard.financials.view'))
                <div class="kpi-val">
                    {{ number_format(\App\Montant::entierSuperieur($stats['ca_jour']), 0, ',', "\u{00A0}") }}
                    <span class="kpi-unit">F</span>
                </div>
                <div class="kpi-lbl">Chiffre d'affaires</div>
            @else
                <div class="kpi-val kpi-masked">•••</div>
                <div class="kpi-lbl">
                    <span class="kpi-marquee"><span>Nom du Restaurant</span></span>
                </div>
            @endif
        </article>

        <article class="kpi-card">
            <div class="kpi-top">
                <div class="kpi-icon" style="--ic:#4f8fd6;--icbg:#4f8fd61f">
                    <i class="bi bi-receipt-cutoff"></i>
                </div>
                <span class="kpi-badge neutral">aujourd'hui</span>
            </div>
            <div class="kpi-val">{{ $stats['commandes_jour'] }}</div>
            <div class="kpi-lbl">Commandes</div>
        </article>

        <article class="kpi-card">
            <div class="kpi-top">
                <div class="kpi-icon" style="--ic:#3fae5c;--icbg:#3fae5c1f">
                    <i class="bi bi-grid-1x2"></i>
                </div>
                <span class="kpi-badge neutral">{{ $pct }}% occupé</span>
            </div>
            <div class="kpi-val">
                {{ $stats['tables_occupees'] }}
                <span class="kpi-unit">/ {{ $stats['tables_total'] }}</span>
            </div>
            <div class="kpi-lbl">Tables occupées</div>
        </article>

        <article class="kpi-card">
            <div class="kpi-top">
                <div class="kpi-icon" style="--ic:#9a6fc4;--icbg:#9a6fc41f">
                    <i class="bi bi-coin"></i>
                </div>
                <span class="kpi-badge neutral">par commande</span>
            </div>
            @if (auth()->user()->hasPermission('dashboard.financials.view'))
                <div class="kpi-val">
                    {{ number_format(\App\Montant::entierSuperieur($stats['ticket_moyen']), 0, ',', "\u{00A0}") }}
                    <span class="kpi-unit">F</span>
                </div>
                <div class="kpi-lbl">Ticket moyen</div>
            @else
                <div class="kpi-val kpi-masked">•••</div>
                <div class="kpi-lbl">
                    <span class="kpi-marquee"><span>Nom du Restaurant</span></span>
                </div>
            @endif
        </article>

    </section>

    {{-- ══ CONTENU PRINCIPAL ══ --}}
    <div class="dash-main">

        {{-- COMMANDES EN COURS --}}
        <section class="dash-panel dash-orders">
            <div class="panel-head">
                <h2 class="panel-title">
                    <i class="bi bi-receipt-cutoff"></i>
                    Commandes en cours
                </h2>
                <a href="{{ route('commandes.index') }}" class="panel-link">
                    Voir tout <i class="bi bi-arrow-right"></i>
                </a>
            </div>

            <table class="dash-table">
                <thead>
                    <tr>
                        <th scope="col">N° commande</th>
                        <th scope="col">Table</th>
                        <th scope="col">Statut</th>
                        <th scope="col" class="num">Montant</th>
                        <th scope="col">Heure</th>
                        <th scope="col"><span class="visually-hidden">Ouvrir</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($stats['commandes_actives'] as $cmd)
                        <tr>
                            <td class="cell-main" data-label="N° commande">
                                <span class="cmd-num">#{{ $cmd->numero }}</span>
                            </td>
                            <td data-label="Table">
                                <span class="table-badge">
                                    <i class="bi bi-grid opacity-50"></i>
                                    {{ $cmd->table?->numero ?? 'Emporter' }}
                                </span>
                            </td>
                            <td data-label="Statut">
                                <span class="status-pill status-{{ $cmd->statut }}">
                                    <span class="status-dot"></span>
                                    {{ ucfirst(str_replace('_', ' ', $cmd->statut)) }}
                                </span>
                            </td>
                            <td class="num amount-cell" data-label="Montant">
                                {{ number_format(\App\Montant::entierSuperieur($cmd->total), 0, ',', "\u{00A0}") }} F
                            </td>
                            <td class="time-cell" data-label="Heure">
                                <i class="bi bi-clock opacity-50"></i>
                                {{ $cmd->created_at->format('H:i') }}
                            </td>
                            <td class="cell-action" data-label="Ouvrir">
                                <a href="{{ route('commandes.show', $cmd) }}" class="row-action" aria-label="Ouvrir la commande #{{ $cmd->numero }}">
                                    <i class="bi bi-arrow-right"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr class="empty-tr">
                            <td colspan="6">
                                <div class="empty-row">
                                    <i class="bi bi-inbox"></i>
                                    <span>Aucune commande en cours</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </section>

        {{-- COLONNE DROITE --}}
        <div class="dash-side">

            {{-- TOP PRODUITS --}}
            <section class="dash-panel">
                <div class="panel-head">
                    <h2 class="panel-title">
                        <i class="bi bi-star"></i>
                        Top produits du jour
                    </h2>
                </div>
                <div class="top-list">
                    @php $max = $stats['top_produits']->first()?->total_vendu ?? 1; @endphp
                    @forelse($stats['top_produits'] as $i => $p)
                        <div class="top-item">
                            <div class="top-rank {{ $i === 0 ? 'gold' : ($i === 1 ? 'silver' : ($i === 2 ? 'bronze' : '')) }}">
                                {{ $i + 1 }}
                            </div>
                            <div class="top-info">
                                <div class="top-nom" title="{{ $p->nom }}">{{ $p->nom }}</div>
                                @if($p->description)<details class="top-desc"><summary><i class="bi bi-chevron-down"></i> Description</summary><div>{{ $p->description }}</div></details>@endif
                                <div class="top-bar-wrap">
                                    <div class="top-bar" style="width:{{ round(($p->total_vendu / $max) * 100) }}%"></div>
                                </div>
                            </div>
                            <div class="top-count">{{ $p->total_vendu }}<span>×</span></div>
                        </div>
                    @empty
                        <div class="empty-row">
                            <i class="bi bi-bar-chart"></i>
                            <span>Pas encore de ventes</span>
                        </div>
                    @endforelse
                </div>
            </section>

            {{-- OCCUPATION TABLES --}}
            <section class="dash-panel">
                <div class="panel-head">
                    <h2 class="panel-title">
                        <i class="bi bi-layout-wtf"></i>
                        Occupation des tables
                    </h2>
                </div>
                <div class="occ-wrap">
                    <div class="occ-ring-wrap" role="img" aria-label="{{ $pct }}% des tables occupées">
                        <svg class="occ-ring" viewBox="0 0 80 80" aria-hidden="true">
                            <circle cx="40" cy="40" r="32" class="ring-bg" />
                            <circle cx="40" cy="40" r="32" class="ring-fill"
                                stroke-dasharray="{{ round((201 * $pct) / 100) }} 201" />
                        </svg>
                        <div class="occ-pct">{{ $pct }}<span>%</span></div>
                    </div>
                    <div class="occ-legend">
                        <div class="occ-leg-item">
                            <span class="occ-dot occupied"></span>
                            <span>Occupées</span>
                            <strong>{{ $stats['tables_occupees'] }}</strong>
                        </div>
                        <div class="occ-leg-item">
                            <span class="occ-dot free"></span>
                            <span>Libres</span>
                            <strong>{{ $stats['tables_total'] - $stats['tables_occupees'] }}</strong>
                        </div>
                        <div class="occ-leg-item">
                            <span class="occ-dot total"></span>
                            <span>Total</span>
                            <strong>{{ $stats['tables_total'] }}</strong>
                        </div>
                    </div>
                </div>
            </section>

        </div>
    </div>
</div>
@endsection

@push('styles')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* ══════════════ TOKENS (thème clair / sombre) ══════════════ */
        .dash {
            --gold:      #c9a96e;
            --gold-ink:  #9a7a3a;
            --gold-s:    color-mix(in srgb, #c9a96e 16%, transparent);
            --ink:       var(--bs-body-color, #14141f);
            --ink2:      var(--bs-body-color, #374151);
            --muted:     var(--bs-secondary-color, #6b7380);
            --border:    var(--bs-border-color, #eceef3);
            --bg:        var(--bs-tertiary-bg, #f4f5f8);
            --white:     var(--bs-body-bg, #fff);
            --radius:    clamp(14px, 1vw + 8px, 18px);
            --gap:       clamp(.85rem, .6rem + 1vw, 1.5rem);
            --pad:       clamp(1rem, .8rem + .8vw, 1.5rem);
            --shadow:    0 1px 2px rgba(20,20,31,.04), 0 6px 20px rgba(20,20,31,.04);
            --shadow-hov:0 4px 10px rgba(20,20,31,.06), 0 14px 34px rgba(20,20,31,.08);
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', sans-serif;
            color: var(--ink);
            padding-bottom: 3rem;
        }
        .dash .min-w-0 { min-width: 0; }
        .dash :is(a, button):focus-visible { outline: 2px solid var(--gold); outline-offset: 2px; }

        /* ══════════════ EN-TÊTE ══════════════ */
        .dash-header {
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
            gap: 1rem; margin-bottom: var(--gap);
        }
        .dash-header-left { display: flex; align-items: center; gap: .9rem; min-width: 0; }
        .dash-avatar {
            width: clamp(42px, 3vw + 30px, 50px); aspect-ratio: 1; border-radius: 14px; flex-shrink: 0;
            background: linear-gradient(135deg, var(--gold), #e3c98f); color: #fff;
            display: grid; place-items: center; font-size: 1.1rem; font-weight: 800;
            box-shadow: 0 6px 16px rgba(201,169,110,.32);
        }
        .dash-title {
            font-size: clamp(1.15rem, .95rem + 1vw, 1.65rem); font-weight: 800; letter-spacing: -.02em;
            margin: 0 0 .15rem; line-height: 1.15; overflow-wrap: anywhere;
        }
        .dash-sub { font-size: clamp(.78rem, .74rem + .2vw, .88rem); color: var(--muted); margin: 0; font-weight: 500; }
        .dash-live {
            display: inline-flex; align-items: center; gap: .55rem; background: var(--white);
            border: 1px solid var(--border); border-radius: 999px; padding: .5rem 1rem;
            font-size: .85rem; font-weight: 700; font-variant-numeric: tabular-nums; box-shadow: var(--shadow);
        }
        .live-dot { width: 8px; height: 8px; border-radius: 50%; background: #39c26a; box-shadow: 0 0 0 3px #39c26a2a; animation: pulse 2s infinite; }
        @keyframes pulse { 0%,100% { opacity: 1; transform: scale(1); } 50% { opacity: .5; transform: scale(.8); } }

        /* ══════════════ INDICATEURS ══════════════ */
        .dash-kpis {
            display: grid; gap: var(--gap); margin-bottom: var(--gap);
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 150px), 1fr));
        }
        @media (min-width: 992px) { .dash-kpis { grid-template-columns: repeat(4, minmax(0, 1fr)); } }

        .kpi-card {
            background: var(--white); border: 1px solid var(--border); border-radius: var(--radius);
            padding: var(--pad); box-shadow: var(--shadow); min-width: 0;
            transition: box-shadow .25s ease, transform .2s ease, border-color .2s ease;
        }
        .kpi-card:hover { box-shadow: var(--shadow-hov); transform: translateY(-2px); }
        .kpi-top { display: flex; align-items: center; justify-content: space-between; gap: .5rem; margin-bottom: 1rem; }
        .kpi-icon {
            width: 40px; aspect-ratio: 1; border-radius: 12px; background: var(--icbg); color: var(--ic);
            display: grid; place-items: center; font-size: 1.1rem; flex-shrink: 0;
        }
        .kpi-badge {
            font-size: .65rem; font-weight: 700; padding: .25rem .6rem; border-radius: 999px;
            letter-spacing: .03em; text-transform: uppercase; white-space: nowrap;
        }
        .kpi-badge.up { background: color-mix(in srgb, #22a35a 14%, transparent); color: #22a35a; }
        .kpi-badge.neutral { background: var(--bg); color: var(--muted); }
        .kpi-val {
            font-size: clamp(1.35rem, 1rem + 1.3vw, 1.85rem); font-weight: 800; line-height: 1.05;
            margin-bottom: .4rem; letter-spacing: -.03em; font-variant-numeric: tabular-nums; overflow-wrap: anywhere;
        }
        .kpi-val.kpi-masked { letter-spacing: .2em; color: var(--muted); opacity: .5; }
        .kpi-unit { font-size: .55em; font-weight: 600; color: var(--muted); letter-spacing: 0; }
        .kpi-lbl { font-size: .78rem; color: var(--muted); font-weight: 600; }
        .kpi-marquee { display: block; overflow: hidden; white-space: nowrap; }
        .kpi-marquee span { display: inline-block; animation: kpiScroll 7s linear infinite; }
        @keyframes kpiScroll { 0% { transform: translateX(0); } 100% { transform: translateX(-100%); } }

        /* ══════════════ DISPOSITION ══════════════ */
        .dash-main { display: grid; gap: var(--gap); grid-template-columns: minmax(0, 1fr); align-items: start; }
        @media (min-width: 1200px) { .dash-main { grid-template-columns: minmax(0, 2fr) minmax(0, 1fr); } }
        .dash-side { display: grid; gap: var(--gap); grid-template-columns: minmax(0, 1fr); }
        @media (min-width: 768px) and (max-width: 1199.98px) { .dash-side { grid-template-columns: repeat(2, minmax(0, 1fr)); } }

        /* ══════════════ PANNEAUX ══════════════ */
        .dash-panel {
            background: var(--white); border: 1px solid var(--border); border-radius: var(--radius);
            overflow: hidden; box-shadow: var(--shadow); container-type: inline-size; container-name: dash-panel;
        }
        .panel-head {
            display: flex; align-items: center; justify-content: space-between; gap: .75rem;
            padding: 1rem var(--pad); border-bottom: 1px solid var(--border);
        }
        .panel-title { font-size: .95rem; font-weight: 700; margin: 0; display: flex; align-items: center; gap: .6rem; min-width: 0; }
        .panel-title i {
            width: 28px; aspect-ratio: 1; border-radius: 8px; background: var(--gold-s); color: var(--gold-ink);
            display: inline-grid; place-items: center; font-size: .85rem; flex-shrink: 0;
        }
        .panel-link {
            font-size: .8rem; font-weight: 600; color: var(--muted); text-decoration: none;
            display: inline-flex; align-items: center; gap: .25rem; white-space: nowrap; transition: color .15s, gap .15s;
        }
        .panel-link:hover { color: var(--ink); gap: .45rem; }

        /* ══════════════ TABLEAU → FICHES ══════════════ */
        .dash-table { width: 100%; border-collapse: collapse; }
        .dash-table thead th {
            padding: .7rem var(--pad); font-size: .68rem; font-weight: 700; text-transform: uppercase;
            letter-spacing: .07em; color: var(--muted); white-space: nowrap; background: var(--bg); text-align: left;
        }
        .dash-table tbody tr { border-bottom: 1px solid var(--border); transition: background .12s; }
        .dash-table tbody tr:last-child { border-bottom: 0; }
        .dash-table tbody tr:hover { background: var(--bg); }
        .dash-table tbody td { padding: .8rem var(--pad); font-size: .85rem; vertical-align: middle; }
        .dash-table .num { text-align: right; white-space: nowrap; }
        .cmd-num { font-weight: 700; }
        .table-badge { display: inline-flex; align-items: center; gap: .35rem; font-size: .8rem; color: var(--muted); font-weight: 500; }
        .amount-cell { font-weight: 800; color: var(--gold-ink); font-variant-numeric: tabular-nums; }
        .time-cell { font-size: .8rem !important; color: var(--muted); font-variant-numeric: tabular-nums; white-space: nowrap; }
        .row-action {
            display: inline-grid; place-items: center; width: 34px; aspect-ratio: 1; border-radius: 10px;
            border: 1px solid var(--border); color: var(--muted); text-decoration: none; font-size: .85rem; transition: all .15s;
        }
        .row-action:hover { background: var(--ink); border-color: var(--ink); color: var(--white); transform: translateX(2px); }

        .status-pill {
            display: inline-flex; align-items: center; gap: .4rem; padding: .25rem .7rem; border-radius: 999px;
            font-size: .72rem; font-weight: 700; letter-spacing: .02em; white-space: nowrap;
            background: color-mix(in srgb, var(--sc, #6b7280) 14%, transparent); color: var(--sc, #6b7280);
        }
        .status-dot { width: 6px; aspect-ratio: 1; border-radius: 50%; background: currentColor; flex-shrink: 0; }
        .status-en_attente { --sc: #c77a0a; }
        .status-en_cours   { --sc: #2b7cd3; }
        .status-pret       { --sc: #22a35a; }
        .status-servi      { --sc: #6b7280; }
        .status-annule     { --sc: #dc3545; }
        .status-valide     { --sc: #22a35a; }

        .empty-row {
            display: flex; flex-direction: column; align-items: center; gap: .6rem;
            padding: 2.5rem 1rem; color: var(--muted); font-size: .85rem; font-weight: 500; text-align: center;
        }
        .empty-row i {
            width: 52px; aspect-ratio: 1; border-radius: 50%; background: var(--bg);
            display: grid; place-items: center; font-size: 1.35rem; opacity: .7;
        }

        @container dash-panel (max-width: 640px) {
            .dash-table thead { display: none; }
            .dash-table, .dash-table tbody, .dash-table tr, .dash-table td { display: block; width: 100%; }
            .dash-table tbody tr {
                width: auto; margin: .7rem; padding: .15rem .95rem .35rem;
                border: 1px solid var(--border); border-radius: 12px; background: var(--white);
            }
            .dash-table tbody tr:hover { background: var(--white); }
            .dash-table tbody td {
                display: flex; align-items: center; justify-content: space-between; gap: 1rem;
                padding: .5rem 0; border-bottom: 1px dashed var(--border); text-align: right;
            }
            .dash-table tbody td::before {
                content: attr(data-label); flex-shrink: 0; text-align: left;
                font-size: .75rem; font-weight: 600; color: var(--muted);
            }
            .dash-table tbody td:last-child { border-bottom: 0; }
            .dash-table td.cell-main { padding-top: .8rem; }
            .dash-table td.cell-action { justify-content: stretch; padding-top: .7rem; }
            .dash-table td.cell-action::before { display: none; }
            .dash-table td.cell-action .row-action { width: 100%; aspect-ratio: auto; height: 40px; }
            .dash-table tbody tr.empty-tr { margin: 0; padding: 0; border: 0; border-radius: 0; }
            .dash-table tr.empty-tr td { display: block; border: 0; }
            .dash-table tr.empty-tr td::before { display: none; }
        }

        /* ══════════════ TOP PRODUITS ══════════════ */
        .top-list { padding: .4rem var(--pad) 1rem; }
        .top-item { display: flex; align-items: center; gap: .8rem; padding: .7rem 0; border-bottom: 1px solid var(--border); }
        .top-item:last-child { border-bottom: 0; }
        .top-rank {
            width: 28px; aspect-ratio: 1; border-radius: 8px; background: var(--bg);
            display: grid; place-items: center; font-size: .72rem; font-weight: 800; color: var(--muted); flex-shrink: 0;
        }
        .top-rank.gold   { background: color-mix(in srgb, #c9a96e 22%, transparent); color: var(--gold-ink); }
        .top-rank.silver { background: color-mix(in srgb, #8a93a5 22%, transparent); color: #7a8396; }
        .top-rank.bronze { background: color-mix(in srgb, #cd7f32 22%, transparent); color: #b06a25; }
        .top-info { flex: 1; min-width: 0; }
        .top-nom { font-size: .85rem; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-bottom: .4rem; }
        .top-desc { font-size: .72rem; line-height: 1.35; color: #64748b; overflow-wrap: anywhere; margin: -2px 0 7px; }
        .top-desc summary { display:inline-flex;align-items:center;gap:4px;list-style:none;color:#9a593a;font-weight:700;cursor:pointer; }
        .top-desc summary::-webkit-details-marker { display:none; }
        .top-desc summary i { font-size:10px;transition:transform .16s; }
        .top-desc[open] summary i { transform:rotate(180deg); }
        .top-desc div { margin-top:5px;white-space:pre-line; }
        .top-bar-wrap { height: 5px; background: var(--bg); border-radius: 4px; overflow: hidden; }
        .top-bar { height: 100%; background: linear-gradient(90deg, var(--gold), #e8c98a); border-radius: 4px; transition: width .6s ease; }
        .top-count { font-size: .85rem; font-weight: 800; min-width: 36px; text-align: right; font-variant-numeric: tabular-nums; }
        .top-count span { font-size: .65rem; color: var(--muted); margin-left: 1px; }

        /* ══════════════ OCCUPATION ══════════════ */
        .occ-wrap { padding: 1.1rem var(--pad) 1.4rem; display: flex; align-items: center; gap: clamp(1rem, 3vw, 1.75rem); flex-wrap: wrap; }
        .occ-ring-wrap { position: relative; width: clamp(76px, 8vw, 92px); aspect-ratio: 1; flex-shrink: 0; }
        .occ-ring { width: 100%; height: 100%; transform: rotate(-90deg); }
        .ring-bg { fill: none; stroke: var(--bg); stroke-width: 8; }
        .ring-fill { fill: none; stroke: var(--gold); stroke-width: 8; stroke-linecap: round; transition: stroke-dasharray .8s ease; }
        .occ-pct { position: absolute; inset: 0; display: grid; place-items: center; font-size: 1.05rem; font-weight: 800; }
        .occ-pct span { font-size: .7rem; font-weight: 500; color: var(--muted); margin-left: 1px; }
        .occ-legend { flex: 1 1 150px; display: flex; flex-direction: column; gap: .6rem; min-width: 0; }
        .occ-leg-item { display: flex; align-items: center; gap: .55rem; font-size: .82rem; font-weight: 500; }
        .occ-leg-item strong { margin-left: auto; font-weight: 700; font-variant-numeric: tabular-nums; }
        .occ-dot { width: 9px; aspect-ratio: 1; border-radius: 50%; flex-shrink: 0; }
        .occ-dot.occupied { background: var(--gold); }
        .occ-dot.free { background: var(--bg); border: 1px solid var(--border); }
        .occ-dot.total { background: #b0b7c3; }

        @media (prefers-reduced-motion: reduce) {
            .dash *, .dash *::before { animation: none !important; transition: none !important; }
        }
    </style>
@endpush

@push('scripts')
    <script>
        setTimeout(() => location.reload(), 60000);

        function updateLiveClock() {
            var el = document.getElementById('liveClock');
            if (!el) return;
            var now = new Date();
            el.textContent = now.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
        }
        setInterval(updateLiveClock, 1000);
        updateLiveClock();
    </script>
@endpush
