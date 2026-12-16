<?php
/* API texte (colonnes separees par tabulation) pour l'application Java. */
require __DIR__ . '/sync.php';
header('Content-Type: text/plain; charset=utf-8');
$pass = cfg('ADMIN_PASS');
if ($pass === '' || !isset($_SERVER['PHP_AUTH_PW']) || !hash_equals($pass, $_SERVER['PHP_AUTH_PW'])) {
    http_response_code(401); exit("M\tMot de passe incorrect\n");
}
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SERVER['HTTP_X_API'])) { http_response_code(403); exit; }
    if (($_POST['do'] ?? '') === 'import') {
        touch(askFile());
        $msg = 'Liste demandee a la pointeuse, actualisez dans 30 s';
    } else {
        try { $msg = act($_POST) . ' commande(s) en attente'; }
        catch (Throwable $e) { $msg = 'Action impossible : ' . clean($e->getMessage()); }
    }
}

/* Liste recue de la pointeuse (sans base), completee par la base si elle repond. */
$users = deviceUsers();
$fps = array();
foreach (deviceFingers() as $pin => $f) $fps[$pin] = count($f);
try {
    $db = array();
    foreach (sb('GET', 'pt_users?order=pin.asc&limit=1000') as $u) $users[$u['pin']] = $u['name'];
    foreach (sb('GET', 'pt_fingers?select=pin&limit=10000') as $f) $db[$f['pin']] = ($db[$f['pin']] ?? 0) + 1;
    foreach ($db as $pin => $n) $fps[$pin] = max($fps[$pin] ?? 0, $n);
} catch (Throwable $e) { error_log('API base indisponible: ' . $e->getMessage()); }

if (!$users && $msg === '') $msg = 'En attente de la pointeuse, actualisez dans 30 s';
if ($msg !== '') echo "M\t$msg\n";
foreach (allSns() as $sn) echo "S\t$sn\t" . ($sn === mainSn() ? 1 : 0) . "\n";
ksort($users);
foreach ($users as $pin => $name) echo "U\t$pin\t" . clean($name) . "\t" . ($fps[$pin] ?? 0) . "\n";
