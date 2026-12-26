@php
    $formatQuantite = fn ($quantite) => rtrim(rtrim(number_format((float) $quantite, 3, ',', ' '), '0'), ',');
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>État du stock ventes</title>
    <style>
        @page { margin: 30px 34px; }
        body { color:#202b36; font-family:DejaVu Sans,sans-serif; font-size:10px; }
        h1 { margin:0 0 5px; color:#283243; font-size:21px; }
        .subtitle,.muted { color:#718096; }
        .summary { margin:18px 0; border-collapse:separate; border-spacing:8px 0; width:100%; }
        .summary td { width:50%; padding:12px; background:#fffbeb; }
        .summary span { display:block; color:#718096; font-size:9px; }
        .summary strong { display:block; margin-top:4px; color:#283243; font-size:17px; }
        .filter { margin:14px 0; padding:9px 11px; border:1px solid #eee5cf; background:#fffdf7; }
        table.items { width:100%; border-collapse:collapse; }
        .items th,.items td { padding:8px 9px; border-bottom:1px solid #e5eaee; text-align:left; }
        .items th { background:#faf8f1; color:#667085; font-size:9px; text-transform:uppercase; }
        .items .category td { padding:8px 9px; border-top:1px solid #ebe5d7; background:#f7f4eb; color:#725d2a; font-size:10px; font-weight:bold; }
        .number { text-align:right!important; }
        .ok { color:#18734f; }
        .warn { color:#a16207; }
        .empty { color:#b84040; }
        .footer { margin-top:22px; padding-top:8px; border-top:1px solid #dce3e8; color:#718096; }
    </style>
</head>
<body>
    <h1>État actuel du stock ventes</h1>
    <div class="subtitle">Stock utilisé par les ventes · {{ now()->format('d/m/Y à H:i') }}</div>

    @if($recherche || $alerteSeulement)
        <div class="filter">
            @if($recherche)
                Recherche : <strong>{{ $recherche }}</strong>
            @endif
            @if($alerteSeulement)
                {{ $recherche ? '· ' : '' }}Produits sous le seuil d'alerte uniquement
            @endif
        </div>
    @endif

    <table class="summary">
        <tr>
            <td><span>Produits suivis</span><strong>{{ $stocks->count() }}</strong></td>
            <td><span>Sous le seuil d'alerte</span><strong>{{ $alertes }}</strong></td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr><th>Produit</th><th class="number">Quantité</th><th class="number">Seuil</th><th>État</th></tr>
        </thead>
        <tbody>
        @forelse($stocks->groupBy('produit.categorie_id') as $stocksCategorie)
            <tr class="category"><td colspan="4">{{ $stocksCategorie->first()->produit->categorie->nom }}</td></tr>
            @foreach($stocksCategorie as $stock)
                @php
                    $etat = $stock->quantite <= 0 ? 'empty' : ($stock->isEnAlerte() ? 'warn' : 'ok');
                    $libelle = ['empty' => 'Épuisé', 'warn' => 'Sous le seuil', 'ok' => 'Suffisant'][$etat];
                @endphp
                <tr>
                    <td>{{ $stock->produit->nom }}</td>
                    <td class="number">{{ $formatQuantite($stock->quantite) }} {{ $stock->unite }}</td>
                    <td class="number">{{ $formatQuantite($stock->seuil_alerte) }} {{ $stock->unite }}</td>
                    <td class="{{ $etat }}">{{ $libelle }}</td>
                </tr>
            @endforeach
        @empty
            <tr><td colspan="4">Aucun produit ne correspond aux filtres.</td></tr>
        @endforelse
        </tbody>
    </table>

    <div class="footer">État généré le {{ now()->format('d/m/Y à H:i') }}</div>
</body>
</html>
