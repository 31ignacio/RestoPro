@php
    $formatQuantite = fn ($quantite) => rtrim(rtrim(number_format((float) $quantite, 3, ',', ' '), '0'), ',');
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Historique du magasin</title>
    <style>
        @page { margin: 28px 32px; }
        body { color:#202b36; font-family:DejaVu Sans,sans-serif; font-size:10px; }
        h1 { margin:0 0 5px; color:#173a41; font-size:21px; }
        .subtitle,.muted { color:#718096; }
        .filters { margin:16px 0; padding:11px 13px; border:1px solid #dce8e3; background:#f4faf7; }
        table { width:100%; border-collapse:collapse; }
        th,td { padding:8px; border-bottom:1px solid #e5eaee; text-align:left; }
        th { background:#edf4f1; color:#425d55; font-size:9px; text-transform:uppercase; }
        .number { text-align:right; }
        .entry { color:#18734f; }
        .exit { color:#b84040; }
        .footer { margin-top:22px; padding-top:8px; border-top:1px solid #dce3e8; color:#718096; }
    </style>
</head>
<body>
    <h1>Historique des mouvements magasin</h1>
    <div class="subtitle">Suivi séparé du stock des ventes</div>

    <div class="filters">
        <strong>Filtres appliqués</strong><br>
        Période : {{ $filters['debut'] ?? 'sans début' }} au {{ $filters['fin'] ?? 'sans fin' }}<br>
        Type : {{ isset($filters['type']) ? ($filters['type'] === 'entree' ? 'Entrées' : 'Sorties') : 'Tous' }}<br>
        Produit : {{ $produitFiltre?->nom ?? 'Tous' }}
    </div>

    <table>
        <thead><tr><th>Date</th><th>Produit</th><th>Type</th><th class="number">Quantité</th><th class="number">Avant</th><th class="number">Après</th><th>Motif</th><th>Utilisateur</th></tr></thead>
        <tbody>
        @forelse($mouvements as $mouvement)
            <tr>
                <td>{{ $mouvement->created_at->format('d/m/Y H:i') }}</td>
                <td>{{ $mouvement->produit->nom }}</td>
                <td class="{{ $mouvement->type }}">{{ $mouvement->type === 'entree' ? 'Entrée' : 'Sortie' }}</td>
                <td class="number">{{ $formatQuantite($mouvement->quantite) }}</td>
                <td class="number">{{ $formatQuantite($mouvement->quantite_avant) }}</td>
                <td class="number">{{ $formatQuantite($mouvement->quantite_apres) }}</td>
                <td>{{ $mouvement->motif ?: '—' }}</td>
                <td>{{ $mouvement->user->name }}</td>
            </tr>
        @empty
            <tr><td colspan="8">Aucun mouvement ne correspond aux filtres.</td></tr>
        @endforelse
        </tbody>
    </table>

    <div class="footer">{{ $mouvements->count() }} mouvement(s) · Rapport généré le {{ now()->format('d/m/Y à H:i') }}</div>
</body>
</html>
