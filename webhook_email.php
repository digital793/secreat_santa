<?php
// Bounce / spam-complaint reports from your email provider: POST webhook_email.php?key=<webhook_secret>
// Accepts JSON {"email": "...", "type": "bounce"|"complaint"} (or a list of them), or the same as form fields.
// Addresses reported here are never emailed again (Site → Email lists them; you can remove them there).
require __DIR__ . '/inc/bootstrap.php';
header('Content-Type: text/plain; charset=utf-8');

$secret = (string)($CONFIG['webhook_secret'] ?? '');
if ($secret === '' || !hash_equals($secret, (string)($_GET['key'] ?? ''))) { http_response_code(403); exit('forbidden'); }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('POST only'); }

$body = json_decode((string)file_get_contents('php://input'), true);
$items = is_array($body) ? (isset($body['email']) ? [$body] : $body) : [$_POST];
$n = 0;
foreach (array_slice($items, 0, 500) as $it) {
    if (!is_array($it)) continue;
    $email = normalize_email((string)($it['email'] ?? ''));
    $type = strtolower((string)($it['type'] ?? 'bounce'));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) continue;
    $reason = str_contains($type, 'complain') || str_contains($type, 'spam') ? 'complained' : 'bounced';
    suppress_email($email, $reason, 'webhook: ' . clean_text((string)($it['detail'] ?? $type), 200));
    // Stop anything still waiting for that address.
    db()->prepare("UPDATE email_outbox SET status = 'suppressed', last_error = ? WHERE to_email = ? AND status = 'queued'")->execute([$reason, $email]);
    $n++;
}
echo "ok $n";
