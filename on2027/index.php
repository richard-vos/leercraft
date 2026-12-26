<?php
header('Content-Type: text/html; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow, noarchive');
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');
$countries = json_decode((string)file_get_contents(__DIR__ . '/landen.json'), true, 512, JSON_THROW_ON_ERROR);
function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html>
<html lang="nl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow, noarchive">
<title>Smaakmakers zonder grenzen 2027</title>
<style>
:root{--ink:#2a1245;--pink:#ff6ec7;--purple:#8e5cf7;--blue:#4cc9f0;--mint:#5eead4;--yellow:#ffd93d;--orange:#ff9a5a;
--rainbow:linear-gradient(90deg,#ff5fa2,#ff9a5a,#ffd93d,#5eead4,#4cc9f0,#8e5cf7,#ff5fa2)}
*{box-sizing:border-box}
body{margin:0;color:var(--ink);font:16px/1.55 "Trebuchet MS",system-ui,Arial,sans-serif;min-height:100vh;
background:linear-gradient(135deg,#ffd6f0,#e0d4ff,#cdefff,#d4fff0,#fff3c4,#ffd6f0);background-size:400% 400%;animation:drift 18s ease infinite}
@keyframes drift{0%,100%{background-position:0 50%}50%{background-position:100% 50%}}
body:before,body:after{content:"✨";position:fixed;font-size:34px;opacity:.55;pointer-events:none;z-index:0;animation:float 6s ease-in-out infinite}
body:before{top:12%;left:3%}body:after{content:"🦄";bottom:8%;right:3%;font-size:44px;animation-delay:-3s}
@keyframes float{0%,100%{transform:translateY(0) rotate(-6deg)}50%{transform:translateY(-14px) rotate(6deg)}}
main{max-width:860px;margin:0 auto;padding:20px 16px 60px;position:relative;z-index:1}
h1{font-size:clamp(2rem,7vw,3.2rem);line-height:1.1;margin:.3em 0;text-align:center;color:#c2288a;
background:var(--rainbow);background-size:200% auto;-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;animation:shine 6s linear infinite;
filter:drop-shadow(0 2px 0 rgba(255,255,255,.8))}
.em{-webkit-text-fill-color:initial;display:inline-block;filter:none}
@keyframes shine{to{background-position:200% center}}
h2{color:#7a2fd0;margin-top:1.6em;text-shadow:2px 2px 0 #fff}
.card{background:rgba(255,255,255,.92);border:4px solid transparent;border-radius:22px;padding:18px;margin:16px 0;
background-image:linear-gradient(rgba(255,255,255,.94),rgba(255,255,255,.94)),var(--rainbow);background-origin:border-box;background-clip:padding-box,border-box;
box-shadow:0 8px 24px rgba(142,92,247,.25)}
label{display:block;font-weight:700;margin-top:12px}
input[type=text],input[type=email]{width:100%;padding:11px;border:3px solid #c9a7ff;border-radius:14px;font:inherit;background:#fff;color:var(--ink)}
input[type=text]:focus,input[type=email]:focus{outline:none;border-color:var(--pink);box-shadow:0 0 0 4px rgba(255,110,199,.3)}
.choice{display:flex;gap:10px;margin-top:6px}
.choice label{font-weight:700;margin:0;border:3px solid #c9a7ff;border-radius:999px;padding:8px 22px;background:#fff;cursor:pointer}
.choice label:has(input:checked){background:linear-gradient(90deg,#ffd6f0,#d4e8ff);border-color:var(--pink)}
button,.btn{background:linear-gradient(90deg,#c2288a,#7a2fd0,#2a7fd0);background-size:200% auto;color:#fff;border:0;border-radius:999px;padding:12px 22px;
font:inherit;font-weight:800;cursor:pointer;text-decoration:none;display:inline-block;box-shadow:0 5px 0 #4b1d8f,0 8px 16px rgba(122,47,208,.35);transition:transform .15s,background-position .4s}
button:hover,.btn:hover{background-position:100% 0;transform:translateY(-2px) rotate(-1deg)}
button:active,.btn:active{transform:translateY(3px);box-shadow:0 2px 0 #4b1d8f}
button.alt{background:#fff;color:#7a2fd0;border:3px solid #7a2fd0;box-shadow:0 4px 0 #c9a7ff}
button.danger{background:linear-gradient(90deg,#d6246e,#ff6b3d);box-shadow:0 5px 0 #8f1d3f}
button:disabled{opacity:.5;cursor:default}
.hp{position:absolute;left:-9999px}
.msg{margin-top:10px;font-weight:700}.err{color:#b4123f}.ok{color:#0f7a5c}
details{border-left:8px solid var(--pink);border-radius:14px;background:rgba(255,255,255,.88);padding:8px 14px;margin:10px 0;box-shadow:0 3px 10px rgba(142,92,247,.15)}
details:nth-of-type(6n+1){border-color:#ff5fa2}details:nth-of-type(6n+2){border-color:#ff9a5a}details:nth-of-type(6n+3){border-color:#f5c400}
details:nth-of-type(6n+4){border-color:#2fd4b8}details:nth-of-type(6n+5){border-color:#4cc9f0}details:nth-of-type(6n){border-color:#8e5cf7}
summary{cursor:pointer;font-weight:800;font-size:1.1em;padding:4px 0}
details[open] summary{color:#c2288a}
.dish{margin:12px 0 0 4px;padding-left:10px;border-left:3px dotted #c9a7ff}.dish b{display:block;color:#7a2fd0}
.tip{font-size:.92em;margin:2px 0}.tip b{color:#c2288a}
small,.muted{color:#5b4a78}
table{border-collapse:collapse;width:100%;font-size:.92em}td,th{border-bottom:2px dotted #c9a7ff;padding:6px;text-align:left}
a{color:#7a2fd0}
[hidden]{display:none!important}
@media (prefers-reduced-motion:reduce){body,h1,body:before,body:after{animation:none}}
</style>
</head>
<body>
<main>
<h1><span class="em">🌈</span> Smaakmakers zonder grenzen 2027 <span class="em">🦄</span></h1>
<p>We gaan samen eten, met een gerecht uit de hele wereld. Meld je aan, dan krijg je een land toegewezen en maak je
<b>2 of 3 gerechtjes</b> uit dat land, elk in <b>hapjesformaat voor 5 personen</b> (proefporties). Je mag ook je eigen gerecht uit dat land inbrengen. Alle gerechten zijn eenvoudig te maken met gewone ingrediënten en hebben een
<b>glutenvrije en lactosevrije</b> variant.</p>

<section id="mijn" class="card" hidden>
  <h2 style="margin-top:0">Jouw land</h2>
  <div id="mijnInhoud"></div>
</section>

<section id="aanmelden" class="card">
  <h2 style="margin-top:0">Aanmelden</h2>
  <form id="form" novalidate>
    <label for="naam">Naam</label>
    <input type="text" id="naam" name="naam" maxlength="80" autocomplete="name" required>
    <label for="email">E-mailadres</label>
    <input type="email" id="email" name="email" maxlength="190" autocomplete="email" required>
    <label>Hoeveel gerechtjes wil je maken?</label>
    <div class="choice">
      <label><input type="radio" name="aantal" value="2" checked> 2</label>
      <label><input type="radio" name="aantal" value="3"> 3</label>
    </div>
    <input class="hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
    <p><button type="submit">Aanmelden</button></p>
    <div id="formMsg" class="msg" role="status"></div>
    <p><small>Je naam en e-mailadres gebruiken we alleen om je een land toe te wijzen en je daarover te mailen.
    Wil je dat we ze verwijderen? Laat het de organisator weten.</small></p>
  </form>
</section>

<section class="card">
  <h2 style="margin-top:0">Hoe het werkt</h2>
  <ol>
    <li>Iedereen meldt zich aan met naam en e-mailadres.</li>
    <li>Als iedereen is aangemeld, krijgt elke deelnemer een land en ontvangt een e-mail met drie voorbeeldgerechten.</li>
    <li>Je maakt 2 of 3 gerechtjes uit je land, elk in hapjesformaat voor 5 personen, bij voorkeur glutenvrij en lactosevrij. De tips en hoeveelheden staan bij elk gerecht.</li>
    <li>Liever een eigen gerecht? Dat mag, zolang het uit jouw land komt en je het aantal gerechten en de hoeveelheid (hapjesformaat, 5 personen) aanhoudt.</li>
    <li>Past je land echt niet bij je? Dan mag je <b>tot 3 keer wisselen</b> via de persoonlijke link in je e-mail.</li>
  </ol>
</section>

<section id="admin" class="card" hidden>
  <h2 style="margin-top:0">Beheer</h2>
  <p class="muted">Alleen zichtbaar voor de organisator (ingelogd via leercraft.nl).</p>
  <p>
    <button id="btnAssign" type="button">Landen toewijzen (nog zonder land)</button>
    <button id="btnReset" type="button" class="alt">Opnieuw verdelen (alleen niet-gemailde)</button>
    <button id="btnMail" type="button" class="danger">Mails versturen</button>
  </p>
  <div id="adminMsg" class="msg" role="status"></div>
  <table><thead><tr><th>Naam</th><th>E-mail</th><th>Aantal</th><th>Land</th><th>Gerechten</th><th>Gemaild</th><th></th></tr></thead><tbody id="adminRows"></tbody></table>
</section>

<h2>Alle landen en gerechten</h2>
<?php foreach ($countries as $c): ?>
<details>
  <summary><?= h($c['land']) ?></summary>
  <?php foreach ($c['gerechten'] as $d): ?>
  <div class="dish">
    <b><?= h($d['naam']) ?> <small>(<?= h($d['soort']) ?>)</small></b>
    <?= h($d['beschrijving']) ?>
    <div class="tip"><b style="display:inline">Hoeveelheid:</b> <?= h($d['hoeveelheid']) ?></div>
    <div class="tip"><b style="display:inline">Ingrediënten (hapjesformaat, 5 personen):</b> <?= h(implode(', ', $d['ingredienten'])) ?></div>
    <div class="tip"><b style="display:inline">Glutenvrij:</b> <?= h($d['glutenvrij']) ?></div>
    <div class="tip"><b style="display:inline">Lactosevrij:</b> <?= h($d['lactosevrij']) ?></div>
  </div>
  <?php endforeach; ?>
</details>
<?php endforeach; ?>
<p><small>Dit zijn praktische tips, geen medisch advies. Lees altijd de etiketten van bouillon, sojasaus, kruidenmixen,
worst en saus, en gebruik schoon keukengerei bij coeliakie of een ernstige allergie. Alle hoeveelheden zijn hapjesformaat (proefporties) voor 5 personen; zout, peper en olie of boter om in te bakken zijn niet meegeteld.</small></p>
<p style="text-align:center;margin-top:28px"><a class="btn" href="/on2027/smaakmakers-zonder-grenzen-2027.pdf" download>✨ PDF downloaden: alle 30 landen en gerechten ✨</a></p>
</main>

<script>
(() => {
  const $ = id => document.getElementById(id);
  const post = (url, data) => fetch(url, {method: 'POST', credentials: 'same-origin',
    headers: {'Content-Type': 'application/json', 'X-Requested-With': 'fetch'}, body: JSON.stringify(data)}).then(r => r.json());
  const el = (tag, text, cls) => { const e = document.createElement(tag); e.textContent = text; if (cls) e.className = cls; return e; };

  // Aanmelden
  $('form').addEventListener('submit', async ev => {
    ev.preventDefault();
    const f = ev.target, msg = $('formMsg');
    msg.className = 'msg'; msg.textContent = '';
    try {
      const res = await post('/api/on2027/signup.php', {naam: f.naam.value, email: f.email.value,
        aantal: Number(f.aantal.value), website: f.website.value});
      if (res.ok) { msg.className = 'msg ok'; msg.textContent = 'Bedankt, je bent aangemeld. Je hoort later welk land je krijgt.'; f.reset(); }
      else { msg.className = 'msg err'; msg.textContent = res.error || 'Aanmelden is niet gelukt.'; }
    } catch { msg.className = 'msg err'; msg.textContent = 'Aanmelden is niet gelukt. Probeer het later opnieuw.'; }
  });

  // Persoonlijke pagina (link uit de mail)
  const token = new URLSearchParams(location.search).get('mijn');
  if (token) {
    const render = mijn => {
      const box = $('mijnInhoud'); box.replaceChildren();
      box.append(el('p', `Hallo ${mijn.naam}, jouw land is:`), el('h3', mijn.land));
      box.append(el('p', `Maak ${mijn.aantal} gerechten, elk in hapjesformaat voor 5 personen. Een eigen gerecht uit ${mijn.land} mag ook:`));
      const list = (title, dishes) => {
        if (!dishes.length) return;
        box.append(el('h4', title));
        dishes.forEach(d => {
          const w = el('div', '', 'dish');
          w.append(el('b', `${d.naam} (${d.soort})`), el('div', d.beschrijving), el('div', 'Hoeveelheid: ' + d.hoeveelheid, 'tip'),
            el('div', 'Ingrediënten (hapjesformaat, 5 personen): ' + d.ingredienten.join(', '), 'tip'),
            el('div', 'Glutenvrij: ' + d.glutenvrij, 'tip'), el('div', 'Lactosevrij: ' + d.lactosevrij, 'tip'));
          box.append(w);
        });
      };
      list('Jouw gerechten', mijn.gekozen);
      list('Meer voorbeeldgerechten uit dit land', mijn.overig);
      const sw = el('p', mijn.wisselsOver > 0
        ? `Past dit land echt niet bij je? Je mag nog ${mijn.wisselsOver} keer wisselen.`
        : 'Je hebt alle wissels gebruikt.');
      box.append(sw);
      if (mijn.wisselsOver > 0) {
        const b = el('button', 'Wissel van land', 'alt'); b.type = 'button';
        b.onclick = async () => {
          if (!confirm('Weet je het zeker? Je krijgt meteen een ander land en kunt niet terug naar het huidige land.')) return;
          b.disabled = true;
          const res = await post('/api/on2027/mijn.php', {token, action: 'wissel'}).catch(() => null);
          if (res && res.ok) render(res.mijn);
          else { b.disabled = false; sw.textContent = (res && res.error) || 'Wisselen is niet gelukt.'; }
        };
        box.append(b);
      }
      $('mijn').hidden = false;
    };
    fetch('/api/on2027/mijn.php?token=' + encodeURIComponent(token), {credentials: 'same-origin'})
      .then(r => r.json()).then(res => {
        if (res.ok) render(res.mijn);
        else { $('mijnInhoud').textContent = res.error; $('mijn').hidden = false; }
      }).catch(() => {});
  }

  // Beheer: alleen zichtbaar als de server de organisator herkent
  const renderAdmin = list => {
    const body = $('adminRows'); body.replaceChildren();
    list.forEach(p => {
      const tr = document.createElement('tr');
      [p.naam, p.email, p.aantal, p.land || '-', p.gerechten.join(', ') || '-', p.gemaild ? 'ja' : 'nee'].forEach(v => tr.append(el('td', String(v))));
      const td = document.createElement('td'), del = el('button', 'Verwijder', 'alt'); del.type = 'button';
      del.onclick = async () => {
        if (!confirm('Deelnemer definitief verwijderen?')) return;
        const r = await post('/api/on2027/admin.php', {action: 'delete', id: p.id});
        if (r.ok) renderAdmin(r.deelnemers);
      };
      td.append(del); tr.append(td); body.append(tr);
    });
    $('adminMsg').textContent = `${list.length} deelnemers, ${list.filter(p => p.land).length} met land, ${list.filter(p => p.gemaild).length} gemaild.`;
  };
  fetch('/api/on2027/admin.php', {credentials: 'same-origin'}).then(r => r.ok ? r.json() : null).then(res => {
    if (!res || !res.ok) return;
    $('admin').hidden = false; renderAdmin(res.deelnemers);
    const act = async (data, ask) => {
      if (ask && !confirm(ask)) return;
      const r = await post('/api/on2027/admin.php', data);
      if (r.ok) { renderAdmin(r.deelnemers);
        if ('verstuurd' in r) $('adminMsg').textContent += ` Verstuurd: ${r.verstuurd}, mislukt: ${r.mislukt}.`; }
      else $('adminMsg').textContent = r.error || 'Mislukt.';
    };
    $('btnAssign').onclick = () => act({action: 'assign'}, 'Landen toewijzen aan alle deelnemers zonder land? Dit stuurt nog geen mail.');
    $('btnReset').onclick = () => act({action: 'assign', reset: true}, 'Alle deelnemers die nog geen mail kregen opnieuw verdelen?');
    $('btnMail').onclick = () => act({action: 'mail'}, 'Nu een e-mail met het toegewezen land sturen naar alle deelnemers die nog geen mail kregen? Dit kan niet ongedaan worden gemaakt.');
  }).catch(() => {});
})();
</script>
</body>
</html>
