<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $restaurant['nom'] }} — Menu</title>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<style>
:root{
  --bg:     #F7F3EB;
  --white:  #FFFFFF;
  --card:   #FFFFFF;
  --border: #E9E1D5;
  --ink:    #111110;
  --ink2:   #6B6B69;
  --ink3:   #AEAEAC;
  --pop:    #9A593A;
  --pop-lt: rgba(154,89,58,.08);
  --pop-md: rgba(154,89,58,.20);
  --sans:   'DM Sans', system-ui, sans-serif;
  --head:   'Fraunces', Georgia, serif;
  --r: 18px; --r-sm: 12px;
}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;-webkit-tap-highlight-color:transparent}
html{scroll-behavior:smooth}
body{font-family:var(--sans);background:radial-gradient(ellipse at 5% 0%,rgba(204,155,99,.13),transparent 34%),radial-gradient(ellipse at 95% 45%,rgba(154,89,58,.055),transparent 32%),var(--bg);color:var(--ink);-webkit-font-smoothing:antialiased;padding-bottom:120px;overflow-x:hidden;font-size:14px;line-height:1.45}
button{font-family:inherit}
button:focus-visible,a:focus-visible,.ifield:focus-visible{outline:2px solid var(--pop);outline-offset:2px}
.prod-prix,.p-prix,.cart-price,.si-px,.t-row span,.t-main span{font-variant-numeric:tabular-nums}

/* ─── TICKER ─── */
.ticker{background:var(--ink);overflow:hidden;white-space:nowrap;padding:8px 0}
.ticker-inner{display:inline-block;animation:tick 42s linear infinite;white-space:nowrap}
.ticker-inner span{font-size:12px;color:rgba(255,255,255,.65);padding:0 18px}
.ticker-inner span b{color:#fff;font-weight:600}
.ticker-inner .sep{color:rgba(255,255,255,.25);padding:0}
@keyframes tick{from{transform:translateX(0)}to{transform:translateX(-50%)}}
@media (prefers-reduced-motion:reduce){.ticker-inner{animation:none}}

/* ─── HEADER ─── */
.hdr{background:var(--white);position:sticky;top:0;z-index:100;border-bottom:1px solid var(--border)}
.hdr-top{display:flex;align-items:center;justify-content:space-between;padding:14px 16px 10px;gap:12px}
.brand{display:flex;align-items:center;gap:11px;min-width:0}
.brand-ico{
  width:42px;height:42px;border-radius:50%;background:var(--pop);
  display:flex;align-items:center;justify-content:center;
  font-family:var(--head);font-size:21px;font-weight:700;color:#fff;flex-shrink:0;
}
.brand-name{font-family:var(--head);font-size:20px;font-weight:700;color:var(--ink);line-height:1.1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.brand-sub{font-size:12px;color:var(--ink2);margin-top:2px}
.tbl-chip{
  display:flex;align-items:center;gap:6px;flex-shrink:0;
  border-radius:30px;padding:7px 13px;font-size:13px;font-weight:600;
  color:var(--pop);background:var(--pop-lt);
}

/* ─── SEARCH ─── */
.search-row{padding:2px 16px 0}
.search-box{
  display:flex;align-items:center;gap:9px;
  background:var(--bg);border:1.5px solid transparent;
  border-radius:30px;padding:11px 16px;transition:border-color .15s,background .15s;
}
.search-box:focus-within{border-color:var(--pop);background:var(--white)}
.search-box input{background:transparent;border:none;outline:none;color:var(--ink);font-size:15px;flex:1;font-family:var(--sans);min-width:0}
.search-box input::placeholder{color:var(--ink3)}
.search-box i{color:var(--ink2);font-size:15px;flex-shrink:0}
#s-clear{cursor:pointer;display:none}

/* ─── CATS ─── */
.cats{display:flex;gap:8px;overflow-x:auto;padding:12px 16px 14px;scroll-snap-type:x proximity;scroll-padding-inline:16px;overscroll-behavior-inline:contain;-webkit-overflow-scrolling:touch;touch-action:pan-x;scrollbar-width:none}
.cats::-webkit-scrollbar{display:none}
.cats-shell{position:relative}
.cats-arrow{display:none;position:absolute;z-index:3;top:50%;transform:translateY(-50%);width:30px;height:30px;padding:0;align-items:center;justify-content:center;border:1px solid var(--border);border-radius:50%;background:var(--white);color:var(--ink);box-shadow:0 2px 8px rgba(20,20,31,.16);cursor:pointer;touch-action:manipulation}
.cats-arrow i{font-size:15px;line-height:1}
.cats-shell.can-scroll-left .cats-arrow.left,.cats-shell.can-scroll-right .cats-arrow.right{display:flex}
.cats-arrow.left{left:5px}.cats-arrow.right{right:5px}
.cats-shell.can-scroll-left .cats{padding-left:42px}.cats-shell.can-scroll-right .cats{padding-right:42px}
.c-pill{
  display:inline-flex;align-items:center;gap:6px;
  padding:8px 15px;border-radius:30px;
  border:1.5px solid var(--border);background:var(--white);
  color:var(--ink2);font-size:13px;font-weight:500;
  white-space:nowrap;cursor:pointer;
  transition:background .14s,color .14s,border-color .14s;flex-shrink:0;-webkit-appearance:none;scroll-snap-align:start;
}
.c-pill.on{background:var(--ink);border-color:var(--ink);color:#fff;font-weight:600}
.c-pill:hover:not(.on){border-color:var(--ink2);color:var(--ink)}

/* ─── COMMANDE ACTIVE ─── */
.ord-banner{
  background:var(--white);border:1.5px solid var(--border);
  border-left:4px solid var(--pop);border-radius:var(--r);
  padding:12px 14px;display:flex;align-items:center;gap:12px;
  max-width:820px;margin:0 auto;
}
.ord-ico{font-size:22px;flex-shrink:0}
.ord-lbl{font-size:12px;color:var(--ink2)}
.ord-num{font-size:17px;font-weight:700;color:var(--ink);font-family:var(--head)}
.ord-st{font-size:13px;color:var(--pop);margin-top:1px;font-weight:600}
.ord-btn{
  background:var(--ink);color:#fff;border:none;border-radius:30px;
  padding:10px 16px;font-size:13px;font-weight:600;text-decoration:none;
  cursor:pointer;white-space:nowrap;
}

/* ─── SÉLECTION DU CHEF ─── */
.promo-wrap{padding:24px 0 0 16px;max-width:820px;margin:0 auto}
.section-label{font-family:var(--head);font-size:22px;font-weight:700;color:var(--ink);margin-bottom:12px}
.promo-row{display:flex;gap:12px;overflow-x:auto;padding:0 16px 4px 0;scrollbar-width:none}
.promo-row::-webkit-scrollbar{display:none}
.p-card{
  flex-shrink:0;width:214px;border-radius:var(--r);
  overflow:hidden;background:var(--card);border:1.5px solid var(--border);
  cursor:pointer;transition:transform .15s,border-color .15s;
}
.p-card:active{transform:scale(.97)}
.p-card:hover{border-color:var(--pop)}
.p-card-img{position:relative;height:140px;overflow:hidden}
.p-card-img img{width:100%;height:100%;object-fit:cover;display:block}
.p-badge{
  position:absolute;top:10px;left:10px;
  background:var(--pop);color:#fff;
  font-size:11px;font-weight:600;
  padding:4px 10px;border-radius:20px;
}
.p-body{padding:11px 13px 13px}
.p-nom{font-size:15px;font-weight:600;color:var(--ink);margin-bottom:5px;line-height:1.25;font-family:var(--head)}
.desc-toggle{margin:5px 0 8px;color:var(--ink2);font-size:11px;line-height:1.45}
.desc-toggle summary{display:inline-flex;align-items:center;gap:5px;list-style:none;color:var(--pop);font-weight:700;cursor:pointer;user-select:none}
.desc-toggle summary::-webkit-details-marker{display:none}.desc-toggle summary i{font-size:10px;transition:transform .16s}.desc-toggle[open] summary i{transform:rotate(180deg)}
.desc-toggle .desc-full{display:block;margin-top:6px;white-space:pre-line;overflow-wrap:anywhere;color:var(--ink2);font-size:12px}
.grillade-picker{display:none;max-width:820px;margin:22px auto 8px;padding:18px 16px;background:#fffaf0;border:1px solid #f1d99c;border-radius:18px;box-shadow:0 8px 22px rgba(117,82,18,.08);scroll-margin-top:150px}
.grillade-picker.show{display:block}.grillade-picker-head{display:flex;align-items:center;gap:10px;margin-bottom:13px;color:#6b4e0a}.grillade-picker-head>i{font-size:23px;color:#bd8a15}.grillade-picker-head strong,.grillade-picker-head small{display:block}.grillade-picker-head small{font-size:12px;color:#7c6a3a;margin-top:2px}
.grillade-picker-toggle{margin-left:auto;white-space:nowrap;border:0;background:transparent;color:#7c6a3a;font-size:12px;font-weight:600;cursor:pointer}
.grillade-options[hidden],.grillade-option[hidden]{display:none}
.grillade-options{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:8px}.grillade-option{display:flex;align-items:center;gap:8px;text-align:left;padding:10px;border:1px solid #eadfbf;background:#fff;border-radius:11px;color:#34312a;font-size:13px;cursor:pointer}.grillade-option b{margin-left:auto;color:#198754;font-size:10px}.grillade-option.selected{border-color:#c99c32;background:#fff8e5}.grillade-option .pick-check{display:grid;place-items:center;width:22px;height:22px;border:1px solid #d8cfb7;border-radius:7px;color:#fff}.grillade-option.selected .pick-check{background:#b58313;border-color:#b58313}.grillade-required{display:block;color:#a43b2b;margin-top:10px}
.p-prix{font-size:15px;font-weight:700;color:var(--pop)}
.p-old{font-size:12px;color:var(--ink3);text-decoration:line-through;margin-left:4px}

/* ─── MENU : GRILLE DE PLATS ─── */
#menu-wrap{max-width:820px;margin:0 auto}
.sec-block{
  padding:30px 16px 0;
  display:grid;grid-template-columns:repeat(auto-fill,minmax(156px,1fr));gap:12px;
}
.sec-head{grid-column:1/-1;display:flex;align-items:center;gap:12px;margin-bottom:2px}
.sec-ttl{font-family:var(--head);font-size:26px;font-weight:700;color:var(--ink);white-space:nowrap}
.sec-line{flex:1;height:1px;background:var(--border)}

.prod{
  position:relative;display:flex;flex-direction:column;
  background:var(--card);border:1.5px solid var(--border);
  border-radius:var(--r);overflow:hidden;
  transition:border-color .14s,box-shadow .14s;
}
.prod.sel{border-color:var(--pop);box-shadow:0 4px 18px var(--pop-md)}
.prod-img-col{width:100%;height:124px;position:relative;background:var(--border);flex-shrink:0}
.prod-img{width:100%;height:100%;object-fit:cover;display:block}
.prod-badge{display:none}
.prod-info{flex:1;min-width:0;padding:12px 13px 14px;display:flex;flex-direction:column;justify-content:space-between;gap:8px}
.prod-nom{font-size:16px;font-weight:600;color:var(--ink);margin-bottom:3px;line-height:1.2;font-family:var(--head)}
.prod-desc{font-size:12.5px;color:var(--ink2);line-height:1.5;white-space:pre-line;overflow-wrap:anywhere}
.prod-foot{display:flex;align-items:baseline;justify-content:space-between;gap:8px;flex-wrap:wrap}
.prod-prix{font-size:16px;font-weight:700;color:var(--pop)}
.prod-note{display:inline-flex;align-items:center;gap:4px;font-size:12px;color:var(--ink2)}

/* ─── QUANTITÉ : posée sur la photo ─── */
.qty-col{position:absolute;top:76px;right:9px;z-index:2;display:flex;align-items:center}
.qty-add{
  width:40px;height:40px;border-radius:50%;
  background:var(--white);color:var(--ink);border:none;
  display:flex;align-items:center;justify-content:center;
  font-size:26px;font-weight:400;cursor:pointer;line-height:1;
  box-shadow:0 2px 10px rgba(0,0,0,.22);
  touch-action:manipulation;transition:transform .1s;
}
.qty-add:active{transform:scale(.86)}
.qty-ctr{
  display:none;flex-direction:row-reverse;align-items:center;gap:2px;
  background:var(--white);border-radius:30px;padding:3px;
  box-shadow:0 2px 10px rgba(0,0,0,.22);
}
.qty-ctr.show{display:flex}
.q-up,.q-dn{
  width:34px;height:34px;border-radius:50%;
  border:none;background:var(--bg);
  display:flex;align-items:center;justify-content:center;
  font-size:20px;cursor:pointer;line-height:1;
  color:var(--ink);touch-action:manipulation;transition:transform .1s;
}
.q-up{background:var(--pop);color:#fff}
.q-up:active,.q-dn:active{transform:scale(.86)}
.q-num{font-size:14px;font-weight:700;color:var(--ink);min-width:30px;text-align:center}

/* ─── BARRE PANIER ─── */
.cart-bar{
  position:fixed;bottom:0;left:0;right:0;z-index:300;
  padding:6px 16px 24px;
  background:linear-gradient(to top,var(--bg) 60%,transparent);
  pointer-events:none;
}
.cart-inner{
  max-width:520px;margin:0 auto;
  background:var(--ink);border-radius:30px;
  padding:9px 9px 9px 12px;
  display:flex;align-items:center;justify-content:space-between;gap:12px;
  box-shadow:0 10px 30px rgba(0,0,0,.22);
  transform:translateY(90px);opacity:0;
  transition:transform .35s cubic-bezier(.34,1.56,.64,1),opacity .2s;
  pointer-events:all;
}
.cart-inner.on{transform:translateY(0);opacity:1}
.cart-left{display:flex;align-items:center;gap:11px}
.cart-bub{
  background:var(--pop);color:#fff;min-width:36px;height:36px;border-radius:18px;padding:0 9px;
  display:flex;align-items:center;justify-content:center;
  font-size:14px;font-weight:700;flex-shrink:0;
}
.cart-lbl{font-size:12px;color:rgba(255,255,255,.55)}
.cart-price{font-size:16px;font-weight:700;color:#fff}
.cart-cta{
  background:#fff;color:var(--ink);border:none;border-radius:30px;
  padding:12px 20px;font-size:14px;font-weight:700;cursor:pointer;
  white-space:nowrap;touch-action:manipulation;
}
.cart-cta:active{transform:scale(.96)}

/* ─── FOND + FEUILLE ─── */
.backdrop{
  position:fixed;inset:0;background:rgba(17,17,16,.5);
  z-index:400;opacity:0;pointer-events:none;transition:opacity .22s;
}
.backdrop.on{opacity:1;pointer-events:all}
.sheet{
  position:fixed;bottom:0;left:0;right:0;z-index:500;
  background:var(--white);border-radius:26px 26px 0 0;
  max-height:92vh;overflow:hidden;
  display:flex;flex-direction:column;
  transform:translateY(100%);
  transition:transform .36s cubic-bezier(.34,1.2,.64,1);
  max-width:560px;margin:0 auto;
}
.sheet.on{transform:translateY(0)}
.sheet-drag{text-align:center;padding:12px 0 4px;flex-shrink:0}
.sheet-drag span{display:inline-block;width:40px;height:4px;background:var(--border);border-radius:2px}
.sheet-hdr{
  display:flex;align-items:center;justify-content:space-between;
  padding:6px 20px 14px;border-bottom:1px solid var(--border);flex-shrink:0;
}
.sheet-ttl{font-family:var(--head);font-size:24px;font-weight:700;color:var(--ink)}
.sheet-x{
  width:34px;height:34px;border-radius:50%;background:var(--bg);
  border:none;display:flex;align-items:center;justify-content:center;
  font-size:14px;color:var(--ink2);cursor:pointer;touch-action:manipulation;
}
.sheet-body{flex:1;overflow-y:auto;padding:0 20px}
.sheet-body::-webkit-scrollbar{width:2px}
.sheet-footer{flex-shrink:0;padding:14px 20px 28px;border-top:1px solid var(--border)}
.table-order{display:flex;align-items:center;gap:8px;margin-bottom:12px;padding:10px 14px;border-radius:30px;background:var(--pop-lt);color:var(--ink2);font-size:13px}
.table-order i{color:var(--pop)}
.table-order strong{color:var(--ink)}
.sheet-footer .ifield{min-height:54px;margin-bottom:8px}

/* ─── LIGNES DU PANIER ─── */
.si{display:flex;align-items:center;gap:12px;padding:14px 0;border-bottom:1px solid var(--border)}
.si:last-child{border-bottom:none}
.si-ico{width:46px;height:46px;border-radius:50%;background:var(--bg);display:flex;align-items:center;justify-content:center;font-size:21px;flex-shrink:0}
.si-nom{font-size:16px;font-weight:600;color:var(--ink);font-family:var(--head)}
.si-px{font-size:13px;color:var(--ink2);margin-top:2px;font-weight:500}
.si-unit{font-weight:400;font-size:12px;color:var(--ink3)}
.si-qty{display:flex;align-items:center;gap:8px;flex-shrink:0}
.si-btn{
  width:32px;height:32px;border-radius:50%;border:1.5px solid var(--border);
  background:var(--white);display:flex;align-items:center;justify-content:center;
  font-size:18px;cursor:pointer;color:var(--ink);touch-action:manipulation;
}
.si-btn:active{transform:scale(.86)}
.si-btn.up{background:var(--pop);color:#fff;border-color:var(--pop)}
.si-n{font-size:15px;font-weight:700;min-width:28px;text-align:center;color:var(--ink)}

/* ─── TOTAUX ─── */
.t-row{display:flex;justify-content:space-between;padding:5px 0;font-size:14px;color:var(--ink2)}
.t-main{display:flex;justify-content:space-between;align-items:baseline;padding:12px 0 0;border-top:1px solid var(--border);margin-top:4px}
.t-main span:first-child{font-family:var(--head);font-size:20px;font-weight:700;color:var(--ink)}
.t-main span:last-child{font-family:var(--head);font-size:24px;font-weight:700;color:var(--pop)}

/* ─── ÉTAPES / CHAMPS / BOUTONS ─── */
.dots{display:flex;gap:5px;justify-content:center;margin-bottom:13px}
.dot{width:6px;height:6px;border-radius:50%;background:var(--border);transition:all .2s}
.dot.on{background:var(--ink);width:20px;border-radius:3px}
.iw{margin-bottom:11px}
.ilbl{font-size:13px;font-weight:600;color:var(--ink2);margin-bottom:6px;display:block}
.ifield{
  width:100%;padding:12px 14px;
  border:1.5px solid var(--border);border-radius:14px;
  font-size:15px;font-family:var(--sans);color:var(--ink);
  outline:none;background:var(--bg);transition:border-color .14s,background .14s;
}
.ifield:focus{border-color:var(--pop);background:var(--white)}
.ifield::placeholder{color:var(--ink3)}
textarea.ifield{resize:none}
.btn-dark{
  width:100%;padding:16px;background:var(--ink);color:#fff;
  border:none;border-radius:30px;font-size:15.5px;font-weight:700;
  cursor:pointer;
  display:flex;align-items:center;justify-content:center;gap:9px;
  touch-action:manipulation;margin-top:14px;
}
.btn-dark:active{opacity:.88}
.btn-dark:disabled{opacity:.45;cursor:not-allowed}
.btn-ghost{width:100%;padding:11px;background:none;border:none;font-size:14px;color:var(--ink3);cursor:pointer;font-family:var(--sans);margin-top:4px}

/* ─── DIVERS ─── */
.spinner{width:17px;height:17px;border:2px solid rgba(255,255,255,.3);border-top-color:#fff;border-radius:50%;animation:spin .6s linear infinite}
@keyframes spin{to{transform:rotate(360deg)}}
.empty{text-align:center;padding:44px 20px;color:var(--ink2)}
.empty i{font-size:40px;display:block;margin-bottom:10px;opacity:.3}
.empty p{font-size:15px;line-height:1.6}
.page-end{text-align:center;padding:32px 0 6px;font-size:14px;color:var(--ink3);font-family:var(--head);font-style:italic}
.d-none{display:none!important}
/* ─── PETITS ÉCRANS : typographie réduite ─── */
@media(max-width:480px){
  body{font-size:13px}
  .brand-ico{width:38px;height:38px;font-size:18px}
  .brand-name{font-size:17px}
  .brand-sub{font-size:11px}
  .tbl-chip{font-size:12px;padding:6px 11px}
  .search-box input{font-size:14px}
  .c-pill{font-size:12px;padding:7px 13px}
  .section-label{font-size:19px}
  .p-card{width:192px}
  .p-card-img{height:124px}
  .p-nom{font-size:13.5px}
  .p-prix{font-size:14px}
  .sec-ttl{font-size:22px}
  .prod-img-col{height:112px}
  .qty-col{top:66px}
  .prod-info{padding:10px 11px 12px}
  .prod-nom{font-size:14px}
  .prod-desc{font-size:11.5px}
  .prod-prix{font-size:14px}
  .prod-note{font-size:11px}
  .ord-num{font-size:15px}
  .cart-price{font-size:15px}
  .cart-cta{font-size:13px;padding:11px 17px}
  .sheet-ttl{font-size:21px}
  .si-nom{font-size:14.5px}
  .si-px{font-size:12px}
  .t-row{font-size:13px}
  .t-main span:first-child{font-size:18px}
  .t-main span:last-child{font-size:21px}
  .btn-dark{font-size:14.5px;padding:15px}
  .ifield{font-size:14px}
}
@media(max-width:360px){
  .sec-block{grid-template-columns:1fr 1fr;gap:10px;padding-left:12px;padding-right:12px}
  .prod-nom{font-size:13.5px}
  .sec-ttl{font-size:20px}
  .brand-name{font-size:16px}
}
@media (prefers-reduced-motion:reduce){*{scroll-behavior:auto!important;transition-duration:.01ms!important}}
</style>
</head>
<body>

{{-- ── TICKER ── --}}
<div class="ticker" aria-hidden="true">
  <div class="ticker-inner" id="ticker">
    <span>🍽 Bienvenue — commandez depuis votre table en quelques secondes</span><span class="sep">·</span>
    <span>🧑‍🍳 <b>Tous nos plats sont préparés à la commande</b>, avec des produits frais</span><span class="sep">·</span>
    <span>⭐ Plat du jour recommandé par notre chef — demandez à votre serveur</span><span class="sep">·</span>
    <span>🥤 Boissons fraîches disponibles — consultez la section Boissons</span><span class="sep">·</span>
    <span>⚠️ Allergies ou régimes spéciaux ? Précisez-le dans les notes</span><span class="sep">·</span>
    <span>✅ Votre commande arrive <b>directement en cuisine</b> — sans attendre un serveur</span><span class="sep">·</span>
    <span>🍽 Bienvenue — commandez depuis votre table en quelques secondes</span><span class="sep">·</span>
    <span>🧑‍🍳 <b>Tous nos plats sont préparés à la commande</b>, avec des produits frais</span><span class="sep">·</span>
    <span>⭐ Plat du jour recommandé par notre chef — demandez à votre serveur</span><span class="sep">·</span>
    <span>🥤 Boissons fraîches disponibles — consultez la section Boissons</span><span class="sep">·</span>
    <span>⚠️ Allergies ou régimes spéciaux ? Précisez-le dans les notes</span><span class="sep">·</span>
    <span>✅ Votre commande arrive <b>directement en cuisine</b> — sans attendre un serveur</span><span class="sep">·</span>
  </div>
</div>

{{-- ── HEADER ── --}}
<div class="hdr">
  <div class="hdr-top">
    <div class="brand">
      <div class="brand-ico">{{ strtoupper(substr($restaurant['nom'], 0, 1)) }}</div>
      <div style="min-width:0">
        <div class="brand-name">{{ $restaurant['nom'] }}</div>
        <div class="brand-sub">Menu et commande à table</div>
      </div>
    </div>
    <div class="tbl-chip">
      <i class="bi bi-grid-2x2" style="font-size:12px"></i>
      Table {{ $table->numero }}
    </div>
  </div>

  <div class="search-row">
    <div class="search-box">
      <i class="bi bi-search"></i>
      <input type="text" id="s-input" placeholder="Rechercher un plat…"
             autocomplete="off" oninput="doSearch(this.value)">
      <i class="bi bi-x" id="s-clear" onclick="clearSearch()"></i>
    </div>
  </div>

  <div class="cats-shell" id="cats-shell">
  <button type="button" class="cats-arrow left" aria-label="Voir les catégories précédentes" onclick="defilerCategories(-1)"><i class="bi bi-chevron-left"></i></button>
  <div class="cats" id="cats">
    <button class="c-pill on" onclick="filterCat('all',this)" type="button">
      <i class="bi bi-grid-2x2"></i> Tout
    </button>
    @foreach($categories as $cat)
    <button class="c-pill" onclick="filterCat('{{ $cat->id }}',this)" type="button"
            data-cat="{{ $cat->id }}" @if(\App\CategorieCommande::estAccompagnement($cat->nom)) data-accomp-pill style="display:none" @endif>
      <i class="bi bi-{{ $cat->icone ?? 'tag' }}"></i> {{ $cat->nom }}
    </button>
    @endforeach
  </div>
  <button type="button" class="cats-arrow right" aria-label="Voir les catégories suivantes" onclick="defilerCategories(1)"><i class="bi bi-chevron-right"></i></button>
  </div>
</div>

{{-- ── COMMANDE ACTIVE ── --}}
@if(isset($commandeActive) && $commandeActive)
@php $sl=['en_attente'=>'En attente','en_cuisson'=>'En cuisson 🔥','prete'=>'Prête ✓']; @endphp
<div style="padding:16px 16px 0">
  <div class="ord-banner">
    <div class="ord-ico">🧾</div>
    <div style="flex:1">
      <div class="ord-lbl">Commande en cours</div>
      <div class="ord-num">{{ $commandeActive->numero }}</div>
      <div class="ord-st">{{ $sl[$commandeActive->statut] ?? $commandeActive->statut }}</div>
    </div>
    <a href="{{ route('menu.suivi', $commandeActive->numero) }}" class="ord-btn">Suivre</a>
  </div>
</div>
@endif

{{-- ── PROMOS ── --}}
@php $promos = collect($categories)->flatMap(fn($c)=>$c->produits)->where('mis_en_avant',true)->take(6); @endphp
@if($promos->count())
<div class="promo-wrap">
  <div class="section-label">Sélection du chef</div>
  <div class="promo-row">
    @foreach($promos as $p)
    <div class="p-card" onclick="quickAdd({{ $p->id }},'{{ addslashes($p->nom) }}',{{ \App\Montant::entierSuperieur($p->prix) }})">
      <div class="p-card-img">
        <img src="{{ $p->photo_url }}" alt="{{ $p->nom }}"
             onerror="this.src='https://images.unsplash.com/photo-1504674900247-0877df9cc836?w=300&q=65'"
             loading="lazy">
        <div class="p-badge">
          @if($p->remise)
            −{{ $p->remise }}%
          @else
            Populaire
          @endif
        </div>
      </div>
      <div class="p-body">
        <div class="p-nom">{{ $p->nom }}</div>
        @if($p->description)<details class="desc-toggle" onclick="event.stopPropagation()"><summary><i class="bi bi-chevron-down"></i> Description</summary><div class="desc-full">{{ $p->description }}</div></details>@endif
        <div style="display:flex;align-items:baseline;gap:4px">
          <span class="p-prix" data-price-id="{{ $p->id }}" data-base-price="{{ \App\Montant::entierSuperieur($p->prix) }}">{{ number_format(\App\Montant::entierSuperieur($p->prix),0,',',' ') }} {{ $restaurant['monnaie'] }}</span>
          @if($p->prix_original)
          <span class="p-old">{{ number_format(\App\Montant::entierSuperieur($p->prix_original),0,',',' ') }}</span>
          @endif
        </div>
      </div>
    </div>
    @endforeach
  </div>
</div>
@endif

{{-- ── MENU ── --}}
<div id="menu-wrap">
  @foreach($categories as $cat)
  <div class="sec-block" id="sec-{{ $cat->id }}" data-sec="{{ $cat->id }}" @if(\App\CategorieCommande::estAccompagnement($cat->nom)) data-accomp-category style="display:none" @endif>
    <div class="sec-head">
      <span class="sec-ttl">{{ $cat->nom }}</span>
      <div class="sec-line"></div>
    </div>

    @foreach($cat->produits as $p)
    <div class="prod" id="pc-{{ $p->id }}"
         data-nom="{{ strtolower($p->nom.' '.($p->description ?? '')) }}"
         data-grillade="{{ \App\CategorieCommande::estPlatPrincipal($cat->nom) ? '1' : '0' }}" data-main-kind="{{ \App\CategorieCommande::estGrillades($cat->nom) ? 'grillade' : (\App\CategorieCommande::estPlatsAfricainsOuFrancais($cat->nom) ? 'plat' : '') }}" data-accompagnement="{{ \App\CategorieCommande::estAccompagnement($cat->nom) ? '1' : '0' }}"
         data-cat="{{ $cat->id }}">
      <div class="prod-img-col">
        <img class="prod-img"
             src="{{ $p->photo_url }}" alt="{{ $p->nom }}" loading="lazy"
             onerror="this.src='https://images.unsplash.com/photo-1504674900247-0877df9cc836?w=200&q=70'">
        <div class="prod-badge" id="badge-{{ $p->id }}">0</div>
      </div>
      <div class="prod-info">
        <div>
          <div class="prod-nom">{{ $p->nom }}</div>
          @if($p->description)
          <details class="desc-toggle" onclick="event.stopPropagation()"><summary><i class="bi bi-chevron-down"></i> Composition</summary><div class="desc-full">{{ $p->description }}</div></details>
          @endif
        </div>
        <div class="prod-foot">
          <span class="prod-prix" data-price-id="{{ $p->id }}" data-base-price="{{ \App\Montant::entierSuperieur($p->prix) }}">{{ number_format(\App\Montant::entierSuperieur($p->prix),0,',',' ') }} {{ $restaurant['monnaie'] }}</span>
          @if($p->note)
          <span class="prod-note"><i class="bi bi-star-fill" style="font-size:11px;color:#E8A317"></i> {{ $p->note }}</span>
          @endif
        </div>
      </div>
      <div class="qty-col">
        <button class="qty-add" id="btn-add-{{ $p->id }}"
          onclick="add({{ $p->id }},'{{ addslashes($p->nom) }}',{{ \App\Montant::entierSuperieur($p->prix) }})"
          type="button" aria-label="Ajouter {{ $p->nom }}">+</button>
        <div class="qty-ctr" id="ctr-{{ $p->id }}">
          <button class="q-up" onclick="add({{ $p->id }},'{{ addslashes($p->nom) }}',{{ \App\Montant::entierSuperieur($p->prix) }})" type="button" aria-label="Ajouter une portion">+</button>
          <div class="q-num" id="num-{{ $p->id }}">0</div>
          <button class="q-dn" onclick="rem({{ $p->id }})" type="button" aria-label="Retirer une portion">−</button>
        </div>
      </div>
    </div>
    @endforeach
  </div>
  @endforeach

  <div class="page-end">Fin du menu</div>
  <div class="empty d-none" id="no-res">
    <i class="bi bi-search"></i>
    <p>Aucun plat ne correspond<br>à votre recherche.</p>
  </div>
</div>

@php $produitsAccompagnement = \App\AccompagnementGrillade::produitsAccompagnement(); @endphp
@if($produitsAccompagnement->isNotEmpty())
<section class="grillade-picker" id="grillade-picker">
  <div class="grillade-picker-head">
    <i class="bi bi-check2-circle"></i><div><strong id="grillade-prompt">Choisissez vos accompagnements ou garnitures</strong><small>Plusieurs choix possibles, inclus avec votre plat principal.</small></div>
    <button type="button" id="grillade-picker-toggle" class="grillade-picker-toggle"
            aria-expanded="true" aria-controls="grillade-options" onclick="basculerAccompagnementsQr()">
      <i class="bi bi-chevron-up"></i> Replier
    </button>
  </div>
  <div class="grillade-options" id="grillade-options">
    @foreach($produitsAccompagnement as $accompagnement)
    <button type="button" class="grillade-option" data-pick-id="{{ $accompagnement->id }}" data-pair-kind="{{ \App\CategorieCommande::estGarniture($accompagnement->categorie?->nom) ? 'plat' : 'grillade' }}" onclick="toggleAccompagnementQr({{ $accompagnement->id }}, @js($accompagnement->nom), {{ \App\Montant::entierSuperieur($accompagnement->prix) }}, this)">
      <span class="pick-check"><i class="bi bi-plus"></i></span><span>{{ $accompagnement->nom }}</span><b>INCLUS</b>
    </button>
    @endforeach
  </div>
  <small id="grillade-required" class="grillade-required" hidden>Choisissez au moins un accompagnement ou une garniture avant de valider.</small>
</section>
@endif

{{-- ── CART BAR ── --}}
<div class="cart-bar" aria-live="polite">
  <div class="cart-inner" id="cart-inner">
    <div class="cart-left">
      <div class="cart-bub" id="cart-bub">0</div>
      <div>
        <div class="cart-lbl">Votre panier</div>
        <div class="cart-price" id="cart-price">0 {{ $restaurant['monnaie'] }}</div>
      </div>
    </div>
    <button class="cart-cta" onclick="openSheet()" type="button">Voir le panier</button>
  </div>
</div>

{{-- ── BACKDROP ── --}}
<div class="backdrop" id="backdrop" onclick="closeSheet()"></div>

{{-- ── BOTTOM SHEET ── --}}
<div class="sheet" id="sheet">
  <div class="sheet-drag"><span></span></div>
  <div class="sheet-hdr">
    <div class="sheet-ttl" id="sheet-ttl">Mon panier</div>
    <button class="sheet-x" onclick="closeSheet()" type="button" aria-label="Fermer">✕</button>
  </div>

  {{-- STEP 1 : panier --}}
  <div id="s1" style="display:flex;flex-direction:column;flex:1;overflow:hidden">
    <div class="sheet-body" id="sheet-body"></div>
    <div class="sheet-footer">
      <div class="table-order"><i class="bi bi-geo-alt-fill"></i> Commande pour la <strong>table {{ $table->numero }}</strong></div>
      <label class="ilbl" for="cmd-notes">Note pour la cuisine <span style="font-weight:400">(facultatif)</span></label>
      <textarea class="ifield" id="cmd-notes" rows="2" maxlength="500" placeholder="Allergies, cuisson, sans sel…"></textarea>
      <div class="t-row"><span>Sous-total</span><span id="subtotal">0 {{ $restaurant['monnaie'] }}</span></div>
      <div class="t-main">
        <span>Total</span>
        <span id="total-disp">0 {{ $restaurant['monnaie'] }}</span>
      </div>
      <button class="btn-dark" id="btn-cmd" onclick="sendOrder()" type="button">
        <i class="bi bi-send-fill"></i>
        <span id="btn-txt">Envoyer la commande · Table {{ $table->numero }}</span>
        <div class="spinner d-none" id="btn-spin"></div>
      </button>
    </div>
  </div>
</div>

<style>
.avis-wrap{max-width:820px;margin:34px auto;padding:0 16px 28px;scroll-margin-top:150px}
.avis-card{position:relative;overflow:hidden;background:linear-gradient(135deg,#fff 0%,#fffaf4 100%);border:1px solid var(--border);border-radius:24px;padding:clamp(20px,4vw,32px);box-shadow:0 16px 44px rgba(42,28,17,.07)}
.avis-card:before{content:"";position:absolute;width:190px;height:190px;border-radius:50%;right:-72px;top:-100px;background:radial-gradient(circle,rgba(204,155,99,.22),transparent 70%);pointer-events:none}
.avis-kicker{display:inline-flex;align-items:center;gap:7px;color:var(--pop);font-size:11px;font-weight:700;letter-spacing:.12em;text-transform:uppercase}
.avis-title{font:700 clamp(23px,5vw,30px) var(--head);line-height:1.15;margin:8px 0;color:var(--ink)}
.avis-copy{max-width:560px;color:var(--ink2);font-size:13px;margin:0 0 22px}
.avis-grid{display:grid;grid-template-columns:1fr 1fr;gap:13px}
.avis-field{display:flex;flex-direction:column;gap:6px;min-width:0}
.avis-field.full{grid-column:1/-1}
.avis-field label{font-size:12px;font-weight:700;color:var(--ink)}
.avis-field label small{font-size:11px;color:var(--ink3);font-weight:500}
.avis-input{width:100%;border:1px solid var(--border);border-radius:12px;background:rgba(255,255,255,.9);padding:12px 13px;font:500 14px var(--sans);color:var(--ink);transition:border-color .18s,box-shadow .18s,background .18s}
.avis-input:focus{outline:0;border-color:var(--pop);background:#fff;box-shadow:0 0 0 4px var(--pop-lt)}
.avis-input::placeholder{color:#aaa6a0}
.avis-stars{display:flex;gap:6px;align-items:center}
.avis-star{width:43px;height:43px;border:1px solid var(--border);border-radius:13px;background:#fff;color:#c8c0b5;font-size:23px;cursor:pointer;transition:transform .16s,background .16s,color .16s,border-color .16s}
.avis-star:hover{transform:translateY(-2px);border-color:#dfb45b}
.avis-star.active{color:#d99b20;background:#fff8e6;border-color:#f0d38d}
.avis-rating-label{font-size:12px;color:var(--ink2);margin-left:5px}
.avis-submit{display:inline-flex;align-items:center;justify-content:center;gap:9px;min-height:48px;border:0;border-radius:14px;background:var(--ink);color:#fff;padding:0 20px;font:700 14px var(--sans);cursor:pointer;box-shadow:0 8px 18px rgba(17,17,16,.14);transition:transform .16s,background .16s,box-shadow .16s}
.avis-submit:hover{background:var(--pop);transform:translateY(-1px);box-shadow:0 11px 22px rgba(154,89,58,.2)}
.avis-submit:disabled{opacity:.65;cursor:wait;transform:none}
.avis-result{display:inline-flex;align-items:center;gap:7px;min-height:22px;margin-left:10px;font-size:13px;font-weight:600;color:var(--pop)}
.avis-result.success{color:#16804a}.avis-result.error{color:#b42318}
.prod,.p-card{transition:transform .2s ease,border-color .2s ease,box-shadow .2s ease}
.prod:hover{transform:translateY(-3px);box-shadow:0 12px 28px rgba(42,28,17,.09)}
.p-card:hover{transform:translateY(-3px);box-shadow:0 14px 26px rgba(42,28,17,.11)}
@media(max-width:560px){.avis-grid{grid-template-columns:1fr}.avis-field.full{grid-column:auto}.avis-wrap{margin-top:20px}.avis-star{width:40px;height:40px}.avis-result{display:flex;margin:10px 0 0}}
@media(prefers-reduced-motion:reduce){.prod,.p-card,.avis-star,.avis-submit{transition:none}}
</style>
<section class="avis-wrap" id="laisser-un-avis">
  <form id="avis-form" class="avis-card">
    <div class="avis-kicker"><i class="bi bi-stars"></i> Votre retour compte</div>
    <h2 class="avis-title">Un bon moment chez nous&nbsp;?</h2>
    <p class="avis-copy">Partagez votre expérience avec notre équipe. Votre avis reste privé et n’est visible que par l’administration.</p>
    <div class="avis-grid">
      <div class="avis-field full">
        <label>Votre note <span style="color:var(--pop)">*</span></label>
        <div class="avis-stars" role="radiogroup" aria-label="Votre note sur cinq">
          @for($star = 1; $star <= 5; $star++)<button class="avis-star" type="button" data-rating="{{ $star }}" role="radio" aria-checked="false" aria-label="{{ $star }} étoile{{ $star > 1 ? 's' : '' }}">★</button>@endfor
          <span class="avis-rating-label" id="avis-rating-label">Choisissez une note</span>
        </div><input id="avis-etoiles" type="hidden" value="" required>
      </div>
      <div class="avis-field"><label for="avis-nom">Votre nom <small>facultatif</small></label><input class="avis-input" id="avis-nom" maxlength="120" autocomplete="name" placeholder="Ex. Marie"></div>
      <div class="avis-field"><label for="avis-telephone">Téléphone <small>facultatif</small></label><input class="avis-input" id="avis-telephone" type="tel" maxlength="30" autocomplete="tel" inputmode="tel" placeholder="Ex. +229 00 00 00 00"></div>
      <div class="avis-field full"><label for="avis-commentaire">Votre commentaire <small>facultatif</small></label><textarea class="avis-input" id="avis-commentaire" maxlength="2000" rows="3" placeholder="Qu’avez-vous particulièrement apprécié ?"></textarea></div>
      <div class="avis-field full"><div><button type="submit" class="avis-submit"><i class="bi bi-send"></i><span>Envoyer mon avis</span></button><span id="avis-result" class="avis-result" role="status" aria-live="polite"></span></div></div>
    </div>
  </form>
</section>

<script>
const P={}, UUID='{{ $table->uuid }}', MON='{{ $restaurant["monnaie"] }}';
let accompagnementsOuvertsQr=true;
const GRILLADE_IDS=new Set(@json($grilladeProductIds->all()).map(String));
const ACCOMP_IDS=new Set(@json($accompagnementProductIds->all()).map(String));
const MAIN_KIND_BY_ID=new Map([...document.querySelectorAll('.prod[data-grillade="1"]')].map(el=>[el.id.replace('pc-',''),el.dataset.mainKind]));
const SIDE_KIND_BY_ID=new Map([...document.querySelectorAll('[data-pick-id]')].map(el=>[el.dataset.pickId,el.dataset.pairKind]));

function accompagnementsCompletsQr(){
  const kinds=new Set(Object.keys(P).filter(id=>GRILLADE_IDS.has(String(id))&&P[id].q>0).map(id=>MAIN_KIND_BY_ID.get(String(id))));
  return [...kinds].every(kind=>Object.keys(P).some(id=>ACCOMP_IDS.has(String(id))&&SIDE_KIND_BY_ID.get(String(id))===kind&&P[id].q>0));
}

function optionIncluseQr(id){
  const kind=SIDE_KIND_BY_ID.get(String(id));
  return !!kind&&Object.keys(P).some(mainId=>GRILLADE_IDS.has(String(mainId))&&MAIN_KIND_BY_ID.get(String(mainId))===kind&&P[mainId].q>0);
}
const QTY_STEP = 0.5; /* pas de quantité : 0.5, 1, 1.5, 2, 2.5 … */

const ratingNames = ['','Très décevant','Décevant','Correct','Très bien','Excellent'];
document.querySelectorAll('.avis-star').forEach(button => button.addEventListener('click', () => {
  const rating = Number(button.dataset.rating);
  document.getElementById('avis-etoiles').value = rating;
  document.getElementById('avis-rating-label').textContent = ratingNames[rating];
  document.querySelectorAll('.avis-star').forEach(star => {
    const active = Number(star.dataset.rating) <= rating;
    star.classList.toggle('active', active);
    star.setAttribute('aria-checked', Number(star.dataset.rating) === rating ? 'true' : 'false');
  });
}));

/* ── HELPERS QUANTITÉS DÉCIMALES ── */
function round05(v){
  /* évite les erreurs de flottant (0.1+0.2 etc.) en arrondissant au 0.5 le plus proche */
  return Math.round(v/QTY_STEP)*QTY_STEP;
}
function fmtQty(v){
  v=round05(v);
  const s = Number.isInteger(v) ? String(v) : v.toFixed(1);
  return s.replace('.',',');
}
function fmtMoney(v){
  return Math.ceil(Number(Number(v).toFixed(2))).toLocaleString('fr')+' '+MON;
}

/* ── CORE ── */
function add(id,nom,prix){
  const grilladeAvant=Object.keys(P).some(productId=>GRILLADE_IDS.has(String(productId))&&P[productId].q>0);
  P[id]=P[id]||{id,nom,basePrix:+prix,prix:+prix,q:0};
  P[id].q=round05(P[id].q+QTY_STEP);
  syncCard(id);syncPairingPrices();syncBar();
  if(!grilladeAvant&&GRILLADE_IDS.has(String(id)))document.getElementById('grillade-picker')?.scrollIntoView({behavior:'smooth',block:'center'});
}
function rem(id){
  if(!P[id])return;
  P[id].q=round05(P[id].q-QTY_STEP);
  if(P[id].q<=0)delete P[id];
  syncCard(id);syncPairingPrices();syncBar();
}
function quickAdd(id,nom,prix){add(id,nom,prix);}

function syncCard(id){
  const btnAdd=document.getElementById('btn-add-'+id);
  const ctr   =document.getElementById('ctr-'+id);
  const num   =document.getElementById('num-'+id);
  const badge =document.getElementById('badge-'+id);
  const card  =document.getElementById('pc-'+id);
  if(!btnAdd)return;
  const q=P[id]?.q??0;
  if(q>0){
    btnAdd.style.display='none';ctr.classList.add('show');
    num.textContent=fmtQty(q);badge.textContent=fmtQty(q);card.classList.add('sel');
  }else{
    btnAdd.style.display='';ctr.classList.remove('show');
    badge.textContent='0';card.classList.remove('sel');
  }
}
function syncBar(){
  const ids=Object.keys(P);
  const tot=ids.reduce((s,id)=>s+P[id].prix*P[id].q,0);
  const nb =ids.reduce((s,id)=>s+P[id].q,0);
  document.getElementById('cart-bub').textContent=fmtQty(nb);
  document.getElementById('cart-price').textContent=fmtMoney(tot);
  document.getElementById('cart-inner').classList.toggle('on',nb>0);
}

function syncPairingPrices(){
  const hasGrillade=Object.keys(P).some(id=>GRILLADE_IDS.has(String(id))&&P[id].q>0);
  const kinds=new Set(Object.keys(P).filter(id=>GRILLADE_IDS.has(String(id))&&P[id].q>0).map(id=>MAIN_KIND_BY_ID.get(String(id))));
  const picker=document.getElementById('grillade-picker');
  if(picker){picker.classList.toggle('show',hasGrillade);const options=document.getElementById('grillade-options');const toggle=document.getElementById('grillade-picker-toggle');options.hidden=!accompagnementsOuvertsQr;toggle.setAttribute('aria-expanded',String(accompagnementsOuvertsQr));toggle.innerHTML=accompagnementsOuvertsQr?'<i class="bi bi-chevron-up"></i> Replier':'<i class="bi bi-chevron-down"></i> Modifier';picker.querySelectorAll('[data-pick-id]').forEach(button=>{button.hidden=!kinds.has(button.dataset.pairKind);const selected=!!P[button.dataset.pickId];button.classList.toggle('selected',selected);button.querySelector('.pick-check').innerHTML=selected?'<i class="bi bi-check-lg"></i>':'<i class="bi bi-plus"></i>';});}
  document.querySelectorAll('[data-accomp-category],[data-accomp-pill]').forEach(el=>el.style.display='none');
  Object.values(P).forEach(item=>item.prix=ACCOMP_IDS.has(String(item.id))&&optionIncluseQr(item.id)?0:item.basePrix);
  document.querySelectorAll('[data-price-id]').forEach(el=>{
    const free=ACCOMP_IDS.has(String(el.dataset.priceId))&&optionIncluseQr(el.dataset.priceId);
    const price=Number(el.dataset.basePrice||0);
    el.textContent=free?'Inclus avec le plat principal':Math.ceil(price).toLocaleString('fr')+' '+MON;
  });
  const required=document.getElementById('grillade-required');if(required)required.hidden=accompagnementsCompletsQr();
  const prompt=document.getElementById('grillade-prompt');if(prompt)prompt.hidden=Object.keys(P).some(id=>ACCOMP_IDS.has(String(id))&&P[id].q>0);
}

function basculerAccompagnementsQr(){
  accompagnementsOuvertsQr=!accompagnementsOuvertsQr;
  syncPairingPrices();
}

function toggleAccompagnementQr(id,nom,prix){
  id=String(id);
  if(P[id]){delete P[id];syncCard(id);}
  else {P[id]={id:+id,nom,basePrix:+prix,prix:0,q:1};accompagnementsOuvertsQr=false;}
  syncPairingPrices();syncBar();
}

/* ── SHEET ── */
function openSheet(){
  renderSheet();
  document.getElementById('sheet-ttl').textContent='Mon panier';
  document.getElementById('backdrop').classList.add('on');
  document.getElementById('sheet').classList.add('on');
  document.body.style.overflow='hidden';
}
function closeSheet(){
  document.getElementById('backdrop').classList.remove('on');
  document.getElementById('sheet').classList.remove('on');
  document.body.style.overflow='';
}
function renderSheet(){
  const ids=Object.keys(P);
  const tot=ids.reduce((s,id)=>s+P[id].prix*P[id].q,0);
  document.getElementById('subtotal').textContent=fmtMoney(tot);
  document.getElementById('total-disp').textContent=fmtMoney(tot);
  const body=document.getElementById('sheet-body');
  if(!ids.length){
    body.innerHTML='<div class="empty"><i class="bi bi-bag-x"></i><p>Votre panier est vide.<br>Ajoutez des plats !</p></div>';
    return;
  }
  body.innerHTML=ids.map(id=>{
    const it=P[id];
    return `<div class="si" id="si-${id}">
      <div class="si-ico">🍽</div>
      <div style="flex:1;min-width:0">
        <div class="si-nom">${it.nom}</div>
        <div class="si-px">${fmtMoney(it.prix*it.q)} <span class="si-unit">× ${fmtQty(it.q)}</span></div>
      </div>
      <div class="si-qty">
        <button class="si-btn" onclick="remSheet(${id})" type="button">−</button>
        <span class="si-n">${fmtQty(it.q)}</span>
        <button class="si-btn up" onclick="addSheet(${id},'${it.nom.replace(/'/g,"\\'")}',${it.prix})" type="button">+</button>
      </div>
    </div>`;
  }).join('');
}
function addSheet(id,nom,prix){add(id,nom,prix);renderSheet();}
function remSheet(id){
  rem(id);
  if(!P[id]){
    const el=document.getElementById('si-'+id);
    if(el){el.style.transition='opacity .16s';el.style.opacity='0';setTimeout(()=>renderSheet(),160);}
  }else renderSheet();
}
/* ── SEND ── */
function sendOrder(){
  const ids=Object.keys(P);if(!ids.length)return;
  const grilladeChoisie=ids.some(id=>GRILLADE_IDS.has(String(id))&&P[id].q>0);
  if(grilladeChoisie&&!accompagnementsCompletsQr()){const note=document.getElementById('grillade-required');if(note){note.hidden=false;document.getElementById('grillade-picker')?.scrollIntoView({behavior:'smooth',block:'center'});}return;}
  const btn=document.getElementById('btn-cmd');
  document.getElementById('btn-txt').classList.add('d-none');
  document.getElementById('btn-spin').classList.remove('d-none');
  btn.disabled=true;
  fetch('/menu/commander',{
    method:'POST',
    headers:{'Content-Type':'application/json','Accept':'application/json',
             'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},
    body:JSON.stringify({
      table_uuid:UUID,
      notes:document.getElementById('cmd-notes').value.trim(),
      items:ids.map(id=>({produit_id:+id,quantite:P[id].q,notes:''})),
    }),
  })
  .then(r=>r.json())
  .then(d=>{
    document.getElementById('btn-txt').classList.remove('d-none');
    document.getElementById('btn-spin').classList.add('d-none');
    btn.disabled=false;
    if(d.success){
      try { localStorage.setItem('restopro-order-'+d.numero, d.edit_token); } catch (e) {}
      closeSheet();
      Object.keys(P).forEach(id=>{delete P[id];syncCard(id);});
      syncBar();
      window.location.href=d.suivi_url;
    }else alert('❌ '+(d.message||'Erreur.'));
  })
  .catch(()=>{
    document.getElementById('btn-txt').classList.remove('d-none');
    document.getElementById('btn-spin').classList.add('d-none');
    btn.disabled=false;
    alert('❌ Erreur réseau.');
  });
}

document.getElementById('avis-form').addEventListener('submit', async event => {
  event.preventDefault();
  const result = document.getElementById('avis-result');
  const rating = document.getElementById('avis-etoiles').value;
  if (!rating) { result.textContent = 'Choisissez une note pour continuer.'; result.className = 'avis-result error'; return; }
  const submit = event.target.querySelector('.avis-submit');
  submit.disabled = true;
  submit.querySelector('span').textContent = 'Envoi en cours…';
  try {
    const response = await fetch('{{ route('menu.avis.store') }}', {
      method: 'POST', headers: {'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},
      body: JSON.stringify({table_uuid: UUID, etoiles: rating, nom: document.getElementById('avis-nom').value, telephone: document.getElementById('avis-telephone').value, commentaire: document.getElementById('avis-commentaire').value})
    });
    const data = await response.json();
    result.textContent = data.message || 'Impossible d’envoyer votre avis.';
    result.className = 'avis-result ' + (response.ok ? 'success' : 'error');
    if (response.ok) {
      event.target.reset(); document.getElementById('avis-etoiles').value = ''; document.getElementById('avis-rating-label').textContent = 'Choisissez une note';
      document.querySelectorAll('.avis-star').forEach(star => { star.classList.remove('active'); star.setAttribute('aria-checked', 'false'); });
      submit.querySelector('span').textContent = 'Avis envoyé';
      return;
    }
  } catch (error) { result.textContent = 'Erreur réseau. Réessayez.'; result.className = 'avis-result error'; }
  submit.disabled = false; submit.querySelector('span').textContent = 'Envoyer mon avis';
});

/* ── FILTRES ── */
function defilerCategories(direction){
  const cats=document.getElementById('cats');
  cats?.scrollBy({left:direction*Math.max(170,cats.clientWidth*.7),behavior:'smooth'});
}

function actualiserFlechesCategories(recalculer=false){
  const shell=document.getElementById('cats-shell');
  const cats=document.getElementById('cats');
  if(!shell||!cats)return;
  if(recalculer)shell.classList.remove('can-scroll-left','can-scroll-right');
  const debordement=cats.scrollWidth>cats.clientWidth+2;
  const fin=cats.scrollWidth-cats.clientWidth;
  shell.classList.toggle('can-scroll-left',debordement&&cats.scrollLeft>2);
  shell.classList.toggle('can-scroll-right',debordement&&cats.scrollLeft<fin-2);
}

document.getElementById('cats')?.addEventListener('scroll',()=>actualiserFlechesCategories(),{passive:true});
window.addEventListener('resize',()=>actualiserFlechesCategories(true));
actualiserFlechesCategories(true);

function filterCat(cat,btn){
  const hasGrillade=Object.keys(P).some(id=>GRILLADE_IDS.has(String(id))&&P[id].q>0);
  /* reset pills */
  document.querySelectorAll('.c-pill').forEach(b=>b.classList.remove('on'));
  if(btn){
    btn.classList.add('on');
    btn.scrollIntoView({behavior:'smooth',block:'nearest',inline:'center'});
  }

  /* reset search */
  document.getElementById('s-input').value='';
  document.getElementById('s-clear').style.display='none';

  /* show/hide sections + cards */
  document.querySelectorAll('[data-sec]').forEach(sec=>{
    const accompagnementAssocie = sec.hasAttribute('data-accomp-category') && hasGrillade;
    if((cat==='all'||sec.dataset.sec===String(cat)||accompagnementAssocie)&&(!sec.hasAttribute('data-accomp-category')||hasGrillade)){
      sec.style.display='';
      /* all cards visible */
      sec.querySelectorAll('.prod').forEach(c=>c.style.display='');
    }else{
      sec.style.display='none';
    }
  });

  document.getElementById('no-res').classList.add('d-none');

  if(cat!=='all'){
    const t=document.getElementById('sec-'+cat);
    if(t) window.scrollTo({top:t.getBoundingClientRect().top+window.scrollY-160,behavior:'smooth'});
  }else{
    window.scrollTo({top:0,behavior:'smooth'});
  }
}

function doSearch(q){
  const v=q.toLowerCase().trim();
  document.getElementById('s-clear').style.display=v?'':'none';

  /* reset cat pills to none */
  document.querySelectorAll('.c-pill').forEach(b=>b.classList.remove('on'));
  if(!v){
    /* empty search → show all + activate "Tout" pill */
    document.querySelector('.c-pill').classList.add('on');
    document.querySelectorAll('[data-sec]').forEach(sec=>{
      sec.style.display='';
      sec.querySelectorAll('.prod').forEach(c=>c.style.display='');
    });
    document.getElementById('no-res').classList.add('d-none');
    return;
  }

  let found=0;
  document.querySelectorAll('[data-sec]').forEach(sec=>{
    let visible=0;
    sec.querySelectorAll('.prod').forEach(c=>{
      const match=c.dataset.nom.includes(v);
      c.style.display=match?'':'none';
      if(match)visible++;
    });
    sec.style.display=visible?'':'none';
    found+=visible;
  });
  document.getElementById('no-res').classList.toggle('d-none',found>0);
}

function clearSearch(){
  document.getElementById('s-input').value='';
  doSearch('');
  document.getElementById('s-input').focus();
}

/* ── SWIPE DOWN ── */
let _ty=0;
const _sh=document.getElementById('sheet');
_sh.addEventListener('touchstart',e=>{_ty=e.touches[0].clientY;},{passive:true});
_sh.addEventListener('touchend',e=>{if(e.changedTouches[0].clientY-_ty>80)closeSheet();},{passive:true});
</script>
</body>
</html>
