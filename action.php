<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';

switch ($_GET['a'] ?? '') {
    case 'theme':
        $actuel = preference('musee-theme', ['dark', 'light'], 'dark');
        enregistrerPreference('musee-theme', $actuel === 'light' ? 'dark' : 'light');
        break;
    case 'texte':
        $actuel = preference('musee-texte', ['normal', 'grand'], 'normal');
        enregistrerPreference('musee-texte', $actuel === 'grand' ? 'normal' : 'grand');
        break;
    case 'voix':
        $v = (string) ($_GET['v'] ?? '');
        if (array_key_exists($v, VOIX)) enregistrerPreference('musee-voix', $v);
        break;
}

$retour = (string) ($_GET['r'] ?? '');
if ($retour === '' || $retour[0] !== '/' || str_starts_with($retour, '//') || str_contains($retour, '\\') || preg_match('/[\r\n]/', $retour)) {
    $retour = 'index.php';
}
header('Location: ' . $retour, true, 303);
exit;
