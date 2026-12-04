<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';

$toutes = toutes();
$total = count($toutes);
$nPasse = count(array_filter($toutes, fn($p) => !$p['futur']));

$annee = filter_input(INPUT_GET, 'annee', FILTER_VALIDATE_INT, ['options' => ['min_range' => DEBUT, 'max_range' => FIN]]) ?: AUJOURDHUI;
$filtre = salleParId($_GET['salle'] ?? null);
$idPiece = filter_input(INPUT_GET, 'piece', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => $total - 1]]);
$piece = is_int($idPiece) ? $toutes[$idPiece] : null;
$visite = $piece && ($_GET['visite'] ?? '') === '1';
$lire = $piece && ($_GET['lire'] ?? '') === '1';
$voyage = !$piece && ($_GET['voyage'] ?? '') === '1' && $annee < FIN;

if ($piece) {
    $annee = $piece['annee'];
    marquerVue($piece['id']);
}

$ETAT = [
    'annee' => $annee !== AUJOURDHUI ? $annee : null,
    'salle' => $filtre['id'] ?? null,
];

$theme = preference('musee-theme', ['dark', 'light'], 'dark');
$grand = preference('musee-texte', ['normal', 'grand'], 'normal') === 'grand';
$voix = preference('musee-voix', array_keys(VOIX), 'fr');
$vues = vues();

$premiere = empty($_SESSION['entre']);
$_SESSION['entre'] = true;

$t = ($annee - DEBUT) / (FIN - DEBUT);
$faites = array_values(array_filter($toutes, fn($p) => $p['annee'] <= $annee));
$derniere = $faites ? $faites[count($faites) - 1] : null;
$epoque = epoqueDe($annee);
$nFaites = count($faites);
if ($annee > AUJOURDHUI) {
    $statut = "Souvenir du futur. En $annee, $nFaites des $total réussites du musée ont déjà eu lieu.";
} elseif ($annee === AUJOURDHUI) {
    $statut = "Nous sommes ici. $nFaites réussites du musée ont déjà eu lieu, " . ($total - $nFaites) . ' restent à construire.';
} else {
    $statut = "En $annee, $nFaites des $total réussites du musée ont déjà eu lieu.";
}

$suivant = null;
if ($voyage) {
    $prochaine = $annee + 1;
    $suivant = lien(['annee' => $prochaine, 'voyage' => $prochaine < FIN ? 1 : null], 'frise');
}

$accent = $piece['salle']['couleur'] ?? $filtre['couleur'] ?? '#7fb4ff';

$audio = null;
$voixIndispo = false;
$temps = [];
if ($lire) {
    $audio = audioFiche($piece, $voix);
    if ($audio === null) {
        $voixIndispo = true;
        $lire = false;
    } else {

        $decalage = 0.25;
        foreach (texteLu($piece) as $k => $etape) {
            $duree = (float) ($audio['durees'][$k] ?? 0);
            if ($etape['cible'] === 'annee') {
                $temps['annee'] = [$decalage, $duree];
            } else {
                $texte = $etape['cible'] === 'titre' ? $piece['titre'] : $piece['desc'];
                $liste = mots($texte);
                $poids = array_map(function ($m) {
                    $w = mb_strlen($m['mot']) + 1.5;
                    if (preg_match('/[.!?]$/u', $m['mot'])) $w += 7;
                    elseif (preg_match('/[,;:]$/u', $m['mot'])) $w += 3;
                    return $w;
                }, $liste);
                $somme = array_sum($poids) + 3;
                $cumul = 0;
                foreach ($poids as $i => $w) {
                    $temps[$etape['cible']][$i] = [$decalage + $cumul / $somme * $duree, $w / $somme * $duree];
                    $cumul += $w;
                }
            }
            $decalage += $duree;
        }
    }
}

function ecrireMots(string $texte, ?array $temps): string
{
    $html = '';
    $pos = 0;
    foreach (mots($texte) as $i => $m) {
        if ($m['debut'] > $pos) $html .= e(mb_substr($texte, $pos, $m['debut'] - $pos));
        $style = isset($temps[$i]) ? sprintf(' style="--d:%.2fs;--l:%.2fs"', $temps[$i][0], $temps[$i][1]) : '';
        $html .= '<span class="mot"' . $style . '>' . e($m['mot']) . '</span>';
        $pos = $m['debut'] + mb_strlen($m['mot']);
    }
    return $html;
}

function cage(float $an): string
{
    $phi = (1 + sqrt(5)) / 2;
    $base = [[-1, $phi, 0], [1, $phi, 0], [-1, -$phi, 0], [1, -$phi, 0], [0, -1, $phi], [0, 1, $phi], [0, -1, -$phi], [0, 1, -$phi], [$phi, 0, -1], [$phi, 0, 1], [-$phi, 0, -1], [-$phi, 0, 1]];
    $faces = [[0, 11, 5], [0, 5, 1], [0, 1, 7], [0, 7, 10], [0, 10, 11], [1, 5, 9], [5, 11, 4], [11, 10, 2], [10, 7, 6], [7, 1, 8], [3, 9, 4], [3, 4, 2], [3, 2, 6], [3, 6, 8], [3, 8, 9], [4, 9, 5], [2, 4, 11], [6, 2, 10], [8, 6, 7], [9, 8, 1]];

    $unit = function (array $v): array {
        $n = sqrt($v[0] ** 2 + $v[1] ** 2 + $v[2] ** 2);
        return [$v[0] / $n, $v[1] / $n, $v[2] / $n];
    };
    $sommets = array_map($unit, $base);
    $index = [];
    $milieu = function (int $a, int $b) use (&$sommets, &$index, $unit): int {
        $cle = min($a, $b) . '-' . max($a, $b);
        if (!isset($index[$cle])) {
            $sommets[] = $unit([
                ($sommets[$a][0] + $sommets[$b][0]) / 2,
                ($sommets[$a][1] + $sommets[$b][1]) / 2,
                ($sommets[$a][2] + $sommets[$b][2]) / 2,
            ]);
            $index[$cle] = count($sommets) - 1;
        }
        return $index[$cle];
    };
    $aretes = [];
    foreach ($faces as [$a, $b, $c]) {
        $ab = $milieu($a, $b);
        $bc = $milieu($b, $c);
        $ca = $milieu($c, $a);
        foreach ([[$a, $ab], [$ab, $b], [$b, $bc], [$bc, $c], [$c, $ca], [$ca, $a], [$ab, $bc], [$bc, $ca], [$ca, $ab]] as [$i, $j]) {
            $aretes[min($i, $j) . '-' . max($i, $j)] = [$i, $j];
        }
    }

    $incl = atan2($phi, 1);
    $sommets = array_map(fn($v) => [$v[0], $v[1] * cos($incl) - $v[2] * sin($incl), $v[1] * sin($incl) + $v[2] * cos($incl)], $sommets);

    $images = 10;
    $pas = deg2rad(72) / $images;
    $depart = fmod(-$an * 2, deg2rad(72));
    $penche = deg2rad(22);
    $rayon = 135;
    $camera = 6 / 1.35;

    $vues = [];
    for ($k = 0; $k <= $images; $k++) {
        $t = $depart - $k * $pas;
        $vues[] = array_map(function ($v) use ($t, $penche, $rayon, $camera) {
            $x = $v[0] * cos($t) + $v[2] * sin($t);
            $z = -$v[0] * sin($t) + $v[2] * cos($t);
            $y = $v[1] * cos($penche) - $z * sin($penche);
            $z = $v[1] * sin($penche) + $z * cos($penche);
            $f = $camera / ($camera - $z);
            return [round($x * $f * $rayon), round(-$y * $f * $rayon), $z];
        }, $sommets);
    }

    $duree = round(deg2rad(72) / 0.1, 1);
    $svg = '';
    foreach ($aretes as [$i, $j]) {
        $d = [];
        $o = [];
        foreach ($vues as $v) {
            $d[] = "M{$v[$i][0]} {$v[$i][1]}L{$v[$j][0]} {$v[$j][1]}";
            $o[] = round(0.12 + 0.5 * (($v[$i][2] + $v[$j][2]) / 2 + 1) / 2, 2);
        }
        $svg .= '<path d="' . $d[0] . '" opacity="' . $o[0] . '">'
            . '<animate attributeName="d" dur="' . $duree . 's" repeatCount="indefinite" values="' . implode(';', $d) . '"/>'
            . '<animate attributeName="opacity" dur="' . $duree . 's" repeatCount="indefinite" values="' . implode(';', $o) . '"/>'
            . '</path>';
    }
    return '<svg class="cage" viewBox="-150 -150 300 300">' . $svg . '</svg>';
}

function etoiles(int $n, int $graine): string
{
    mt_srand($graine);
    $o = [];
    for ($i = 0; $i < $n; $i++) {
        $o[] = sprintf('%.1fvw %.1fvh 0 %spx', mt_rand(0, 1000) / 10, mt_rand(0, 2000) / 10, mt_rand(0, 3) === 0 ? '0.6' : '0');
    }
    mt_srand();
    return implode(',', $o);
}

$classesHtml = trim(($grand ? 'large-text ' : '') . ($piece ? 'modal-ouvert' : ''));
?>
<!DOCTYPE html>
<html lang="fr" data-theme="<?= e($theme) ?>"<?= $classesHtml ? ' class="' . e($classesHtml) . '"' : '' ?> style="--accent: <?= e($accent) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title><?= $piece ? e($piece['titre']) . ' · ' : '' ?>Musée des Réussites de l’Humanité · 2006–2046</title>
  <meta name="description" content="Un musée imaginaire des inventions et découvertes qui ont changé l'Humanité entre 2006 et 2046.">
<?php if ($suivant): ?>
  <meta http-equiv="refresh" content="1; url=<?= e($suivant) ?>">
<?php endif; ?>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,500;1,300;1,500&family=Manrope:wght@300;400;600&display=swap" rel="stylesheet">
  <style>

@property --num  { syntax: '<integer>'; inherits: false; initial-value: 0; }
@property --spin { syntax: '<angle>';   inherits: false; initial-value: 0deg; }

:root {
  --ink: #05070d;
  --pearl: #eae8e1;
  --mute: #8d93a3;
  --soft: #c2c5cf;
  --gold: #e6c35c;
  --ion: #7fb4ff;
  --accent: #7fb4ff;
  --gold-text: var(--gold);
  --on-gold: #05070d;
  --future: #c8b788;
  --future-2: #f3e3b0;
  --line: color-mix(in srgb, var(--pearl) 12%, transparent);
  --edge: color-mix(in srgb, var(--pearl) 30%, transparent);
  --glass: linear-gradient(160deg, rgba(255,255,255,.07), rgba(255,255,255,.015));
  --panel: linear-gradient(160deg, rgba(255,255,255,.09), rgba(255,255,255,.02)), rgba(10,13,24,.85);
  --scrim: color-mix(in srgb, var(--ink) 70%, transparent);
  --serif: 'Cormorant Garamond', Georgia, serif;
  --sans: 'Manrope', system-ui, sans-serif;
  --pad: clamp(20px, 6vw, 96px);
  color-scheme: dark;
}

*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
html { scroll-behavior: smooth; scroll-padding-top: 80px; }
html.large-text { font-size: 118.75%; }
html.modal-ouvert { overflow: hidden; }
body {
  background: var(--ink); color: var(--pearl);
  transition: background-color .6s, color .6s;
  font: 300 1.05rem/1.7 var(--sans);
  overflow-x: hidden;
  timeline-scope: --salles;
}
a { color: inherit; }
.sr { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
a:focus-visible, button:focus-visible, input:focus-visible { outline: 2px solid var(--accent); outline-offset: 4px; }

.skip { position: fixed; left: 16px; top: -60px; z-index: 60; background: var(--gold); color: var(--on-gold); padding: 10px 16px; border-radius: 99px; font-weight: 600; }
.skip:focus { top: 14px; }

html[data-theme="light"] {
  --ink: #eef0f3;
  --pearl: #151926;
  --mute: #585e6f;
  --soft: #343947;
  --gold-text: #8a6a10;
  --future: #86703a;
  --future-2: #6b5620;
  --glass: linear-gradient(160deg, rgba(255,255,255,.8), rgba(255,255,255,.45));
  --panel: linear-gradient(160deg, rgba(255,255,255,.97), rgba(255,255,255,.9));
  --scrim: rgba(238, 240, 243, .65);
  color-scheme: light;
}
html[data-theme="light"] :is(.piece .yr, .salle h2 .em, .modal-room, .modal-year) { color: color-mix(in srgb, var(--room) 48%, #151926); }
html[data-theme="light"] .dot > a { background: color-mix(in srgb, var(--room) 75%, #151926); box-shadow: 0 0 0 1px color-mix(in srgb, var(--room) 75%, #151926); }
html[data-theme="light"] .dot.is-later { opacity: .75; }
html[data-theme="light"] .dot.is-later > a { background: var(--ink); }
html[data-theme="light"] .modal-content { box-shadow: 0 40px 100px -40px rgba(21, 25, 38, .35); }
html[data-theme="light"] .time-slider::-webkit-slider-thumb { box-shadow: 0 0 0 1px #8a6a10, 0 0 16px rgba(230,195,92,.9); }
html[data-theme="light"] .ring.r2 { border-color: #b8901f; }
html[data-theme="light"] .core { background: radial-gradient(circle at 35% 30%, color-mix(in srgb, var(--accent) 70%, #fff) 0, #4a5370 28%, #2a3146 60%, #151926 100%); }
html[data-theme="light"] .dust { opacity: .45; }

.theme-btn svg { width: 18px; height: 18px; }
.theme-btn .sun { display: none; }
html[data-theme="light"] .theme-btn .sun { display: block; }
html[data-theme="light"] .theme-btn .moon { display: none; }

.scene { position: fixed; inset: 0; z-index: 0; overflow: hidden; pointer-events: none; --u: clamp(54px, 8vw, 118px); }
.dust { position: absolute; left: 0; top: 0; width: 1px; height: 1px; border-radius: 50%; color: var(--pearl); opacity: .7; }
.dust.d2 { width: 2px; height: 2px; opacity: .5; }
@media (prefers-reduced-motion: no-preference) {
  .dust.d1 { animation: derive 160s linear infinite; }
  .dust.d2 { animation: derive 90s linear infinite reverse; }
}
@keyframes derive { to { transform: translateY(-100vh); } }

.obj { position: absolute; left: 50%; top: 50%; perspective: 1100px; transform: translate(-50%, -50%); }
@media (min-width: 861px) { .obj { left: 68%; } }
.obj-scroll, .obj-fade { transform-style: preserve-3d; }
.obj-fade { position: relative; width: 0; height: 0; transition: opacity .6s; }
.obj-fade > *, .obj-scroll > * { position: absolute; left: 0; top: 0; border-radius: 50%; transform-style: preserve-3d; }

.core {
  width: calc(var(--u) * 2); height: calc(var(--u) * 2); margin: calc(var(--u) * -1);
  background: radial-gradient(circle at 35% 30%, color-mix(in srgb, var(--accent) 80%, #fff) 0, #2a3656 22%, #10182c 55%, #03050a 100%);
  box-shadow: 0 0 80px -10px color-mix(in srgb, var(--accent) 60%, transparent), inset -12px -18px 40px rgba(0,0,0,.6);
  transform: rotate(calc(var(--an) * 3rad));
  transition: background .6s, box-shadow .6s;
}
@media (prefers-reduced-motion: no-preference) { .core { animation: respire 7s ease-in-out infinite; } }
@keyframes respire { 50% { transform: rotate(calc(var(--an) * 3rad)) scale(1.06); } }

.cage {
  width: calc(var(--u) * 3); height: calc(var(--u) * 3); margin: calc(var(--u) * -1.5); border-radius: 0 !important;
  overflow: visible; fill: none; stroke: var(--accent); stroke-width: 1; vector-effect: non-scaling-stroke;
  transition: stroke .6s;
}
.cage path { vector-effect: non-scaling-stroke; }
html[data-theme="light"] .cage { stroke: color-mix(in srgb, var(--accent) 60%, #151926); }

.ring {
  --r: 1.9; width: calc(var(--u) * var(--r) * 2); height: calc(var(--u) * var(--r) * 2); margin: calc(var(--u) * var(--r) * -1);
  border: 1px solid color-mix(in srgb, var(--pearl) 70%, transparent);
  transform: rotateX(var(--rx)) rotateY(var(--ry)) rotateZ(var(--spin));
}
.ring.r1 { --r: 1.9;  --rx: 70deg;  --ry: 0deg; }
.ring.r2 { --r: 2.35; --rx: 63deg;  --ry: 40deg; border-color: var(--gold); }
.ring.r3 { --r: 2.8;  --rx: 126deg; --ry: 80deg; }
@media (prefers-reduced-motion: no-preference) {
  .ring.r1 { animation: tourne-anneau 40s linear infinite; }
  .ring.r2 { animation: tourne-anneau 28s linear infinite reverse; }
  .ring.r3 { animation: tourne-anneau 52s linear infinite; }
}
@keyframes tourne-anneau { to { --spin: 360deg; } }

@supports (animation-timeline: scroll()) {
  @media (prefers-reduced-motion: no-preference) {
    .obj-scroll { animation: tourne-defilement linear both; animation-timeline: scroll(root); }
    @keyframes tourne-defilement { to { transform: rotateY(160deg) rotateX(40deg) translateY(calc(var(--u) * -1)); } }
  }
  #salles { view-timeline: --salles block; }
  .obj-fade { animation: efface linear both; animation-timeline: --salles; animation-range: cover; }
  @keyframes efface {
    entry 0%   { opacity: 1; transform: scale(1); }
    entry 70%  { opacity: 0; transform: scale(.4); }
    exit 30%   { opacity: 0; transform: scale(.4); }
    exit 100%  { opacity: 1; transform: scale(1); }
  }
}

.veil { position: fixed; inset: 0; z-index: 1; pointer-events: none; background: radial-gradient(ellipse at 50% 40%, transparent 30%, color-mix(in srgb, var(--ink) 85%, transparent) 100%); transition: background .6s; }
main, nav, footer { position: relative; z-index: 2; }

#curtain { position: fixed; inset: 0; z-index: 50; display: grid; place-items: center; background: var(--ink); pointer-events: none; animation: lever 1.4s cubic-bezier(.77,0,.18,1) 1.4s forwards; }
#curtain span { font: 300 italic clamp(1.2rem, 3vw, 2rem) var(--serif); letter-spacing: .3em; animation: pulse 1.4s ease-in-out infinite, disparait .4s 1.4s forwards; }
@keyframes lever { to { transform: translateY(-100%); visibility: hidden; } }
@keyframes pulse { 50% { opacity: .35; } }
@keyframes disparait { to { opacity: 0; } }

nav {
  position: fixed; top: env(safe-area-inset-top, 0px); left: 0; right: 0; z-index: 20;
  display: flex; justify-content: space-between; align-items: center; gap: 16px;
  padding: 16px clamp(20px, 4vw, 56px);
  background: color-mix(in srgb, var(--ink) 82%, transparent);
  backdrop-filter: blur(14px);
  -webkit-backdrop-filter: blur(14px);
  border-bottom: 1px solid var(--line);
  transition: background-color .6s;
}
.brand { font: 500 1.2rem var(--serif); letter-spacing: .04em; text-decoration: none; }
.nav-links { display: flex; align-items: center; gap: clamp(14px, 2.4vw, 30px); font-size: .85rem; }
.nav-links > a:not(.tool) { color: var(--mute); text-decoration: none; transition: color .3s; }
.nav-links > a:not(.tool):hover, .nav-links > a:not(.tool):focus-visible { color: var(--pearl); }
.progress { color: var(--mute); font-variant-numeric: tabular-nums; }
.progress span:first-child { color: var(--gold-text); font-weight: 600; }
.tool {
  width: 40px; height: 40px; border-radius: 50%; display: grid; place-items: center; text-decoration: none;
  background: none; color: var(--pearl); border: 1px solid color-mix(in srgb, var(--pearl) 30%, transparent);
  font: 600 .8rem/1 var(--sans); cursor: pointer; transition: background .3s, color .3s;
}
.tool .big-a { font-size: 1.15rem; }
.tool.on { background: var(--pearl); color: var(--ink); }
@media (max-width: 760px) { .nav-links > a:not(.tool) { display: none; } }

.btn {
  display: inline-flex; align-items: center; justify-content: center; gap: 12px;
  min-height: 50px; padding: 0 28px; border-radius: 99px;
  background: transparent; color: var(--pearl);
  border: 1px solid color-mix(in srgb, var(--pearl) 35%, transparent);
  font: 400 .95rem var(--sans); text-decoration: none; cursor: pointer;
  backdrop-filter: blur(8px);
  transition: background .4s, color .4s, border-color .4s, opacity .3s;
}
.btn:hover { background: var(--pearl); color: var(--ink); border-color: var(--pearl); }
.btn-solid, .btn.on { background: var(--gold); color: var(--on-gold); border-color: var(--gold); font-weight: 600; }
.btn-solid:hover, .btn.on:hover { background: #f1d47e; border-color: #f1d47e; color: var(--on-gold); }
.btn-sm { min-height: 42px; padding: 0 20px; font-size: .9rem; }
.btn[aria-disabled="true"] { opacity: .3; cursor: not-allowed; }
.btn[aria-disabled="true"]:hover { background: transparent; color: var(--pearl); border-color: color-mix(in srgb, var(--pearl) 35%, transparent); }

.hero { min-height: 100svh; display: flex; flex-direction: column; justify-content: flex-end; padding: 0 var(--pad) clamp(48px, 9vh, 110px); }
.hero small { color: var(--mute); font-size: .85rem; margin-bottom: 18px; }
.hero h1 { font: 300 clamp(3rem, 10.5vw, 10rem)/.9 var(--serif); letter-spacing: -.02em; max-width: 12ch; }
.hero h1 span { display: block; overflow: hidden; padding-bottom: .04em; }
.hero h1 i { display: inline-block; font-style: normal; }
.hero h1 span:nth-child(2) i { font-style: italic; color: var(--gold-text); }
.hero p { max-width: 50ch; color: var(--soft); margin: 28px 0 34px; }
.cta { display: flex; flex-wrap: wrap; gap: 12px; }
@media (prefers-reduced-motion: no-preference) {
  .premiere .hero h1 i { animation: monte-titre 1.5s cubic-bezier(.16,1,.3,1) 2.3s both; }
  .premiere .hero h1 span:nth-child(2) i { animation-delay: 2.45s; }
  .premiere .hero h1 span:nth-child(3) i { animation-delay: 2.6s; }
  .premiere .hero p { animation: apparait 1.4s 3.3s both; }
  .premiere .cta { animation: apparait 1.4s 3.5s both; }
  @keyframes monte-titre { from { transform: translateY(110%); } }
  @keyframes apparait { from { opacity: 0; } }
}

section { padding: clamp(80px, 14vh, 170px) var(--pad); }
.manifest { max-width: 1100px; }
.manifest p { font: 300 clamp(1.7rem, 4vw, 3.4rem)/1.2 var(--serif); }
.manifest p em { color: var(--mute); }
.stats { display: flex; flex-wrap: wrap; gap: clamp(30px, 6vw, 90px); margin-top: 70px; }
.stats div { font-size: .9rem; color: var(--mute); }
.stats strong { display: block; font: 300 3.4rem/1 var(--serif); color: var(--pearl); font-variant-numeric: tabular-nums; }

.cpt { --num: var(--n); counter-reset: num var(--num); }
.cpt::after { content: counter(num); }
@supports (animation-timeline: view()) {
  @media (prefers-reduced-motion: no-preference) {
    .cpt { animation: compte linear both; animation-timeline: view(); animation-range: entry 40% cover 45%; }
    @keyframes compte { from { --num: 0; } }
  }
}

.frise { --t: .5; position: relative; isolation: isolate; view-timeline: --frise block; }
.frise::before {
  content: ""; position: absolute; z-index: -1;
  inset: clamp(40px, 8vh, 100px) calc(var(--pad) / 2);
  border-radius: 28px; border: 1px solid var(--line);
  background:
    radial-gradient(120% 70% at 50% 125%, color-mix(in srgb, var(--gold) calc(var(--t) * 38%), transparent), transparent 70%),
    var(--glass);
  backdrop-filter: blur(14px);
}
.frise-head { display: flex; flex-wrap: wrap; align-items: end; justify-content: space-between; gap: 12px 40px; margin-bottom: 36px; }
.frise-head h2, .salles-head h2 { font: 300 clamp(2.2rem, 5vw, 4.2rem)/1 var(--serif); }
.frise-head h2 i { color: var(--gold-text); }
.frise-head p { color: var(--mute); max-width: 50ch; font-size: .95rem; }

.time-panel { display: grid; grid-template-columns: auto 1fr auto; align-items: end; gap: 12px 48px; margin-bottom: 28px; }
.time-era { color: var(--gold-text); font: 300 italic 1.35rem var(--serif); }
.time-year { font: 300 clamp(5rem, 14vw, 10rem)/.8 var(--serif); letter-spacing: -.03em; font-variant-numeric: lining-nums tabular-nums; }
.frise.is-futur .time-year { font-style: italic; color: var(--future-2); }
.time-text { padding-bottom: 6px; max-width: 46ch; }
.time-text p { color: var(--soft); }
.link-btn {
  display: inline-block; margin-top: 6px; padding: 4px 0;
  color: var(--gold-text); font: 400 .95rem/1.4 var(--sans);
  text-decoration: underline; text-underline-offset: 4px; text-decoration-thickness: 1px;
}
.link-btn:hover { text-decoration-thickness: 2px; }
#playBtn { margin-bottom: 6px; }

.ruler-wrap { overflow-x: auto; padding: 4px 0 8px; }
.ruler { position: relative; min-width: 760px; height: 236px; margin: 0 16px; }
.eras { list-style: none; position: absolute; left: 0; right: 0; top: 0; height: 160px; }
.era { position: absolute; top: 0; bottom: 0; border-left: 1px solid var(--line); padding-left: 10px; }
.era span { font-size: .8rem; color: var(--mute); }
.era-futur span { font-style: italic; color: var(--future); }

.ruler-ticks {
  position: absolute; left: 0; right: 0; top: 160px; height: 18px; transform-origin: left;
  border-top: 1px solid var(--pearl);
  background:
    repeating-linear-gradient(90deg, color-mix(in srgb, var(--pearl) 60%, transparent) 0 1px, transparent 1px 12.5%) 0 0 / 100% 18px no-repeat,
    repeating-linear-gradient(90deg, color-mix(in srgb, var(--pearl) 22%, transparent) 0 1px, transparent 1px 2.5%) 0 6px / 100% 12px no-repeat;
}
.now { position: absolute; left: 50%; top: 26px; height: 134px; border-left: 1px dashed rgba(230,195,92,.6); }
.now span { position: absolute; bottom: 4px; left: 8px; color: var(--gold-text); font-size: .78rem; white-space: nowrap; }
.time-cursor { position: absolute; top: 20px; height: 142px; width: 0; border-left: 2px solid var(--gold); transform: translateX(-1px); box-shadow: 0 0 18px 2px rgba(230,195,92,.45); pointer-events: none; }
@media (prefers-reduced-motion: no-preference) {
  .time-cursor { animation: glisse .5s cubic-bezier(.16,1,.3,1); }
  @keyframes glisse { from { opacity: 0; } }
}
.ruler-years { list-style: none; position: absolute; left: 0; right: 0; top: 192px; }
.ruler-years li { position: absolute; left: calc(var(--y) / 40 * 100%); transform: translateX(-50%); font: 300 1.5rem var(--serif); color: var(--mute); }
.ruler-years li:first-child { transform: none; }
.ruler-years li:last-child { transform: translateX(-100%); color: var(--pearl); font-style: italic; }

.year-hits { list-style: none; position: absolute; left: 0; right: 0; top: 0; height: 146px; }
.year-hits li { position: absolute; left: var(--x); top: 0; bottom: 0; width: 2.5%; transform: translateX(-50%); }
.year-hits a { position: absolute; inset: 0; display: block; cursor: pointer; }
.year-hits a::before { content: ""; position: absolute; left: 50%; bottom: 0; top: 24px; border-left: 1px solid transparent; transition: border-color .2s; }
.year-hits a:hover::before { border-color: color-mix(in srgb, var(--gold) 70%, transparent); }
.year-hits span { position: absolute; left: 50%; top: 0; transform: translateX(-50%); font-size: .75rem; color: var(--gold-text); opacity: 0; transition: opacity .2s; }
.year-hits a:hover span { opacity: 1; }

.time-slider {
  position: absolute; left: -12px; right: -12px; width: calc(100% + 24px); top: 148px; height: 28px; margin: 0;
  -webkit-appearance: none; appearance: none; background: transparent; cursor: ew-resize;
}
.time-slider::-webkit-slider-runnable-track { height: 28px; background: transparent; }
.time-slider::-moz-range-track { height: 28px; background: transparent; }
.time-slider::-webkit-slider-thumb { -webkit-appearance: none; width: 24px; height: 24px; margin-top: 2px; border-radius: 50%; background: var(--gold); border: 4px solid var(--ink); box-shadow: 0 0 0 1px var(--gold), 0 0 22px rgba(230,195,92,.8); }
.time-slider::-moz-range-thumb { width: 16px; height: 16px; border-radius: 50%; background: var(--gold); border: 4px solid var(--ink); box-shadow: 0 0 0 1px var(--gold), 0 0 22px rgba(230,195,92,.8); }
.time-slider:focus-visible { outline: none; }
.time-slider:focus-visible::-webkit-slider-thumb { box-shadow: 0 0 0 1px var(--gold), 0 0 0 6px var(--pearl); }
.time-slider:focus-visible::-moz-range-thumb { box-shadow: 0 0 0 1px var(--gold), 0 0 0 6px var(--pearl); }

.time-controls { display: flex; flex-wrap: wrap; gap: 10px; margin: 18px 16px 0; }

.dots { list-style: none; position: absolute; left: 0; right: 0; top: 0; height: 160px; pointer-events: none; }
.dot { position: absolute; left: var(--x); top: calc(160px - var(--lift)); transform: translate(-50%, -50%); transition: opacity .25s; pointer-events: auto; z-index: 1; }
.dot::after { content: ""; position: absolute; left: 50%; top: 50%; width: 1px; height: var(--lift); background: var(--room); opacity: .5; transform: translateX(-50%); z-index: -1; }
.dot.is-futur::after { background: none; border-left: 1px dotted var(--room); width: 0; }
.dot > a { display: block; width: 16px; height: 16px; border-radius: 50%; background: var(--room); border: 3px solid var(--ink); box-shadow: 0 0 0 1px var(--room), 0 0 12px color-mix(in srgb, var(--room) 60%, transparent); cursor: pointer; transition: transform .2s, background-color .25s; }
.dot > a:hover, .dot > a:focus-visible { transform: scale(1.4); }
.dot.is-later { opacity: .4; }
.dot.is-later > a { background: var(--ink); box-shadow: 0 0 0 1px var(--room); }
.dot.is-dim { opacity: .1; }
.dot .tip { position: absolute; bottom: calc(100% + 10px); left: 50%; transform: translateX(-50%); z-index: 2; white-space: nowrap; background: var(--pearl); color: var(--ink); font-size: .82rem; font-weight: 600; padding: 6px 12px; border-radius: 99px; opacity: 0; pointer-events: none; transition: opacity .15s; }
.dot > a:hover + .tip, .dot > a:focus-visible + .tip { opacity: 1; }
@supports (animation-timeline: view()) {
  @media (prefers-reduced-motion: no-preference) {
    .ruler-ticks { animation: draw linear both; animation-timeline: --frise; animation-range: entry 30% entry 90%; }
    .dot { animation: pop linear both; animation-timeline: --frise; animation-range: entry calc(40% + var(--i) * 1.6%) entry calc(52% + var(--i) * 1.6%); }
    @keyframes draw { from { transform: scaleX(0); } }
    @keyframes pop { from { opacity: 0; transform: translate(-50%, -20%) scale(.4); } }
  }
}

.salles-head { display: flex; flex-wrap: wrap; align-items: end; justify-content: space-between; gap: 20px; padding-bottom: 40px; }
.filters { display: flex; flex-wrap: wrap; gap: 8px; }
.chip {
  min-height: 40px; padding: 0 16px; border-radius: 99px; display: inline-flex; align-items: center; gap: 8px;
  background: transparent; color: var(--pearl); border: 1px solid color-mix(in srgb, var(--pearl) 25%, transparent);
  font: 400 .88rem var(--sans); text-decoration: none; cursor: pointer; backdrop-filter: blur(8px); transition: background .3s, color .3s;
}
.chip::before { content: ""; width: 8px; height: 8px; border-radius: 50%; background: var(--room); box-shadow: 0 0 8px var(--room); }
.chip.all::before, .chip-sm::before { display: none; }
.chip:hover { border-color: var(--pearl); }
.chip.on { background: var(--pearl); color: var(--ink); border-color: var(--pearl); font-weight: 600; }
.chip-sm { min-height: 34px; padding: 0 12px; font-size: .82rem; }

.salle { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.3fr); gap: clamp(30px, 6vw, 100px); align-items: start; border-top: 1px solid var(--line); }
.salle-info { position: sticky; top: 110px; }
.salle h2 { font: 300 clamp(2.2rem, 5vw, 4.6rem)/1 var(--serif); }
.salle h2 .em { display: block; font-size: .45em; margin-bottom: 14px; font-style: italic; color: var(--room); }
.salle .lead { color: var(--mute); margin-top: 18px; max-width: 34ch; font-size: .95rem; }
.salle-count { font-size: .85rem; }
.pieces { list-style: none; display: flex; flex-direction: column; }

.piece {
  position: relative; display: grid; grid-template-columns: 5.5rem 1fr; gap: 22px;
  width: 100%; text-align: left; text-decoration: none; border-bottom: 1px solid var(--line);
  color: inherit; padding: 30px 8px; overflow: hidden; scroll-margin-top: 120px;
}
.piece::before { content: ""; position: absolute; inset: 0; background: radial-gradient(320px circle at 20% 50%, color-mix(in srgb, var(--room) 22%, transparent), transparent 70%); opacity: 0; transition: opacity .4s; }
.piece:hover::before, .piece:focus-visible::before, .piece:target::before { opacity: 1; }
.piece > * { position: relative; }
.piece .yr { font: 300 2.3rem/1 var(--serif); color: var(--room); transition: transform .5s; font-variant-numeric: lining-nums; }
.piece:hover .yr { transform: translateX(8px); }
.piece.is-futur .yr { font-style: italic; }
.piece.is-futur { border-bottom-style: dashed; }
.piece .tag { display: block; font-size: .75rem; color: var(--mute); }
.piece.is-futur .tag { font-style: italic; color: var(--future); }
.piece .titre { display: block; font: 500 1.7rem/1.15 var(--serif); margin: 2px 0 4px; }
.piece .qui { display: block; color: var(--soft); font-size: .85rem; }
.piece .desc { color: var(--mute); font-size: .92rem; max-width: 48ch; margin-top: 6px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
.piece .seen { margin-left: 10px; font: 600 .7rem var(--sans); color: var(--on-gold); background: var(--room); padding: 2px 8px; border-radius: 99px; vertical-align: middle; }

@supports (animation-timeline: view()) {
  @media (prefers-reduced-motion: no-preference) {
    .piece { animation: monte linear both; animation-timeline: view(); animation-range: entry 0% entry 70%; }
    @keyframes monte { from { opacity: 0; transform: translateY(40px); } }
  }
}
@media (max-width: 860px) {
  .salle { grid-template-columns: 1fr; }
  .salle-info { position: static; }
  .piece { grid-template-columns: 4.2rem 1fr; gap: 14px; }
  .time-panel { grid-template-columns: 1fr; align-items: start; }
  #playBtn { justify-self: start; }
}

.modal-fond { position: fixed; inset: 0; z-index: 40; display: grid; place-items: center; padding: 16px; }
.modal-backdrop { position: absolute; inset: 0; background: var(--scrim); backdrop-filter: blur(18px); -webkit-backdrop-filter: blur(18px); cursor: default; }
.modal { position: relative; width: min(660px, 100%); max-height: calc(100dvh - 32px); color: var(--pearl); }
.modal-content {
  position: relative; max-height: calc(100dvh - 32px); overflow-y: auto;
  padding: clamp(26px, 5vw, 52px);
  border: 1px solid color-mix(in srgb, var(--pearl) 25%, transparent); border-radius: 28px;
  background: var(--panel);
  box-shadow: 0 40px 120px -30px color-mix(in srgb, var(--room) 45%, transparent);
}
@media (prefers-reduced-motion: no-preference) {
  .modal-content { animation: glass .7s cubic-bezier(.16,1,.3,1); }
  .modal-backdrop { animation: fade .5s; }
  @keyframes glass { from { opacity: 0; transform: scale(.94) translateY(30px); } }
  @keyframes fade { from { opacity: 0; } }
}
.modal-top { display: flex; justify-content: space-between; align-items: center; gap: 16px; margin-bottom: 18px; }
.modal-step { color: var(--mute); font-size: .85rem; }
.close { width: 42px; height: 42px; flex: none; display: grid; place-items: center; border-radius: 50%; border: 1px solid color-mix(in srgb, var(--pearl) 30%, transparent); color: var(--pearl); text-decoration: none; font-size: 1rem; transition: transform .4s, background .3s; }
.close:hover { transform: rotate(90deg); background: color-mix(in srgb, var(--pearl) 10%, transparent); }
.modal-meta { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 12px; }
.modal-room { color: var(--room); font-size: .9rem; font-weight: 600; }
.modal-tag { font-size: .75rem; padding: 2px 10px; border-radius: 99px; border: 1px solid color-mix(in srgb, var(--pearl) 30%, transparent); color: var(--mute); }
.modal.is-futur .modal-tag { font-style: italic; border-color: var(--future); color: var(--future-2); }
.modal-year { font: 300 italic clamp(3.2rem, 10vw, 5rem)/1 var(--serif); color: var(--room); margin-top: 10px; }
.modal h2 { font: 300 clamp(2.2rem, 5vw, 3.4rem)/1.02 var(--serif); margin: 6px 0 6px; }
.modal-qui { color: var(--mute); font-size: .9rem; }
.modal-desc { margin: 18px 0 24px; font-size: 1.1rem; color: var(--soft); max-width: 52ch; line-height: 1.75; }
.modal-nav { display: flex; justify-content: space-between; gap: 12px; margin-top: 28px; padding-top: 22px; border-top: 1px solid var(--line); }
@media (max-width: 520px) { .modal-nav .btn { flex: 1; padding: 0 12px; } }

.voice-row { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; }
.voice-pick { display: inline-flex; flex-wrap: wrap; align-items: center; gap: 8px; color: var(--mute); font-size: .88rem; }
.lecteur { display: block; width: 100%; height: 40px; margin-top: 14px; }
.voice-note { margin-top: 12px; font-size: .88rem; color: var(--mute); max-width: 52ch; }
.mot { border-radius: 4px; padding: 0 .1em; margin: 0 -.1em; -webkit-box-decoration-break: clone; box-decoration-break: clone; }
.modal.is-lecture .modal-year { animation: lit-annee var(--l) linear var(--d); }
.modal.is-lecture h2 .mot, .modal.is-lecture .modal-desc .mot {
  color: color-mix(in srgb, var(--pearl) 40%, transparent);
  animation: mot-on var(--l) linear var(--d), mot-lu .01s linear calc(var(--d) + var(--l)) forwards;
}
@keyframes lit-annee { from, to { color: var(--gold-text); text-shadow: 0 0 30px rgba(230,195,92,.5); } }
@keyframes mot-on { from, to { background: var(--gold); color: var(--on-gold); box-shadow: 0 0 18px rgba(230,195,92,.55); } }
@keyframes mot-lu { to { color: var(--pearl); } }

footer { padding: 90px var(--pad) 60px; text-align: center; color: var(--mute); font-size: .88rem; }
footer p:first-child { font: 300 italic clamp(1.6rem, 4vw, 2.8rem) var(--serif); color: var(--pearl); margin-bottom: 20px; }

@media (prefers-reduced-motion: reduce) {
  *, *::before, *::after { transition-duration: .01ms !important; }
  html { scroll-behavior: auto; }
  #curtain { display: none; }
}
  </style>
</head>
<body class="<?= $premiere ? 'premiere' : '' ?>">
<?php if ($premiere): ?>
  <div id="curtain" aria-hidden="true"><span>MUSÉE · 2046</span></div>
<?php endif; ?>

  <div class="scene" aria-hidden="true" style="--an: <?= round($t, 3) ?>">
    <div class="dust d1" style="box-shadow: <?= etoiles(220, 2046) ?>"></div>
    <div class="dust d2" style="box-shadow: <?= etoiles(70, 2006) ?>"></div>
    <div class="obj">
      <div class="obj-fade">
        <div class="obj-scroll">
          <div class="ring r1"></div><div class="ring r2"></div><div class="ring r3"></div>
        </div>
        <div class="core"></div>
        <?= cage($t) ?>
      </div>
    </div>
  </div>
  <div class="veil" aria-hidden="true"></div>

  <a class="skip" href="<?= e(lien([], 'salles')) ?>">Aller directement aux salles</a>

  <nav aria-label="Navigation principale">
    <a class="brand" href="<?= e(lien([], 'top')) ?>">Musée 2046</a>
    <div class="nav-links">
      <a href="<?= e(lien([], 'manifeste')) ?>">Manifeste</a>
      <a href="<?= e(lien([], 'frise')) ?>">Frise</a>
      <a href="<?= e(lien([], 'salles')) ?>">Salles</a>
      <p class="progress"><span><?= count($vues) ?></span>/<span><?= $total ?></span> vues</p>
      <?php $labelTheme = $theme === 'light' ? 'Passer en mode sombre' : 'Passer en mode clair'; ?>
      <a class="tool theme-btn" href="<?= e(lienAction('theme')) ?>" aria-label="<?= $labelTheme ?>" title="<?= $labelTheme ?>">
        <svg class="moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 14.5A8 8 0 1 1 9.5 4a6.5 6.5 0 0 0 10.5 10.5z" fill="currentColor"/></svg>
        <svg class="sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4.2" fill="currentColor"/><g stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 2.5v2.2M12 19.3v2.2M2.5 12h2.2M19.3 12h2.2M5.3 5.3l1.6 1.6M17.1 17.1l1.6 1.6M5.3 18.7l1.6-1.6M17.1 6.9l1.6-1.6"/></g></svg>
      </a>
      <?php $labelTaille = $grand ? 'Taille de texte normale' : 'Agrandir le texte'; ?>
      <a class="tool<?= $grand ? ' on' : '' ?>" href="<?= e(lienAction('texte')) ?>" title="<?= $labelTaille ?>">
        <span aria-hidden="true">A<span class="big-a">A</span></span>
        <span class="sr"><?= $labelTaille ?></span>
      </a>
    </div>
  </nav>

  <main id="top">
    <header class="hero">
      <small>Nuit de l'Info 2026 · Un voyage entre 2006 et 2046</small>
      <h1><span><i>Musée des</i></span><span><i>Réussites</i></span><span><i>de l’Humanité</i></span></h1>
      <p>Quarante ans d’idées devenues réalité : celles que l’histoire a déjà retenues, et celles que nous avons rapportées de 2046. Entrez, la lumière suivra vos pas.</p>
      <div class="cta">
        <a class="btn btn-solid" href="<?= e(lien(['piece' => 0, 'visite' => 1], 'p-0')) ?>">Commencer la visite guidée</a>
        <a class="btn" href="<?= e(lien([], 'frise')) ?>">Voyager dans le temps</a>
      </div>
    </header>

    <section class="manifest" id="manifeste">
      <p>Chaque salle conserve une victoire collective. <em>Pas des machines, des promesses tenues.</em></p>
      <div class="stats">
        <?php foreach ([[40, 'années d’histoire'], [count(SALLES), 'salles à explorer'], [$nPasse, 'faits historiques'], [$total - $nPasse, 'souvenirs du futur']] as [$n, $label]): ?>
        <div><strong><span class="sr"><?= $n ?></span><span class="cpt" style="--n: <?= $n ?>" aria-hidden="true"></span></strong><?= $label ?></div>
        <?php endforeach; ?>
      </div>
    </section>

    <section id="frise" class="frise<?= $annee > AUJOURDHUI ? ' is-futur' : '' ?>" style="--t: <?= round($t, 3) ?>" aria-labelledby="friseTitle">
      <div class="frise-head">
        <h2 id="friseTitle">La machine à voyager <i>dans le temps</i></h2>
        <p>Cliquez sur une année de la règle, ou faites glisser le curseur doré puis validez, pour voir ce que l’Humanité savait faire chaque année. À gauche de 2026, l’histoire. À droite, nos souvenirs du futur.</p>
      </div>

      <div class="time-panel">
        <div class="time-readout">
          <p class="time-era"><?= e($epoque['nom']) ?></p>
          <p class="time-year"><?= $annee ?></p>
        </div>
        <div class="time-text">
          <p role="status"><?= e($statut) ?></p>
          <?php if ($derniere): ?>
          <a class="link-btn" href="<?= e(lien(['piece' => $derniere['id']], 'p-' . $derniere['id'])) ?>">Dernière en date : <?= e($derniere['titre']) ?> (<?= $derniere['annee'] ?>)</a>
          <?php endif; ?>
        </div>
        <?php if ($voyage): ?>
          <a id="playBtn" class="btn on" href="<?= e(lien(['voyage' => null], 'frise')) ?>">Mettre en pause</a>
        <?php else: ?>
          <a id="playBtn" class="btn" href="<?= e(lien(['annee' => $annee >= FIN ? DEBUT : $annee, 'voyage' => 1], 'frise')) ?>">Faire le voyage</a>
        <?php endif; ?>
      </div>

      <form class="time-form" action="index.php#frise" method="get">
        <?php if ($filtre): ?><input type="hidden" name="salle" value="<?= e($filtre['id']) ?>"><?php endif; ?>
        <div class="ruler-wrap">
          <div class="ruler">
            <ol class="eras" aria-hidden="true">
              <?php foreach (EPOQUES as $ep): ?>
              <li class="era<?= $ep['de'] >= AUJOURDHUI ? ' era-futur' : '' ?>" style="left: <?= pct($ep['de']) ?>; width: <?= ($ep['a'] - $ep['de']) / (FIN - DEBUT) * 100 ?>%"><span><?= e($ep['nom']) ?></span></li>
              <?php endforeach; ?>
            </ol>
            <div class="ruler-ticks" aria-hidden="true"></div>
            <div class="now" aria-hidden="true"><span>2026, aujourd’hui</span></div>
            <div class="time-cursor" aria-hidden="true" style="left: <?= pct($annee) ?>"></div>
            <ol class="ruler-years" aria-hidden="true">
              <li style="--y:0">2006</li><li style="--y:10">2016</li><li style="--y:20">2026</li><li style="--y:30">2036</li><li style="--y:40">2046</li>
            </ol>

            <ol class="year-hits" aria-hidden="true">
              <?php for ($y = DEBUT; $y <= FIN; $y++): ?>
              <li style="--x: <?= pct($y) ?>"><a tabindex="-1" href="<?= e(lien(['annee' => $y, 'voyage' => null], 'frise')) ?>"><span><?= $y ?></span></a></li>
              <?php endfor; ?>
            </ol>
            <ul class="dots" aria-label="Pièces sur la frise chronologique">
              <?php $parAnnee = [];
              foreach ($toutes as $i => $p):
                $rang = $parAnnee[$p['annee']] = ($parAnnee[$p['annee']] ?? -1) + 1;
                $cls = 'dot' . ($p['futur'] ? ' is-futur' : '') . ($p['annee'] > $annee ? ' is-later' : '') . ($filtre && $filtre['id'] !== $p['salle']['id'] ? ' is-dim' : '');
                $style = sprintf('--x: %s; --lift: %dpx; --room: %s; --i: %d', pct($p['annee']), 26 + (($i + $rang) % 4) * 24, $p['salle']['couleur'], $i); ?>
              <li class="<?= $cls ?>" style="<?= $style ?>">
                <a href="<?= e(lien(['piece' => $p['id']], 'p-' . $p['id'])) ?>" aria-label="<?= e("{$p['annee']}, {$p['titre']} ({$p['salle']['court']})") ?>"></a>
                <span class="tip"><?= e("{$p['annee']}, {$p['titre']}") ?></span>
              </li>
              <?php endforeach; ?>
            </ul>
            <label class="sr" for="timeSlider">Année du voyage</label>
            <input class="time-slider" id="timeSlider" name="annee" type="range" min="<?= DEBUT ?>" max="<?= FIN ?>" step="1" value="<?= $annee ?>">
          </div>
        </div>
        <div class="time-controls">
          <?php if ($annee > DEBUT): ?><a class="btn btn-sm" href="<?= e(lien(['annee' => $annee - 1, 'voyage' => null], 'frise')) ?>" aria-label="Année précédente, <?= $annee - 1 ?>">‹ <?= $annee - 1 ?></a><?php endif; ?>
          <button class="btn btn-sm" type="submit">Aller à l’année du curseur</button>
          <?php if ($annee < FIN): ?><a class="btn btn-sm" href="<?= e(lien(['annee' => $annee + 1, 'voyage' => null], 'frise')) ?>" aria-label="Année suivante, <?= $annee + 1 ?>"><?= $annee + 1 ?> ›</a><?php endif; ?>
          <?php if ($annee !== AUJOURDHUI): ?><a class="btn btn-sm" href="<?= e(lien(['annee' => null, 'voyage' => null], 'frise')) ?>">Revenir en 2026</a><?php endif; ?>
        </div>
      </form>
    </section>

    <section class="salles-head" id="salles-head" aria-labelledby="sallesTitle">
      <h2 id="sallesTitle">Les salles</h2>
      <div class="filters" role="group" aria-label="Filtrer par salle">
        <a class="chip all<?= $filtre ? '' : ' on' ?>" href="<?= e(lien(['salle' => null], 'salles-head')) ?>"<?= $filtre ? '' : ' aria-current="true"' ?>>Toutes les salles</a>
        <?php foreach (SALLES as $s): $on = $filtre && $filtre['id'] === $s['id']; ?>
        <a class="chip<?= $on ? ' on' : '' ?>" style="--room: <?= $s['couleur'] ?>" href="<?= e(lien(['salle' => $s['id']], 'salles-head')) ?>"<?= $on ? ' aria-current="true"' : '' ?>><?= e($s['court']) ?></a>
        <?php endforeach; ?>
      </div>
    </section>

    <div id="salles">
      <?php foreach (SALLES as $s):
        if ($filtre && $filtre['id'] !== $s['id']) continue;
        $pieces = array_filter($toutes, fn($p) => $p['salle']['id'] === $s['id']);
        $passe = count(array_filter($pieces, fn($p) => !$p['futur'])); ?>
      <section class="salle" style="--room: <?= $s['couleur'] ?>" aria-labelledby="salle-<?= $s['id'] ?>">
        <div class="salle-info">
          <h2 id="salle-<?= $s['id'] ?>"><span class="em"><?= e($s['em']) ?></span><?= e($s['nom']) ?></h2>
          <p class="lead"><?= e($s['intro']) ?><br><span class="salle-count"><?= $passe ?> faits historiques, <?= count($pieces) - $passe ?> souvenirs du futur</span></p>
        </div>
        <ul class="pieces">
          <?php foreach ($pieces as $p): $vue = isset($vues[$p['id']]); ?>
          <li>
            <a class="piece<?= $p['futur'] ? ' is-futur' : '' ?><?= $vue ? ' is-seen' : '' ?>" id="p-<?= $p['id'] ?>" href="<?= e(lien(['piece' => $p['id']], 'p-' . $p['id'])) ?>">
              <span class="yr"><?= $p['annee'] ?></span>
              <span>
                <span class="tag"><?= $p['futur'] ? 'Souvenir du futur' : 'Fait historique' ?></span>
                <span class="titre"><?= e($p['titre']) ?><?php if ($vue): ?><span class="seen">Vue</span><?php endif; ?></span>
                <span class="qui"><?= e($p['qui']) ?></span>
                <span class="desc"><?= e($p['desc']) ?></span>
              </span>
            </a>
          </li>
          <?php endforeach; ?>
        </ul>
      </section>
      <?php endforeach; ?>
    </div>
  </main>

  <footer id="fin">
    <p>Le futur se visite aussi à pied.</p>
    <p>Musée des Réussites de l’Humanité · Ouvert de 2006 à 2046 · Imaginé pendant la <a href="https://www.nuitdelinfo.com" target="_blank" rel="noopener">Nuit de l’Info 2026</a></p>
  </footer>

<?php if ($piece):
  $id = $piece['id'];
  $fermer = lien([], 'p-' . $id);
  $garde = ['visite' => $visite ? 1 : null];
  $classesModal = 'modal' . ($piece['futur'] ? ' is-futur' : '') . ($lire ? ' is-lecture' : '');
?>
  <div class="modal-fond">
    <a class="modal-backdrop" href="<?= e($fermer) ?>" tabindex="-1" aria-hidden="true"></a>
    <div class="<?= $classesModal ?>" role="dialog" aria-modal="true" aria-labelledby="modalTitle" style="--room: <?= $piece['salle']['couleur'] ?>">
      <div class="modal-content">
        <div class="modal-top">
          <p class="modal-step"><?= $visite ? 'Visite guidée, pièce ' : 'Pièce ' ?><?= $id + 1 ?> sur <?= $total ?></p>
          <a class="close" href="<?= e($fermer) ?>" aria-label="Fermer la pièce">✕</a>
        </div>
        <p class="modal-meta"><span class="modal-room"><?= $piece['salle']['icone'] ?> <?= e($piece['salle']['nom']) ?></span><span class="modal-tag"><?= $piece['futur'] ? 'Souvenir du futur' : 'Fait historique' ?></span></p>
        <?php $tA = $temps['annee'] ?? null; ?>
        <p class="modal-year"<?= $tA ? sprintf(' style="--d:%.2fs;--l:%.2fs"', $tA[0], $tA[1]) : '' ?>><?= $piece['annee'] ?></p>
        <h2 id="modalTitle"><?= ecrireMots($piece['titre'], $temps['titre'] ?? null) ?></h2>
        <p class="modal-qui"><?= e($piece['qui']) ?></p>
        <p class="modal-desc"><?= ecrireMots($piece['desc'], $temps['desc'] ?? null) ?></p>

        <div class="voice-row">
          <?php if ($lire): ?>
            <a class="btn btn-sm on" href="<?= e(lien(['piece' => $id] + $garde, 'p-' . $id)) ?>">Arrêter la lecture</a>
          <?php else: ?>
            <a class="btn btn-sm" href="<?= e(lien(['piece' => $id, 'lire' => 1] + $garde, 'p-' . $id)) ?>">Écouter la description</a>
          <?php endif; ?>
          <span class="voice-pick" role="group" aria-label="Choix de la voix">
            <span>Voix</span>
            <?php foreach (VOIX as $code => $nom): ?>
            <a class="chip chip-sm<?= $code === $voix ? ' on' : '' ?>" href="<?= e(lienAction('voix', ['v' => $code])) ?>"<?= $code === $voix ? ' aria-current="true"' : '' ?>><?= e($nom) ?></a>
            <?php endforeach; ?>
          </span>
        </div>
        <?php if ($lire && $audio): ?>
          <audio class="lecteur" src="audio.php?k=<?= e($audio['cle']) ?>" autoplay controls preload="auto">Votre navigateur ne sait pas lire l’audio.</audio>
        <?php endif; ?>
        <?php if ($voixIndispo): ?>
          <p class="voice-note" role="status">La voix n’a pas pu être préparée : le serveur PHP doit pouvoir accéder à Internet (extension cURL ou allow_url_fopen) et écrire dans le dossier <code>cache</code>. Réessayez dans un instant.</p>
        <?php endif; ?>

        <div class="modal-nav">
          <?php if ($id > 0): ?>
            <a class="btn" href="<?= e(lien(['piece' => $id - 1] + $garde, 'p-' . ($id - 1))) ?>" accesskey="p">Pièce précédente</a>
          <?php else: ?>
            <span class="btn" aria-disabled="true">Pièce précédente</span>
          <?php endif; ?>
          <?php if ($id < $total - 1): ?>
            <a class="btn btn-solid" href="<?= e(lien(['piece' => $id + 1] + $garde, 'p-' . ($id + 1))) ?>" accesskey="n" autofocus>Pièce suivante</a>
          <?php else: ?>
            <a class="btn btn-solid" href="<?= e($fermer) ?>" autofocus>Terminer la visite</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>
</body>
</html>
