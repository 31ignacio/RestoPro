@php
    $formatQuantite = fn ($quantite) => rtrim(rtrim(number_format((float) $quantite, 2, ',', ' '), '0'), ',');
    $formatCa = fn ($ca) => number_format(\App\Montant::entierSuperieur($ca), 0, ',', ' ').' '.$monnaie;
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Rapport des ventes produits</title>
    <style>
        @page { margin: 28px 32px; }
        body { color: #20242a; font-family: DejaVu Sans, sans-serif; font-size: 10px; }
        h1 { font-size: 20px; margin: 0 0 5px; }
        h2 { font-size: 13px; margin: 22px 0 8px; }
        .muted { color: #687080; }
        .filters { border: 1px solid #d9dde4; border-radius: 5px; margin: 16px 0; padding: 10px; }
        .stats { margin: 12px 0 18px; }
        .stats td { background: #f3f5f7; padding: 9px; width: 33.33%; }
        .stats strong { display: block; font-size: 15px; margin-top: 3px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border-bottom: 1px solid #e2e5e9; padding: 7px 8px; }
        th { background: #f3f5f7; text-align: left; }
        .number { text-align: right; }
        .footer { border-top: 1px solid #d9dde4; color: #687080; margin-top: 24px; padding-top: 8px; }
    </style>
</head>
<body>
    <h1>Rapport des ventes par produit</h1>
    <div class="muted">Période : {{ $filters['debut'] }} au {{ $filters['fin'] }}</div>

    <div class="filters">
        <strong>Filtres appliqués</strong><br>
        Catégorie : {{ $categorie?->nom ?? 'Toutes' }}<br>
        Produit : {{ $produit?->nom ?? 'Tous' }}
    </div>

    <table class="stats">
        <tr>
            <td>CA total<strong>{{ $formatCa($report['stats']['ca']) }}</strong></td>
            <td>CA repas<strong>{{ $formatCa($report['stats']['ca_repas']) }}</strong></td>
            <td>CA boissons<strong>{{ $formatCa($report['stats']['ca_boissons']) }}</strong></td>
        </tr>
    </table>

    <h2>Détail des produits vendus</h2>
    <table>
        <thead>
            <tr>
                <th>Catégorie</th>
                <th>Produit</th>
                <th class="number">Quantité vendue</th>
                <th class="number">CA</th>
                <th class="number">Commandes</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($report['produits'] as $ligne)
                <tr>
                    <td>{{ $ligne->categorie }}</td>
                    <td>{{ $ligne->nom }}</td>
                    <td class="number">{{ $formatQuantite($ligne->quantite) }}</td>
                    <td class="number">{{ $formatCa($ligne->ca) }}</td>
                    <td class="number">{{ $ligne->commandes }}</td>
                </tr>
            @empty
                <tr><td colspan="5">Aucune vente sur cette période.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">Rapport généré le {{ now()->format('d/m/Y H:i') }}</div>
</body>
</html>
