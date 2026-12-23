<!doctype html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ $invoice->reference }} — Facture Hébergement</title>
    <style>
        * {
            box-sizing: border-box
        }

        body {
            margin: 0;
            background: #f1f5f9;
            color: #172033;
            font: 15px Arial, sans-serif
        }

        .invoice {
            max-width: 900px;
            margin: 28px auto;
            background: #fff;
            padding: 42px;
            border-radius: 12px;
            box-shadow: 0 8px 30px #0f172a12
        }

        .muted {
            color: #64748b
        }

        .actions {
            display: flex;
            justify-content: flex-end;
            margin: 0 0 24px
        }

        .print-action {
            display: inline-flex;
            align-items: center;
            padding: 12px 20px;
            border: 0;
            border-radius: 8px;
            background: #172554;
            color: white;
            font-weight: bold;
            font-size: 15px;
            cursor: pointer
        }

        .print-action:hover {
            background: #1e3a8a
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 22px
        }

        th,
        td {
            padding: 11px 8px;
            border-bottom: 1px solid #e2e8f0
        }

        th {
            text-align: left;
            background: #f8fafc
        }

        .num {
            text-align: right;
            white-space: nowrap
        }

        .heading {
            display: flex;
            justify-content: space-between;
            gap: 20px;
            align-items: flex-start
        }

        hr {
            border: 0;
            border-top: 1px solid #e2e8f0;
            margin: 25px 0
        }

        .customer {
            display: flex;
            justify-content: space-between;
            gap: 24px
        }

        .back {
            display: inline-block;
            margin-top: 25px;
            color: #334155
        }

        @media print {
            body {
                background: #fff
            }

            .invoice {
                margin: 0;
                max-width: none;
                padding: 0;
                box-shadow: none;
                border-radius: 0
            }

            .no-print {
                display: none !important
            }
        }
    </style>
</head>

<body>
    <main class="invoice">
        <div class="actions no-print"><button class="print-action" type="button" onclick="window.print()">Imprimer /
                enregistrer en PDF</button></div>
        <div class="heading">
            <div>
                <div class="muted">{{ $restaurant['nom'] }}</div>
                <h1>Facture {{ ucfirst($invoice->type) }}</h1>
                <div class="muted">{{ $restaurant['adresse'] }} @if ($restaurant['tel'])
                        · {{ $restaurant['tel'] }}
                    @endif
                </div>
            </div>
            <div class="num"><strong>{{ $invoice->reference }}</strong>
                <div class="muted">Émise le {{ $invoice->issued_at->format('d/m/Y à H:i') }}</div>
            </div>
        </div>
        <hr>
        <div class="customer">
            <div>
                <div class="muted">CLIENT</div><strong>{{ $invoice->stay->customer->nom }}</strong>
                <div>{{ $invoice->stay->customer->telephone }}</div>
                <div>{{ $invoice->stay->customer->email }}</div>
            </div>
            <div class="num">
                <div class="muted">SÉJOUR</div><strong>{{ $invoice->stay->reference }}</strong>
                <div>Chambre {{ $invoice->stay->room->numero }}</div>
                <div>{{ $invoice->stay->nuits }} nuit(s) · du {{ $invoice->stay->arrive_at->format('d/m/Y') }} au
                    {{ ($invoice->stay->depart_at ?? $invoice->stay->depart_prevu_at)->format('d/m/Y') }}</div>
            </div>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Désignation</th>
                    <th class="num">Qté</th>
                    <th class="num">Prix unitaire</th>
                    <th class="num">Montant</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($invoice->items as $item)
                    <tr>
                        <td>{{ $item->description }}</td>
                        <td class="num">{{ number_format((float) $item->quantite, 2, ',', ' ') }}</td>
                        <td class="num">{{ number_format((float) $item->prix_unitaire, 0, ',', ' ') }} F</td>
                        <td class="num">{{ number_format((float) $item->montant, 0, ',', ' ') }} F</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="3" class="num">Total facturé</th>
                    <th class="num">{{ number_format((float) $invoice->total, 0, ',', ' ') }} F</th>
                </tr>
                <tr>
                    <td colspan="3" class="num">Paiements affectés</td>
                    <td class="num">{{ number_format($paid, 0, ',', ' ') }} F</td>
                </tr>
                <tr>
                    <th colspan="3" class="num">Solde de cette facture</th>
                    <th class="num">{{ number_format(max(0, (float) $invoice->total - $paid), 0, ',', ' ') }} F</th>
                </tr>
            </tfoot>
        </table>
        @if ($invoice->allocations->isNotEmpty())
            <h2>Règlements affectés</h2>
            <ul>
                @foreach ($invoice->allocations as $allocation)
                    <li>{{ $allocation->created_at->format('d/m/Y H:i') }} ·
                        {{ ucfirst(str_replace('_', ' ', $allocation->payment->mode)) }} ·
                        {{ number_format((float) $allocation->montant, 0, ',', ' ') }} F ·
                        {{ $allocation->payment->user->name }} @if ($allocation->payment->reference)
                            ({{ $allocation->payment->reference }})
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
        <a class="back no-print" href="{{ route('hotel.reception') }}">Retour à la réception</a>
    </main>
</body>

</html>
