<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ticket {{ $stay->reference }} — {{ $restaurant['nom'] }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #f1f5f9; color: #111; font: 12px/1.4 Arial, sans-serif; }
        .ticket { width: 72mm; margin: 20px auto; padding: 4mm; background: #fff; }
        .actions { width: 72mm; margin: 16px auto 0; text-align: right; }
        .actions button { padding: 9px 14px; border: 0; border-radius: 5px; background: #172554; color: #fff; font-weight: 700; cursor: pointer; }
        .center { text-align: center; }
        .logo { display: block; max-width: 24mm; max-height: 20mm; margin: 0 auto 2mm; object-fit: contain; }
        .name { font-size: 16px; font-weight: 700; text-transform: uppercase; }
        .contact { margin-top: 1mm; overflow-wrap: anywhere; }
        .rule { margin: 3mm 0; border: 0; border-top: 1px dashed #222; }
        .ticket-title { margin: 0; font-size: 14px; letter-spacing: .08em; }
        .welcome { margin: 2mm 0 0; font-weight: 700; }
        .line { display: flex; justify-content: space-between; gap: 3mm; margin: 1.4mm 0; }
        .line span:first-child { flex: 1; }
        .line strong { text-align: right; overflow-wrap: anywhere; }
        .amounts .line { margin: 1.7mm 0; }
        .total { font-size: 14px; font-weight: 700; }
        .instructions { margin: 0; text-align: center; }
        .code { font: 700 13px/1.3 "Courier New", monospace; overflow-wrap: anywhere; }
        .note { margin-top: 2mm; text-align: center; }
        @page { size: 80mm auto; margin: 3mm; }
        @media print {
            html, body { width: 80mm; margin: 0; background: #fff; }
            .actions { display: none; }
            .ticket { width: 100%; margin: 0; padding: 0; }
        }
    </style>
</head>
<body>
    <div class="actions"><button type="button" onclick="window.print()">Imprimer le ticket</button></div>
    <main class="ticket">
        <header class="center">
            @if ($restaurant['logo'])
                <img class="logo" src="{{ $restaurant['logo'] }}" alt="Logo de {{ $restaurant['nom'] }}">
            @endif
            <div class="name">{{ $restaurant['nom'] }}</div>
            @if ($restaurant['adresse'])
                <div class="contact">{{ $restaurant['adresse'] }}</div>
            @endif
            @if ($restaurant['tel'])
                <div class="contact">Tél. : {{ $restaurant['tel'] }}</div>
            @endif
            @if ($restaurant['email'])
                <div class="contact">{{ $restaurant['email'] }}</div>
            @endif
        </header>

        <hr class="rule">
        <section>
            <h1 class="ticket-title center">TICKET DE RÉCEPTION</h1>
            @if ($restaurant['entete'])
                <p class="welcome center">{{ $restaurant['entete'] }}</p>
            @endif
            <div class="line"><span>N° ticket</span><strong>TKT-{{ $stay->created_at->format('Ymd') }}-{{ str_pad((string) $stay->id, 6, '0', STR_PAD_LEFT) }}</strong></div>
            <div class="line"><span>Réservation</span><strong>{{ $stay->reservation?->reference ?? 'Client de passage' }}</strong></div>
            <div class="line"><span>Client</span><strong>{{ $stay->customer->nom }}</strong></div>
            <div class="line"><span>Chambre</span><strong>{{ $stay->room->numero }}</strong></div>
        </section>

        <hr class="rule">
        <section>
            <div class="line"><span>Entrée</span><strong>{{ $stay->arrive_at->format('d/m/Y à H:i') }}</strong></div>
            <div class="line"><span>Sortie prévue</span><strong>{{ $stay->depart_prevu_at->format('d/m/Y à H:i') }}</strong></div>
            <div class="line"><span>Nombre de nuitées</span><strong>{{ $stay->nuits }}</strong></div>
        </section>

        <hr class="rule">
        <section class="amounts">
            <div class="line total"><span>Montant total</span><strong>{{ number_format((float) $stay->hebergement_total, 0, ',', ' ') }} F</strong></div>
            <div class="line"><span>Montant déjà payé</span><strong>{{ number_format($paid, 0, ',', ' ') }} F</strong></div>
            <div class="line"><span>Solde restant</span><strong>{{ number_format($balance, 0, ',', ' ') }} F</strong></div>
        </section>

        <hr class="rule">
        <section class="center">
            <div>CODE UNIQUE DE SÉJOUR</div>
            <div class="code">{{ $stay->reference }}</div>
        </section>
        <hr class="rule">
        <p class="instructions">Nous vous souhaitons un agréable séjour. Votre départ est prévu au plus tard à 12h00. Merci de présenter ce ticket à la réception lors de votre départ.</p>
        @if ($restaurant['message'])
            <p class="note">{{ $restaurant['message'] }}</p>
        @endif
        @if ($restaurant['note'])
            <p class="note">{{ $restaurant['note'] }}</p>
        @endif
    </main>
    <script>
        window.addEventListener('load', function () {
            window.print();
        }, { once: true });
    </script>
</body>
</html>
