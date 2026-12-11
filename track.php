<?php
require 'lib.php';

$s = null;
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $q = db()->prepare('SELECT s.*, p.name AS program, p.schedule FROM students s JOIN programs p ON p.id = s.program_id
                        WHERE s.ref_code = ? AND s.email = ?');
    $q->execute([strtoupper(trim($_POST['ref'] ?? '')), strtolower(trim($_POST['email'] ?? ''))]);
    $s = $q->fetch();
    if (!$s) {
        $msg = 'We could not find a match. Check the reference code and email.';
    } else {
        $tests = db()->prepare('SELECT * FROM belt_tests WHERE student_id = ? ORDER BY test_date DESC');
        $tests->execute([$s['id']]);
        $tests = $tests->fetchAll();
        $pay = db()->prepare('SELECT * FROM payments WHERE student_id = ? ORDER BY paid_on DESC');
        $pay->execute([$s['id']]);
        $pay = $pay->fetchAll();
    }
}

page_head('Track progress', 'public');
?>
<header class="nav">
  <a class="brand" href="index.php"><?= crest() ?><span>Generals <em>Taekwondo</em></span></a>
  <nav aria-label="Main"><a href="index.php">Home</a><?= parent_nav() ?></nav>
</header>

<main id="main" class="narrow">
  <h1 class="sec">Track your child's <span class="gold">progress</span></h1>

  <?php if (!$s): ?>
    <form class="panel" method="post">
      <?= csrf_field() ?>
      <?php if ($msg): ?><div class="alert" role="alert"><?= h($msg) ?></div><?php endif; ?>
      <label>Reference code
        <input name="ref" placeholder="GTG-XXXXXX" required autocomplete="off">
      </label>
      <label>Parent email
        <input name="email" type="email" required autocomplete="email">
      </label>
      <button class="btn btn-red btn-block" type="submit">View progress</button>
    </form>
  <?php else: ?>
    <div class="panel">
      <p class="eyebrow"><?= h($s['ref_code']) ?></p>
      <h2 class="name"><?= h($s['child_name']) ?></h2>
      <p class="muted"><?= h($s['program']) ?> · <?= h($s['schedule']) ?></p>
      <div class="facts">
        <div><span>Status</span><strong class="badge b-<?= h($s['status']) ?>"><?= h(ucfirst($s['status'])) ?></strong></div>
        <div><span>Current belt</span><strong><span class="belt belt-<?= h(strtolower($s['belt'])) ?>"></span> <?= h($s['belt']) ?></strong></div>
        <div><span>Trial</span><strong><?= h(date('M j', strtotime($s['trial_start']))) ?> – <?= h(date('M j, Y', strtotime(trial_end($s['trial_start'])))) ?></strong></div>
      </div>
    </div>

    <h3 class="sub">Belt test results</h3>
    <?php if (!$tests): ?><p class="muted">No belt tests yet.</p><?php else: ?>
      <div class="tablewrap"><table>
        <thead><tr><th>Date</th><th>Test</th><th>Result</th><th>Coach remarks</th></tr></thead>
        <tbody><?php foreach ($tests as $t): ?>
          <tr><td><?= h($t['test_date']) ?></td><td><?= h($t['from_belt']) ?> → <?= h($t['to_belt']) ?></td>
              <td><span class="badge b-<?= $t['result'] === 'passed' ? 'enrolled' : 'declined' ?>"><?= h(ucfirst($t['result'])) ?></span></td>
              <td><?= h($t['remarks']) ?></td></tr>
        <?php endforeach; ?></tbody>
      </table></div>
    <?php endif; ?>

    <h3 class="sub">Payments</h3>
    <?php if (!$pay): ?><p class="muted">No payments recorded yet.</p><?php else: ?>
      <div class="tablewrap"><table>
        <thead><tr><th>Date</th><th>For</th><th>Method</th><th class="num">Amount</th></tr></thead>
        <tbody><?php foreach ($pay as $p): ?>
          <tr><td><?= h($p['paid_on']) ?></td><td><?= h(ucfirst($p['kind'])) ?></td><td><?= h(ucfirst($p['method'])) ?></td><td class="num"><?= peso($p['amount']) ?></td></tr>
        <?php endforeach; ?></tbody>
      </table></div>
    <?php endif; ?>
    <p><a class="btn btn-ghost" href="track.php">Look up another student</a></p>
  <?php endif; ?>
</main>
<?php page_foot();
