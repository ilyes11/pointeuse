<?php
/* API texte (colonnes separees par tabulation) pour l'application Java. */
require __DIR__ . '/sync.php';
header('Content-Type: text/plain; charset=utf-8');
$pass = cfg('ADMIN_PASS');
if ($pass === '' || !isset($_SERVER['PHP_AUTH_PW']) || !hash_equals($pass, $_SERVER['PHP_AUTH_PW'])) {
    http_response_code(401); exit("M\tMot de passe incorrect\n");
}
try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!isset($_SERVER['HTTP_X_API'])) { http_response_code(403); exit; }
        echo "M\t" . act($_POST) . " commande(s) en attente\n";
    }
    foreach (allSns() as $sn) echo "S\t$sn\t" . ($sn === mainSn() ? 1 : 0) . "\n";
    $fps = array();
    foreach (sb('GET', 'pt_fingers?select=pin&limit=10000') as $f) $fps[$f['pin']] = ($fps[$f['pin']] ?? 0) + 1;
    foreach (sb('GET', 'pt_users?order=pin.asc&limit=1000') as $u)
        echo "U\t{$u['pin']}\t{$u['name']}\t" . ($fps[$u['pin']] ?? 0) . "\n";
    foreach (sb('GET', 'pt_cmds?select=id,sn,status&order=id.desc&limit=1') as $c)
        echo "C\t{$c['id']}\t{$c['sn']}\t{$c['status']}\n";
} catch (Exception $e) { http_response_code(500); echo "M\t" . clean($e->getMessage()) . "\n"; }
