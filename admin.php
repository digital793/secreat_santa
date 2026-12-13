<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
$me = require_admin();
$pdo = db();

/**
 * Draw names: shuffle active users and give each one to the next in a single loop.
 * Guarantees: nobody gets themselves, every person gives exactly once and receives exactly once.
 * The DB's UNIQUE(giver_id) and UNIQUE(receiver_id) constraints enforce it a second time.
 */
function draw_names(PDO $pdo): int {
    $ids = $pdo->query('SELECT id FROM users WHERE active = 1')->fetchAll(PDO::FETCH_COLUMN);
    $n = count($ids);
    if ($n < 2) throw new RuntimeException('Need at least 2 active participants.');
    // Fisher–Yates with a cryptographic RNG
    for ($i = $n - 1; $i > 0; $i--) { $j = random_int(0, $i); [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]]; }
    $pdo->beginTransaction();
    try {
        $pdo->exec('DELETE FROM assignments');
        $ins = $pdo->prepare('INSERT INTO assignments (giver_id, receiver_id) VALUES (?, ?)');
        for ($i = 0; $i < $n; $i++) $ins->execute([$ids[$i], $ids[($i + 1) % $n]]);
        $pdo->commit();
    } catch (Throwable $t) { $pdo->rollBack(); throw $t; }
    return $n;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $a = $_POST['action'] ?? '';
    $uid = (int)($_POST['uid'] ?? 0);
    try {
        // Only the site owner may change, reset or delete the site owner's account.
        if ($uid && in_array($a, ['toggle_active', 'toggle_admin', 'reset_pw', 'delete'], true) && !is_superadmin($me)) {
            $st = $pdo->prepare('SELECT is_superadmin FROM users WHERE id = ?'); $st->execute([$uid]);
            if ((int)$st->fetchColumn() === 1) throw new RuntimeException("Only the site owner can change the site owner's account.");
        }
        switch ($a) {
            case 'settings':
                $g = $_POST['gift_date'] ?? ''; $r = $_POST['reveal_date'] ?? '';
                if (!strtotime($g) || !strtotime($r)) throw new RuntimeException('Please pick valid dates.');
                if (strtotime($r) > strtotime($g)) throw new RuntimeException('Reveal time must be on or before the gift day.');
                set_setting('gift_date', $g); set_setting('reveal_date', $r);
                set_setting('registration_open', isset($_POST['registration_open']) ? '1' : '0');
                flash('Settings saved ✅'); break;
            case 'reveal_now':
                set_setting('reveal_date', date('Y-m-d\TH:i')); flash('Names are now revealed to everyone 🎉'); break;
            case 'draw':
                $n = draw_names($pdo); flash("🎲 Names drawn for $n participants — every person has exactly one giftee."); break;
            case 'clear':
                $pdo->exec('DELETE FROM assignments'); flash('All assignments cleared.'); break;
            case 'add_user':
                $name = trim($_POST['name'] ?? ''); $email = strtolower(trim($_POST['email'] ?? '')); $pw = $_POST['password'] ?? '';
                if (!$name || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pw) < PASSWORD_MIN) throw new RuntimeException('Name, valid email and ' . PASSWORD_MIN . '+ char password required.');
                if (!email_allowed($email)) throw new RuntimeException('Only @' . allowed_domain() . ' emails can be added.');
                $pdo->prepare('INSERT INTO users (name,email,password_hash) VALUES (?,?,?)')->execute([$name, $email, password_hash($pw, PASSWORD_DEFAULT)]);
                flash("User $name added."); break;
            case 'toggle_active':
                if ($uid === (int)$me['id']) throw new RuntimeException("You can't disable yourself.");
                $pdo->prepare('UPDATE users SET active = 1 - active WHERE id = ?')->execute([$uid]);
                flash('User status updated. Re-draw names if they were already assigned.'); break;
            case 'toggle_admin':
                if ($uid === (int)$me['id']) throw new RuntimeException("You can't change your own admin role.");
                $pdo->prepare('UPDATE users SET is_admin = 1 - is_admin WHERE id = ?')->execute([$uid]);
                flash('Role updated.'); break;
            case 'reset_pw':
                $pw = $_POST['password'] ?? '';
                if (strlen($pw) < PASSWORD_MIN) throw new RuntimeException('Password must be ' . PASSWORD_MIN . '+ characters.');
                $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($pw, PASSWORD_DEFAULT), $uid]);
                flash('Password reset.'); break;
            case 'delete':
                if ($uid === (int)$me['id']) throw new RuntimeException("You can't delete yourself.");
                $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$uid]);
                flash('User deleted. Re-draw names to keep the chain complete.', 'warn'); break;
        }
    } catch (PDOException $ex) {
        flash($ex->getCode() == 23000 ? 'That email already exists.' : 'Database error: ' . $ex->getMessage(), 'err');
    } catch (Throwable $ex) { flash($ex->getMessage(), 'err'); }
    header('Location: admin.php' . (isset($_POST['tab']) ? '#' . $_POST['tab'] : '')); exit;
}

$users = $pdo->query('SELECT u.*, (SELECT COUNT(*) FROM wishlist w WHERE w.user_id = u.id) wc,
    (SELECT r.name FROM assignments a JOIN users r ON r.id = a.receiver_id WHERE a.giver_id = u.id) giftee
    FROM users u ORDER BY u.created_at')->fetchAll();
$active = array_filter($users, fn($u) => $u['active']);
$assigned = (int)$pdo->query('SELECT COUNT(*) FROM assignments')->fetchColumn();
$unassigned = count(array_filter($active, fn($u) => !$u['giftee']));
$toLocal = fn($v) => $v ? date('Y-m-d\TH:i', strtotime($v)) : '';

page_head('Admin', $me, 'admin');
?>
<section class="welcome"><h1>🛠️ <span class="grad">Santa's Control Room</span></h1></section>

<div class="stats">
  <?php $withWishes = count(array_filter($active, fn($u) => $u['wc'] > 0)); ?>
  <div class="glass stat"><b><?= count($users) ?></b><span>Total users</span></div>
  <div class="glass stat"><b><?= count($active) ?></b><span>Active participants</span></div>
  <div class="glass stat"><b><?= $withWishes ?>/<?= count($active) ?></b><span>Made a wishlist</span></div>
  <div class="glass stat"><b><?= $assigned ?></b><span>Assigned pairs</span></div>
</div>

<?php if ($assigned && $unassigned): ?>
  <div class="alert warn">⚠️ <?= $unassigned ?> active participant(s) have no giftee (joined or changed after the draw). Re-draw names to include everyone.</div>
<?php endif; ?>

<div class="grid-2">
  <section class="glass" id="dates">
    <h2>📅 Gift Day & Reveal</h2>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="settings"><input type="hidden" name="tab" value="dates">
      <label>🎁 Gift day<input type="datetime-local" name="gift_date" value="<?= e($toLocal(setting('gift_date'))) ?>" required></label>
      <label>🔓 Reveal giftee names at<input type="datetime-local" name="reveal_date" value="<?= e($toLocal(setting('reveal_date'))) ?>" required></label>
      <label class="check"><input type="checkbox" name="registration_open" <?= setting('registration_open','1')==='1'?'checked':'' ?>> Allow new registrations</label>
      <button class="btn primary">Save settings</button>
    </form>
    <form method="post" onsubmit="return confirm('Reveal all names right now?')"><?= csrf_field() ?><input type="hidden" name="action" value="reveal_now">
      <button class="btn ghost">⚡ Reveal now</button></form>
    <p class="muted small">Server time: <?= date('d M Y, h:i A') ?> (<?= date_default_timezone_get() ?>)</p>
  </section>

  <section class="glass" id="draw">
    <h2>🎲 Draw Names</h2>
    <p class="muted">Shuffles all <b><?= count($active) ?></b> active users into one gifting loop — no one gets themselves, no one gives or receives twice.</p>
    <div class="row">
      <form method="post" onsubmit="return confirm('<?= $assigned ? 'This replaces the current draw. Continue?' : 'Draw names now?' ?>')"><?= csrf_field() ?><input type="hidden" name="action" value="draw">
        <button class="btn primary glow">🎲 <?= $assigned ? 'Re-draw' : 'Draw' ?> names</button></form>
      <?php if ($assigned): ?><form method="post" onsubmit="return confirm('Clear all assignments?')"><?= csrf_field() ?><input type="hidden" name="action" value="clear">
        <button class="btn ghost">Clear</button></form><?php endif; ?>
    </div>
    <?php if ($assigned): ?>
      <?php $rev = is_revealed(); ?>
      <details class="spoiler"><summary><span class="pairs-head"><span class="ptitle">Show pairings</span>
        <span class="pill"><?= $rev ? 'Revealed' : 'Hidden until ' . e(setting('reveal_date') ? date('d M Y, h:i A', strtotime(setting('reveal_date'))) : 'a reveal date is set') ?></span></span></summary>
      <ul class="pairs">
        <?php foreach ($users as $u) if ($u['giftee']): ?>
          <li><span class="giver"><?= e($u['name']) ?></span><span class="arrow">→</span>
            <?php if ($rev): ?><span class="giftee"><?= e($u['giftee']) ?></span>
            <?php else: /* real name is never sent to the browser before the reveal */ ?><span class="giftee masked" title="Hidden until the reveal date">Hidden name</span><?php endif; ?>
          </li>
        <?php endif; ?>
      </ul>
      </details>
    <?php endif; ?>
  </section>
</div>

<section class="glass" id="users">
  <h2>👥 User Management <span class="pill"><?= count($users) ?> users · <?= count($active) ?> active</span></h2>
  <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="add_user"><input type="hidden" name="tab" value="users">
    <input name="name" placeholder="Name" required><input type="email" name="email" placeholder="Email" required>
    <input name="password" placeholder="Temp password" required minlength="<?= PASSWORD_MIN ?>"><button class="btn primary">+ Add user</button>
  </form>
  <div class="table-wrap"><table>
    <thead><tr><th>User</th><th>Email</th><th>Wishes</th><th>Status</th><th>Role</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($users as $u): ?>
      <tr class="<?= $u['active'] ? '' : 'dim' ?>">
        <td><span class="avatar sm" style="background:<?= avatar_color($u['name']) ?>"><?= e(initials($u['name'])) ?></span> <?= e($u['name']) ?></td>
        <td><?= e($u['email']) ?></td>
        <td><?= (int)$u['wc'] ?></td>
        <td><span class="pill <?= $u['active'] ? 'ok' : 'off' ?>"><?= $u['active'] ? 'Active' : 'Disabled' ?></span></td>
        <td><?= $u['is_admin'] ? '👑 Admin' : 'Member' ?></td>
        <td class="actions">
          <?php foreach (['toggle_active' => $u['active'] ? 'Disable' : 'Enable', 'toggle_admin' => $u['is_admin'] ? 'Make member' : 'Make admin'] as $act => $label): ?>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="tab" value="users"><input type="hidden" name="action" value="<?= $act ?>"><input type="hidden" name="uid" value="<?= $u['id'] ?>"><button class="btn ghost xs"><?= $label ?></button></form>
          <?php endforeach; ?>
          <form method="post" data-name="<?= e($u['name']) ?>" onsubmit="const p=prompt('New password for ' + this.dataset.name + ' (min <?= PASSWORD_MIN ?>):'); if(!p) return false; this.password.value=p;"><?= csrf_field() ?><input type="hidden" name="tab" value="users"><input type="hidden" name="action" value="reset_pw"><input type="hidden" name="uid" value="<?= $u['id'] ?>"><input type="hidden" name="password"><button class="btn ghost xs">Reset PW</button></form>
          <form method="post" data-name="<?= e($u['name']) ?>" onsubmit="return confirm('Delete ' + this.dataset.name + ' permanently?')"><?= csrf_field() ?><input type="hidden" name="tab" value="users"><input type="hidden" name="action" value="delete"><input type="hidden" name="uid" value="<?= $u['id'] ?>"><button class="btn danger xs">Delete</button></form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>
<?php page_foot();
