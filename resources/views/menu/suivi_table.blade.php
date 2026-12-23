<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Suivi — {{ $restaurant['nom'] }}</title>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<style>
:root{
  --bg:    #F7F3EB;
  --white: #FFFFFF;
  --border:#E9E1D5;
  --ink:   #111110;
  --ink2:  #6B6B69;
  --ink3:  #AEAEAC;
  --pop:   #9A593A;
  --pop-lt:rgba(154,89,58,.09);
  --pop-md:rgba(154,89,58,.20);
  --green: #16A34A;
  --green-lt:#F0FDF4;
  --amber: #B45309;
  --amber-lt:#FFF7E6;
  --red:   #DC2626;
  --sans:  sans-serif;
  --head:  serif;
  --r: 18px; --r-sm: 30px;
}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;-webkit-tap-highlight-color:transparent}
html{scroll-behavior:smooth}
body{font-family:var(--sans);background:radial-gradient(ellipse at 5% 0%,rgba(204,155,99,.13),transparent 34%),radial-gradient(ellipse at 95% 45%,rgba(154,89,58,.055),transparent 32%),var(--bg);color:var(--ink);-webkit-font-smoothing:antialiased;padding-bottom:40px;overflow-x:hidden;font-size:14px;line-height:1.45}
button{font-family:inherit}
button:focus-visible,a:focus-visible,input:focus-visible{outline:2px solid var(--pop);outline-offset:2px}

/* ── TICKER ── */
.ticker{background:var(--ink);overflow:hidden;white-space:nowrap;padding:8px 0}
.ticker-inner{display:inline-block;animation:tick 42s linear infinite;white-space:nowrap}
.ticker-inner span{font-size:12px;color:rgba(255,255,255,.65);padding:0 18px}
.ticker-inner span b{color:#fff;font-weight:600}
.ticker-inner .sep{color:rgba(255,255,255,.25);padding:0}
@keyframes tick{from{transform:translateX(0)}to{transform:translateX(-50%)}}
@media (prefers-reduced-motion:reduce){.ticker-inner{animation:none}}

/* ── HEADER ── */
.hdr{background:var(--white);border-bottom:1px solid var(--border);padding:14px 16px 0}
.hdr-top{display:flex;align-items:center;justify-content:space-between;gap:12px;padding-bottom:12px}
.brand{display:flex;align-items:center;gap:11px;min-width:0}
.brand-ico{width:42px;height:42px;border-radius:50%;background:var(--pop);display:flex;align-items:center;justify-content:center;font-family:var(--head);font-size:21px;font-weight:700;color:#fff;flex-shrink:0}
.brand-name{font-family:var(--head);font-size:20px;font-weight:700;color:var(--ink);line-height:1.1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.brand-sub{font-size:12px;color:var(--ink2);margin-top:2px}
.tbl-chip{display:flex;align-items:center;gap:6px;flex-shrink:0;border-radius:30px;padding:7px 13px;font-size:13px;font-weight:600;color:var(--pop);background:var(--pop-lt)}

/* ── BARRE « EN DIRECT » ── */
.live-bar{
  display:flex;align-items:center;gap:8px;
  margin:0 -16px;padding:9px 16px;
  background:var(--bg);border-top:1px solid var(--border);
  font-size:12px;color:var(--ink2);
}
.live-dot{width:8px;height:8px;border-radius:50%;background:var(--green);flex-shrink:0;animation:pulse-dot 2s infinite}
@keyframes pulse-dot{
  0%,100%{box-shadow:0 0 0 0 rgba(22,163,74,.5)}
  50%    {box-shadow:0 0 0 5px rgba(22,163,74,0)}
}
@media (prefers-reduced-motion:reduce){.live-dot{animation:none}}
.live-time{margin-left:auto;font-size:12px;color:var(--ink2);font-variant-numeric:tabular-nums}

/* ── PAGE ── */
.page{padding:18px 16px 0;max-width:560px;margin:0 auto}

/* ── CARTE MINI-JEUX ── */
.game-cta{
  width:100%;text-align:left;background:var(--white);border:1.5px solid var(--border);
  border-radius:var(--r);padding:13px 15px;margin-bottom:16px;
  display:flex;align-items:center;gap:13px;
  cursor:pointer;transition:transform .12s,border-color .14s;-webkit-appearance:none;
}
.game-cta:hover{border-color:var(--pop)}
.game-cta:active{transform:scale(.98)}
.game-cta-ico{width:46px;height:46px;border-radius:50%;background:var(--pop-lt);display:grid;place-items:center;font-size:23px;flex-shrink:0}
.game-cta-txt{flex:1;min-width:0}
.game-cta-ttl{display:block;font-size:16px;font-weight:700;color:var(--ink);font-family:var(--head)}
.game-cta-sub{display:block;font-size:12.5px;color:var(--ink2);margin-top:2px}

/* ── CARTE COMMANDE ── */
.cmd-card{
  background:var(--white);border:1.5px solid var(--border);
  border-radius:var(--r);margin-bottom:16px;overflow:hidden;
}
.cmd-hdr{
  padding:16px 17px 14px;
  display:flex;align-items:flex-start;justify-content:space-between;gap:10px;
  border-bottom:1px solid var(--border);
}
.cmd-num{font-family:var(--head);font-size:20px;font-weight:700;color:var(--ink);line-height:1.15}
.cmd-time{font-size:12px;color:var(--ink2);margin-top:3px}
.cmd-total{font-family:var(--head);font-size:20px;font-weight:700;color:var(--pop);transition:color .3s,transform .3s;font-variant-numeric:tabular-nums}

/* Pastille de statut */
.s-badge{display:inline-flex;align-items:center;gap:5px;padding:5px 12px;border-radius:20px;font-size:12px;font-weight:600}
.s-attente{background:var(--amber-lt);color:var(--amber)}
.s-cuisson{background:var(--pop-lt);color:var(--pop)}
.s-prete  {background:var(--green-lt);color:var(--green)}
.s-servie {background:#F0F9FF;color:#0369A1}
.s-payee  {background:#F3F4F6;color:#6B7280}

/* Frise de progression */
.tl-wrap{padding:18px 17px}
.tl{list-style:none;padding:0;margin:0;display:flex;gap:0}
.tl-step{flex:1;display:flex;flex-direction:column;align-items:center;position:relative}
.tl-step:not(:last-child)::after{
  content:'';position:absolute;
  top:15px;left:calc(50% + 17px);
  width:calc(100% - 34px);height:3px;border-radius:2px;
  background:var(--border);z-index:0;transition:background .4s;
}
.tl-step.done:not(:last-child)::after{background:var(--green)}
.tl-ic{
  width:32px;height:32px;border-radius:50%;
  display:flex;align-items:center;justify-content:center;
  font-size:13px;z-index:1;position:relative;transition:all .3s;
}
.tl-ic.done  {background:var(--green);color:#fff}
.tl-ic.active{background:var(--pop);color:#fff;animation:ring 1.6s infinite}
.tl-ic.wait  {background:var(--bg);color:var(--ink3);border:1.5px solid var(--border)}
@keyframes ring{
  0%,100%{box-shadow:0 0 0 0 rgba(154,89,58,.4)}
  50%    {box-shadow:0 0 0 7px rgba(154,89,58,0)}
}
@media (prefers-reduced-motion:reduce){.tl-ic.active{animation:none}}
.tl-lbl{font-size:11.5px;color:var(--ink2);margin-top:7px;text-align:center;line-height:1.3;font-weight:500}
.tl-lbl.active{color:var(--pop);font-weight:700}
.tl-lbl.done  {color:var(--green);font-weight:600}

/* Lignes de la commande */
.cmd-items{padding:0 17px 6px}
.item-row{
  display:flex;align-items:center;justify-content:space-between;gap:10px;
  padding:10px 0;border-bottom:1px solid var(--border);font-size:14px;
}
.item-row:last-child{border-bottom:none}
.item-qty{
  background:var(--pop-lt);color:var(--pop);
  border-radius:20px;padding:2px 9px;
  font-size:12px;font-weight:700;margin-right:9px;flex-shrink:0;
}
.item-px{color:var(--ink);font-weight:600;flex-shrink:0;font-size:13.5px;font-variant-numeric:tabular-nums}
.item-lock{font-size:11px;color:var(--ink3);margin-left:5px}

/* Bandeau « servi » */
.servi-banner{
  padding:14px 17px;background:var(--green-lt);
  border-top:1px solid #BBF7D0;
  display:flex;align-items:center;gap:12px;
}
.servi-ico{font-size:26px;flex-shrink:0}
.servi-ttl{font-family:var(--head);font-size:16px;font-weight:700;color:#15803D}
.servi-sub{font-size:12.5px;color:#15803D;opacity:.85;margin-top:2px}

/* Actions */
.cmd-actions{padding:6px 17px 17px;display:flex;gap:8px}
.btn-mod{
  flex:1;padding:12px 14px;
  background:var(--white);border:1.5px solid var(--border);
  border-radius:var(--r-sm);font-size:13.5px;font-weight:600;color:var(--ink);cursor:pointer;
  display:flex;align-items:center;justify-content:center;gap:6px;
  transition:border-color .14s,color .14s;text-decoration:none;
}
.btn-mod:hover{border-color:var(--pop);color:var(--pop)}
.btn-mod:active{transform:scale(.97)}
.btn-mod.locked{color:var(--ink3);border-color:var(--border);cursor:not-allowed;opacity:.6}

.btn-menu{
  flex:1;padding:12px 14px;
  background:var(--ink);border:1.5px solid var(--ink);
  border-radius:var(--r-sm);font-size:13.5px;font-weight:600;color:#fff;cursor:pointer;
  display:flex;align-items:center;justify-content:center;gap:6px;text-decoration:none;
}
.btn-menu:hover{opacity:.9}
.btn-menu:active{transform:scale(.97)}
.btn-menu.locked{background:var(--ink3);border-color:var(--ink3);cursor:not-allowed;opacity:.6}

/* ── AUCUNE COMMANDE ── */
.empty-all{text-align:center;padding:64px 20px}
.empty-all .e-ico{font-size:56px;margin-bottom:16px}
.empty-all h3{font-family:var(--head);font-size:24px;font-weight:700;color:var(--ink);margin-bottom:8px}
.empty-all p{font-size:15px;color:var(--ink2);margin-bottom:24px;line-height:1.6}
.btn-back{
  display:inline-flex;align-items:center;gap:8px;
  background:var(--ink);color:#fff;border:none;border-radius:30px;
  padding:14px 28px;font-size:15px;font-weight:700;cursor:pointer;text-decoration:none;
}

/* ── FOND ── */
.backdrop{position:fixed;inset:0;background:rgba(17,17,16,.5);z-index:400;opacity:0;pointer-events:none;transition:opacity .22s}
.backdrop.on{opacity:1;pointer-events:all}

/* ── FEUILLE DE MODIFICATION ── */
.mod-sheet{
  position:fixed;bottom:0;left:0;right:0;z-index:500;
  background:var(--white);border-radius:26px 26px 0 0;
  max-height:94vh;overflow:hidden;
  display:flex;flex-direction:column;
  transform:translateY(100%);
  transition:transform .36s cubic-bezier(.34,1.2,.64,1);
  max-width:560px;margin:0 auto;
}
.mod-sheet.on{transform:translateY(0)}
.mod-drag{text-align:center;padding:12px 0 4px;flex-shrink:0}
.mod-drag span{display:inline-block;width:40px;height:4px;background:var(--border);border-radius:2px}
.mod-hdr{display:flex;align-items:center;justify-content:space-between;padding:6px 20px 14px;border-bottom:1px solid var(--border);flex-shrink:0}
.mod-ttl{font-family:var(--head);font-size:22px;font-weight:700;color:var(--ink)}
.mod-x{width:34px;height:34px;border-radius:50%;background:var(--bg);border:none;display:flex;align-items:center;justify-content:center;font-size:14px;color:var(--ink2);cursor:pointer}

/* Onglets */
.mod-tabs{display:flex;gap:6px;padding:12px 20px 0;flex-shrink:0}
.m-tab{
  flex:1;padding:10px;border-radius:30px;
  border:1.5px solid var(--border);background:var(--white);
  font-size:13px;font-weight:600;color:var(--ink2);cursor:pointer;
  display:flex;align-items:center;justify-content:center;gap:6px;
  transition:background .14s,color .14s,border-color .14s;
}
.m-tab.on{background:var(--ink);border-color:var(--ink);color:#fff}
.m-tab-badge{background:var(--pop);color:#fff;min-width:19px;height:19px;padding:0 5px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:10.5px;font-weight:700}
.m-tab.on .m-tab-badge{background:rgba(255,255,255,.25)}

.mod-body{flex:1;overflow-y:auto;padding:12px 20px 0}
.mod-body::-webkit-scrollbar{width:2px}
.mod-body::-webkit-scrollbar-thumb{background:var(--border);border-radius:2px}

/* Articles du panier */
.m-item{display:flex;align-items:center;gap:12px;padding:13px 0;border-bottom:1px solid var(--border)}
.m-item:last-child{border-bottom:none}
.m-nom{font-size:15px;font-weight:600;color:var(--ink);font-family:var(--head)}
.m-px{font-size:12.5px;color:var(--ink2);margin-top:2px}
.m-qty{display:flex;align-items:center;gap:8px;flex-shrink:0}
.m-btn{width:32px;height:32px;border-radius:50%;border:1.5px solid var(--border);background:var(--white);display:flex;align-items:center;justify-content:center;font-size:18px;cursor:pointer;color:var(--ink);touch-action:manipulation}
.m-btn:active{transform:scale(.86)}
.m-btn.up{background:var(--pop);color:#fff;border-color:var(--pop)}
.m-n{font-size:15px;font-weight:700;min-width:20px;text-align:center}
.m-locked-hdr{font-size:12.5px;color:var(--ink2);font-weight:600;margin:6px 0}
.m-locked-hdr.first{margin-top:0}

/* Catalogue */
.cat-search{
  display:flex;align-items:center;gap:9px;
  background:var(--bg);border:1.5px solid transparent;
  border-radius:30px;padding:10px 15px;margin-bottom:10px;
}
.cat-search:focus-within{border-color:var(--pop);background:var(--white)}
.cat-search input{background:transparent;border:none;outline:none;color:var(--ink);font-size:14.5px;flex:1;min-width:0}
.cat-search input::placeholder{color:var(--ink3)}
.cat-pills{display:flex;gap:7px;overflow-x:auto;padding-bottom:8px;margin-bottom:6px;scroll-snap-type:x proximity;overscroll-behavior-inline:contain;-webkit-overflow-scrolling:touch;touch-action:pan-x;scrollbar-width:none}
.cat-pills::-webkit-scrollbar{display:none}
.c-cat{padding:7px 14px;border-radius:30px;border:1.5px solid var(--border);background:var(--white);color:var(--ink2);font-size:12.5px;font-weight:500;cursor:pointer;white-space:nowrap;transition:background .13s,color .13s;scroll-snap-align:start}
.c-cat.on{background:var(--ink);border-color:var(--ink);color:#fff;font-weight:600}
.cat-item{display:flex;align-items:center;gap:12px;padding:11px 0;border-bottom:1px solid var(--border)}
.cat-item:last-child{border-bottom:none}
.cat-item img{width:56px;height:56px;border-radius:14px;object-fit:cover;background:var(--border);flex-shrink:0}
.cat-nom{font-size:14px;font-weight:600;color:var(--ink);line-height:1.3;font-family:var(--head)}
.cat-desc-toggle{margin-top:4px;color:var(--ink2);font-size:11px;line-height:1.4}
.cat-desc-toggle summary{display:inline-flex;align-items:center;gap:5px;list-style:none;color:var(--pop);font-weight:700;cursor:pointer}.cat-desc-toggle summary::-webkit-details-marker{display:none}
.cat-desc-toggle summary i{font-size:10px;transition:transform .16s}.cat-desc-toggle[open] summary i{transform:rotate(180deg)}
.cat-desc{display:block;margin-top:5px;white-space:pre-line;overflow-wrap:anywhere}
.cat-px{font-size:13px;font-weight:700;color:var(--pop);margin-top:2px;font-variant-numeric:tabular-nums}
.add-btn{width:38px;height:38px;border-radius:50%;background:var(--ink);color:#fff;border:none;display:flex;align-items:center;justify-content:center;cursor:pointer;touch-action:manipulation;flex-shrink:0}
.add-btn:active{transform:scale(.86)}
.qty-inline{display:flex;align-items:center;gap:6px}
.qi-btn{width:30px;height:30px;border-radius:50%;border:1.5px solid var(--border);background:var(--white);display:flex;align-items:center;justify-content:center;font-size:16px;cursor:pointer;color:var(--ink);touch-action:manipulation}
.qi-btn:active{transform:scale(.86)}
.qi-btn.up{background:var(--pop);color:#fff;border-color:var(--pop)}
.qi-n{font-size:14px;font-weight:700;min-width:20px;text-align:center}

/* Pied de la feuille */
.mod-footer{flex-shrink:0;padding:13px 20px 28px;border-top:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;gap:12px}
.mod-total-wrap{flex:1}
.mod-total-lbl{font-size:12.5px;color:var(--ink2);font-weight:500}
.mod-total-val{font-family:var(--head);font-size:24px;font-weight:700;color:var(--pop);font-variant-numeric:tabular-nums}
.btn-save{
  background:var(--ink);color:#fff;border:none;border-radius:30px;
  padding:14px 24px;font-size:14.5px;font-weight:700;cursor:pointer;
  display:flex;align-items:center;gap:7px;touch-action:manipulation;white-space:nowrap;
}
.btn-save:disabled{opacity:.45;cursor:not-allowed}

/* Divers */
.spinner{width:16px;height:16px;border:2px solid rgba(255,255,255,.3);border-top-color:#fff;border-radius:50%;animation:spin .6s linear infinite}
@keyframes spin{to{transform:rotate(360deg)}}
.d-none{display:none!important}
.empty{text-align:center;padding:32px 20px;color:var(--ink2)}
.empty i{font-size:36px;display:block;margin-bottom:8px;opacity:.25}
.empty p{font-size:14px;line-height:1.7}

/* Notification */
.toast{
  position:fixed;bottom:24px;left:50%;
  transform:translateX(-50%) translateY(20px);
  background:var(--ink);color:#fff;border-radius:30px;
  padding:12px 22px;font-size:14px;font-weight:500;
  z-index:9999;opacity:0;transition:all .28s;
  max-width:320px;text-align:center;
  box-shadow:0 10px 30px rgba(0,0,0,.25);
  pointer-events:none;white-space:nowrap;
}
.toast.on{opacity:1;transform:translateX(-50%) translateY(0)}

/* ── MINI-JEUX : ÉCRAN ── */
.game-ov{
  position:fixed;inset:0;z-index:700;
  background:var(--bg);
  display:flex;flex-direction:column;
  opacity:0;pointer-events:none;transform:translateY(12px);
  transition:opacity .22s,transform .22s;
}
.game-ov.on{opacity:1;pointer-events:all;transform:translateY(0)}
.game-top{display:flex;align-items:center;gap:10px;padding:14px 16px;background:var(--white);border-bottom:1px solid var(--border);flex-shrink:0}
.game-back,.game-close{
  width:34px;height:34px;border-radius:50%;background:var(--bg);border:none;
  display:flex;align-items:center;justify-content:center;font-size:14px;color:var(--ink2);cursor:pointer;
  flex-shrink:0;touch-action:manipulation;
}
.game-title{font-family:var(--head);font-size:18px;font-weight:700;color:var(--ink);flex:1;min-width:0}
.game-stats{font-size:13px;color:var(--ink2);white-space:nowrap;flex-shrink:0}
.game-stats b{color:var(--ink)}
.game-canvas-wrap{flex:1;position:relative;overflow:hidden}
.game-canvas-wrap canvas{width:100%;height:100%;display:block;touch-action:none}

/* Menu de sélection */
.game-menu{
  position:absolute;inset:0;overflow-y:auto;
  display:flex;flex-direction:column;gap:12px;
  padding:20px 16px max(24px,env(safe-area-inset-bottom));justify-content:flex-start;
  width:100%;max-width:560px;margin:0 auto;
}
.games-hero{padding:22px 20px;border-radius:var(--r);color:#fff;background:var(--pop);margin-bottom:4px}
.games-kicker{display:flex;align-items:center;gap:7px;color:rgba(255,255,255,.85);font-size:12px;font-weight:600}
.games-hero h2{font-family:var(--head);font-size:26px;line-height:1.12;margin:10px 0 6px}
.games-hero p{font-size:13px;line-height:1.55;color:rgba(255,255,255,.85);margin:0}
.games-record{display:inline-flex;align-items:center;gap:6px;margin-top:14px;padding:7px 12px;border:1px solid rgba(255,255,255,.35);border-radius:20px;font-size:12px;color:#fff}
.games-record i{color:#FFE2A8}
.gm-card{
  width:100%;text-align:left;background:var(--white);border:1.5px solid var(--border);border-radius:var(--r);
  padding:13px;display:flex;align-items:center;gap:13px;cursor:pointer;
  transition:transform .15s,border-color .15s;touch-action:manipulation;
}
.gm-card:hover{border-color:var(--pop)}
.gm-card:active{transform:scale(.985)}
.gm-ico{width:50px;height:50px;border-radius:50%;display:grid;place-items:center;font-size:25px;flex-shrink:0}
.gm-card.missing .gm-ico{background:#FFF1DC}
.gm-card.sudoku .gm-ico{background:#E8F7F1}
.gm-card.quiz .gm-ico{background:var(--pop-lt)}
.gm-txt{flex:1;min-width:0}
.gm-ttl{font-family:var(--head);font-size:17px;font-weight:700;color:var(--ink)}
.gm-sub{font-size:12.5px;color:var(--ink2);margin-top:2px;line-height:1.4}
.gm-tag{display:block;color:var(--pop);font-size:11.5px;font-weight:700;margin-bottom:3px}
.gm-arrow{color:var(--ink3);font-size:13px}

.g-panel{position:absolute;inset:0}

.game-over,.game-start{
  position:absolute;inset:0;background:rgba(247,243,235,.97);
  display:flex;flex-direction:column;align-items:center;justify-content:center;
  gap:6px;padding:30px;text-align:center;
}
.go-emoji{font-size:50px;margin-bottom:6px}
.go-ttl{font-family:var(--head);font-size:24px;font-weight:700;color:var(--ink)}
.go-sub{font-size:14px;color:var(--ink2);max-width:270px;line-height:1.6;margin-bottom:8px}
.go-score{font-size:16px;color:var(--ink);margin-bottom:10px;font-weight:600}
.go-btn{
  width:100%;max-width:240px;padding:14px;background:var(--ink);color:#fff;
  border:none;border-radius:30px;font-size:15px;font-weight:700;cursor:pointer;
  display:flex;align-items:center;justify-content:center;gap:8px;
  touch-action:manipulation;margin-top:6px;
}
.go-btn:active{opacity:.88}
.go-ghost{width:100%;max-width:240px;padding:10px;background:none;border:none;font-size:14px;color:var(--ink2);cursor:pointer;margin-top:2px}

.missing-wrap,.sudoku-wrap,.quiz-wrap{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;overflow-y:auto;padding:18px 16px max(24px,env(safe-area-inset-bottom))}
.missing-wrap{justify-content:center;gap:14px;background:radial-gradient(circle at 50% 10%,#FFF0DD,transparent 48%)}
.missing-caption{font-size:12px;font-weight:600;color:var(--ink2)}
.missing-countdown{font-family:var(--head);font-size:20px;font-weight:700;color:var(--pop);min-height:26px}
.missing-photo{position:relative;width:min(100%,390px);height:245px;flex:0 0 245px;border:8px solid rgba(255,255,255,.6);border-radius:22px;overflow:hidden;background:radial-gradient(ellipse at 50% 44%,rgba(255,255,255,.22),transparent 60%),repeating-linear-gradient(2deg,#a96d45 0,#a96d45 9px,#9c603b 10px,#9c603b 18px);box-shadow:inset 0 2px 6px rgba(60,35,18,.24),0 12px 26px rgba(74,48,30,.16)}
.table-object{position:absolute;z-index:1;display:flex;flex-direction:column;align-items:center;gap:1px;transform:translate(-50%,-50%);font-size:clamp(27px,8vw,42px);line-height:1;filter:drop-shadow(0 4px 3px rgba(30,20,10,.24));user-select:none}
.table-object>span{padding:2px 6px;border-radius:8px;background:rgba(255,249,238,.85);color:#403024;font:700 10px var(--sans);white-space:nowrap}
.table-object-empty{width:45px;height:45px;border:2px dashed rgba(255,255,255,.8);border-radius:50%;background:rgba(68,39,23,.18);filter:none}
.missing-question{font-family:var(--head);font-size:22px;font-weight:700;text-align:center}
.missing-options{width:min(100%,390px);display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}
.missing-option{min-height:50px;padding:9px 10px;border:1.5px solid var(--border);border-radius:30px;background:#fff;color:var(--ink);font:600 13px var(--sans);cursor:pointer}
.missing-option:active{transform:scale(.97)}
.missing-option:disabled{cursor:default}
.missing-option.correct{border-color:#49a875;background:#e8f7ef}
.missing-option.wrong{border-color:#db7772;background:#fff0ee}
.sudoku-wrap{justify-content:flex-start;gap:10px;background:radial-gradient(circle at 50% 8%,#e7f5ee,transparent 44%)}
.sudoku-instruction{max-width:390px;text-align:center;color:var(--ink2);font-size:12px;line-height:1.4}
.sudoku-board{width:min(94vw,410px);display:grid;grid-template-columns:repeat(9,minmax(0,1fr));border:2px solid #344d48;border-radius:8px;overflow:hidden;background:#fff;box-shadow:0 7px 20px rgba(30,70,55,.1)}
.sudoku-cell{min-width:0;aspect-ratio:1;border:0;border-right:1px solid #d6e0db;border-bottom:1px solid #d6e0db;background:#fff;color:#254238;font:600 clamp(12px,4vw,20px) var(--sans);padding:0;cursor:pointer}
.sudoku-cell.given{background:#f0f4f1;font-weight:800}
.sudoku-cell.selected{background:#d9efe4;color:#136344}
.sudoku-cell.thick-right,.sudoku-cell.box-right{border-right:2px solid #758f83}
.sudoku-cell.thick-bottom,.sudoku-cell.box-bottom{border-bottom:2px solid #758f83}
.sudoku-cell:disabled{opacity:1;cursor:default}
.sudoku-keypad{width:min(94vw,410px);display:grid;grid-template-columns:repeat(9,minmax(0,1fr));gap:5px}
.sudoku-key,.sudoku-erase{min-width:0;height:40px;border:1px solid #d6e0db;border-radius:10px;background:#fff;color:#254238;font:700 14px var(--sans);cursor:pointer;touch-action:manipulation}
.sudoku-key:active,.sudoku-erase:active{transform:scale(.94)}
.sudoku-erase{grid-column:span 9;height:36px;color:#7a5959;font-size:12px}
.sudoku-message{min-height:18px;color:var(--ink2);font-size:12px;text-align:center}
.quiz-wrap{justify-content:center;gap:14px;background:radial-gradient(circle at 50% 8%,rgba(154,89,58,.12),transparent 48%)}
.quiz-meta{width:min(100%,420px);display:flex;justify-content:space-between;color:var(--pop);font-size:12px;font-weight:700}
.quiz-timer{width:min(100%,420px);height:6px;border-radius:8px;background:var(--border);overflow:hidden}
.quiz-timer-fill{width:100%;height:100%;background:var(--pop);transform-origin:left;transition:width 1s linear}
.quiz-question{width:min(100%,420px);padding:20px;border:1.5px solid var(--border);border-radius:var(--r);background:#fff;font-family:var(--head);font-size:clamp(19px,5vw,24px);line-height:1.3;font-weight:700;text-align:center}
.quiz-options{width:min(100%,420px);display:grid;gap:9px}
.quiz-option{min-height:50px;padding:10px 16px;border:1.5px solid var(--border);border-radius:30px;background:#fff;color:var(--ink);font:600 14px var(--sans);text-align:left;cursor:pointer}
.quiz-option:active{transform:scale(.985)}
.quiz-option:disabled{cursor:default}
.quiz-option.correct{border-color:#49a875;background:#e8f7ef}
.quiz-option.wrong{border-color:#db7772;background:#fff0ee}
.quiz-feedback{min-height:20px;color:var(--ink2);font-size:13px;text-align:center}

/* ── PETITS ÉCRANS : typographie réduite ── */
@media(max-width:480px){
  body{font-size:13px}
  .brand-ico{width:38px;height:38px;font-size:18px}
  .brand-name{font-size:17px}
  .brand-sub{font-size:11px}
  .tbl-chip{font-size:12px;padding:6px 11px}
  .game-cta-ttl{font-size:15px}
  .game-cta-sub{font-size:12px}
  .cmd-num{font-size:18px}
  .cmd-total{font-size:18px}
  .s-badge{font-size:11.5px}
  .tl-lbl{font-size:10.5px}
  .item-row{font-size:13px}
  .btn-mod,.btn-menu{font-size:13px;padding:11px 12px}
  .empty-all h3{font-size:21px}
  .empty-all p{font-size:14px}
  .mod-ttl{font-size:20px}
  .m-tab{font-size:12.5px}
  .m-nom{font-size:14px}
  .cat-nom{font-size:13.5px}
  .mod-total-val{font-size:21px}
  .btn-save{font-size:14px;padding:13px 20px}
  .game-title{font-size:16px}
  .games-hero h2{font-size:22px}
  .gm-ttl{font-size:15.5px}
  .gm-sub{font-size:12px}
  .go-ttl{font-size:21px}
  .missing-question{font-size:19px}
  .quiz-question{font-size:clamp(17px,5vw,21px)}
}
@media(max-width:360px){
  .brand-name{font-size:16px}
  .tl-lbl{font-size:10px}
  .item-row{font-size:12.5px}
  .btn-mod,.btn-menu{font-size:12.5px}
}
</style>
</head>
<body>

{{-- ── TICKER ── --}}
<div class="ticker" aria-hidden="true">
  <div class="ticker-inner">

    <span> Votre commande est visible en temps réel par la cuisine</span><span class="sep">·</span>
    <span> Vous pouvez modifier votre commande tant qu'elle est en attente</span><span class="sep">·</span>
    <span> Gardez cette page ouverte pour recevoir les notifications de statut</span><span class="sep">·</span>
    <span> Votre commande est visible en temps réel par la cuisine</span><span class="sep">·</span>
    <span> Vous pouvez modifier votre commande tant qu'elle est en attente</span><span class="sep">·</span>
    <span> Gardez cette page ouverte pour recevoir les notifications de statut</span><span class="sep">·</span>
  </div>
</div>

{{-- ── HEADER ── --}}
<div class="hdr">
  <div class="hdr-top">
    <div class="brand">
      <div class="brand-ico">{{ strtoupper(substr($restaurant['nom'], 0, 1)) }}</div>
      <div style="min-width:0">
        <div class="brand-name">{{ $restaurant['nom'] }}</div>
        <div class="brand-sub">Suivi de commande</div>
      </div>
    </div>
    <div class="tbl-chip">
      <i class="bi bi-grid-2x2" style="font-size:11px"></i>
      Table {{ $table->numero }}
    </div>
  </div>
  <div class="live-bar">
    <div class="live-dot"></div>
    <span></span>
    <span class="live-time" id="live-time">—</span>
  </div>
</div>

{{-- ── PAGE ── --}}
<div class="page" id="page-content">

  @if($commandesActives->count())
  <button class="game-cta" onclick="openGame()" type="button" aria-label="Ouvrir les mini-jeux">
    <span class="game-cta-ico">🎮</span>
    <span class="game-cta-txt">
      <span class="game-cta-ttl">Pause gourmande</span>
      <span class="game-cta-sub">3 mini-jeux rapides pendant la préparation</span>
    </span>
    <i class="bi bi-chevron-right" style="color:var(--ink3)"></i>
  </button>
  @endif

  @forelse($commandesActives as $cmd)
  @php
    $stMap = [
      'en_attente' => ['label'=>'⏳ En attente',     'cls'=>'s-attente', 'tl'=>0],
      'en_cuisson' => ['label'=>'🔥 En préparation', 'cls'=>'s-cuisson', 'tl'=>1],
      'prete'      => ['label'=>'✅ Prête à servir',  'cls'=>'s-prete',   'tl'=>2],
      'servie'     => ['label'=>'🍽 Servie',          'cls'=>'s-servie',  'tl'=>3],
    ];
    $st   = $stMap[$cmd->statut] ?? ['label'=>$cmd->statut,'cls'=>'','tl'=>-1];
    $tlLabels = ['En attente','En cuisson','Prête','Servie'];
    $tlIcons  = ['bi-clock','bi-fire','bi-check-circle','bi-emoji-smile'];

    // ── Règles de verrouillage ──
    // Modifier/Supprimer : uniquement quand la commande entière est en_attente.
    // Ajouter : uniquement quand la commande est prete (repasse alors en_attente,
    // et seuls les NOUVEAUX articles, créés avec statut='en_attente', sont concernés
    // par le prochain cycle prendre()/prete() côté cuisine).
    // Un article est définitivement verrouillé dès que item->statut !== 'en_attente'.
    $canEdit = $cmd->statut === 'en_attente';
    $canAdd  = $cmd->statut === 'prete';
  @endphp

  <div class="cmd-card" id="card-{{ $cmd->id }}">

    {{-- Header carte --}}
    <div class="cmd-hdr">
      <div>
        <div class="cmd-num">{{ $cmd->numero }}</div>
        <div class="cmd-time">{{ $cmd->created_at->format('H:i') }} · {{ $cmd->created_at->diffForHumans() }}</div>
        <div style="margin-top:8px">
          <span class="s-badge {{ $st['cls'] }}" id="badge-{{ $cmd->id }}">{{ $st['label'] }}</span>
        </div>
      </div>
      <div class="cmd-total" id="total-{{ $cmd->id }}">
        {{ number_format(\App\Montant::entierSuperieur($cmd->total), 0, ',', ' ') }} {{ $restaurant['monnaie'] }}
      </div>
    </div>

    {{-- Timeline --}}
    <div class="tl-wrap">
      <ul class="tl">
        @foreach($tlLabels as $i => $lbl)
        @php
          $state = $i < $st['tl'] ? 'done' : ($i === $st['tl'] ? 'active' : 'wait');
          $icon  = $i < $st['tl'] ? 'bi-check' : $tlIcons[$i];
        @endphp
        <li class="tl-step {{ $state }}" id="tls-{{ $cmd->id }}-{{ $i }}">
          <div class="tl-ic {{ $state }}"><i class="bi {{ $icon }}"></i></div>
          <div class="tl-lbl {{ $state }}">{{ $lbl }}</div>
        </li>
        @endforeach
      </ul>
    </div>

    {{-- Articles --}}
    <div class="cmd-items" id="items-{{ $cmd->id }}">
      @foreach($cmd->items as $item)
      @php
        $qFloat = (float) $item->quantite;
        $qDisp  = number_format($qFloat, ($qFloat == (int)$qFloat ? 0 : 1), ',', '');
        $itemVerrouille = ($item->statut ?? 'en_attente') !== 'en_attente';
      @endphp
      <div class="item-row">
        <div style="display:flex;align-items:center;flex:1;min-width:0">
          <span class="item-qty">{{ $qDisp }}×</span>
          <span style="color:var(--ink);flex:1">
            {{ $item->produit->nom ?? $item->nom }}
            @if($itemVerrouille)
              <i class="bi bi-lock-fill item-lock" title="Déjà en préparation"></i>
            @endif
          </span>
        </div>
        <span class="item-px">{{ number_format(\App\Montant::entierSuperieur($item->sous_total), 0, ',', ' ') }} {{ $restaurant['monnaie'] }}</span>
      </div>
      @endforeach
    </div>

    {{-- Servi banner (caché par défaut) --}}
    <div class="servi-banner" id="servi-{{ $cmd->id }}" style="{{ $cmd->statut === 'servie' ? '' : 'display:none' }}">
      <div class="servi-ico">🎉</div>
      <div>
        <div class="servi-ttl">Bon appétit !</div>
        <div class="servi-sub">Votre commande a été servie</div>
      </div>
    </div>

    {{-- Actions --}}
    <div class="cmd-actions" id="actions-{{ $cmd->id }}" style="{{ $cmd->statut === 'servie' ? 'display:none' : '' }}">
      @if($cmd->statut === 'servie')
        {{-- rien --}}

      @elseif($cmd->statut === 'en_cuisson')
      {{-- Commande en préparation : totalement verrouillée --}}
      <button class="btn-mod locked" type="button"
        onclick="toast('⚠️ Commande en préparation, modification impossible.','amber')">
        <i class="bi bi-lock" style="font-size:12px"></i> Modification impossible
      </button>
      <button class="btn-menu locked" type="button"
        onclick="toast('⚠️ Ajout disponible une fois la commande prête.','amber')">
        <i class="bi bi-lock" style="font-size:13px"></i> Ajout verrouillé
      </button>

      @elseif($canEdit)
      {{-- en_attente : modifier/supprimer/ajouter dans le même panier --}}
      <button class="btn-mod" type="button"
        data-numero="{{ $cmd->numero }}"
        data-modifiable="1"
        data-items="{{ json_encode($cmd->items->map(fn($i)=>[
            'produit_id'=>$i->produit_id,
            'nom'=>$i->produit->nom ?? $i->nom,
            'prix_unitaire'=>$i->prix_unitaire,
            'quantite'=>$i->quantite,
        ])) }}"
        onclick="openModif(this)">
        <i class="bi bi-pencil" style="font-size:12px"></i> Modifier
      </button>
      <button class="btn-menu locked" type="button"
        onclick="toast('⚠️ Ajout disponible une fois la commande prête.','amber')">
        <i class="bi bi-lock" style="font-size:13px"></i> Ajout verrouillé
      </button>

      @elseif($canAdd)
      {{-- prete : les articles déjà préparés sont verrouillés pour toujours,
           seul un nouvel ajout est possible --}}
      <button class="btn-mod locked" type="button"
        onclick="toast('⚠️ Articles déjà préparés, non modifiables.','amber')">
        <i class="bi bi-lock" style="font-size:12px"></i> Modification impossible
      </button>
      <button class="btn-menu" type="button"
        data-numero="{{ $cmd->numero }}"
        onclick="openAjout(this)">
        <i class="bi bi-plus" style="font-size:13px"></i> Ajouter
      </button>
      @endif
    </div>

  </div>
  @empty
  <div class="empty-all">
    <div class="e-ico">✅</div>
    <h3>Aucune commande active</h3>
    <p>Toutes vos commandes ont été servies.<br>Merci de votre visite !</p>
    <a href="{{ route('menu.index', $table->uuid) }}" class="btn-back">
      <i class="bi bi-arrow-left"></i> Retour au menu
    </a>
  </div>
  @endforelse
</div>

{{-- ── BACKDROP ── --}}
<div class="backdrop" id="backdrop" onclick="closeModif()"></div>

{{-- ── MODAL MODIFICATION ── --}}
<div class="mod-sheet" id="mod-sheet">
  <div class="mod-drag"><span></span></div>
  <div class="mod-hdr">
    <div class="mod-ttl" id="mod-ttl">Modifier la commande</div>
    <button class="mod-x" onclick="closeModif()" type="button" aria-label="Fermer">✕</button>
  </div>

  {{-- Tabs --}}
  <div class="mod-tabs">
    <button class="m-tab on" onclick="switchTab('panier',this)" type="button" id="tab-panier-btn">
      🛒 Panier
      <span class="m-tab-badge" id="tab-badge">0</span>
    </button>
    <button class="m-tab" onclick="switchTab('catalogue',this)" type="button" id="tab-cat-btn">
      📋 Ajouter des plats
    </button>
  </div>

  {{-- Tab panier --}}
  <div class="mod-body" id="tab-panier">
    <div id="mod-panier-locked"></div>
    <div id="mod-panier-list"></div>
    <div class="empty d-none" id="mod-panier-empty">
      <i class="bi bi-bag-x"></i>
      <p>Panier vide — ajoutez des plats<br>depuis l'onglet catalogue.</p>
    </div>
  </div>

  {{-- Tab catalogue --}}
  <div class="mod-body d-none" id="tab-catalogue">
    <div class="cat-search">
      <i class="bi bi-search" style="color:var(--ink3);font-size:13px;flex-shrink:0"></i>
      <input type="text" placeholder="Rechercher…" oninput="searchCat(this.value)" id="cat-search-inp">
    </div>
    <div class="cat-pills" id="cat-pills">
      <button class="c-cat on" onclick="filterModCat('all',this)" type="button">Tout</button>
      @foreach($categories as $cat)
      <button class="c-cat" onclick="filterModCat('{{ $cat->id }}',this)" type="button" data-cat="{{ $cat->id }}">
        {{ $cat->nom }}
      </button>
      @endforeach
    </div>
    <div id="cat-prod-list">
      @foreach($categories as $cat)
        @foreach($cat->produits as $p)
        <div class="cat-item" id="catp-{{ $p->id }}" data-cat="{{ $cat->id }}" data-nom="{{ strtolower($p->nom.' '.($p->description ?? '')) }}">
          <img src="{{ $p->photo_url }}" alt="{{ $p->nom }}"
               onerror="this.src='https://images.unsplash.com/photo-1504674900247-0877df9cc836?w=100&q=60'" loading="lazy">
          <div style="flex:1;min-width:0">
            <div class="cat-nom">{{ $p->nom }}</div>
            @if($p->description)<details class="cat-desc-toggle" onclick="event.stopPropagation()"><summary><i class="bi bi-chevron-down"></i> Description</summary><div class="cat-desc">{{ $p->description }}</div></details>@endif
            <div class="cat-px">{{ number_format(\App\Montant::entierSuperieur($p->prix),0,',',' ') }} {{ $restaurant['monnaie'] }}</div>
          </div>
          <div id="catp-ctrl-{{ $p->id }}">
            <button class="add-btn" type="button"
              onclick="catAdd({{ $p->id }},'{{ addslashes($p->nom) }}',{{ $p->prix }})">
              <i class="bi bi-plus" style="font-size:16px"></i>
            </button>
          </div>
        </div>
        @endforeach
      @endforeach
      <div class="empty d-none" id="cat-nores">
        <i class="bi bi-search"></i><p>Aucun plat trouvé</p>
      </div>
    </div>
  </div>

  {{-- Footer --}}
  <div class="mod-footer">
    <div class="mod-total-wrap">
      <div class="mod-total-lbl" id="mod-total-lbl">Total modifié</div>
      <div class="mod-total-val" id="mod-total-val">0 {{ $restaurant['monnaie'] }}</div>
    </div>
    <button class="btn-save" id="btn-save" onclick="saveModif()" type="button">
      <i class="bi bi-check2"></i>
      <span id="save-txt">Enregistrer</span>
      <div class="spinner d-none" id="save-spin"></div>
    </button>
  </div>
</div>

<div class="toast" id="toast-el"></div>

{{-- ── HUB MINI-JEUX ── --}}
<div class="game-ov" id="gameOv">
  <div class="game-top">
    <button class="game-back d-none" id="gameBackBtn" onclick="backToMenu()" type="button" aria-label="Retour">
      <i class="bi bi-arrow-left"></i>
    </button>
    <div class="game-title" id="gameTitle">Choisissez un jeu</div>
    <div class="game-stats" id="gameStats"></div>
    <button class="game-close" onclick="closeGame()" type="button" aria-label="Fermer">✕</button>
  </div>

  <div class="game-canvas-wrap">

    {{-- Menu de sélection --}}
    <div class="game-menu" id="gameMenu">
      <div class="games-hero">
        <div class="games-kicker"><i class="bi bi-stars"></i> Pause gourmande</div>
        <h2>À toi de jouer.</h2>
        <p>Des mini-défis rapides pendant la préparation de ta commande.</p>
        <div class="games-record"><i class="bi bi-phone"></i> 3 défis tactiles · solo</div>
      </div>
      <button class="gm-card missing" onclick="selectGame('missing')" type="button">
        <div class="gm-ico">👀</div>
        <div class="gm-txt">
          <span class="gm-tag">Observation · 5 secondes</span>
          <div class="gm-ttl">Que manque-t-il ?</div>
          <div class="gm-sub">Observe la table, puis repère l’objet disparu.</div>
        </div>
        <i class="bi bi-chevron-right gm-arrow"></i>
      </button>
      <button class="gm-card sudoku" onclick="selectGame('sudoku')" type="button">
        <div class="gm-ico">🔢</div>
        <div class="gm-txt">
          <span class="gm-tag">Logique · Grille 9×9</span>
          <div class="gm-ttl">Sudoku</div>
          <div class="gm-sub">Complète la grille sans répéter les chiffres.</div>
        </div>
        <i class="bi bi-chevron-right gm-arrow"></i>
      </button>
      <button class="gm-card quiz" onclick="selectGame('quiz')" type="button">
        <div class="gm-ico">🌍</div>
        <div class="gm-txt">
          <span class="gm-tag">Culture générale · Chrono</span>
          <div class="gm-ttl">Quiz express</div>
          <div class="gm-sub">10 questions, 3 vies : combien de bonnes réponses ?</div>
        </div>
        <i class="bi bi-chevron-right gm-arrow"></i>
      </button>
    </div>

    <div class="g-panel d-none" id="panel-missing">
      <div class="missing-wrap">
        <div class="missing-caption" id="missingCaption">Observe la table</div>
        <div class="missing-countdown" id="missingCountdown" aria-live="polite">5</div>
        <div class="missing-photo" id="missingScene" role="img" aria-label="Objets disposés sur une table"></div>
        <div class="missing-question" id="missingQuestion"></div>
        <div class="missing-options d-none" id="missingOptions"></div>
      </div>
      <div class="game-start" id="missingStart">
        <div class="go-emoji">👀</div>
        <div class="go-ttl">Que manque-t-il ?</div>
        <div class="go-sub">Observe la scène pendant 5 secondes. Ensuite, retrouve l’objet qui a disparu.</div>
        <button class="go-btn" onclick="startMissing()" type="button">Lancer le défi</button>
      </div>
      <div class="game-over d-none" id="missingOver">
        <div class="go-emoji">🔎</div>
        <div class="go-ttl" id="missingResultTitle">Bien observé !</div>
        <div class="go-score"><span id="missingFinalScore">0</span> bonnes réponses</div>
        <button class="go-btn" onclick="startMissing()" type="button">Rejouer</button>
        <button class="go-ghost" onclick="backToMenu()" type="button">Autres jeux</button>
      </div>
    </div>

    <div class="g-panel d-none" id="panel-sudoku">
      <div class="sudoku-wrap">
        <div class="sudoku-instruction">Choisis une case vide, puis le chiffre à placer. Trois erreurs terminent la partie.</div>
        <div class="sudoku-board" id="sudokuBoard" role="grid" aria-label="Grille de Sudoku"></div>
        <div class="sudoku-message" id="sudokuMessage" aria-live="polite"></div>
        <div class="sudoku-keypad" aria-label="Choisir un chiffre">
          <button class="sudoku-key" type="button" onclick="enterSudokuNumber(1)">1</button>
          <button class="sudoku-key" type="button" onclick="enterSudokuNumber(2)">2</button>
          <button class="sudoku-key" type="button" onclick="enterSudokuNumber(3)">3</button>
          <button class="sudoku-key" type="button" onclick="enterSudokuNumber(4)">4</button>
          <button class="sudoku-key" type="button" onclick="enterSudokuNumber(5)">5</button>
          <button class="sudoku-key" type="button" onclick="enterSudokuNumber(6)">6</button>
          <button class="sudoku-key" type="button" onclick="enterSudokuNumber(7)">7</button>
          <button class="sudoku-key" type="button" onclick="enterSudokuNumber(8)">8</button>
          <button class="sudoku-key" type="button" onclick="enterSudokuNumber(9)">9</button>
          <button class="sudoku-erase" type="button" onclick="eraseSudokuCell()">Effacer la case sélectionnée</button>
        </div>
      </div>
      <div class="game-start" id="sudokuStart">
        <div class="go-emoji">🔢</div>
        <div class="go-ttl">Sudoku</div>
        <div class="go-sub">Complète une grille classique 9×9. Les chiffres 1 à 9 ne peuvent apparaître qu’une fois par ligne, colonne et carré.</div>
        <button class="go-btn" onclick="startSudoku()" type="button">Commencer</button>
      </div>
      <div class="game-over d-none" id="sudokuOver">
        <div class="go-emoji" id="sudokuResultIcon">🧩</div>
        <div class="go-ttl" id="sudokuResultTitle">Partie terminée</div>
        <div class="go-score">Temps : <span id="sudokuFinalTime">0:00</span></div>
        <button class="go-btn" onclick="startSudoku()" type="button">Rejouer</button>
        <button class="go-ghost" onclick="backToMenu()" type="button">Autres jeux</button>
      </div>
    </div>

    <div class="g-panel d-none" id="panel-quiz">
      <div class="quiz-wrap">
        <div class="quiz-meta">
          <span id="quizProgress">Question 1/10</span>
          <span id="quizClock">15 s</span>
        </div>
        <div class="quiz-timer"><div class="quiz-timer-fill" id="quizTimerFill"></div></div>
        <div class="quiz-question" id="quizQuestion"></div>
        <div class="quiz-options" id="quizOptions"></div>
        <div class="quiz-feedback" id="quizFeedback" aria-live="polite"></div>
      </div>
      <div class="game-start" id="quizStart">
        <div class="go-emoji">🌍</div>
        <div class="go-ttl">Quiz de culture générale</div>
        <div class="go-sub">10 questions variées, 15 secondes par question et 3 vies. À toi de jouer !</div>
        <button class="go-btn" onclick="startQuiz()" type="button">Lancer le quiz</button>
      </div>
      <div class="game-over d-none" id="quizOver">
        <div class="go-emoji">🏆</div>
        <div class="go-ttl" id="quizResultTitle">Quiz terminé !</div>
        <div class="go-score"><span id="quizFinalScore">0</span> points · <span id="quizFinalCorrect">0</span> bonnes réponses</div>
        <button class="go-btn" onclick="startQuiz()" type="button">Rejouer</button>
        <button class="go-ghost" onclick="backToMenu()" type="button">Autres jeux</button>
      </div>
    </div>

  </div>
</div>

<style>
.avis-wrap{max-width:820px;margin:30px auto;padding:0 16px 32px;scroll-margin-top:30px}
.avis-card{position:relative;overflow:hidden;background:linear-gradient(135deg,#fff 0%,#fffaf4 100%);border:1px solid var(--border);border-radius:24px;padding:clamp(20px,4vw,32px);box-shadow:0 16px 44px rgba(42,28,17,.07)}
.avis-card:before{content:"";position:absolute;width:190px;height:190px;border-radius:50%;right:-72px;top:-100px;background:radial-gradient(circle,rgba(204,155,99,.22),transparent 70%);pointer-events:none}
.avis-kicker{display:inline-flex;align-items:center;gap:7px;color:var(--pop);font-size:11px;font-weight:700;letter-spacing:.12em;text-transform:uppercase}
.avis-title{font:700 clamp(23px,5vw,30px) var(--head);line-height:1.15;margin:8px 0;color:var(--ink)}
.avis-copy{max-width:560px;color:var(--ink2);font-size:13px;margin:0 0 22px}
.avis-grid{display:grid;grid-template-columns:1fr 1fr;gap:13px}
.avis-field{display:flex;flex-direction:column;gap:6px;min-width:0}.avis-field.full{grid-column:1/-1}
.avis-field label{font-size:12px;font-weight:700;color:var(--ink)}.avis-field label small{font-size:11px;color:var(--ink3);font-weight:500}
.avis-input{width:100%;border:1px solid var(--border);border-radius:12px;background:rgba(255,255,255,.9);padding:12px 13px;font:500 14px var(--sans);color:var(--ink);transition:border-color .18s,box-shadow .18s,background .18s}
.avis-input:focus{outline:0;border-color:var(--pop);background:#fff;box-shadow:0 0 0 4px var(--pop-lt)}.avis-input::placeholder{color:#aaa6a0}
.avis-stars{display:flex;gap:6px;align-items:center}.avis-star{width:43px;height:43px;border:1px solid var(--border);border-radius:13px;background:#fff;color:#c8c0b5;font-size:23px;cursor:pointer;transition:transform .16s,background .16s,color .16s,border-color .16s}
.avis-star:hover{transform:translateY(-2px);border-color:#dfb45b}.avis-star.active{color:#d99b20;background:#fff8e6;border-color:#f0d38d}.avis-rating-label{font-size:12px;color:var(--ink2);margin-left:5px}
.avis-submit{display:inline-flex;align-items:center;justify-content:center;gap:9px;min-height:48px;border:0;border-radius:14px;background:var(--ink);color:#fff;padding:0 20px;font:700 14px var(--sans);cursor:pointer;box-shadow:0 8px 18px rgba(17,17,16,.14);transition:transform .16s,background .16s,box-shadow .16s}
.avis-submit:hover{background:var(--pop);transform:translateY(-1px);box-shadow:0 11px 22px rgba(154,89,58,.2)}.avis-submit:disabled{opacity:.65;cursor:wait;transform:none}
.avis-result{display:inline-flex;align-items:center;gap:7px;min-height:22px;margin-left:10px;font-size:13px;font-weight:600;color:var(--pop)}.avis-result.success{color:#16804a}.avis-result.error{color:#b42318}
.cmd-card,.game-cta{transition:transform .18s ease,border-color .18s ease,box-shadow .18s ease}.cmd-card:hover{box-shadow:0 12px 30px rgba(42,28,17,.08)}.game-cta:hover{transform:translateY(-2px);box-shadow:0 9px 22px rgba(42,28,17,.07)}
@media(max-width:560px){.avis-grid{grid-template-columns:1fr}.avis-field.full{grid-column:auto}.avis-wrap{margin-top:20px}.avis-star{width:40px;height:40px}.avis-result{display:flex;margin:10px 0 0}}
@media(prefers-reduced-motion:reduce){.cmd-card,.game-cta,.avis-star,.avis-submit{transition:none}}
</style>
<section class="avis-wrap" id="laisser-un-avis">
  <form id="avis-form" class="avis-card">
    <div class="avis-kicker"><i class="bi bi-stars"></i> Votre retour compte</div>
    <h2 class="avis-title">Un bon moment chez OASIS LOUNGE BAR&nbsp;?</h2>
    <p class="avis-copy">Partagez votre expérience avec notre équipe. Votre avis reste privé</p>
    <div class="avis-grid">
      <div class="avis-field full"><label>Votre note <span style="color:var(--pop)">*</span></label><div class="avis-stars" role="radiogroup" aria-label="Votre note sur cinq">
        @for($star = 1; $star <= 5; $star++)<button class="avis-star" type="button" data-rating="{{ $star }}" role="radio" aria-checked="false" aria-label="{{ $star }} étoile{{ $star > 1 ? 's' : '' }}">★</button>@endfor
        <span class="avis-rating-label" id="avis-rating-label">Choisissez une note</span>
      </div><input id="avis-etoiles" type="hidden" value="" required></div>
      <div class="avis-field"><label for="avis-nom">Votre nom <small>facultatif</small></label><input class="avis-input" id="avis-nom" maxlength="120" autocomplete="name" placeholder="Ex. Marie"></div>
      <div class="avis-field"><label for="avis-telephone">Téléphone <small>facultatif</small></label><input class="avis-input" id="avis-telephone" type="tel" maxlength="30" autocomplete="tel" inputmode="tel" placeholder="Ex. +229 00 00 00 00"></div>
      <div class="avis-field full"><label for="avis-commentaire">Votre commentaire <small>facultatif</small></label><textarea class="avis-input" id="avis-commentaire" maxlength="2000" rows="3" placeholder="Qu’avez-vous particulièrement apprécié ?"></textarea></div>
      <div class="avis-field full"><div><button type="submit" class="avis-submit"><i class="bi bi-send"></i><span>Envoyer mon avis</span></button><span id="avis-result" class="avis-result" role="status" aria-live="polite"></span></div></div>
    </div>
  </form>
</section>

<script>
const TBL  = '{{ $table->uuid }}';
const MON  = '{{ $restaurant["monnaie"] }}';
const CSRF = document.querySelector('meta[name="csrf-token"]').content;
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

document.getElementById('avis-form').addEventListener('submit', async event => {
  event.preventDefault();
  const result = document.getElementById('avis-result');
  const rating = document.getElementById('avis-etoiles').value;
  if (!rating) { result.textContent = 'Choisissez une note pour continuer.'; result.className = 'avis-result error'; return; }
  const submit = event.target.querySelector('.avis-submit');
  submit.disabled = true; submit.querySelector('span').textContent = 'Envoi en cours…';
  try {
    const response = await fetch('{{ route('menu.avis.store') }}', {
      method: 'POST', headers: {'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':CSRF},
      body: JSON.stringify({table_uuid:TBL, etoiles:rating, nom:document.getElementById('avis-nom').value, telephone:document.getElementById('avis-telephone').value, commentaire:document.getElementById('avis-commentaire').value})
    });
    const data = await response.json();
    result.textContent = data.message || 'Impossible d’envoyer votre avis.';
    result.className = 'avis-result ' + (response.ok ? 'success' : 'error');
    if (response.ok) {
      event.target.reset(); document.getElementById('avis-etoiles').value = ''; document.getElementById('avis-rating-label').textContent = 'Choisissez une note';
      document.querySelectorAll('.avis-star').forEach(star => { star.classList.remove('active'); star.setAttribute('aria-checked', 'false'); });
      submit.querySelector('span').textContent = 'Avis envoyé'; return;
    }
  } catch (error) { result.textContent = 'Erreur réseau. Réessayez.'; result.className = 'avis-result error'; }
  submit.disabled = false; submit.querySelector('span').textContent = 'Envoyer mon avis';
});

/* ── HELPERS QUANTITÉS DÉCIMALES ── */
function round05(v){
  return Math.round(v/QTY_STEP)*QTY_STEP;
}
function fmtQty(v){
  v=round05(+v||0);
  const s = Number.isInteger(v) ? String(v) : v.toFixed(1);
  return s.replace('.',',');
}
function fmtMoney(v){
  return Math.ceil(Number(Number(v).toFixed(2))).toLocaleString('fr')+' '+MON;
}
function escapeHtml(value){
  return String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));
}

/* ══════════════════════════════════════
   POLLING — robuste, sans blocage
══════════════════════════════════════ */
let pollTimer = null;

function startPoll(){ pollTimer = setInterval(poll, 7000); }
function stopPoll() { clearInterval(pollTimer); }

async function poll(){
  try{
    const r    = await fetch('/menu/table/'+TBL+'/statut',{
      headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'},
      cache:'no-store'
    });
    if(!r.ok) return;
    const data = await r.json();

    /* Heure de mise à jour */
    document.getElementById('live-time').textContent =
      ''+new Date().toLocaleTimeString('fr',{hour:'2-digit',minute:'2-digit'});

    /* Aucune commande active → retour menu */
    if(data.count===0){
      stopPoll();
      window.location.href='/menu/table/'+TBL;
      return;
    }

    data.commandes.forEach(cmd => updateCard(cmd));

  }catch(e){ /* réseau indisponible — on réessaie au prochain tick */ }
}

function updateCard(cmd){
  const card = document.getElementById('card-'+cmd.id);
  if(!card) return;

  const stMap={
    en_attente:{label:'⏳ En attente',    cls:'s-attente',tl:0},
    en_cuisson:{label:'🔥 En préparation',cls:'s-cuisson',tl:1},
    prete:     {label:'✅ Prête à servir', cls:'s-prete',  tl:2},
    servie:    {label:'🍽 Servie',         cls:'s-servie', tl:3},
  };
  const st = stMap[cmd.statut] ?? {label:cmd.statut,cls:'',tl:-1};
  const tlIcons=['bi-clock','bi-fire','bi-check-circle','bi-emoji-smile'];

  /* Badge statut */
  const badge=document.getElementById('badge-'+cmd.id);
  if(badge){ badge.className='s-badge '+st.cls; badge.textContent=st.label; }

  /* Total */
  const totEl=document.getElementById('total-'+cmd.id);
  if(totEl){
    const nv=fmtMoney(Number(cmd.total));
    if(totEl.textContent.trim()!==nv){
      totEl.textContent=nv;
      totEl.style.color='var(--green)';
      setTimeout(()=>totEl.style.color='var(--ink)',800);
    }
  }

  /* Timeline */
  for(let i=0;i<4;i++){
    const step=document.getElementById('tls-'+cmd.id+'-'+i);
    if(!step) continue;
    const state = i<st.tl?'done': i===st.tl?'active':'wait';
    const icon  = i<st.tl?'bi-check':tlIcons[i];
    step.className='tl-step '+state;
    const ic=step.querySelector('.tl-ic');
    const lb=step.querySelector('.tl-lbl');
    if(ic){ ic.className='tl-ic '+state; ic.innerHTML='<i class="bi '+icon+'"></i>'; }
    if(lb){ lb.className='tl-lbl '+state; }
  }

  /* Articles — avec cadenas sur les lignes déjà en préparation
     (item.statut !== 'en_attente', ou item.verrouille si le backend l'expose) */
  if(cmd.items && cmd.items.length){
    const wrap=document.getElementById('items-'+cmd.id);
    if(wrap) wrap.innerHTML=cmd.items.map(it=>{
      const verrouille = (typeof it.verrouille!=='undefined')
        ? !!it.verrouille
        : (it.statut && it.statut!=='en_attente');
      return `
      <div class="item-row">
        <div style="display:flex;align-items:center;flex:1;min-width:0">
          <span class="item-qty">${fmtQty(it.quantite)}×</span>
          <span style="color:var(--ink);flex:1">${escapeHtml(it.nom)}${verrouille?' <i class="bi bi-lock-fill item-lock"></i>':''}</span>
        </div>
        <span class="item-px">${fmtMoney(Number(it.sous_total))}</span>
      </div>`;
    }).join('');
  }

  /* Servi banner */
  const servi=document.getElementById('servi-'+cmd.id);
  if(servi) servi.style.display = cmd.statut==='servie' ? '' : 'none';

  /* Boutons Modifier / Ajouter — 3 états, cohérents avec le rendu Blade initial :
     - servie      : rien
     - en_cuisson  : tout verrouillé
     - en_attente  : Modifier actif, Ajouter verrouillé
     - prete       : Modifier verrouillé (articles déjà préparés), Ajouter actif */
  const actDiv=document.getElementById('actions-'+cmd.id);
  if(!actDiv) return;

  if(cmd.statut==='servie'){
    actDiv.style.display='none';

  }else if(cmd.statut==='en_cuisson'){
    actDiv.style.display='';
    actDiv.innerHTML=`
      <button class="btn-mod locked" type="button"
        onclick="toast('⚠️ Commande en préparation, modification impossible.','amber')">
        <i class="bi bi-lock" style="font-size:12px"></i> Modification impossible
      </button>
      <button class="btn-menu locked" type="button"
        onclick="toast('⚠️ Ajout disponible une fois la commande prête.','amber')">
        <i class="bi bi-lock" style="font-size:13px"></i> Ajout verrouillé
      </button>`;

  }else if(cmd.statut==='en_attente'){
    actDiv.style.display='';
    const esc=JSON.stringify(cmd.items).replace(/"/g,'&quot;');
    actDiv.innerHTML=`
      <button class="btn-mod" type="button"
        data-numero="${cmd.numero}"
        data-modifiable="1"
        data-items="${esc}"
        onclick="openModif(this)">
        <i class="bi bi-pencil" style="font-size:12px"></i> Modifier
      </button>
      <button class="btn-menu locked" type="button"
        onclick="toast('⚠️ Ajout disponible une fois la commande prête.','amber')">
        <i class="bi bi-lock" style="font-size:13px"></i> Ajout verrouillé
      </button>`;

  }else if(cmd.statut==='prete'){
    actDiv.style.display='';
    actDiv.innerHTML=`
      <button class="btn-mod locked" type="button"
        onclick="toast('⚠️ Articles déjà préparés, non modifiables.','amber')">
        <i class="bi bi-lock" style="font-size:12px"></i> Modification impossible
      </button>
      <button class="btn-menu" type="button"
        data-numero="${cmd.numero}"
        onclick="openAjout(this)">
        <i class="bi bi-plus" style="font-size:13px"></i> Ajouter
      </button>`;
  }
}

/* Démarrage immédiat */
poll();
startPoll();

/* ══════════════════════════════════════
   MODAL MODIFICATION
══════════════════════════════════════ */
let MP={}, MN='', MM='modifier';
let LOCKED_ITEMS=[]; /* articles déjà en préparation, affichés en lecture seule dans "Modifier" */

function openModif(btn){
  const numero = btn.dataset.numero;
  if(btn.dataset.modifiable!=='1'){
    toast('⚠️ Commande non modifiable.','amber'); return;
  }
  let items;
  try{ items=JSON.parse(btn.dataset.items.replace(/&quot;/g,'"')); }
  catch(e){ toast('❌ Erreur de lecture.','red'); return; }

  MN=numero; MM='modifier'; MP={}; LOCKED_ITEMS=[];
  items.forEach(it=>{
    // Sécurité : si jamais un item verrouillé arrive ici (ne devrait pas
    // se produire puisque ce bouton n'existe que quand statut===en_attente),
    // on l'isole en lecture seule plutôt que de l'exposer comme éditable.
    const verrouille = (typeof it.verrouille!=='undefined')
      ? !!it.verrouille
      : (it.statut && it.statut!=='en_attente');
    if(verrouille){
      LOCKED_ITEMS.push(it);
    }else{
      MP[it.produit_id]={id:it.produit_id,nom:it.nom,prix:+it.prix_unitaire,q:round05(+it.quantite)};
    }
  });
  document.getElementById('mod-ttl').textContent='Modifier '+numero;
  document.getElementById('mod-total-lbl').textContent='Total modifié';
  document.getElementById('save-txt').textContent='Enregistrer';
  switchTab('panier', document.getElementById('tab-panier-btn'));
  syncAllCatControls();
  renderLockedPanier();
  renderModPanier();
  updateModTotal();
  updateTabBadge();
  document.getElementById('backdrop').classList.add('on');
  document.getElementById('mod-sheet').classList.add('on');
  document.body.style.overflow='hidden';
}
function closeModif(){
  document.getElementById('backdrop').classList.remove('on');
  document.getElementById('mod-sheet').classList.remove('on');
  document.body.style.overflow='';
  setTimeout(poll,300);
}

/* ── TABS ── */
function openAjout(btn){
  const numero = btn.dataset.numero;
  if(!numero){
    toast('Commande introuvable.','amber'); return;
  }
  MN=numero; MM='ajouter'; MP={}; LOCKED_ITEMS=[];
  document.getElementById('mod-ttl').textContent='Ajouter à '+numero;
  document.getElementById('mod-total-lbl').textContent='Total à ajouter';
  document.getElementById('save-txt').textContent='Ajouter';
  switchTab('catalogue', document.getElementById('tab-cat-btn'));
  syncAllCatControls();
  renderLockedPanier();
  renderModPanier();
  updateModTotal();
  updateTabBadge();
  document.getElementById('backdrop').classList.add('on');
  document.getElementById('mod-sheet').classList.add('on');
  document.body.style.overflow='hidden';
}

function switchTab(tab,btn){
  document.querySelectorAll('.m-tab').forEach(b=>b.classList.remove('on'));
  if(btn) btn.classList.add('on');
  document.getElementById('tab-panier').classList.toggle('d-none', tab!=='panier');
  document.getElementById('tab-catalogue').classList.toggle('d-none', tab!=='catalogue');
}

/* ── RENDER PANIER : bloc "déjà en préparation" (lecture seule) ── */
function renderLockedPanier(){
  const wrap=document.getElementById('mod-panier-locked');
  if(!wrap)return;
  if(!LOCKED_ITEMS.length){ wrap.innerHTML=''; return; }
  wrap.innerHTML = `<div class="m-locked-hdr first">🔒 Déjà en préparation</div>`
    + LOCKED_ITEMS.map(it=>`
      <div class="m-item" style="opacity:.55">
        <div style="flex:1;min-width:0">
          <div class="m-nom">${it.nom}</div>
          <div class="m-px">${fmtMoney((+it.prix_unitaire)*(+it.quantite))}
            <span style="color:var(--ink3);font-size:11px">× ${fmtQty(it.quantite)}</span>
          </div>
        </div>
      </div>`).join('')
    + `<div class="m-locked-hdr">Modifiable</div>`;
}

/* ── RENDER PANIER ── */
function renderModPanier(){
  const ids=Object.keys(MP);
  const list=document.getElementById('mod-panier-list');
  const empty=document.getElementById('mod-panier-empty');
  if(!ids.length){
    list.innerHTML=''; empty.classList.remove('d-none'); return;
  }
  empty.classList.add('d-none');
  list.innerHTML=ids.map(id=>{
    const it=MP[id];
    return`<div class="m-item" id="mi-${id}">
      <div style="flex:1;min-width:0">
        <div class="m-nom">${it.nom}</div>
        <div class="m-px">${fmtMoney(it.prix*it.q)}
          <span style="color:var(--ink3);font-size:11px">× ${fmtQty(it.q)}</span>
        </div>
      </div>
      <div class="m-qty">
        <button class="m-btn" onclick="mRem(${id})" type="button">−</button>
        <span class="m-n" id="mn-${id}">${fmtQty(it.q)}</span>
        <button class="m-btn up" onclick="mAdd(${id})" type="button">+</button>
      </div>
    </div>`;
  }).join('');
  updateModTotal(); updateTabBadge();
}
function mAdd(id){
  if(!MP[id])return;
  MP[id].q=round05(MP[id].q+QTY_STEP);
  const el=document.getElementById('mn-'+id);
  if(el) el.textContent=fmtQty(MP[id].q);
  syncCatControl(id); updateModTotal(); updateTabBadge();
}
function mRem(id){
  if(!MP[id])return;
  MP[id].q=round05(MP[id].q-QTY_STEP);
  if(MP[id].q<=0){
    delete MP[id];
    const el=document.getElementById('mi-'+id);
    if(el){ el.style.transition='opacity .15s';el.style.opacity='0';setTimeout(()=>renderModPanier(),150); }
  }else{
    const el=document.getElementById('mn-'+id); if(el) el.textContent=fmtQty(MP[id].q);
  }
  syncCatControl(id); updateModTotal(); updateTabBadge();
}

/* ── CATALOGUE ── */
function catAdd(id,nom,prix){
  MP[id]=MP[id]||{id,nom,prix:+prix,q:0};
  MP[id].q=round05(MP[id].q+QTY_STEP);
  syncCatControl(id); updateModTotal(); updateTabBadge();
  toast('✓ '+nom+' ajouté','green');
}
function catPlus(id){ if(MP[id]){MP[id].q=round05(MP[id].q+QTY_STEP);const e=document.getElementById('qin-'+id);if(e)e.textContent=fmtQty(MP[id].q);updateModTotal();updateTabBadge();} }
function catMinus(id){
  if(!MP[id])return;
  MP[id].q=round05(MP[id].q-QTY_STEP);
  if(MP[id].q<=0){ delete MP[id]; syncCatControl(id); }
  else{ const e=document.getElementById('qin-'+id);if(e)e.textContent=fmtQty(MP[id].q); }
  updateModTotal(); updateTabBadge();
}
function syncCatControl(id){
  const wrap=document.getElementById('catp-ctrl-'+id);
  if(!wrap)return;
  const q=MP[id]?.q??0;
  if(q>0){
    wrap.innerHTML=`<div class="qty-inline">
      <button class="qi-btn" onclick="catMinus(${id})" type="button">−</button>
      <span class="qi-n" id="qin-${id}">${fmtQty(q)}</span>
      <button class="qi-btn up" onclick="catPlus(${id})" type="button">+</button>
    </div>`;
  }else{
    wrap.innerHTML=`<button class="add-btn" type="button" onclick="catAdd(${id},'${(MP[id]?.nom??'').replace(/'/g,"\\'")}',${MP[id]?.prix??0})">
      <i class="bi bi-plus" style="font-size:16px"></i></button>`;
    /* Récupérer nom/prix depuis le DOM */
    const item=document.getElementById('catp-'+id);
    if(item){
      const btn=wrap.querySelector('button');
      const nomEl=item.querySelector('.cat-nom');
      const pxEl =item.querySelector('.cat-px');
      if(btn&&nomEl&&pxEl){
        const n=nomEl.textContent.trim();
        const p=parseFloat(pxEl.textContent.replace(/[^\d]/g,''));
        btn.onclick=()=>catAdd(id,n,p);
      }
    }
  }
}
function syncAllCatControls(){
  document.querySelectorAll('.cat-item').forEach(el=>{
    const id=parseInt(el.id.replace('catp-',''));
    if(id) syncCatControl(id);
  });
}
function searchCat(q){
  const v=q.toLowerCase().trim();
  let n=0;
  document.querySelectorAll('.cat-item').forEach(el=>{
    const show=!v||el.dataset.nom.includes(v);
    el.style.display=show?'':'none';
    if(show)n++;
  });
  document.getElementById('cat-nores').classList.toggle('d-none',n>0);
}
function filterModCat(cat,btn){
  document.querySelectorAll('.c-cat').forEach(b=>b.classList.remove('on'));
  if(btn){
    btn.classList.add('on');
    btn.scrollIntoView({behavior:'smooth',block:'nearest',inline:'center'});
  }
  document.querySelectorAll('.cat-item').forEach(el=>{
    el.style.display=(cat==='all'||el.dataset.cat===String(cat))?'':'none';
  });
  const si=document.getElementById('cat-search-inp');
  if(si) si.value='';
  document.getElementById('cat-nores').classList.add('d-none');
}

/* ── HELPERS ── */
function updateModTotal(){
  const tot=Object.values(MP).reduce((s,it)=>s+it.prix*it.q,0);
  document.getElementById('mod-total-val').textContent=fmtMoney(tot);
}
function updateTabBadge(){
  const nb=Object.values(MP).reduce((s,it)=>s+it.q,0);
  document.getElementById('tab-badge').textContent=fmtQty(nb);
}

/* ── SAVE ── */
function saveModif(){
  const editToken=localStorage.getItem('restopro-order-'+MN);
  if(!editToken){ toast('Seul l’appareil à l’origine de la commande peut la modifier.','amber'); return; }
  const ids=Object.keys(MP);
  if(!ids.length){ toast('Panier vide.','amber'); return; }
  const btn=document.getElementById('btn-save');
  document.getElementById('save-txt').classList.add('d-none');
  document.getElementById('save-spin').classList.remove('d-none');
  btn.disabled=true;
  fetch('/menu/commande/'+MN+'/modifier',{
    method:'PUT',
    headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':CSRF},
    body:JSON.stringify({mode:MM,edit_token:editToken,items:ids.map(id=>({produit_id:+id,quantite:MP[id].q,notes:''}))})
  })
  .then(r=>r.json())
  .then(d=>{
    document.getElementById('save-txt').classList.remove('d-none');
    document.getElementById('save-spin').classList.add('d-none');
    btn.disabled=false;
    if(d.success){
      closeModif();
      toast(MM==='ajouter' ? '✅ Complément envoyé en cuisine !' : '✅ Commande modifiée !','green');
      setTimeout(()=>location.reload(),1200);
    }
    else if(d.bloquee){ closeModif(); toast('⚠️ '+d.message,'amber'); }
    else toast('❌ '+d.message,'red');
  })
  .catch(()=>{
    document.getElementById('save-txt').classList.remove('d-none');
    document.getElementById('save-spin').classList.add('d-none');
    btn.disabled=false;
    toast('❌ Erreur réseau.','red');
  });
}

/* ── TOAST ── */
function toast(msg,type='green'){
  const col={green:'var(--green)',amber:'var(--amber)',red:'var(--red)'};
  const el=document.getElementById('toast-el');
  el.textContent=msg;
  el.style.borderBottom='3px solid '+(col[type]||col.green);
  el.classList.add('on');
  clearTimeout(el._t);
  el._t=setTimeout(()=>el.classList.remove('on'),2800);
}

/* ── SWIPE DOWN ── */
let _ty=0;
const _sh=document.getElementById('mod-sheet');
_sh.addEventListener('touchstart',e=>{_ty=e.touches[0].clientY;},{passive:true});
_sh.addEventListener('touchend',e=>{if(e.changedTouches[0].clientY-_ty>80)closeModif();},{passive:true});

/* ══════════════════════════════════════════════
   HUB MINI-JEUX (3 jeux max, isolé du reste)
   ══════════════════════════════════════════════ */
let currentGame=null;
const GOOD_ITEMS=['🍕','🍔','🍟','🍗','🍰','🍩','🥗','🍜'];
const BAD_ITEMS=['💣','🦴'];

function setStats(html){ document.getElementById('gameStats').innerHTML=html; }

/* ── Ouverture / fermeture du hub ── */
function openGame(){
  document.getElementById('gameOv').classList.add('on');
  document.body.style.overflow='hidden';
  backToMenu();
}
function closeGame(){
  document.getElementById('gameOv').classList.remove('on');
  document.body.style.overflow='';
  stopAllGames();
}
function stopAllGames(){
  stopMissing();
  stopSudoku();
  stopQuiz();
  currentGame=null;
}
function backToMenu(){
  stopAllGames();
  document.getElementById('gameMenu').classList.remove('d-none');
  document.querySelectorAll('.g-panel').forEach(p=>p.classList.add('d-none'));
  document.getElementById('gameBackBtn').classList.add('d-none');
  document.getElementById('gameTitle').textContent='Choisissez un jeu';
  setStats('');
}
function selectGame(game){
  const titles={missing:'Que manque-t-il ?',sudoku:'Sudoku',quiz:'Quiz de culture générale'};
  if(!titles[game])return;
  currentGame=game;
  document.getElementById('gameMenu').classList.add('d-none');
  document.querySelectorAll('.g-panel').forEach(p=>p.classList.add('d-none'));
  document.getElementById('gameBackBtn').classList.remove('d-none');
  document.getElementById('gameTitle').textContent=titles[game];
  document.getElementById('panel-'+game).classList.remove('d-none');

  document.getElementById(game+'Start').classList.remove('d-none');
  document.getElementById(game+'Over').classList.add('d-none');
  setStats(game==='sudoku'?'3 vies':'');
}

/* ══════════════════
   JEU 1 : ATTRAPE LES PLATS
══════════════════ */
let catchRunning=false, gameCtx, gameCanvas, gW, gH;
let plateX=0, plateW=70, plateH=14;
let gItems=[], gScore=0, gLives=3, gSpeed=2.2, gSpawnTimer=0, gRAF=null;

function setupGameCanvas(){
  gameCanvas=document.getElementById('gameCanvas');
  if(!gameCanvas)return;
  gameCtx=gameCanvas.getContext('2d');
  const wrap=gameCanvas.parentElement;
  const r=wrap.getBoundingClientRect();
  gW=gameCanvas.width=r.width;
  gH=gameCanvas.height=r.height;
  plateX=gW/2-plateW/2;
}
function startCatch(){
  document.getElementById('catchStart').classList.add('d-none');
  document.getElementById('catchOver').classList.add('d-none');
  if(!gameCanvas || gW===0 || gH===0) setupGameCanvas();
  gItems=[];gScore=0;gLives=3;gSpeed=2.2;gSpawnTimer=0;
  updateCatchHud();
  catchRunning=true;
  gameLoop();
}
function stopCatchGame(){
  catchRunning=false;
  if(gRAF)cancelAnimationFrame(gRAF);
}
function endCatch(){
  catchRunning=false;
  if(gRAF)cancelAnimationFrame(gRAF);
  document.getElementById('gFinalScore').textContent=gScore;
  document.getElementById('catchOver').classList.remove('d-none');
}
function updateCatchHud(){
  setStats('Score : <b>'+gScore+'</b> &nbsp; '+'❤️'.repeat(Math.max(gLives,0))+'🖤'.repeat(Math.max(3-gLives,0)));
}
function spawnGameItem(){
  const isBad=Math.random()<0.22;
  const emoji=isBad
    ? BAD_ITEMS[Math.floor(Math.random()*BAD_ITEMS.length)]
    : GOOD_ITEMS[Math.floor(Math.random()*GOOD_ITEMS.length)];
  gItems.push({x:Math.random()*(gW-30)+15,y:-20,e:emoji,bad:isBad,size:26+Math.random()*8});
}
function gameLoop(){
  if(!catchRunning)return;
  gameCtx.clearRect(0,0,gW,gH);

  gSpawnTimer++;
  const spawnRate=Math.max(28,42-Math.floor(gScore/5));
  if(gSpawnTimer>spawnRate){gSpawnTimer=0;spawnGameItem();}

  /* assiette (joueur) */
  gameCtx.fillStyle='#111110';
  gameCtx.fillRect(plateX,gH-30,plateW,plateH);
  gameCtx.fillStyle='#2B6CB0';
  gameCtx.fillRect(plateX,gH-30,plateW,3);

  for(let i=gItems.length-1;i>=0;i--){
    const it=gItems[i];
    it.y+=gSpeed;
    gameCtx.font=it.size+'px sans-serif';
    gameCtx.textAlign='center';
    gameCtx.textBaseline='middle';
    gameCtx.fillText(it.e,it.x,it.y);

    /* collision avec l'assiette */
    if(it.y>gH-38 && it.y<gH-14 && it.x>plateX-10 && it.x<plateX+plateW+10){
      if(it.bad){gLives--;}else{gScore++;}
      updateCatchHud();
      gItems.splice(i,1);
      if(gLives<=0){endCatch();return;}
      continue;
    }
    /* sortie de l'écran */
    if(it.y>gH+20){
      if(!it.bad){
        gLives--;updateCatchHud();
        if(gLives<=0){endCatch();return;}
      }
      gItems.splice(i,1);
    }
  }
  gSpeed=Math.min(6,2.2+gScore*0.04);
  gRAF=requestAnimationFrame(gameLoop);
}
function moveGamePlate(clientX){
  const rect=gameCanvas.getBoundingClientRect();
  let x=clientX-rect.left-plateW/2;
  x=Math.max(0,Math.min(gW-plateW,x));
  plateX=x;
}
document.addEventListener('DOMContentLoaded',()=>{
  const wrap=document.querySelector('.game-canvas-wrap');
  if(!wrap)return;
  wrap.addEventListener('touchmove',e=>{
    if(currentGame!=='catch'||!catchRunning)return;
    moveGamePlate(e.touches[0].clientX);
    e.preventDefault();
  },{passive:false});
  wrap.addEventListener('mousemove',e=>{
    if(currentGame==='catch'&&catchRunning)moveGamePlate(e.clientX);
  });
});
window.addEventListener('resize',()=>{
  if(currentGame==='catch'){
    const ov=document.getElementById('gameOv');
    if(ov && ov.classList.contains('on'))setupGameCanvas();
  }
});

/* ══════════════════
   JEU 2 : MÉMOIRE
══════════════════ */
let memCards=[], memFlipped=[], memMatched=0, memMoves=0, memTime=0, memTimer=null, memResolveTimer=null, memLock=false;

function startMemory(){
  document.getElementById('memoryStart').classList.add('d-none');
  document.getElementById('memoryOver').classList.add('d-none');
  clearInterval(memTimer);
  clearTimeout(memResolveTimer);
  memMoves=0;memMatched=0;memTime=0;memLock=false;memFlipped=[];
  const deck=[...GOOD_ITEMS,...GOOD_ITEMS].sort(()=>Math.random()-.5);
  memCards=deck.map((e,i)=>({id:i,e,flipped:false,matched:false}));
  renderMemory();
  updateMemHud();
  memTimer=setInterval(()=>{memTime++;updateMemHud();},1000);
}
function stopMemory(){
  clearInterval(memTimer);
  clearTimeout(memResolveTimer);
  memTimer=null;memResolveTimer=null;memLock=false;
}
function renderMemory(){
  const grid=document.getElementById('memoryGrid');
  if(!grid)return;
  grid.innerHTML=memCards.map(c=>`
    <div class="mem-card ${c.flipped?'flipped':''} ${c.matched?'matched':''}" id="mem-${c.id}" onclick="flipMem(${c.id})">
      <span class="mem-back">✦</span>
      <span class="mem-face">${c.e}</span>
    </div>`).join('');
}
function flipMem(id){
  if(memLock)return;
  const c=memCards.find(x=>x.id===id);
  if(!c||c.flipped||c.matched)return;
  c.flipped=true;
  renderMemory();
  memFlipped.push(c);
  if(memFlipped.length===2){
    memMoves++; updateMemHud();
    memLock=true;
    const [a,b]=memFlipped;
    if(a.e===b.e){
      a.matched=true;b.matched=true;
      memMatched+=2;
      memFlipped=[];memLock=false;
      renderMemory();
      if(memMatched===memCards.length) endMemory();
    }else{
      memResolveTimer=setTimeout(()=>{
        a.flipped=false;b.flipped=false;
        memFlipped=[];memLock=false;
        renderMemory();
      },700);
    }
  }
}
function endMemory(){
  clearInterval(memTimer);
  document.getElementById('memFinalMoves').textContent=memMoves;
  document.getElementById('memFinalTime').textContent=memTime;
  document.getElementById('memoryOver').classList.remove('d-none');
}
function updateMemHud(){
  setStats('Coups : <b>'+memMoves+'</b> &nbsp; ⏱ <b>'+memTime+'s</b>');
}

/* ══════════════════
   JEU 3 : ORDER FLASH
══════════════════ */
const SEQUENCE_ITEMS=['🍕','🍔','🍟','🥤'];
let sequencePattern=[], sequenceStep=0, sequenceLevel=0, sequenceLives=3;
let sequenceTime=45, sequenceTimer=null, sequenceClock=null, sequenceAccepting=false;

function startSequence(){
  stopSequence();
  document.getElementById('sequenceStart').classList.add('d-none');
  document.getElementById('sequenceOver').classList.add('d-none');
  sequencePattern=[];sequenceStep=0;sequenceLevel=0;sequenceLives=3;sequenceTime=45;
  sequenceAccepting=false;
  updateSequenceHud();
  sequenceClock=setInterval(()=>{
    sequenceTime--;
    updateSequenceHud();
    if(sequenceTime<=0)endSequence();
  },1000);
  nextSequenceRound();
}
function stopSequence(){
  clearTimeout(sequenceTimer);
  clearInterval(sequenceClock);
  sequenceTimer=null;sequenceClock=null;sequenceAccepting=false;
  document.querySelectorAll('.sequence-btn').forEach(button=>{
    button.classList.remove('is-lit');
    button.disabled=false;
  });
}
function updateSequenceHud(){
  document.getElementById('sequenceLevel').textContent='NIVEAU '+Math.max(sequenceLevel,1)+' · '+sequenceTime+' S';
  setStats('Niveau <b>'+sequenceLevel+'</b> · '+'❤️'.repeat(sequenceLives)+'🖤'.repeat(3-sequenceLives));
}
function nextSequenceRound(){
  if(currentGame!=='sequence'||sequenceLives<=0)return;
  sequenceLevel++;
  sequencePattern.push(Math.floor(Math.random()*SEQUENCE_ITEMS.length));
  sequenceStep=0;sequenceAccepting=false;
  updateSequenceHud();
  document.getElementById('sequencePrompt').textContent='Observe la séquence';
  document.getElementById('sequenceFeedback').textContent='';
  document.querySelectorAll('.sequence-btn').forEach(button=>button.disabled=true);
  sequenceTimer=setTimeout(()=>showSequenceStep(0),450);
}
function showSequenceStep(position){
  if(currentGame!=='sequence')return;
  if(position>=sequencePattern.length){
    sequenceAccepting=true;
    document.getElementById('sequencePrompt').textContent='À toi de jouer !';
    document.querySelectorAll('.sequence-btn').forEach(button=>button.disabled=false);
    return;
  }
  const button=document.querySelector('.sequence-btn[data-sequence="'+sequencePattern[position]+'"]');
  if(!button)return;
  button.classList.add('is-lit');
  sequenceTimer=setTimeout(()=>{
    button.classList.remove('is-lit');
    sequenceTimer=setTimeout(()=>showSequenceStep(position+1),220);
  },480);
}
function pickSequence(index){
  if(!sequenceAccepting||currentGame!=='sequence')return;
  if(sequencePattern[sequenceStep]!==index){
    sequenceLives--;
    sequenceAccepting=false;
    updateSequenceHud();
    document.getElementById('sequenceFeedback').textContent='Oups ! Regarde bien et retente.';
    document.querySelectorAll('.sequence-btn').forEach(button=>button.disabled=true);
    if(sequenceLives<=0){endSequence();return;}
    sequenceTimer=setTimeout(()=>{
      sequenceStep=0;
      document.getElementById('sequencePrompt').textContent='Observe la séquence';
      showSequenceStep(0);
    },750);
    return;
  }
  sequenceStep++;
  if(sequenceStep===sequencePattern.length){
    sequenceAccepting=false;
    document.querySelectorAll('.sequence-btn').forEach(button=>button.disabled=true);
    document.getElementById('sequenceFeedback').textContent='Combo validé !';
    sequenceTimer=setTimeout(nextSequenceRound,650);
  }
}
function endSequence(){
  stopSequence();
  document.getElementById('sequenceFinalLevel').textContent=Math.max(sequenceLevel-1,0);
  document.getElementById('sequenceOver').classList.remove('d-none');
}

const TABLE_OBJECTS={
  bottle:{emoji:'🧴',label:'Bouteille',left:'16%',top:'23%'},
  fork:{emoji:'🍴',label:'Fourchette',left:'68%',top:'61%'},
  plate:{emoji:'🍽️',label:'Assiette',left:'40%',top:'40%'},
  glass:{emoji:'🥛',label:'Verre',left:'75%',top:'24%'},
  napkin:{emoji:'🧻',label:'Serviette',left:'24%',top:'64%'},
  spoon:{emoji:'🥄',label:'Cuillère',left:'54%',top:'68%'},
  bread:{emoji:'🥖',label:'Pain',left:'49%',top:'17%'},
  apple:{emoji:'🍎',label:'Pomme',left:'84%',top:'50%'},
  salt:{emoji:'🧂',label:'Salière',left:'12%',top:'47%'},
  cup:{emoji:'☕',label:'Tasse',left:'83%',top:'67%'},
  bowl:{emoji:'🥣',label:'Bol',left:'34%',top:'71%'},
  lemon:{emoji:'🍋',label:'Citron',left:'59%',top:'29%'}
};
const TABLE_SCENES=[
  ['bottle','fork','plate','glass','napkin','spoon','bread','salt'],
  ['plate','glass','napkin','bread','apple','cup','bowl','lemon'],
  ['fork','spoon','glass','salt','cup','bottle','lemon','plate'],
  ['bottle','napkin','bread','apple','bowl','salt','fork','glass'],
  ['plate','spoon','bread','cup','lemon','bottle','napkin','apple']
];
let missingInterval=null,missingAdvance=null,missingRound=0,missingScore=0,missingLives=3;
let missingScene=[],missingAnswer='',missingChoices=[],missingAnswered=false,missingSeconds=5;

const GENERAL_QUESTIONS=[
  {question:'Quelle est la capitale du Japon ?',answers:['Tokyo','Kyoto','Osaka','Séoul'],correct:0},
  {question:'Quelle planète est surnommée la planète rouge ?',answers:['Vénus','Mars','Jupiter','Mercure'],correct:1},
  {question:'Quel est le plus grand océan du monde ?',answers:['Atlantique','Indien','Pacifique','Arctique'],correct:2},
  {question:'Combien de côtés possède un hexagone ?',answers:['5','6','7','8'],correct:1},
  {question:'Quel est le symbole chimique de l’eau ?',answers:['CO₂','O₂','H₂O','NaCl'],correct:2},
  {question:'Dans quel pays se trouve la ville de Marrakech ?',answers:['Maroc','Tunisie','Égypte','Sénégal'],correct:0},
  {question:'Combien y a-t-il de planètes dans le système solaire ?',answers:['7','8','9','10'],correct:1},
  {question:'Quel animal est le plus rapide sur terre ?',answers:['Lion','Antilope','Guépard','Cheval'],correct:2},
  {question:'Qui a peint La Joconde ?',answers:['Claude Monet','Pablo Picasso','Léonard de Vinci','Michel-Ange'],correct:2},
  {question:'Quelle est la monnaie du Royaume-Uni ?',answers:['Euro','Livre sterling','Dollar','Franc'],correct:1},
  {question:'Quel est le plus grand continent ?',answers:['Afrique','Europe','Asie','Amérique du Sud'],correct:2},
  {question:'Quelle langue parle-t-on principalement au Brésil ?',answers:['Espagnol','Portugais','Français','Italien'],correct:1},
  {question:'Combien de minutes y a-t-il dans deux heures ?',answers:['100','110','120','140'],correct:2},
  {question:'Quel est le satellite naturel de la Terre ?',answers:['Le Soleil','La Lune','Mars','Titan'],correct:1},
  {question:'Quelle saison vient après le printemps ?',answers:['Automne','Hiver','Été','La mousson'],correct:2}
];
let sudokuTimer=null,sudokuBoard=[],sudokuSolution=[],sudokuGiven=[],sudokuSelected=-1,sudokuSeconds=0,sudokuLives=3;
let quizTimer=null,quizAdvance=null,quizQueue=[],quizAnswers=[],quizIndex=0,quizSeconds=15,quizScore=0,quizCorrect=0,quizLives=3,quizStreak=0,quizAnswered=false;

function shuffleGameItems(items){
  const shuffled=items.slice();
  for(let i=shuffled.length-1;i>0;i--){
    const j=Math.floor(Math.random()*(i+1));
    [shuffled[i],shuffled[j]]=[shuffled[j],shuffled[i]];
  }
  return shuffled;
}

function stopMissing(){
  clearInterval(missingInterval);
  clearTimeout(missingAdvance);
  missingInterval=null;missingAdvance=null;
}
function startMissing(){
  stopMissing();
  missingRound=0;missingScore=0;missingLives=3;
  document.getElementById('missingStart').classList.add('d-none');
  document.getElementById('missingOver').classList.add('d-none');
  nextMissingRound();
}
function nextMissingRound(){
  if(currentGame!=='missing')return;
  if(missingRound>=5||missingLives<=0){endMissing();return;}
  missingAnswered=false;missingSeconds=5;
  missingScene=TABLE_SCENES[Math.floor(Math.random()*TABLE_SCENES.length)].slice();
  missingAnswer=missingScene[Math.floor(Math.random()*missingScene.length)];
  missingChoices=shuffleGameItems([
    missingAnswer,
    ...shuffleGameItems(Object.keys(TABLE_OBJECTS).filter(id=>!missingScene.includes(id))).slice(0,3)
  ]);
  document.getElementById('missingCaption').textContent='Manche '+(missingRound+1)+' / 5 · observe la table';
  document.getElementById('missingCountdown').textContent='5';
  document.getElementById('missingQuestion').textContent='Mémorise les objets sur la table…';
  document.getElementById('missingOptions').classList.add('d-none');
  renderMissingScene(-1);
  updateMissingHud();
  missingInterval=setInterval(()=>{
    missingSeconds--;
    document.getElementById('missingCountdown').textContent=String(missingSeconds);
    if(missingSeconds<=0)showMissingChoices();
  },1000);
}
function renderMissingScene(hiddenIndex){
  const scene=document.getElementById('missingScene');
  scene.innerHTML=missingScene.map((id,index)=>{
    if(index===hiddenIndex)return '<span class="table-object table-object-empty" aria-hidden="true"></span>';
    const item=TABLE_OBJECTS[id];
    return '<span class="table-object" style="left:'+item.left+';top:'+item.top+'">'+item.emoji+'<span>'+item.label+'</span></span>';
  }).join('');
  scene.setAttribute('aria-label',hiddenIndex<0?'Scène de table avec plusieurs objets':'Scène de table après la disparition d’un objet');
}
function showMissingChoices(){
  stopMissing();
  renderMissingScene(missingScene.indexOf(missingAnswer));
  document.getElementById('missingCountdown').textContent='?';
  document.getElementById('missingCaption').textContent='Quel objet a disparu ?';
  document.getElementById('missingQuestion').textContent='Choisis l’objet qui n’est plus sur la table.';
  document.getElementById('missingOptions').innerHTML=missingChoices.map((id,index)=>
    '<button class="missing-option" type="button" onclick="answerMissing('+index+')">'+TABLE_OBJECTS[id].emoji+' '+TABLE_OBJECTS[id].label+'</button>'
  ).join('');
  document.getElementById('missingOptions').classList.remove('d-none');
}
function answerMissing(index){
  if(missingAnswered||currentGame!=='missing')return;
  missingAnswered=true;
  const correct=missingChoices[index]===missingAnswer;
  const options=document.querySelectorAll('#missingOptions .missing-option');
  options.forEach((button,i)=>{
    button.disabled=true;
    if(missingChoices[i]===missingAnswer)button.classList.add('correct');
    else if(i===index)button.classList.add('wrong');
  });
  if(correct){
    missingScore++;
    document.getElementById('missingQuestion').textContent='Exact ! '+TABLE_OBJECTS[missingAnswer].label+' avait disparu.';
  }else{
    missingLives--;
    document.getElementById('missingQuestion').textContent='C’était '+TABLE_OBJECTS[missingAnswer].label+'. Regarde bien la prochaine scène !';
  }
  missingRound++;
  updateMissingHud();
  missingAdvance=setTimeout(nextMissingRound,1100);
}
function updateMissingHud(){
  setStats('Manche <b>'+Math.min(missingRound+1,5)+'/5</b> · '+('❤️'.repeat(missingLives))+('🖤'.repeat(3-missingLives))+' · Score <b>'+missingScore+'</b>');
}
function endMissing(){
  stopMissing();
  document.getElementById('missingFinalScore').textContent=missingScore+'/5';
  document.getElementById('missingResultTitle').textContent=missingLives>0?'Bien observé !':'Fin de la partie';
  document.getElementById('missingOver').classList.remove('d-none');
}

function stopSudoku(){clearInterval(sudokuTimer);sudokuTimer=null;}
function startSudoku(){
  stopSudoku();
  document.getElementById('sudokuStart').classList.add('d-none');
  document.getElementById('sudokuOver').classList.add('d-none');
  const groups=shuffleGameItems([0,1,2]);
  const rows=groups.flatMap(group=>shuffleGameItems([0,1,2]).map(offset=>group*3+offset));
  const cols=shuffleGameItems([0,1,2]).flatMap(group=>shuffleGameItems([0,1,2]).map(offset=>group*3+offset));
  const digits=shuffleGameItems([1,2,3,4,5,6,7,8,9]);
  sudokuSolution=rows.map(row=>cols.map(col=>digits[(row*3+Math.floor(row/3)+col)%9]));
  sudokuBoard=sudokuSolution.map(row=>row.slice());
  sudokuGiven=Array.from({length:9},()=>Array(9).fill(true));
  const blankCells=shuffleGameItems(Array.from({length:81},(_,i)=>i)).slice(0,40);
  blankCells.forEach(index=>{
    const row=Math.floor(index/9),col=index%9;
    sudokuBoard[row][col]=0;sudokuGiven[row][col]=false;
  });
  sudokuSelected=-1;sudokuSeconds=0;sudokuLives=3;
  document.getElementById('sudokuMessage').textContent='Sélectionne une case vide.';
  renderSudoku();
  updateSudokuHud();
  sudokuTimer=setInterval(()=>{sudokuSeconds++;updateSudokuHud();},1000);
}
function renderSudoku(){
  const board=document.getElementById('sudokuBoard');
  board.innerHTML=sudokuBoard.map((row,rowIndex)=>row.map((value,colIndex)=>{
    const index=rowIndex*9+colIndex;
    const classes=['sudoku-cell'];
    if(sudokuGiven[rowIndex][colIndex])classes.push('given');
    if(index===sudokuSelected)classes.push('selected');
    if(colIndex===2||colIndex===5)classes.push('box-right');
    if(rowIndex===2||rowIndex===5)classes.push('box-bottom');
    return '<button class="'+classes.join(' ')+'" type="button" role="gridcell" aria-label="Ligne '+(rowIndex+1)+', colonne '+(colIndex+1)+(value?', '+value:' vide')+'" aria-pressed="'+(index===sudokuSelected)+'" '+(sudokuGiven[rowIndex][colIndex]?'disabled':'')+' onclick="selectSudokuCell('+index+')">'+(value||'')+'</button>';
  }).join('')).join('');
}
function selectSudokuCell(index){
  if(currentGame!=='sudoku')return;
  const row=Math.floor(index/9),col=index%9;
  if(sudokuGiven[row][col])return;
  sudokuSelected=index;
  document.getElementById('sudokuMessage').textContent='Case sélectionnée · ligne '+(row+1)+', colonne '+(col+1)+'.';
  renderSudoku();
}
function enterSudokuNumber(number){
  if(currentGame!=='sudoku'||sudokuSelected<0)return;
  const row=Math.floor(sudokuSelected/9),col=sudokuSelected%9;
  if(sudokuGiven[row][col])return;
  if(number!==sudokuSolution[row][col]){
    sudokuLives--;
    document.getElementById('sudokuMessage').textContent='Ce chiffre ne convient pas à cette case.';
    updateSudokuHud();
    if(sudokuLives<=0)endSudoku(false);
    return;
  }
  sudokuBoard[row][col]=number;
  document.getElementById('sudokuMessage').textContent='Bien joué, chiffre correct !';
  renderSudoku();updateSudokuHud();
  if(sudokuBoard.every((line,r)=>line.every((value,c)=>value===sudokuSolution[r][c])))endSudoku(true);
}
function eraseSudokuCell(){
  if(currentGame!=='sudoku'||sudokuSelected<0)return;
  const row=Math.floor(sudokuSelected/9),col=sudokuSelected%9;
  if(!sudokuGiven[row][col]){
    sudokuBoard[row][col]=0;
    document.getElementById('sudokuMessage').textContent='Case effacée.';
    renderSudoku();
  }
}
function formatGameTime(seconds){
  return Math.floor(seconds/60)+':'+String(seconds%60).padStart(2,'0');
}
function updateSudokuHud(){
  setStats('Temps <b>'+formatGameTime(sudokuSeconds)+'</b> · '+('❤️'.repeat(sudokuLives))+('🖤'.repeat(3-sudokuLives)));
}
function endSudoku(won){
  stopSudoku();
  document.getElementById('sudokuResultIcon').textContent=won?'🏆':'🧩';
  document.getElementById('sudokuResultTitle').textContent=won?'Grille résolue !':'Plus de vies';
  document.getElementById('sudokuFinalTime').textContent=formatGameTime(sudokuSeconds);
  document.getElementById('sudokuOver').classList.remove('d-none');
}

function stopQuiz(){clearInterval(quizTimer);clearTimeout(quizAdvance);quizTimer=null;quizAdvance=null;}
function startQuiz(){
  stopQuiz();
  document.getElementById('quizStart').classList.add('d-none');
  document.getElementById('quizOver').classList.add('d-none');
  quizQueue=shuffleGameItems(GENERAL_QUESTIONS).slice(0,10);
  quizIndex=0;quizSeconds=15;quizScore=0;quizCorrect=0;quizLives=3;quizStreak=0;
  document.getElementById('quizFeedback').textContent='';
  updateQuizHud();
  nextQuizQuestion();
}
function nextQuizQuestion(){
  if(currentGame!=='quiz')return;
  if(quizIndex>=quizQueue.length||quizLives<=0){endQuiz();return;}
  stopQuiz();
  quizAnswered=false;quizSeconds=15;
  const item=quizQueue[quizIndex];
  quizAnswers=shuffleGameItems(item.answers.map((text,index)=>({text,correct:index===item.correct})));
  document.getElementById('quizProgress').textContent='Question '+(quizIndex+1)+' / '+quizQueue.length;
  document.getElementById('quizQuestion').textContent=item.question;
  document.getElementById('quizFeedback').textContent='';
  document.getElementById('quizOptions').innerHTML=quizAnswers.map((answer,index)=>
    '<button class="quiz-option" type="button" onclick="answerQuiz('+index+')">'+answer.text+'</button>'
  ).join('');
  updateQuizTimer();
  quizTimer=setInterval(()=>{
    quizSeconds--;updateQuizTimer();
    if(quizSeconds<=0)answerQuiz(-1);
  },1000);
}
function updateQuizTimer(){
  document.getElementById('quizClock').textContent=quizSeconds+' s';
  document.getElementById('quizTimerFill').style.width=(quizSeconds/15*100)+'%';
}
function updateQuizHud(){
  setStats('Score <b>'+quizScore+'</b> · '+('❤️'.repeat(quizLives))+('🖤'.repeat(3-quizLives)));
}
function answerQuiz(index){
  if(quizAnswered||currentGame!=='quiz')return;
  quizAnswered=true;clearInterval(quizTimer);quizTimer=null;
  const correctIndex=quizAnswers.findIndex(answer=>answer.correct);
  document.querySelectorAll('#quizOptions .quiz-option').forEach((button,i)=>{
    button.disabled=true;
    if(i===correctIndex)button.classList.add('correct');
    else if(i===index)button.classList.add('wrong');
  });
  if(index===correctIndex){
    quizCorrect++;quizStreak++;quizScore+=100+Math.min(quizStreak-1,4)*25;
    document.getElementById('quizFeedback').textContent='Bonne réponse !';
  }else{
    quizLives--;quizStreak=0;
    document.getElementById('quizFeedback').textContent=index<0?'Temps écoulé ! La bonne réponse était : '+quizAnswers[correctIndex].text:'Raté ! La bonne réponse était : '+quizAnswers[correctIndex].text;
  }
  quizIndex++;updateQuizHud();
  quizAdvance=setTimeout(nextQuizQuestion,1000);
}
function endQuiz(){
  stopQuiz();
  document.getElementById('quizFinalScore').textContent=quizScore;
  document.getElementById('quizFinalCorrect').textContent=quizCorrect+'/10';
  document.getElementById('quizResultTitle').textContent=quizLives>0?'Quiz terminé !':'Plus de vies !';
  document.getElementById('quizOver').classList.remove('d-none');
}
</script>
</body>
</html>
