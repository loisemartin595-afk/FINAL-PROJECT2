<?php
require 'lib.php';
$u = require_user();

$msg = '';
$err = '';
// Link an earlier guest enrollment to this account (reference code + same email).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['link'])) {
    check_csrf();
    $q = db()->prepare('UPDATE students SET user_id = ? WHERE ref_code = ? AND email = ? AND user_id IS NULL');
    $q->execute([$u['id'], strtoupper(trim($_POST['ref'] ?? '')), $u['email']]);
    if ($q->rowCount()) $msg = 'Student added to your account.';
    else $err = 'No match. The code must belong to a guest enrollment made with ' . $u['email'] . '.';
}

$kids = db()->prepare('SELECT s.*, p.name AS program, p.schedule FROM students s JOIN programs p ON p.id = s.program_id
                       WHERE s.user_id = ? ORDER BY s.created_at DESC');
$kids->execute([$u['id']]);
$kids = $kids->fetchAll();

$tq = db()->prepare('SELECT * FROM belt_tests WHERE student_id = ? ORDER BY test_date DESC, id DESC LIMIT 3');
$pq = db()->prepare('SELECT COALESCE(SUM(amount),0) FROM payments WHERE student_id = ?');

page_head('My children', 'public');
?>
<header class="nav">
  <a class="brand" href="index.php"><?= crest() ?><span>Generals <em>Taekwondo</em></span></a>
  <nav aria-label="Main"><a href="index.php">Home</a><?= parent_nav() ?></nav>
</header>

<main id="main" class="narrow">
  <p class="eyebrow">Signed in as <?= h($u['username']) ?></p>
  <h1 class="sec">My <span class="gold">children</span></h1>
  <?php if ($msg): ?><div class="alert ok" role="status"><?= h($msg) ?></div><?php endif; ?>
  <?php if ($err): ?><div class="alert" role="alert"><?= h($err) ?></div><?php endif; ?>

  <?php if (!$kids): ?>
    <div class="panel"><p class="muted">No students on this account yet.</p></div>
  <?php endif; ?>

  <?php foreach ($kids as $k):
    $tq->execute([$k['id']]); $tests = $tq->fetchAll();
    $pq->execute([$k['id']]); $paid = $pq->fetchColumn(); ?>
    <article class="panel">
      <p class="eyebrow"><?= h($k['ref_code']) ?></p>
      <h2 class="name"><?= h($k['child_name']) ?></h2>
      <p class="muted"><?= h($k['program']) ?> · <?= h($k['schedule']) ?></p>
      <div class="facts">
        <div><span>Status</span><strong class="badge b-<?= h($k['status']) ?>"><?= h(ucfirst($k['status'])) ?></strong></div>
        <div><span>Belt</span><strong><span class="belt belt-<?= h(strtolower($k['belt'])) ?>"></span> <?= h($k['belt']) ?></strong></div>
        <div><span>Trial</span><strong><?= h(date('M j', strtotime($k['trial_start']))) ?> – <?= h(date('M j', strtotime(trial_end($k['trial_start'])))) ?></strong></div>
        <div><span>Paid so far</span><strong><?= peso($paid) ?></strong></div>
      </div>
      <?php if ($tests): ?>
        <h3 class="sub">Recent belt tests</h3>
        <div class="tablewrap"><table>
          <thead><tr><th>Date</th><th>Test</th><th>Result</th><th>Coach remarks</th></tr></thead>
          <tbody><?php foreach ($tests as $t): ?>
            <tr><td><?= h($t['test_date']) ?></td><td><?= h($t['from_belt']) ?> → <?= h($t['to_belt']) ?></td>
                <td><span class="badge b-<?= $t['result'] === 'passed' ? 'enrolled' : 'declined' ?>"><?= h(ucfirst($t['result'])) ?></span></td>
                <td><?= h($t['remarks']) ?></td></tr>
          <?php endforeach; ?></tbody>
        </table></div>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>

  <p><a class="btn btn-red" href="index.php#enroll">Enroll another child</a></p>

  <details class="panel add">
    <summary>Already enrolled as a guest? Add that student</summary>
    <form method="post" class="row-form">
      <?= csrf_field() ?>
      <label>Reference code <input name="ref" placeholder="GTG-XXXXXX" required autocomplete="off"></label>
      <button class="btn btn-gold" name="link" value="1" type="submit">Add</button>
    </form>
  </details>
</main>
<?php page_foot();
