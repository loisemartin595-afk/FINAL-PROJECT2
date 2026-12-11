<?php
require 'lib.php';
require_admin();

$id = (int)($_GET['id'] ?? 0);
$get = function () use ($id) {
    $q = db()->prepare('SELECT s.*, p.name AS program, p.schedule, p.monthly_fee FROM students s JOIN programs p ON p.id = s.program_id WHERE s.id = ?');
    $q->execute([$id]);
    return $q->fetch();
};
$s = $get();
if (!$s) { http_response_code(404); exit('Student not found. <a href="admin.php">Back</a>'); }

$flash = '';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $do = $_POST['do'] ?? '';

    if ($do === 'status' && in_array($_POST['status'] ?? '', ['trial', 'enrolled', 'declined', 'inactive'], true)) {
        $new = $_POST['status'];
        db()->prepare('UPDATE students SET status = ?, enrolled_at = COALESCE(enrolled_at, ?) WHERE id = ?')
            ->execute([$new, $new === 'enrolled' ? date('Y-m-d H:i:s') : null, $id]);
        $flash = 'Status updated to ' . $new . '.';
    }
    elseif ($do === 'gear') {
        db()->prepare('UPDATE students SET uniform_issued = ?, sparring_gear_issued = ? WHERE id = ?')
            ->execute([isset($_POST['uniform']) ? 1 : 0, isset($_POST['sparring']) ? 1 : 0, $id]);
        $flash = 'Gear record saved.';
    }
    elseif ($do === 'notes') {
        $fu = $_POST['follow_up_on'] ?: null;
        db()->prepare('UPDATE students SET notes = ?, follow_up_on = ? WHERE id = ?')
            ->execute([trim($_POST['notes'] ?? ''), $fu, $id]);
        $flash = 'Notes saved.';
    }
    elseif ($do === 'payment') {
        $amt = (float)$_POST['amount'];
        $kinds = ['registration', 'monthly', 'uniform', 'gear', 'other'];
        $methods = ['cash', 'gcash', 'bank', 'other'];
        if ($amt <= 0) $errors[] = 'Enter an amount above zero.';
        if (!in_array($_POST['kind'] ?? '', $kinds, true)) $errors[] = 'Choose what the payment is for.';
        if (!in_array($_POST['method'] ?? '', $methods, true)) $errors[] = 'Choose a payment method.';
        if (!strtotime($_POST['paid_on'] ?? '')) $errors[] = 'Enter the payment date.';
        if (!$errors) {
            db()->prepare('INSERT INTO payments (student_id, amount, kind, method, paid_on, note) VALUES (?,?,?,?,?,?)')
                ->execute([$id, $amt, $_POST['kind'], $_POST['method'], $_POST['paid_on'], trim($_POST['note'] ?? '') ?: null]);
            $flash = 'Payment recorded.';
        }
    }
    elseif ($do === 'test') {
        $to = $_POST['to_belt'] ?? '';
        $res = $_POST['result'] ?? '';
        if (!in_array($to, BELTS, true)) $errors[] = 'Choose the belt being tested for.';
        if (!in_array($res, ['passed', 'failed'], true)) $errors[] = 'Choose a result.';
        if (!strtotime($_POST['test_date'] ?? '')) $errors[] = 'Enter the test date.';
        if (!$errors) {
            $pdo = db();
            $pdo->beginTransaction();
            $pdo->prepare('INSERT INTO belt_tests (student_id, test_date, from_belt, to_belt, result, remarks) VALUES (?,?,?,?,?,?)')
                ->execute([$id, $_POST['test_date'], $s['belt'], $to, $res, trim($_POST['remarks'] ?? '') ?: null]);
            // Belts only move after an official evaluation that was passed.
            if ($res === 'passed') $pdo->prepare('UPDATE students SET belt = ? WHERE id = ?')->execute([$to, $id]);
            $pdo->commit();
            $flash = $res === 'passed' ? "Passed. Belt is now $to." : 'Result recorded.';
        }
    }
    $s = $get();
}

$pay = db()->prepare('SELECT * FROM payments WHERE student_id = ? ORDER BY paid_on DESC, id DESC');
$pay->execute([$id]);
$pay = $pay->fetchAll();
$tests = db()->prepare('SELECT * FROM belt_tests WHERE student_id = ? ORDER BY test_date DESC, id DESC');
$tests->execute([$id]);
$tests = $tests->fetchAll();
$paidTotal = array_sum(array_column($pay, 'amount'));
$trialEnd = trial_end($s['trial_start']);
$decisionDue = $s['status'] === 'trial' && $trialEnd < date('Y-m-d');

page_head($s['child_name'], 'admin');
?>
<header class="nav">
  <a class="brand" href="admin.php"><?= crest() ?><span>Generals <em>Command</em></span></a>
  <nav aria-label="Main"><a href="admin.php">← All students</a></nav>
</header>

<main id="main" class="wide">
  <div class="head-row">
    <div>
      <p class="eyebrow"><?= h($s['ref_code']) ?> · via <?= h($s['source']) ?></p>
      <h1 class="name"><?= h($s['child_name']) ?></h1>
      <p class="muted">Age <?= age_on($s['birth_date']) ?> · <?= h($s['program']) ?> · <?= h($s['schedule']) ?> · <?= peso($s['monthly_fee']) ?>/month</p>
    </div>
    <span class="badge big b-<?= $decisionDue ? 'due' : h($s['status']) ?>"><?= $decisionDue ? 'Decision due' : h(ucfirst($s['status'])) ?></span>
  </div>

  <?php if ($flash): ?><div class="alert ok" role="status"><?= h($flash) ?></div><?php endif; ?>
  <?php if ($errors): ?><div class="alert" role="alert"><ul><?php foreach ($errors as $e) echo '<li>' . h($e) . '</li>'; ?></ul></div><?php endif; ?>

  <div class="cols">
    <section class="panel">
      <h2>Family and trial</h2>
      <dl class="dl">
        <dt>Parent</dt><dd><?= h($s['guardian_name']) ?></dd>
        <dt>Phone</dt><dd><a href="tel:<?= h($s['phone']) ?>"><?= h($s['phone']) ?></a></dd>
        <dt>Email</dt><dd><a href="mailto:<?= h($s['email']) ?>"><?= h($s['email']) ?></a></dd>
        <dt>Trial</dt><dd><?= h(date('M j', strtotime($s['trial_start']))) ?> – <?= h(date('M j, Y', strtotime($trialEnd))) ?></dd>
        <dt>Belt</dt><dd><span class="belt belt-<?= h(strtolower($s['belt'])) ?>"></span> <?= h($s['belt']) ?></dd>
      </dl>
      <form method="post" class="row-form">
        <?= csrf_field() ?><input type="hidden" name="do" value="status">
        <label>Decision
          <select name="status">
            <?php foreach (['trial' => 'In trial', 'enrolled' => 'Enrolled', 'declined' => 'Declined', 'inactive' => 'Inactive'] as $v => $l): ?>
              <option value="<?= $v ?>" <?= $s['status'] === $v ? 'selected' : '' ?>><?= $l ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <button class="btn btn-red" type="submit">Update</button>
      </form>
    </section>

    <section class="panel">
      <h2>Uniform and gear</h2>
      <form method="post">
        <?= csrf_field() ?><input type="hidden" name="do" value="gear">
        <label class="check"><input type="checkbox" name="uniform" <?= $s['uniform_issued'] ? 'checked' : '' ?>> Uniform issued</label>
        <label class="check"><input type="checkbox" name="sparring" <?= $s['sparring_gear_issued'] ? 'checked' : '' ?>> Sparring gear issued (head guard, chest protector, pads)</label>
        <button class="btn btn-gold" type="submit">Save</button>
      </form>
      <h2 class="mt">Follow-up notes</h2>
      <form method="post">
        <?= csrf_field() ?><input type="hidden" name="do" value="notes">
        <label>Follow up on <input type="date" name="follow_up_on" value="<?= h($s['follow_up_on'] ?? '') ?>"></label>
        <label>Notes <textarea name="notes" rows="3"><?= h($s['notes'] ?? '') ?></textarea></label>
        <button class="btn btn-gold" type="submit">Save notes</button>
      </form>
    </section>
  </div>

  <div class="cols">
    <section class="panel">
      <h2>Payments <small class="muted">· <?= peso($paidTotal) ?> received</small></h2>
      <form method="post" class="grid3 compact">
        <?= csrf_field() ?><input type="hidden" name="do" value="payment">
        <label>Amount <input type="number" name="amount" step="0.01" min="0.01" required></label>
        <label>For
          <select name="kind"><option value="registration">Registration</option><option value="monthly" selected>Monthly fee</option><option value="uniform">Uniform</option><option value="gear">Sparring gear</option><option value="other">Other</option></select>
        </label>
        <label>Method
          <select name="method"><option value="cash">Cash</option><option value="gcash">GCash</option><option value="bank">Bank</option><option value="other">Other</option></select>
        </label>
        <label>Date <input type="date" name="paid_on" value="<?= date('Y-m-d') ?>" required></label>
        <label class="span2">Note <input name="note" maxlength="200"></label>
        <button class="btn btn-red" type="submit">Record</button>
      </form>
      <div class="tablewrap"><table>
        <thead><tr><th>Date</th><th>For</th><th>Method</th><th class="num">Amount</th></tr></thead>
        <tbody>
        <?php if (!$pay): ?><tr><td colspan="4" class="empty">Nothing recorded.</td></tr><?php endif; ?>
        <?php foreach ($pay as $p): ?>
          <tr><td><?= h($p['paid_on']) ?></td><td><?= h(ucfirst($p['kind'])) ?></td><td><?= h(ucfirst($p['method'])) ?></td><td class="num"><?= peso($p['amount']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    </section>

    <section class="panel">
      <h2>Belt tests</h2>
      <form method="post" class="grid3 compact">
        <?= csrf_field() ?><input type="hidden" name="do" value="test">
        <label>Testing for
          <select name="to_belt"><?php foreach (BELTS as $b): ?><option <?= $b === $s['belt'] ? 'disabled' : '' ?>><?= $b ?></option><?php endforeach; ?></select>
        </label>
        <label>Result
          <select name="result"><option value="passed">Passed</option><option value="failed">Not yet</option></select>
        </label>
        <label>Date <input type="date" name="test_date" value="<?= date('Y-m-d') ?>" required></label>
        <label class="span2">Coach remarks <input name="remarks" maxlength="255"></label>
        <button class="btn btn-red" type="submit">Record</button>
      </form>
      <div class="tablewrap"><table>
        <thead><tr><th>Date</th><th>Test</th><th>Result</th><th>Remarks</th></tr></thead>
        <tbody>
        <?php if (!$tests): ?><tr><td colspan="4" class="empty">No tests yet.</td></tr><?php endif; ?>
        <?php foreach ($tests as $t): ?>
          <tr><td><?= h($t['test_date']) ?></td><td><?= h($t['from_belt']) ?> → <?= h($t['to_belt']) ?></td>
              <td><span class="badge b-<?= $t['result'] === 'passed' ? 'enrolled' : 'declined' ?>"><?= h(ucfirst($t['result'])) ?></span></td><td><?= h($t['remarks']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    </section>
  </div>
</main>
<?php page_foot();
