<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/catalog.php';
require __DIR__ . '/inc/layout.php';
$me = require_login();
$idx = product_index();

function wishlist_of(int $uid): array {
    $st = db()->prepare('SELECT product_id, priority FROM wishlist WHERE user_id = ? ORDER BY priority, created_at');
    $st->execute([$uid]);
    return $st->fetchAll();
}

$giftDate   = setting('gift_date');
$revealDate = setting('reveal_date');
$revealed   = is_revealed();
$isAdmin = !empty($me['is_admin']);
// Until groups arrive (Phase 3), gifts are bought for the site's default country; your own list uses your shopping country.
$giftCountry = country_code(site_setting('default_country')) ?: 'IN';
$giftCurrency = country_currency($giftCountry);
$myCurrency = country_currency(user_country($me));

$st = db()->prepare('SELECT a.receiver_id, u.name FROM assignments a JOIN users u ON u.id = a.receiver_id WHERE a.giver_id = ?');
$st->execute([$me['id']]);
$assign = $st->fetch();

$myList = wishlist_of((int)$me['id']);
$users = db()->query('SELECT u.id, u.name, COUNT(w.id) AS wc FROM users u LEFT JOIN wishlist w ON w.user_id = u.id WHERE u.active = 1 GROUP BY u.id ORDER BY u.name')->fetchAll();

page_head('Dashboard', $me, 'dash');
?>
<section class="welcome">
  <h1>Hey <span class="grad"><?= e(explode(' ', $me['name'])[0]) ?></span></h1>
  <p class="muted">The elves are busy. Here's what's happening in the workshop.</p>
</section>

<section class="glass countdown-card float-in">
  <div class="cd-label"><?= icon('calendar') ?> Gift Day Countdown</div>
  <?php if ($giftDate): ?>
    <div class="countdown" data-countdown="<?= strtotime($giftDate) * 1000 ?>" data-done="🎉 It's Gift Day! Go spread the joy!">
      <div><b data-u="d">00</b><span>Days</span></div>
      <div><b data-u="h">00</b><span>Hours</span></div>
      <div><b data-u="m">00</b><span>Minutes</span></div>
      <div><b data-u="s">00</b><span>Seconds</span></div>
    </div>
    <div class="muted center"><?= e(date('l, d M Y · h:i A', strtotime($giftDate))) ?></div>
  <?php else: ?><p class="center muted">The admin hasn't set the gift day yet.</p><?php endif; ?>
</section>

<div class="grid-2">
  <section class="glass assign-card float-in" style="animation-delay:.1s">
    <h2><?= icon('target','h-ic') ?> Your Secret Giftee</h2>
    <?php if (!$assign): ?>
      <div class="mystery">
        <div class="sealed"><span class="seal"><?= icon('gift') ?></span><span class="lines"><i></i><i></i><i></i></span></div>
        <p class="big">Names haven't been drawn yet</p>
        <p class="muted small">You'll see who you're gifting once the admin runs the draw.</p></div>
    <?php elseif (!$revealed): ?>
      <div class="mystery">
        <div class="sealed"><span class="seal"><?= icon('lock') ?></span><span class="lines"><i></i><i></i><i></i></span></div>
        <?php if (!$revealDate): ?>
        <p class="big">Names are drawn</p>
        <p class="muted small">The admin hasn't set the reveal date yet.</p>
        <?php else: ?>
        <p class="big">Name revealed in</p>
        <div class="countdown sm" data-countdown="<?= strtotime((string)$revealDate) * 1000 ?>" data-reload="1">
          <div><b data-u="d">00</b><span>D</span></div><div><b data-u="h">00</b><span>H</span></div>
          <div><b data-u="m">00</b><span>M</span></div><div><b data-u="s">00</b><span>S</span></div>
        </div>
        <?php endif; ?>
        <p class="muted small">But here's a peek at what they wish for.</p>
      </div>
    <?php else: ?>
      <div class="reveal" id="reveal">
        <div class="present" onclick="this.classList.add('open'); burst();">
          <div class="p-lid"></div><div class="p-box"></div>
          <div class="p-name"><span class="avatar xl" style="background:<?= avatar_color($assign['name']) ?>"><?= e(initials($assign['name'])) ?></span><?= e($assign['name']) ?></div>
        </div>
        <p class="muted small center">Tap the present to reveal</p>
      </div>
    <?php endif; ?>

    <?php if ($assign): $rl = wishlist_of((int)$assign['receiver_id']); ?>
      <h3><?= $revealed ? e($assign['name']) . "'s" : 'Their' ?> Wishlist</h3>
      <?php if (!$rl): ?><p class="muted">No wishes added yet. Check back later!</p>
      <?php else: ?><div class="pgrid compact">
        <?php foreach ($rl as $w) if (isset($idx[$w['product_id']])) echo product_card($idx[$w['product_id']], false, false, (int)$w['priority'], buy_link($idx[$w['product_id']], $giftCountry), $giftCurrency); ?>
      </div><?php endif; ?>
    <?php endif; ?>
  </section>

  <section class="glass float-in" style="animation-delay:.2s">
    <div class="row-between"><h2><?= icon('heart','h-ic') ?> My Wishlist</h2><a class="btn primary sm" href="wishlist.php">+ Add wishes</a></div>
    <?php if (!$myList): ?>
      <div class="empty"><div class="empty-ic"><?= icon('bag') ?></div><p>Your wishlist is empty. Visit the Wish Store and tap ♡ on things you love!</p></div>
    <?php else: ?><div class="pgrid compact">
      <?php foreach ($myList as $w) if (isset($idx[$w['product_id']])) echo product_card($idx[$w['product_id']], true, true, (int)$w['priority'], null, $myCurrency); ?>
    </div><?php endif; ?>
  </section>
</div>

<section class="glass float-in" style="animation-delay:.3s">
  <h2><?= icon('users','h-ic') ?> Participants <span class="pill"><?= count($users) ?></span></h2>
  <div class="people">
    <?php foreach ($users as $i => $u): ?>
      <details class="person" style="animation-delay:<?= $i * 0.05 ?>s">
        <summary>
          <span class="avatar" style="background:<?= avatar_color($u['name']) ?>"><?= e(initials($u['name'])) ?></span>
          <span class="pname"><?= e($u['name']) ?><?= $u['id'] == $me['id'] ? ' <em>(you)</em>' : '' ?></span>
          <?php /* Others' wish counts are admin-only: matching a count to your giftee's list would give away who they are. */ ?>
          <?php if ($isAdmin || $u['id'] == $me['id']): ?><span class="pill"><?= (int)$u['wc'] ?> wishes</span><?php endif; ?>
        </summary>
        <?php if ($isAdmin || $u['id'] == $me['id']):
            $ul = wishlist_of((int)$u['id']); ?>
          <?php if ($ul): ?><div class="pgrid compact">
            <?php foreach ($ul as $w) if (isset($idx[$w['product_id']])) echo product_card($idx[$w['product_id']], false, false, (int)$w['priority'], $u['id'] == $me['id'] ? null : buy_link($idx[$w['product_id']], $giftCountry), $giftCurrency); ?>
          </div><?php else: ?><p class="muted small">No wishes yet.</p><?php endif; ?>
        <?php else: ?><p class="muted small"><?= icon('lock','inline') ?> Only the admin can see other people's wishlists.</p><?php endif; ?>
      </details>
    <?php endforeach; ?>
  </div>
</section>
<?php if (!empty($_GET['welcome'])): ?><script>window.addEventListener('load',()=>window.burst&&burst());</script><?php endif; ?>
<?php page_foot();
