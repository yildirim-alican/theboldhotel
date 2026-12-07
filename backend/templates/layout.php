<?php
use TBH\Auth;
$u = Auth::user();
// Menü: başlık => sekmeler [adres, etiket, modül]. Başlık, yetki olan ilk sekmeye gider; diğerleri sayfanın üstünde sekme olur.
$menu = [
    'Genel' => [['/admin/', 'Genel bakış', 'dashboard'], ['/admin/404', 'Bulunamayan sayfalar', 'notfound'], ['/admin/yonlendirmeler', 'Yönlendirmeler', 'redirects'], ['/admin/ai-gorunurluk', 'Arama ve yapay zekâ', 'ai']],
    'Rezervasyonlar' => [['/admin/talepler', 'Rezervasyonlar', 'leads']],
    'Mesajlar' => [['/admin/mesajlar', 'Mesajlar', 'leads']],
    'Site içeriği' => [['/admin/sayfalar', 'Sayfalar', 'pages'], ['/admin/anasayfa', 'Ana sayfa', 'pages'], ['/admin/yapi', 'Menü', 'pages'], ['/admin/sss', 'Sık sorulanlar', 'pages'], ['/admin/medya', 'Görseller', 'media'], ['/admin/mekanlar', 'İstanbul rehberi', 'landmarks'], ['/admin/noktalar', 'Yakın noktalar', 'places']],
    'Blog' => [['/admin/blog', 'Blog', 'posts']],
    'Odalar ve rezervasyon' => [['/admin/odalar', 'Odalar', 'rooms'], ['/admin/olanaklar', 'Olanaklar', 'rooms'], ['/admin/rezervasyon', 'Rezervasyon sistemi', 'channels'], ['/admin/kanallar', 'Satış kanalları', 'channels']],
    'Ayarlar' => [['/admin/ayarlar', 'Otel bilgileri', 'settings'], ['/admin/diller', 'Diller', 'settings'], ['/admin/entegrasyonlar', 'Bağlantılar', 'integrations'], ['/admin/kullanicilar', 'Kullanıcılar', 'users'], ['/admin/denetim', 'İşlem geçmişi', 'settings']],
];
$icons = ['Genel' => 'home', 'Rezervasyonlar' => 'inbox', 'Mesajlar' => 'mail', 'Site içeriği' => 'page', 'Blog' => 'blog', 'Odalar ve rezervasyon' => 'bed', 'Ayarlar' => 'gear'];
$current = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$f = flash();
$inbox = $u && Auth::can('leads') ? TBH\Leads::inbox() : null;
$badges = $inbox ? ['Rezervasyonlar' => $inbox['counts']['talepler'], 'Mesajlar' => $inbox['counts']['mesajlar']] : [];
?><!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow">
<title><?= e($title ?? 'Panel') ?> · The Bold Kontrol Merkezi</title>
<style>
/* Panel tasarımı: sade yüzey, tek yapı rengi (mermer yeşili), tek vurgu (altın). Tek dosya: paylaşımlı hosting'de ek istek yok. */
:root{--bg:#f7f6f3;--soft:#f1efea;--paper:#fff;--marble:#1e3530;--marble-high:#2a4640;--ink:#1c2127;--muted:#645e52;--gold:#c9a24a;--gold-bright:#ddbd6c;--on-marble:#f3eee2;--line:#e6e2d9;--line-strong:#cfc9bc;--ok:#2f6b4b;--err:#a23b32;--warn:#8a5a12;--r:8px;--r-card:12px;--side:236px;
  /* Yazı ölçeği: şablonlarda piksel yazılmaz */
  --f-xs:12px;--f-sm:13px;--f-md:14px;--f-body:14.5px;--f-lg:16px;--f-xl:20px;--f-2xl:24px;--f-3xl:28px;
 /* eski adlar (bazı şablonlar kullanır) */--stone:var(--bg);--stone-low:var(--soft);--stone-high:#e9e5db;--ink-muted:var(--muted)}
*{box-sizing:border-box}body{margin:0;font:var(--f-body)/1.55 "Instrument Sans",system-ui,-apple-system,"Segoe UI",sans-serif;background:var(--bg);color:var(--ink);-webkit-font-smoothing:antialiased}
a{color:var(--marble);text-underline-offset:.2em}
h1{font:600 clamp(22px,1.2rem + .8vw,28px)/1.2 "Fraunces",Georgia,"Iowan Old Style",serif;letter-spacing:-.015em;margin:0 0 6px;text-wrap:balance}
h2{font:600 var(--f-lg)/1.35 system-ui,sans-serif;letter-spacing:-.005em;margin:28px 0 10px}h3{font:600 var(--f-sm)/1.4 system-ui,sans-serif;margin:16px 0 6px;color:var(--muted)}
p{margin:8px 0}h1+p{margin-top:0;margin-bottom:18px;max-width:70ch}
:focus-visible{outline:2px solid var(--ink);outline-offset:2px;box-shadow:0 0 0 4px var(--gold);border-radius:6px}
[hidden]{display:none!important}
.i{width:18px;height:18px;flex:none;fill:none;stroke:currentColor;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round;vertical-align:-4px}
.shell{display:grid;grid-template-columns:var(--side) minmax(0,1fr);min-height:100vh;min-height:100dvh}
.side{background:var(--marble);color:var(--on-marble);padding:12px 10px 20px;position:sticky;top:0;height:100vh;height:100dvh;overflow:auto;z-index:30}
.side .brand{display:flex;justify-content:center;align-items:center;min-height:52px;margin-bottom:12px}.side .brand img{display:block;max-width:150px;width:100%;height:auto}.side .brand .mini-logo{display:none;width:36px;border-radius:8px}
.side nav a{display:flex;gap:11px;align-items:center;padding:10px 12px;margin-bottom:2px;border-radius:var(--r);color:rgba(243,238,226,.82);text-decoration:none;font-weight:500;transition:background .15s,color .15s;position:relative}
.side nav a:hover{background:rgba(255,255,255,.07);color:#fff}.side nav a.on{background:var(--marble-high);color:#fff}.side nav a.on .i{color:var(--gold-bright)}.side nav .label{flex:1}
.count{display:inline-grid;place-items:center;min-width:20px;height:20px;padding:0 6px;border-radius:999px;background:var(--gold);color:var(--ink);font:700 var(--f-xs) system-ui}
.col{min-width:0;display:flex;flex-direction:column}
.top{position:sticky;top:0;z-index:20;display:flex;align-items:center;gap:10px;height:58px;padding:0 clamp(12px,2vw,24px);background:var(--paper);border-bottom:1px solid var(--line)}
.top .where{flex:1;min-width:0;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.tool{display:inline-flex;align-items:center;gap:8px;min-width:40px;height:40px;justify-content:center;padding:0 8px;border:1px solid transparent;border-radius:var(--r);background:none;color:var(--ink);font:600 var(--f-sm) system-ui;cursor:pointer;list-style:none;text-decoration:none;position:relative}.tool:hover{background:var(--soft)}.tool::-webkit-details-marker{display:none}
.tool .count{position:absolute;top:2px;right:0}.avatar{display:grid;place-items:center;width:30px;height:30px;border-radius:50%;background:var(--marble);color:var(--gold-bright);font:700 var(--f-sm) system-ui}
.drop{position:relative;margin:0}.drop>div{position:absolute;right:0;top:calc(100% + 8px);width:min(300px,86vw);padding:6px;background:var(--paper);border:1px solid var(--line-strong);border-radius:var(--r-card);box-shadow:0 18px 40px -18px rgba(0,0,0,.4)}
.drop>div a{display:flex;gap:10px;align-items:center;padding:9px 10px;border-radius:var(--r);text-decoration:none;color:var(--ink);font-weight:500;font-size:var(--f-sm)}.drop>div a:hover{background:var(--soft)}.drop>div p{margin:0;padding:8px 10px;border-bottom:1px solid var(--line);margin-bottom:4px}.drop>div p b{display:block}.drop>div a .muted{display:block;font-weight:400;font-size:var(--f-xs)}.drop>div hr{border:0;border-top:1px solid var(--line);margin:4px 0}
.scrim{display:none}
@media(min-width:861px){.shell.mini{--side:68px}.shell.mini .side{padding-inline:8px}.shell.mini .brand img{display:none}.shell.mini .brand .mini-logo{display:block}.shell.mini .side .label{display:none}.shell.mini .side nav a{justify-content:center;padding:12px 0}.shell.mini .side .count{position:absolute;top:2px;right:2px;min-width:16px;height:16px;font-size:var(--f-xs)}}
main{padding:18px clamp(14px,3vw,36px) 40px;width:100%;max-width:1240px;margin-inline:auto;min-width:0}main>*{min-width:0}
.bar{margin-top:-12px;display:flex;align-items:center;gap:16px;border-bottom:1px solid var(--line);margin-bottom:22px;min-height:49px}.bar>.tabs{flex:1;min-width:0;border:0;margin:0;align-self:flex-end}.bar>.tabs a{padding-block:14px}
.tabs{display:flex;gap:2px;overflow-x:auto;scrollbar-width:none;border-bottom:1px solid var(--line);margin-bottom:20px}.tabs a{flex:none;padding:9px 13px;text-decoration:none;color:var(--muted);border-bottom:2px solid transparent;margin-bottom:-1px;font-weight:500}.tabs a:hover{color:var(--ink)}.tabs a.on{border-color:var(--gold);color:var(--ink);font-weight:600}
.card{background:var(--paper);border:1px solid var(--line);border-radius:var(--r-card);padding:18px 20px;margin-bottom:16px}.card>h2:first-child,.card>.head h2{margin-top:0}
.grid{display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(min(160px,100%),1fr))}.grid>.card{margin:0}.grid+*{margin-top:16px}.fields{display:grid;gap:0 14px;grid-template-columns:repeat(auto-fit,minmax(min(200px,100%),1fr));align-items:end}
.stat b{display:block;font:600 var(--f-3xl)/1.15 "Fraunces",Georgia,serif}.stat span{font-size:var(--f-sm);color:var(--muted)}a.stat{text-decoration:none;color:inherit}a.stat:hover{border-color:var(--gold)}
table{width:100%;border-collapse:separate;border-spacing:0;background:var(--paper);border:1px solid var(--line);border-radius:var(--r-card);overflow:hidden;margin-bottom:16px}
th,td{text-align:left;padding:11px 14px;border-bottom:1px solid var(--line);vertical-align:middle;font-size:var(--f-md)}tr:last-child td{border-bottom:0}th{font-size:var(--f-xs);font-weight:600;color:var(--muted);background:var(--soft)}tbody tr:hover td{background:#fbfaf7}
label{display:block;font-weight:600;font-size:var(--f-sm);margin:14px 0 5px}
input[type=text],input[type=url],input[type=email],input[type=password],input[type=number],input[type=date],input[type=file],select,textarea{width:100%;min-height:40px;padding:8px 11px;border:1px solid var(--line-strong);border-radius:var(--r);background:#fff;font:inherit;color:inherit}
input:hover,select:hover,textarea:hover{border-color:var(--muted)}textarea{min-height:96px;resize:vertical}input[type=checkbox]{width:17px;height:17px;accent-color:var(--marble);flex:none}
.btn{display:inline-flex;gap:7px;align-items:center;justify-content:center;min-height:36px;padding:7px 14px;border:1px solid var(--marble);border-radius:var(--r);background:var(--marble);color:var(--on-marble);font:600 var(--f-sm)/1.2 system-ui;cursor:pointer;text-decoration:none;white-space:nowrap;transition:background .15s,border-color .15s}
.btn:hover{background:var(--marble-high)}.btn.gold{background:var(--gold);border-color:var(--gold);color:var(--ink)}.btn.gold:hover{background:var(--gold-bright)}
.btn.ghost{background:var(--paper);border-color:var(--line-strong);color:var(--ink)}.btn.ghost:hover{background:var(--soft);border-color:var(--muted)}
.btn.danger{background:var(--paper);border-color:var(--line-strong);color:var(--err)}.btn.danger:hover{background:#f8ebe9;border-color:var(--err)}
.btn.sm{min-height:32px;padding:5px 10px;font-size:var(--f-sm)}.btn.icon{width:34px;min-height:34px;padding:0}
.acts{display:flex;gap:6px;justify-content:flex-end;align-items:center;flex-wrap:wrap}.acts form{margin:0}td.acts{display:table-cell;text-align:right;white-space:nowrap}td.acts>*{display:inline-flex;margin-left:4px;vertical-align:middle}
.flash{padding:11px 15px;margin-bottom:16px;border:1px solid #bcd6c6;border-radius:var(--r);background:#eaf3ee}.flash.err{border-color:#e3bab4;background:#f9ecea}.flash.warn{border-color:#e6d3a8;background:#faf3e2}
.pill{display:inline-flex;gap:4px;align-items:center;padding:2px 9px;font-size:var(--f-xs);font-weight:500;border-radius:999px;background:var(--soft);white-space:nowrap}.pill.bad{background:#f6dedb;color:#7c2b24}.pill.wait{background:#ebe2f6;color:#52307c}.pill.good{background:#dcebe2;color:#21503a}.pill.warn{background:#f6e8c4;color:#6d470c}a.pill{text-decoration:none;color:inherit}
.counter{font-size:var(--f-xs);color:var(--muted);margin-top:3px}.counter.bad{color:var(--err);font-weight:600}.muted{color:var(--muted);font-size:var(--f-md)}.hint{margin:5px 0 0;font-size:var(--f-md);color:var(--muted)}
.row{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.head{display:flex;justify-content:space-between;align-items:flex-end;gap:12px 24px;flex-wrap:wrap;margin-bottom:18px}.head>div:first-child{flex:1 1 320px;min-width:0}.head>.row{flex-wrap:nowrap}.head .btn:not(.sm){min-height:38px}.head h1,.head h2{margin:0}.head p{margin:4px 0 0}.crumb{margin:0 0 2px;font-size:var(--f-sm)}
.split{display:grid;gap:18px;grid-template-columns:minmax(0,3fr) minmax(0,2fr);align-items:start}.split.even{grid-template-columns:repeat(2,minmax(0,1fr))}
.search{max-width:320px;width:100%;min-width:0;min-height:38px;padding:8px 14px;border:1px solid var(--line-strong);border-radius:var(--r);font:inherit;background:#fff;margin-bottom:12px}.head .search{margin:0}
.serp{font-family:arial,sans-serif;max-width:600px;padding:12px;border:1px solid var(--line);background:#fff;border-radius:var(--r);overflow-wrap:anywhere}.serp .t{color:#1a0dab;font-size:var(--f-xl);line-height:1.3}.serp .u{color:#006621;font-size:var(--f-sm)}.serp .d{color:#4d5156;font-size:var(--f-md)}
code{background:var(--soft);padding:1px 6px;border-radius:6px;overflow-wrap:anywhere}
.checks{list-style:none;margin:0 0 16px;padding:0;background:var(--paper);border:1px solid var(--line);border-radius:var(--r-card)}.checks li{display:flex;gap:12px;align-items:center;padding:11px 16px;border-bottom:1px solid var(--line)}.checks li:last-child{border:0}.checks li>div{flex:1}.checks b,.checks .muted{display:block}.checks .pill{min-width:64px;justify-content:center}.checks.flat{border:0;margin:0}.checks.flat li{padding:10px 0}
.plain{list-style:none;margin:0;padding:0}.plain li{padding:4px 0}.child{padding-left:34px!important}
.bars{display:flex;align-items:flex-end;gap:4px;height:90px}.bars i{flex:1;background:var(--gold);border-radius:4px 4px 0 0}
details{margin-top:14px}summary{cursor:pointer;font-size:var(--f-sm);font-weight:600}
label.check{display:flex;gap:9px;align-items:center;font-weight:400;margin:6px 0;min-height:28px}.checkgrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(200px,100%),1fr));column-gap:14px}
/* Göster/gizle düğmesi */
input.switch{appearance:none;width:36px;height:20px;border-radius:999px;background:var(--line-strong);position:relative;cursor:pointer;transition:background .15s;flex:none;margin:0}input.switch::after{content:"";position:absolute;inset:2px auto 2px 2px;width:16px;border-radius:50%;background:#fff;transition:translate .15s}input.switch:checked{background:var(--marble)}input.switch:checked::after{translate:16px 0}
.toggle{width:36px;height:20px;padding:0;border:0;border-radius:999px;background:var(--line-strong);position:relative;cursor:pointer}.toggle::after{content:"";position:absolute;top:2px;left:2px;width:16px;height:16px;border-radius:50%;background:#fff;transition:translate .15s}.toggle[aria-checked=true]{background:var(--marble)}.toggle[aria-checked=true]::after{translate:16px 0}.toggle:disabled{opacity:.55;cursor:default}
.map{list-style:none;margin:0;padding:0;counter-reset:s}.map li{display:flex;gap:12px;align-items:center;padding:10px 12px;border:1px solid var(--line);border-radius:var(--r);margin-bottom:6px;background:var(--paper);counter-increment:s}.map li::before{content:counter(s);font:600 var(--f-xs) system-ui;color:var(--muted);width:20px;text-align:center;flex:none}.map li>div{flex:1;min-width:0}.map li b,.map li .muted{display:block}.map li.fixed{background:var(--soft)}.map li:has(input.switch:not(:checked)) b{color:var(--muted);text-decoration:line-through}
.thumbs{display:grid;gap:12px;grid-template-columns:repeat(auto-fill,minmax(min(160px,45%),1fr));margin-top:10px}.thumbs img{width:100%;height:auto;aspect-ratio:3/2;object-fit:cover;border-radius:var(--r)}
/* Kaydet çubuğu: formun altında sabit; ana işlem en sağda (DOM'da ilk sırada), silme en solda */
.actions{position:sticky;bottom:0;z-index:3;display:flex;flex-direction:row-reverse;flex-wrap:wrap;gap:8px;align-items:center;margin:16px 0 0;padding:12px 0;background:var(--bg);border-top:1px solid var(--line)}
.actions .btn.gold,.actions .btn:not(.ghost):not(.danger){min-width:132px}.actions .danger{margin-right:auto}.actions .muted{margin-right:auto}
.card>.actions{margin:16px -20px -18px;padding:12px 20px;background:var(--paper);border-radius:0 0 var(--r-card) var(--r-card)}form.card+.card,form+form.card{margin-top:16px}
/* Ziyaretçi bölümü */
.visitors{margin:28px 0 8px}.visitors>.head h2{margin:0}.visitors .grid{margin-bottom:16px}.visitors .grid+*{margin-top:0}
.seg{display:inline-flex;border:1px solid var(--line-strong);border-radius:var(--r);overflow:hidden;background:var(--paper)}.seg a{padding:6px 12px;font-size:var(--f-sm);font-weight:600;text-decoration:none;color:var(--muted)}.seg a+a{border-left:1px solid var(--line)}.seg a.on{background:var(--marble);color:var(--on-marble)}
.delta{display:block;font:600 var(--f-xs) system-ui;font-style:normal;margin-top:2px}.delta.up{color:var(--ok)}.delta.down{color:var(--err)}
.legend{font-size:var(--f-xs);color:var(--muted)}.legend i{display:inline-block;width:10px;height:10px;border-radius:3px;background:var(--gold);margin:0 4px 0 10px}.legend i.u{background:var(--marble)}
.chart{display:flex;gap:2px;height:180px;align-items:stretch}.chart>div{flex:1;min-width:0;display:flex;flex-direction:column}.chart span{flex:1;position:relative}.chart i{position:absolute;bottom:0;left:8%;right:8%;background:var(--gold);border-radius:3px 3px 0 0}.chart i.u{left:28%;right:28%;background:var(--marble)}.chart small{height:18px;font-size:var(--f-xs);color:var(--muted);white-space:nowrap}
.cols{display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(min(240px,100%),1fr));align-items:start}.cols>.card{margin:0}.cols h3,.visitors .card>h3{margin-top:0}
.rank{list-style:none;margin:0;padding:0}.rank li{display:flex;justify-content:space-between;gap:10px;padding:5px 8px;margin-bottom:3px;border-radius:6px;background:linear-gradient(90deg,#f3ead3 var(--w),transparent var(--w))}.rank b{font-variant-numeric:tabular-nums}
td form.row select{width:auto;min-width:130px}td form.row label{margin:0}
.langbar{display:flex;gap:10px;align-items:flex-start;border-bottom:1px solid var(--line);margin-bottom:18px}.langbar .tabs{flex:1;border:0;margin:0}.langadd{position:relative;flex:none;margin-bottom:4px}.langadd>:not(summary){position:absolute;right:0;top:100%;z-index:10;display:grid;gap:4px;width:max-content;max-height:60vh;overflow:auto;margin-top:4px;padding:8px;background:var(--paper);border:1px solid var(--line-strong);border-radius:var(--r);box-shadow:0 12px 30px -16px rgba(0,0,0,.4)}.langadd>:not(summary) .btn{justify-content:space-between}
#redirects td:nth-child(-n+2){overflow-wrap:anywhere}#redirects th,#redirects td{padding-inline:10px}
td.muted{font-variant-numeric:tabular-nums}
th.num,td.num{text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}
details.menu{margin:0;display:inline-block;text-align:left}details.menu>summary{list-style:none}details.menu>div{display:grid;gap:6px;margin-top:6px}
.sortable{list-style:none;margin:10px 0;padding:0}.sortable li{display:flex;gap:10px;align-items:center;padding:9px 12px;margin-bottom:6px;background:var(--paper);border:1px solid var(--line);border-radius:var(--r)}.sortable li.drag{opacity:.5;border-style:dashed}
.sortable .grow{flex:1;min-width:0}.sortable li>[data-move]{order:1}.sortable li>[data-edit]{order:2}.sortable li>.danger,.sortable li>input[type=checkbox]{order:3}.sortable .grow b,.sortable .grow .muted{display:block}.sortable li>label.check{flex:1;margin:0}.grip{display:inline-flex;cursor:grab;color:var(--muted)}
.sortable img,.noimg{width:88px;height:60px;object-fit:cover;border-radius:6px;flex:none}.noimg{display:grid;place-items:center;background:var(--soft);font-size:var(--f-xs);color:var(--muted)}
.thumbs.sortable{margin:10px 0}.thumbs.sortable li{display:block;padding:6px;margin:0;cursor:grab}.thumbs.sortable img{width:100%;height:auto}.thumbs.sortable li:has(input:not(:checked)){opacity:.55}
.zone{font-size:var(--f-sm);text-transform:uppercase;letter-spacing:.08em;color:var(--muted);margin:22px 0 8px}.module__grid .thumbs.scrolllist{max-height:420px}.modules{list-style:none;margin:0;padding:0}.module{background:var(--paper);border:1px solid var(--line);border-radius:var(--r-card);margin-bottom:10px}.module.drag{opacity:.5;border-style:dashed}.module:has(>.module__bar>.switch:not(:checked)) .module__bar>.grow,.module:has(>.module__bar>.switch:not(:checked)) .module__ico{opacity:.5}.module__bar{display:flex;gap:10px;align-items:center;padding:12px 14px}.module__bar .grow{flex:1;min-width:0}.module__bar .grow b,.module__bar .grow .muted{display:block}.module__ico{display:grid;place-items:center;width:36px;height:36px;flex:none;border-radius:var(--r);background:var(--soft);color:var(--marble)}.module__body{margin:0;border-top:1px solid var(--line)}.module__body>summary{padding:9px 16px;cursor:pointer;font-weight:600;font-size:var(--f-sm)}.module__body[open]>summary{border-bottom:1px solid var(--line)}.module__grid{display:grid;grid-template-columns:minmax(0,1.3fr) minmax(0,1fr);gap:24px;padding:6px 16px 16px}.scrolllist{max-height:280px;overflow:auto;margin:8px 0}.pickrow{display:flex;gap:6px;align-items:center}.pickrow label{flex:1}@media(max-width:860px){.module__grid{grid-template-columns:minmax(0,1fr)}}@media(max-width:600px){.module__bar{gap:6px;padding:10px}.module__ico{display:none}.module__bar [data-move]{width:32px}.module__bar .btn.sm{white-space:normal}}
@media(min-width:701px) and (max-width:1100px){main th,main td{padding-inline:8px}main td .pill{white-space:normal}}.roles{display:grid;gap:8px;border:0;padding:0;margin:14px 0 0}.roles legend{font-weight:600;font-size:var(--f-sm);margin-bottom:6px;padding:0}.roles label{display:flex;gap:10px;align-items:flex-start;margin:0;padding:10px 12px;border:1px solid var(--line);border-radius:var(--r);cursor:pointer;font-weight:400}.roles label:has(input:checked){border-color:var(--marble);background:var(--soft)}.roles input{margin:3px 0 0;flex:none;accent-color:var(--marble)}.roles b,.roles .muted{display:block}summary b{cursor:pointer}details.card>summary{cursor:pointer}details.card[open]>summary{margin-bottom:12px}
.places{list-style:none;margin:0;padding:8px;display:grid;gap:6px;grid-template-columns:repeat(auto-fill,minmax(min(280px,100%),1fr));border-top:1px solid var(--line);min-height:20px}.places li{display:flex;gap:10px;align-items:center;padding:6px 10px 6px 6px;border:1px solid var(--line);border-radius:var(--r);background:var(--paper);cursor:pointer}.places li.drag{opacity:.5;border-style:dashed}.places img,.places .noimg{width:56px;height:42px}.places a.grow{flex:1;min-width:0;text-decoration:none;color:inherit}.places a.grow b,.places a.grow span{display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
[data-row]{cursor:pointer}[data-row]:hover{border-color:var(--line-strong)}tr[data-row]:hover td{background:var(--soft)}
@media(hover:hover) and (pointer:fine){.sortable:not(.thumbs) li:not(:hover):not(:focus-within) [data-move],.modules>li:not(:hover):not(:focus-within)>.module__bar [data-move]{opacity:0}.sortable li:not(:hover):not(:focus-within) .danger,tr:not(:hover):not(:focus-within) .acts .danger{opacity:.35}}
dialog.sheet{width:min(760px,94vw);max-height:90vh;max-height:90dvh;padding:0;border:0;border-radius:var(--r-card);background:var(--paper)}dialog.sheet::backdrop{background:rgba(28,33,39,.55)}dialog.sheet .card{margin:0;border:0}dialog.sheet .actions{margin-bottom:-18px}
.picker-btn{display:flex;gap:10px;align-items:center;padding:8px 12px;border:1px dashed var(--line-strong);border-radius:var(--r);background:#fff;cursor:pointer;font:inherit;text-align:left;width:100%}.picker-btn img{width:96px;height:64px;object-fit:cover;border-radius:6px}
.listbar{display:flex;align-items:center;gap:12px;border-bottom:1px solid var(--line);margin-bottom:16px}.listbar .tabs{flex:1;min-width:0;border:0;margin:0 0 -1px;align-self:flex-end}.listbar .tabs a{padding-block:11px}.listbar>.drop{flex:none;margin-bottom:3px}
summary.btn{list-style:none}summary.btn::-webkit-details-marker{display:none}.drop>div.formats{width:170px;z-index:12}
@media(max-width:1100px){summary.btn.dl{font-size:0;gap:0;width:40px;min-height:40px;padding:0}}
@media(max-width:560px){.listbar{gap:6px}.listbar .tabs{gap:0}.listbar .tabs a{padding-inline:6px;font-size:var(--f-sm)}.listbar .tabs .pill{margin-left:1px;padding-inline:6px}.listbar .long{display:none}}
/* Çipler: hızlı süzgeç ve durum seçimi */
.chips{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 14px;padding:0;border:0}.chips legend{font-weight:600;font-size:var(--f-sm);margin-bottom:6px;padding:0}.chip{display:inline-flex;gap:6px;align-items:center;min-height:34px;margin:0;padding:4px 13px;border:1px solid var(--line-strong);border-radius:999px;background:var(--paper);color:var(--ink);font-weight:500;font-size:var(--f-sm);text-decoration:none;cursor:pointer}.chip b{color:var(--muted);font-size:var(--f-xs)}.chip:hover{border-color:var(--muted)}.chip.on,.chip:has(input:checked){background:var(--marble);border-color:var(--marble);color:var(--on-marble)}.chip.on b{color:var(--gold-bright)}.chip input{position:absolute;opacity:0;width:1px;height:1px}.chip:has(:focus-visible){outline:2px solid var(--gold);outline-offset:2px}
.side nav a.back{margin-top:14px;border-top:1px solid rgba(243,238,226,.16);border-radius:0;padding-top:16px}
/* Genel bakış: geniş ekranın tamamı */
main:has(.dash){max-width:1600px}.health{display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(min(420px,100%),1fr));align-items:start}.health>section{min-width:0}.health h3{margin-top:0}.health .checks{margin:0}
.inbox{list-style:none;margin:0 0 16px;padding:0;background:var(--paper);border:1px solid var(--line);border-radius:var(--r-card);overflow:hidden}.inbox li{display:flex;align-items:center;gap:4px;padding:0 8px;border-bottom:1px solid var(--line)}.inbox li:last-child{border-bottom:0}.inbox li:hover{background:var(--soft)}.inbox li.empty{padding:18px}.inbox form{margin:0;flex:none}.inbox a{flex:1;min-width:0;display:grid;grid-template-columns:minmax(0,200px) minmax(0,1fr) auto;gap:4px 16px;align-items:center;padding:13px 8px;text-decoration:none;color:var(--muted)}.inbox .who,.inbox .what{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.inbox .what .pill{margin-right:2px}.inbox.stays .what{white-space:normal;line-height:2}.inbox .who{color:var(--ink)}.inbox li.unread .who,.inbox li.unread .what{font-weight:700;color:var(--ink)}.inbox li.unread{box-shadow:inset 3px 0 0 var(--gold)}.inbox.stays li.unread{box-shadow:inset 3px 0 0 #7b4fb5}.flow{display:flex;flex-wrap:wrap;gap:6px;align-items:center;margin:0 0 14px}
.flag{display:inline-grid;place-items:center;width:36px;height:36px;padding:0;border:0;border-radius:var(--r);background:none;color:var(--muted);cursor:pointer}span.flag{width:auto;height:auto;cursor:default}.flag:hover{color:var(--ink)}.flag.on{color:var(--warn)}.flag.on .i{fill:var(--gold)}
@media(max-width:700px){.inbox a{grid-template-columns:minmax(0,1fr) auto}.inbox .what{grid-column:1/-1;grid-row:2;white-space:normal}}
.filters{display:flex;flex-wrap:wrap;gap:10px 12px;align-items:flex-end;margin-bottom:16px}.filters label{margin:0;flex:1 1 140px;max-width:190px;min-width:0}.filters label.grow{flex:3 1 220px;max-width:none}.filters input,.filters select{display:block;margin-top:5px;min-height:40px}.filters label.grow input{margin-top:0}.filters .btn{min-height:40px}.filters__more{display:contents}.filters__toggle{display:none}.sr{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}
/* Telefon: tek satır arama + Filtreler düğmesi; ayrıntılar açılır panelde */
@media(max-width:700px){.listbar{gap:6px}.listbar .tabs a{padding-inline:8px}.filters{gap:8px;flex-wrap:wrap}.filters label.grow{flex:1 1 0}.filters__toggle{display:inline-flex}.filters__more{display:none;flex-basis:100%;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;align-items:end;padding:12px;background:var(--paper);border:1px solid var(--line);border-radius:var(--r-card)}.filters.open .filters__more{display:grid}.filters .filters__more label{display:block;max-width:none}.filters__more>.row{grid-column:1/-1;flex-wrap:nowrap}.filters__more>.row>*{flex:1}}
.tabs .pill{margin-left:4px}.facts th{background:none}
.toolbar{display:flex;gap:4px;flex-wrap:wrap;position:sticky;top:0;z-index:2;background:var(--paper);padding:6px 0}.toolbar .sep{width:1px;background:var(--line);margin:0 4px}.toolbar .picker-btn{width:auto;padding:5px 10px;border:1px solid var(--line-strong);font:600 var(--f-sm) system-ui}
.editor{min-height:340px;max-height:65vh;overflow:auto;padding:12px clamp(12px,2vw,20px);border:1px solid var(--line-strong);border-radius:var(--r);background:#fff;font-size:var(--f-lg);line-height:1.7;overflow-wrap:anywhere}.editor img{max-width:min(260px,100%);border-radius:var(--r)}.editor h2{font-size:var(--f-xl)}.editor h3{color:var(--ink);font-size:var(--f-lg)}
dialog.picker{width:min(920px,94vw);max-height:86vh;max-height:86dvh;border:0;border-radius:var(--r-card);padding:16px;background:var(--paper)}dialog.picker::backdrop{background:rgba(28,33,39,.55)}
dialog.ask{width:min(420px,92vw);border:0;border-radius:var(--r-card);padding:20px;background:var(--paper)}dialog.ask::backdrop{background:rgba(28,33,39,.55)}dialog.ask p{margin:0 0 14px}dialog.ask input{margin-bottom:14px}dialog.ask .row{justify-content:flex-end}
html:has(dialog:modal){overflow:hidden}
.picker-grid{display:grid;gap:10px;grid-template-columns:repeat(auto-fill,minmax(min(150px,45%),1fr))}.picker-grid button{padding:4px;border:2px solid transparent;border-radius:var(--r);background:none;cursor:pointer;font-size:var(--f-xs);color:var(--muted)}.picker-grid button:hover,.picker-grid button[aria-pressed=true]{border-color:var(--gold)}.picker-grid img{width:100%;aspect-ratio:3/2;object-fit:cover;border-radius:6px;display:block}
@media print{.side,.top,.noprint,.bar,.tabs{display:none!important}.shell{display:block}main{padding:0;max-width:none}body{background:#fff}}
/* Giriş ekranı */
.captcha{margin-top:16px;padding:10px 12px;border:1px solid var(--line);border-radius:var(--r)}.captcha label.check{margin:0 0 8px;font-weight:600}.captcha__row{display:flex;gap:10px;align-items:center;justify-content:space-between}.captcha__row img{display:block;border-radius:var(--r);max-width:100%;height:auto}.captcha__row .btn.sm{inline-size:auto;padding:6px 10px}
.bare{min-height:100vh;display:grid;place-items:center;padding:28px 16px;background:radial-gradient(56rem 34rem at 88% 0%,rgba(201,162,74,.22),transparent 70%),radial-gradient(44rem 30rem at 0% 100%,rgba(201,162,74,.10),transparent 70%),var(--marble);color:var(--on-marble)}
.login{inline-size:min(440px,100%);display:grid;gap:22px;justify-items:center}.login .logo{inline-size:min(260px,70%);block-size:auto}.login .logo-fallback{font:700 var(--f-3xl) "Fraunces",Georgia,serif;letter-spacing:.06em;color:var(--gold-bright)}
.login .card{inline-size:100%;margin:0;padding:28px 26px;color:var(--ink);border-radius:28px 28px 16px 16px;box-shadow:0 30px 60px -34px rgba(0,0,0,.6)}
.login .card h1{font-size:var(--f-2xl);text-align:center;margin-bottom:6px}.login .lead{margin:0 0 6px;text-align:center;color:var(--ink-muted);font-size:var(--f-md)}.login .btn{inline-size:100%;padding:12px 18px;text-align:center}
.login .foot{font-size:var(--f-xs);color:rgba(243,238,226,.7);text-align:center;max-inline-size:34ch}
@media(max-width:1100px){.split{grid-template-columns:minmax(0,1fr)}}
/* Dar ekran: menü soldan açılan çekmece */
@media(max-width:860px){.shell{grid-template-columns:minmax(0,1fr)}.side{position:fixed;inset:0 auto 0 0;width:min(280px,84vw);translate:-100% 0;visibility:hidden;transition:translate .2s,visibility .2s}.shell.open .side{translate:0 0;visibility:visible}.shell.open .scrim{display:block;position:fixed;inset:0;z-index:25;border:0;background:rgba(28,33,39,.5)}.tool .name{display:none}main{padding:14px 14px 32px}.split,.split.even{grid-template-columns:minmax(0,1fr)}.toolbar{position:static}}
/* Telefon: tablolar kart listesine döner, dokunma alanları büyür */
@media(max-width:700px){table.stack,table.stack tbody,table.stack tr,table.stack td{display:block;width:100%}table.stack{background:none;border:0}table.stack thead,table.stack tr.th{display:none}table.stack tr{background:var(--paper);border:1px solid var(--line);border-radius:var(--r-card);margin-bottom:10px;padding:6px 0}table.stack td{border:0;padding:5px 14px;text-align:left}table.stack td[data-label]{display:flex;justify-content:space-between;align-items:center;gap:12px;text-align:right}table.stack td[data-label]::before{content:attr(data-label);flex:none;font-size:var(--f-xs);font-weight:600;color:var(--muted);text-align:left}table.stack td[data-label]:first-child{display:block;text-align:left}table.stack td[data-label]:first-child::before{content:none}table.stack td:empty{display:none}table.stack td.acts{display:block;white-space:normal;padding-top:8px}table.stack td.acts>*{margin:0 6px 0 0}.child{padding-left:14px!important}
 .btn,.btn.sm{min-height:40px}.btn.icon{width:40px}.sortable li{flex-wrap:wrap}.modules .module__bar [data-move]{min-height:36px;width:32px}.checks li{flex-wrap:wrap}.card{padding:14px}input,select,textarea{font-size:var(--f-lg)!important}.search{max-width:none}.bar{flex-wrap:wrap;gap:0}.bar>.tabs{flex-basis:100%}.head>.row{flex-wrap:wrap;width:100%}.head>.btn{width:100%}}
@media (prefers-reduced-motion:reduce){*{transition:none!important}}
</style>
</head>
<body>
<?php if (!empty($bare)): ?>
<div class="bare"><div class="login">
  <img class="logo" src="/media/brand/logo/the-bold-hotel-logo-gold.webp" alt="The Bold Hotel" width="260" onerror="this.replaceWith(Object.assign(document.createElement('div'),{className:'logo-fallback',textContent:'THE BOLD HOTEL'}))">
  <div class="card"><?php if ($f): ?><div class="flash <?= e($f[0]) ?>"><?= e($f[1]) ?></div><?php endif ?><?= $content ?></div>
  <p class="foot">Yetkili personel içindir. Giriş denemeleri kaydedilir.</p>
</div></div>
<?php else: ?>
<div class="shell">
  <aside class="side" id="side">
    <a class="brand" href="/admin/" aria-label="Panel ana sayfası"><img src="/media/brand/logo/the-bold-hotel-logo-gold.webp" alt="The Bold Hotel" width="150" height="34"><img class="mini-logo" src="/favicon/icon-192.png" alt="" width="36" height="36"></a>
    <nav id="menu" aria-label="Panel menüsü">
      <?php $tabs = []; $where = ''; foreach ($menu as $group => $items): $items = array_values(array_filter($items, fn($i) => Auth::can($i[2]))); if (!$items) continue;
        $on = false; foreach ($items as [$href]) if ($current === $href || ($href !== '/admin/' && str_starts_with((string)$current, $href . '/'))) { $on = true; $active = $href; }
        if ($on) $where = $group;
        if ($on && count($items) > 1) $tabs = $items; ?>
        <a href="<?= e($items[0][0]) ?>" class="<?= $on ? 'on' : '' ?>" title="<?= e($group) ?>" <?= $on ? 'aria-current="page"' : '' ?>><?= icon($icons[$group]) ?><span class="label"><?= e($group) ?></span><?php if (!empty($badges[$group])): ?><span class="count"><?= (int)$badges[$group] ?></span><?php endif ?></a>
      <?php endforeach ?>
      <a class="back" href="/" title="Siteye dön"><?= icon('external') ?><span class="label">Siteye dön</span></a>
    </nav>
  </aside>
  <button type="button" class="scrim" aria-label="Menüyü kapat" tabindex="-1"></button>
  <div class="col">
  <header class="top">
    <button type="button" class="tool burger" aria-controls="side" aria-expanded="true" aria-label="Menüyü aç veya kapat"><?= icon('menu') ?></button>
    <span class="where"><?= e($where ?: ($title ?? 'Panel')) ?></span>
    <?php if ($inbox): $waiting = $inbox['counts']['talepler']; $unread = $inbox['counts']['mesajlar']; ?>
    <a class="tool" href="/admin/mesajlar" aria-label="Mesajlar: <?= (int)$unread ?> okunmamış" title="Mesajlar"><?= icon('mail') ?><?php if ($unread): ?><span class="count"><?= (int)$unread ?></span><?php endif ?></a>
    <details class="drop"><summary class="tool" aria-label="Bildirimler: <?= (int)$waiting ?> bekleyen rezervasyon"><?= icon('bell') ?><?php if ($waiting): ?><span class="count"><?= (int)$waiting ?></span><?php endif ?></summary>
      <div><p><b>Rezervasyonlar</b><span class="muted"><?= $waiting ? (int)$waiting . ' rezervasyon bekliyor' : 'Bekleyen rezervasyon yok' ?></span></p>
        <?php foreach ($inbox['latest'] as $n): ?><a href="/admin/talepler?id=<?= (int)$n['id'] ?>"><?= icon('inbox') ?><span><?= e($n['name']) ?><span class="muted"><?= $n['checkin'] ? e(date('d.m', strtotime($n['checkin'])) . ($n['checkout'] ? ' → ' . date('d.m', strtotime($n['checkout'])) : '') . ' · ') : '' ?><?= e(TBH\Labels::when($n['created_at'])) ?></span></span></a><?php endforeach ?>
        <hr><a href="/admin/talepler">Tüm rezervasyonlar</a></div></details>
    <?php endif ?>
    <details class="drop"><summary class="tool" aria-label="Hesap menüsü"><span class="avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string)($u['name'] ?? '?'), 0, 1))) ?></span><span class="name"><?= e($u['name'] ?? '') ?></span></summary>
      <div><p><b><?= e($u['name'] ?? '') ?></b><span class="muted"><?= e(Auth::roles()[$u['role'] ?? ''] ?? '') ?> · <?= e($u['email'] ?? '') ?></span></p>
        <a href="/admin/hesabim"><?= icon('user') ?> Hesabım</a>
        <?php if (Auth::can('settings')): ?><a href="/admin/ayarlar"><?= icon('gear') ?> Otel bilgileri</a><?php endif ?>
        <hr><a href="/admin/cikis"><?= icon('logout') ?> Çıkış</a></div></details>
  </header>
  <main>
    <?php if ($tabs): ?>
    <div class="bar noprint">
      <nav class="tabs" aria-label="Bölüm"><?php foreach ($tabs as [$href, $label]): ?><a href="<?= e($href) ?>" class="<?= $href === $active ? 'on' : '' ?>" <?= $href === $active ? 'aria-current="page"' : '' ?>><?= e($label) ?></a><?php endforeach ?></nav>
    </div>
    <?php endif ?>
    <?php if ($f): ?><div class="flash <?= e($f[0]) ?>" role="status"><?= e($f[1]) ?></div><?php endif ?>
    <?= $content ?>
  </main>
  </div>
</div>
<?php endif ?>
<?php if ($u) require __DIR__ . '/photo_tools.php'; ?>
<script>
// Ortak soru penceresi: onay ve tek satır girdi. Esc ve dışına tıklama vazgeçer, odak geldiği yere döner.
const tbhAsk = ({ text, yes = 'Tamam', no = 'Vazgeç', danger = false, input = null }) => new Promise(done => {
  const dlg = Object.assign(document.createElement('dialog'), { className: 'ask' });
  const form = Object.assign(document.createElement('form'), { method: 'dialog' });
  const p = Object.assign(document.createElement('p'), { textContent: text, id: 'ask-text' });
  dlg.setAttribute('aria-labelledby', 'ask-text');
  const field = input === null ? null : Object.assign(document.createElement('input'), { type: 'text', placeholder: input, ariaLabel: text });
  const row = Object.assign(document.createElement('div'), { className: 'row' });
  const cancel = no ? Object.assign(document.createElement('button'), { value: 'no', className: 'btn ghost', textContent: no, formNoValidate: true }) : null;
  const ok = Object.assign(document.createElement('button'), { value: 'yes', className: 'btn ' + (danger ? 'danger' : 'gold'), textContent: yes });
  row.append(...[cancel, ok].filter(Boolean));
  form.append(...[p, field, row].filter(Boolean)); dlg.append(form); document.body.append(dlg);
  // Enter ilk düğmeyi (Vazgeç) çalıştırmasın
  field?.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); ok.click(); } });
  dlg.addEventListener('click', e => { if (e.target === dlg) dlg.close('no'); });
  dlg.addEventListener('close', () => { const sure = dlg.returnValue === 'yes'; dlg.remove(); done(field ? (sure ? field.value.trim() : '') : sure); });
  dlg.showModal();
  (field || (danger && cancel) || ok).focus();
});
// data-confirm taşıyan düğme ya da form, onaylanmadan gönderilmez
document.addEventListener('submit', e => {
  const form = e.target, button = e.submitter;
  const text = button?.dataset.confirm || form.dataset.confirm;
  if (!text || form.dataset.sure) { delete form.dataset.sure; return; }
  e.preventDefault(); e.stopPropagation();
  const label = (button?.textContent.trim() || button?.getAttribute('aria-label') || 'Devam et');
  tbhAsk({ text, yes: label, danger: !!button?.classList.contains('danger') }).then(sure => {
    if (!sure) return;
    form.dataset.sure = '1'; form.requestSubmit(button || undefined);
  });
}, true);
// Burger menü: geniş ekranda simge şeridine daralır (tercih hatırlanır), dar ekranda çekmece olarak açılır
(() => {
  const shell = document.querySelector('.shell'), burger = document.querySelector('.burger');
  if (!shell) return;
  const narrow = matchMedia('(max-width: 860px)');
  const saved = (() => { try { return localStorage.getItem('tbh.menu'); } catch { return null; } })();
  shell.classList.toggle('mini', saved ? saved === 'mini' : innerWidth <= 1100);
  const sync = () => burger.setAttribute('aria-expanded', narrow.matches ? shell.classList.contains('open') : !shell.classList.contains('mini'));
  burger.addEventListener('click', () => {
    if (narrow.matches) shell.classList.toggle('open');
    else { const mini = shell.classList.toggle('mini'); try { localStorage.setItem('tbh.menu', mini ? 'mini' : 'full'); } catch {} }
    sync();
  });
  const close = () => { shell.classList.remove('open'); sync(); };
  document.querySelector('.scrim').addEventListener('click', close);
  document.addEventListener('keydown', e => { if (e.key === 'Escape') close(); });
  narrow.addEventListener('change', close);
  sync();
})();
// Telefonda süzgeç paneli
document.querySelectorAll('.filters__toggle').forEach(b => b.addEventListener('click', () => b.setAttribute('aria-expanded', b.closest('.filters').classList.toggle('open'))));
// Üst şeritteki açılır kutular: dışarı tıklayınca ve Esc ile kapanır, aynı anda biri açık kalır
const closeDrops = except => document.querySelectorAll('details.drop[open]').forEach(d => { if (d !== except) d.open = false; });
document.addEventListener('click', e => closeDrops(e.target.closest('details.drop')));
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeDrops(); });
document.querySelectorAll('[data-filter]').forEach(box => box.addEventListener('input', () => {
  const q = box.value.toLocaleLowerCase('tr');
  document.querySelectorAll(box.dataset.filter).forEach(row => { row.hidden = !(row.textContent + [...row.querySelectorAll('input[type=text]')].map(i => i.value).join(' ')).toLocaleLowerCase('tr').includes(q); });
}));
// Sıralanabilir listeler: oklar veya sürükle bırak
document.querySelectorAll('[data-sortable]').forEach(list => {
  let drag = null;
  list.addEventListener('click', e => { const b = e.target.closest('[data-move]'); if (!b) return; const li = b.closest('li');
    const other = b.dataset.move === '-1' ? li.previousElementSibling : li.nextElementSibling;
    if (other) { b.dataset.move === '-1' ? other.before(li) : other.after(li); b.focus(); } });
  list.addEventListener('dragstart', e => { drag = e.target.closest?.('li') || e.target.parentElement.closest('li'); drag.classList.add('drag'); e.dataTransfer.setData('text/plain', ''); e.dataTransfer.setDragImage(drag, 20, 20); });
  list.addEventListener('dragover', e => { const li = e.target.closest('li'); if (!drag || !li) return; e.preventDefault();
    if (li !== drag) { const r = li.getBoundingClientRect(); (list.dataset.sortable === 'grid' ? e.clientX < r.left + r.width / 2 : e.clientY < r.top + r.height / 2) ? li.before(drag) : li.after(drag); } });
  list.addEventListener('dragend', () => { drag?.classList.remove('drag'); drag = null; });
});
// Fotoğraf seçici: <select data-photo> yerine küçük resimli, aranabilir pencere
const photoPicker = sel => {
  const btn = Object.assign(document.createElement('button'), { type: 'button', className: 'picker-btn' });
  const dlg = Object.assign(document.createElement('dialog'), { className: 'picker' });
  dlg.setAttribute('aria-label', 'Fotoğraf seç');
  dlg.innerHTML = '<div class="head"><input type="search" class="search" placeholder="Fotoğraf ara" aria-label="Fotoğraf ara"><span class="row"><button type="button" class="btn sm" data-up>Fotoğraf yükle</button><button type="button" class="btn sm ghost" data-close>Kapat</button></span></div><div class="picker-grid"></div>';
  const grid = dlg.querySelector('.picker-grid'), search = dlg.querySelector('input');
  const label = () => { const o = sel.selectedOptions[0]; btn.replaceChildren();
    if (o?.dataset.thumb) btn.append(Object.assign(new Image(), { src: o.dataset.thumb, alt: '' }));
    btn.append(o?.dataset.thumb ? o.textContent + ' · değiştir' : sel.options[0].textContent); };
  const fill = () => grid.replaceChildren(...[...sel.options].filter(o => o.textContent.toLocaleLowerCase('tr').includes(search.value.toLocaleLowerCase('tr'))).map(o => {
    const b = Object.assign(document.createElement('button'), { type: 'button' }); b.setAttribute('aria-pressed', o.value === sel.value);
    if (o.dataset.thumb) b.append(Object.assign(new Image(), { src: o.dataset.thumb, alt: '', loading: 'lazy' }));
    b.append(o.textContent);
    b.addEventListener('click', () => { sel.value = o.value; dlg.close(); label(); sel.dispatchEvent(new Event('change')); label(); });
    return b; }));
  btn.addEventListener('click', () => { search.value = ''; fill(); dlg.showModal(); });
  search.addEventListener('input', fill);
  dlg.querySelector('[data-close]').addEventListener('click', () => dlg.close());
  // Yüklenen fotoğraf listeye eklenir ve hemen seçilir
  dlg.querySelector('[data-up]').addEventListener('click', () => { dlg.close(); uploadPhotos(sel.closest('[data-photos]')?.dataset.area || document.querySelector('h1')?.textContent || 'Otel', r => {
    const o = new Option(r.alt, r.id); o.dataset.thumb = r.thumb; sel.add(o); sel.value = r.id; label(); sel.dispatchEvent(new Event('change')); label(); }); });
  sel.hidden = true; sel.after(btn); document.body.append(dlg); label();
};
document.querySelectorAll('select[data-photo]').forEach(photoPicker);
// Pencerede düzenleme: data-modal bağlantısının sayfasındaki [data-modal-form] açılır; JS yoksa normal sayfa olarak çalışır
document.addEventListener('click', async e => {
  const link = e.target.closest('a[data-modal]');
  if (!link || e.ctrlKey || e.metaKey || e.shiftKey) return;
  e.preventDefault();
  const page = new DOMParser().parseFromString(await (await fetch(link.href)).text(), 'text/html');
  const form = page.querySelector('[data-modal-form]');
  if (!form) { location.href = link.href; return; }
  const dlg = Object.assign(document.createElement('dialog'), { className: 'sheet' });
  dlg.append(document.adoptNode(form)); document.body.append(dlg);
  dlg.querySelectorAll('select[data-photo]').forEach(photoPicker);
  let dirty = false;
  dlg.addEventListener('input', () => { dirty = true; });
  const leave = async () => { if (!dirty || await tbhAsk({ text: 'Kaydedilmemiş değişiklikler silinsin mi?', yes: 'Sil ve kapat', no: 'Düzenlemeye dön', danger: true })) dlg.close(); };
  dlg.querySelector('[data-close]')?.addEventListener('click', ev => { ev.preventDefault(); leave(); });
  dlg.addEventListener('cancel', ev => { if (dirty) { ev.preventDefault(); leave(); } });
  // Açınca okundu sayılan kayıtlarda liste kapanışta tazelenir
  dlg.addEventListener('close', () => { form.hasAttribute('data-refresh') ? location.reload() : dlg.remove(); });
  dlg.showModal();
});
// Satıra tıklamak düzenlemeyi açar (düğme, bağlantı ve kutular kendi işini yapar)
document.addEventListener('click', e => {
  if (e.target.closest('a,button,input,select,textarea,label,summary,.grip')) return;
  const row = e.target.closest('[data-row], main tr, .sortable li');
  row?.querySelector('[data-edit]')?.click();
});
document.querySelectorAll('[data-edit]').forEach(a => a.closest('tr, li')?.setAttribute('data-row', ''));
// Rehber: yerler gruplar arasında sürüklenir; gizli alan adı bulunduğu gruba göre güncellenir
(() => {
  let drag = null;
  document.querySelectorAll('.places').forEach(list => {
    list.addEventListener('dragstart', e => { drag = e.target.closest('li'); drag.classList.add('drag'); e.stopPropagation(); e.dataTransfer.setData('text/plain', ''); });
    list.addEventListener('dragover', e => { if (!drag) return; e.preventDefault(); e.stopPropagation();
      const li = e.target.closest('.places li');
      if (!li) list.append(drag); else if (li !== drag) { const r = li.getBoundingClientRect(); e.clientX < r.left + r.width / 2 ? li.before(drag) : li.after(drag); } });
    list.addEventListener('dragend', e => { e.stopPropagation(); if (!drag) return; drag.classList.remove('drag');
      drag.querySelector('input[type=hidden]').name = 'items[' + drag.closest('.places').dataset.group + '][]';
      drag.closest('form').dispatchEvent(new Event('change')); drag = null; });
  });
})();
// Telefonda tablolar kart görünümüne geçer: her hücre sütun başlığını etiket olarak taşır
document.querySelectorAll('main table').forEach(t => {
  const head = [...t.querySelectorAll('tr')].find(r => r.querySelector('th'));
  if (!head || t.classList.contains('facts')) return;
  const names = [...head.cells].map(c => c.textContent.trim()); head.classList.add('th'); t.classList.add('stack');
  t.querySelectorAll('tr').forEach(r => { if (r !== head) [...r.cells].forEach((c, i) => { if (names[i] && !c.classList.contains('acts')) c.dataset.label = names[i]; }); });
});
// Kaydedilmemiş değişiklik uyarısı ve Ctrl+S: yalnızca kaydet çubuğu olan formlarda
document.querySelectorAll('form').forEach(form => {
  if (!form.querySelector('.actions')) return;
  let dirty = false;
  const mark = () => { dirty = true; };
  form.addEventListener('input', mark); form.addEventListener('change', mark);
  form.addEventListener('click', e => { if (e.target.closest('[data-move]')) mark(); });
  form.addEventListener('submit', () => { dirty = false; });
  addEventListener('beforeunload', e => { if (dirty) e.preventDefault(); });
});
document.addEventListener('keydown', e => {
  if (!(e.ctrlKey || e.metaKey) || e.key.toLowerCase() !== 's') return;
  const form = document.activeElement?.closest('form') || document.querySelector('main form .actions')?.closest('form');
  const button = form?.querySelector('.actions .btn');
  if (button) { e.preventDefault(); button.click(); }
});
// Canlı karakter sayaçları: data-count="title|description"
document.querySelectorAll('[data-count]').forEach(el => {
  const out = document.getElementById(el.id + '-c'); const kind = el.dataset.count;
  const upd = () => { const v = el.value, n = [...v].length, cjk = /[぀-ヿ㐀-鿿가-힯]/.test(v);
    const [a, b] = kind === 'title' ? (cjk ? [20, 32] : [50, 60]) : (cjk ? [60, 90] : [140, 160]);
    out.textContent = n + ' karakter (hedef ' + a + '–' + b + ')'; out.classList.toggle('bad', n < a || n > b);
    const p = document.getElementById('serp-' + kind); if (p) p.textContent = v; };
  el.addEventListener('input', upd); upd();
});
</script>
</body>
</html>
