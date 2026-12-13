<?php
// JSON endpoints for wishlist interactions.
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/catalog.php';
header('Content-Type: application/json');

$me = current_user();
if (!$me) { http_response_code(401); echo json_encode(['error' => 'login']); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }
check_csrf();

$action = $_POST['action'] ?? '';
$pid = $_POST['product_id'] ?? '';
$idx = product_index();

function my_list(int $uid, array $idx): array {
    $st = db()->prepare('SELECT product_id, priority FROM wishlist WHERE user_id = ? ORDER BY priority, created_at');
    $st->execute([$uid]);
    $out = [];
    foreach ($st->fetchAll() as $r) if (isset($idx[$r['product_id']]))
        $out[] = $idx[$r['product_id']] + ['priority' => (int)$r['priority']];
    return $out;
}

if (in_array($action, ['toggle', 'star'], true) && !isset($idx[$pid])) {
    http_response_code(400); echo json_encode(['error' => t('api.unknown_product')]); exit;
}

if ($action === 'toggle') {
    $del = db()->prepare('DELETE FROM wishlist WHERE user_id = ? AND product_id = ?');
    $del->execute([$me['id'], $pid]);
    $on = false;
    if ($del->rowCount() === 0) {
        $count = db()->prepare('SELECT COUNT(*) FROM wishlist WHERE user_id = ?'); $count->execute([$me['id']]);
        if ((int)$count->fetchColumn() >= 30) { echo json_encode(['error' => t('api.max_wishes')]); exit; }
        db()->prepare('INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)')->execute([$me['id'], $pid]);
        $on = true;
    }
    echo json_encode(['on' => $on, 'list' => my_list((int)$me['id'], $idx)]);
} elseif ($action === 'star') {
    db()->prepare('UPDATE wishlist SET priority = IF(priority = 1, 2, 1) WHERE user_id = ? AND product_id = ?')->execute([$me['id'], $pid]);
    echo json_encode(['list' => my_list((int)$me['id'], $idx)]);
} elseif ($action === 'list') {
    echo json_encode(['list' => my_list((int)$me['id'], $idx)]);
} else {
    http_response_code(400); echo json_encode(['error' => t('api.unknown_action')]);
}
