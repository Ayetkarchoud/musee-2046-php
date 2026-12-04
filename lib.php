<?php
declare(strict_types=1);
require __DIR__ . '/data.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function e($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function toutes(): array
{
    static $toutes = null;
    if ($toutes !== null) return $toutes;
    $toutes = [];
    foreach (SALLES as $s) {
        foreach ($s['pieces'] as $p) {
            $p['salle'] = $s;
            $p['futur'] = $p['annee'] > AUJOURDHUI;
            $toutes[] = $p;
        }
    }
    usort($toutes, fn($a, $b) => [$a['annee'], $a['salle']['id']] <=> [$b['annee'], $b['salle']['id']]);
    foreach ($toutes as $i => &$p) $p['id'] = $i;
    unset($p);
    return $toutes;
}

function salleParId(?string $id): ?array
{
    foreach (SALLES as $s) if ($s['id'] === $id) return $s;
    return null;
}

function pct(float $annee): string
{
    return round(($annee - DEBUT) / (FIN - DEBUT) * 100, 4) . '%';
}

function epoqueDe(int $annee): array
{
    foreach (EPOQUES as $ep) if ($annee >= $ep['de'] && $annee < $ep['a']) return $ep;
    return EPOQUES[count(EPOQUES) - 1];
}

function preference(string $nom, array $permis, string $defaut): string
{
    $v = $_COOKIE[$nom] ?? $defaut;
    return in_array($v, $permis, true) ? $v : $defaut;
}

function enregistrerPreference(string $nom, string $valeur): void
{
    setcookie($nom, $valeur, [
        'expires' => time() + 365 * 24 * 3600,
        'path' => '/',
        'samesite' => 'Lax',
        'httponly' => true,
    ]);
    $_COOKIE[$nom] = $valeur;
}

function vues(): array
{
    return $_SESSION['vues'] ?? [];
}

function marquerVue(int $id): void
{
    $_SESSION['vues'][$id] = true;
}

function lien(array $changements = [], string $ancre = ''): string
{
    global $ETAT;
    $q = array_merge($ETAT ?? [], $changements);
    $q = array_filter($q, fn($v) => $v !== null && $v !== false && $v !== '');
    $url = 'index.php' . ($q ? '?' . http_build_query($q) : '');
    return $url . ($ancre !== '' ? '#' . $ancre : '');
}

function lienAction(string $action, array $extra = []): string
{
    $retour = $_SERVER['REQUEST_URI'] ?? 'index.php';
    return 'action.php?' . http_build_query(['a' => $action] + $extra + ['r' => $retour]);
}

function mots(string $texte): array
{
    preg_match_all('/\S+/u', $texte, $m, PREG_OFFSET_CAPTURE);
    $res = [];
    foreach ($m[0] as [$mot, $octet]) {
        $res[] = ['mot' => $mot, 'debut' => mb_strlen(substr($texte, 0, $octet), 'UTF-8')];
    }
    return $res;
}

// Dossier du cache audio : à côté du code si on peut y écrire, sinon dans le dossier temporaire (hébergeurs en lecture seule).
define('DOSSIER_AUDIO', (is_dir(__DIR__ . '/cache') ? is_writable(__DIR__ . '/cache') : is_writable(__DIR__))
    ? __DIR__ . '/cache'
    : sys_get_temp_dir() . '/musee-cache');

function texteLu(array $p): array
{
    return [
        ['cible' => 'annee', 'texte' => 'En ' . $p['annee'] . '.'],
        ['cible' => 'titre', 'texte' => rtrim($p['titre'], '.') . '.'],
        ['cible' => 'desc',  'texte' => $p['desc']],
    ];
}

function morceaux(string $texte, int $max = 180): array
{
    preg_match_all('/[^.!?]+[.!?]*/u', $texte, $m);
    $res = [];
    foreach ($m[0] as $phrase) {
        $phrase = trim($phrase);
        if ($phrase === '') continue;
        while (mb_strlen($phrase) > $max) {
            $coupe = mb_strrpos(mb_substr($phrase, 0, $max), ' ') ?: $max;
            $res[] = mb_substr($phrase, 0, $coupe);
            $phrase = trim(mb_substr($phrase, $coupe));
        }
        $res[] = $phrase;
    }
    return $res;
}

function telecharger(string $url): ?string
{
    $entetes = "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) Musee2046/1.0\r\nReferer: https://translate.google.com/\r\n";
    if (function_exists('curl_init')) {
        $c = curl_init($url);
        curl_setopt_array($c, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_HTTPHEADER => array_filter(explode("\r\n", $entetes)),
        ]);
        $data = curl_exec($c);
        $code = curl_getinfo($c, CURLINFO_HTTP_CODE);
        curl_close($c);
        if (is_string($data) && $code === 200 && $data !== '') return $data;
    }
    if (ini_get('allow_url_fopen')) {
        $ctx = stream_context_create(['http' => ['header' => $entetes, 'timeout' => 12]]);
        $data = @file_get_contents($url, false, $ctx);
        if (is_string($data) && $data !== '') return $data;
    }
    return null;
}

function audioFiche(array $p, string $voix): ?array
{
    if (!is_dir(DOSSIER_AUDIO) && !@mkdir(DOSSIER_AUDIO, 0775, true)) return null;
    $cle = md5($voix . '|' . json_encode(texteLu($p)));
    $mp3 = DOSSIER_AUDIO . "/$cle.mp3";
    $json = DOSSIER_AUDIO . "/$cle.json";
    if (is_file($mp3) && is_file($json)) {
        return ['fichier' => $mp3, 'cle' => $cle, 'durees' => json_decode((string) file_get_contents($json), true)];
    }

    $audio = '';
    $durees = [];
    foreach (texteLu($p) as $etape) {
        $etapeAudio = '';
        foreach (morceaux($etape['texte']) as $bout) {
            $url = 'https://translate.google.com/translate_tts?' . http_build_query([
                'ie' => 'UTF-8', 'client' => 'tw-ob', 'tl' => $voix, 'q' => $bout,
            ]);
            $son = telecharger($url);
            if ($son === null) return null;
            $etapeAudio .= $son;
        }
        $durees[] = dureeMp3($etapeAudio);
        $audio .= $etapeAudio;
    }
    file_put_contents($mp3, $audio);
    file_put_contents($json, json_encode($durees));
    return ['fichier' => $mp3, 'cle' => $cle, 'durees' => $durees];
}

function dureeMp3(string $data): float
{
    $debits = [

        1 => [0, 32, 40, 48, 56, 64, 80, 96, 112, 128, 160, 192, 224, 256, 320],
        2 => [0, 8, 16, 24, 32, 40, 48, 56, 64, 80, 96, 112, 128, 144, 160],
    ];
    $freqs = [3 => [44100, 48000, 32000], 2 => [22050, 24000, 16000], 0 => [11025, 12000, 8000]];
    $n = strlen($data);
    $i = 0;

    if (substr($data, 0, 3) === 'ID3' && $n > 10) {
        $t = unpack('C4', substr($data, 6, 4));
        $i = 10 + (($t[1] << 21) | ($t[2] << 14) | ($t[3] << 7) | $t[4]);
    }
    $duree = 0.0;
    while ($i + 4 <= $n) {
        $h = unpack('N', substr($data, $i, 4))[1];
        if (($h & 0xFFE00000) !== 0xFFE00000) { $i++; continue; }
        $version = ($h >> 19) & 3;
        $couche = ($h >> 17) & 3;
        $iDebit = ($h >> 12) & 15;
        $iFreq = ($h >> 10) & 3;
        $bourrage = ($h >> 9) & 1;
        if ($version === 1 || $couche !== 1 || $iDebit === 0 || $iDebit === 15 || $iFreq === 3) { $i++; continue; }
        $debit = $debits[$version === 3 ? 1 : 2][$iDebit] * 1000;
        $freq = $freqs[$version][$iFreq];
        $echantillons = $version === 3 ? 1152 : 576;
        $taille = intdiv(($version === 3 ? 144 : 72) * $debit, $freq) + $bourrage;
        if ($taille < 4) { $i++; continue; }
        $duree += $echantillons / $freq;
        $i += $taille;
    }
    return round($duree, 3);
}
