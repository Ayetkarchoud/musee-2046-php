<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';

$cle = (string) ($_GET['k'] ?? '');
$fichier = DOSSIER_AUDIO . "/$cle.mp3";
if (!preg_match('/^[a-f0-9]{32}$/', $cle) || !is_file($fichier)) {
    http_response_code(404);
    exit('Audio introuvable');
}
$taille = filesize($fichier);
header('Content-Type: audio/mpeg');
header('Cache-Control: public, max-age=31536000, immutable');
header('Accept-Ranges: bytes');

if (isset($_SERVER['HTTP_RANGE']) && preg_match('/bytes=(\d*)-(\d*)/', $_SERVER['HTTP_RANGE'], $m)) {
    $debut = $m[1] === '' ? max(0, $taille - (int) $m[2]) : (int) $m[1];
    $fin = ($m[1] !== '' && $m[2] !== '') ? min((int) $m[2], $taille - 1) : $taille - 1;
    if ($debut > $fin || $debut >= $taille) {
        http_response_code(416);
        header("Content-Range: bytes */$taille");
        exit;
    }
    http_response_code(206);
    header("Content-Range: bytes $debut-$fin/$taille");
    header('Content-Length: ' . ($fin - $debut + 1));
    $f = fopen($fichier, 'rb');
    fseek($f, $debut);
    echo fread($f, $fin - $debut + 1);
    fclose($f);
    exit;
}
header("Content-Length: $taille");
readfile($fichier);
