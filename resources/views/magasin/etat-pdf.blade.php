@php
    $formatQuantite = fn ($quantite) => rtrim(rtrim(number_format((float) $quantite, 3, ',', ' '), '0'), ',');
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>État du magasin</title>
    <style>
        @page { margin: 30px 34px; }
        body { color:#202b36; font-family:DejaVu Sans,sans-serif; font-size:10px; }
        h1 { margin:0 0 5px; color:#173a41; font-size:21px; }
        .subtitle,.muted { color:#718096; }
        .summary { margin:18px 0; border-collapse:separate; border-spacing:8px 0; width:100%; }
        .summary td { width:50%; padding:12px; background:#f2f7f4; }
        .summary span { display:block; color:#718096; font-size:9px; }
        .summary strong { display:block; margin-top:4px; color:#20372e; font-size:17px; }
        .filter { margin:14px 0; padding:9px 11px; border:1px solid #e2ebe6; background:#f8fbf9; }
        table.items { width:100%; border-collapse:collapse; }
        .items th,.items td { padding:8px 9px; border-bottom:1px solid #e5eaee; text-align:left; }
        .items th { background:#edf4f1; color:#425d55; font-size:9px; text-transform:uppercase; }
        .items .category td { padding:8px 9px; border-top:1px solid #dce8e1; background:#f2f7f4; color:#315d49; font-size:10px; font-weight:bold; }
        .number { text-align:right!important; }
        .status { color:#18734f; }
        .empty { color:#788392; }
        .footer { margin-top:22px; padding-top:8px; border-top:1px solid #dce3e8; color:#718096; }
    </style>
</head>
<body>
    <h1>État actuel du magasin</h1>
    <div class="subtitle">Inventaire indépendant du stock des ventes · {{ now()->format('d/m/Y à H:i') }}</div>

    @if($recherche)
        <div class="filter">Recherche : <strong>{{ $recherche }}</strong></div>
    @endif

    <table class="summary">
        <tr>
            <td><span>Produits listés</span><strong>{{ $produits->count() }}</strong></td>
            <td><span>Produits avec stock</span><strong>{{ $produitsEnStock }}</strong></td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr><th>Produit</th><th class="number">Quantité magasin</th><th>État</th></tr>
        </thead>
        <tbody>
        @forelse($produits->groupBy('categorie_id') as $produitsCategorie)
            <tr class="category"><td colspan="3">{{ $produitsCategorie->first()->categorie->nom }}</td></tr>
            @foreach($produitsCategorie as $produit)
                @php $quantite = $produit->magasinStock?->quantite ?? 0; @endphp
                <tr>
                    <td>{{ $produit->nom }}</td>
                    <td class="number">{{ $formatQuantite($quantite) }}</td>
                    <td class="{{ (float) $quantite > 0 ? 'status' : 'empty' }}">
                        {{ (float) $quantite > 0 ? 'En magasin' : 'Aucun stock' }}
                    </td>
                </tr>
            @endforeach
        @empty
            <tr><td colspan="3">Aucun produit ne correspond à cette recherche.</td></tr>
        @endforelse
        </tbody>
    </table>

    <div class="footer">État généré le {{ now()->format('d/m/Y à H:i') }}</div>
</body>
</html>
