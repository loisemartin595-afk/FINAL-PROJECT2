<?php
require 'lib.php';

// --- sign in / out -------------------------------------------------------
$loginError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['logout'])) {
    check_csrf();
    session_destroy();
    header('Location: admin.php');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    check_csrf();
    $q = db()->prepare('SELECT * FROM admins WHERE username = ?');
    $q->execute([trim($_POST['username'] ?? '')]);
    $a = $q->fetch();
    if ($a && password_verify($_POST['password'] ?? '', $a['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin'] = $a['username'];
        $_SESSION['admin_id'] = (int)$a['id'];
        header('Location: admin.php');
        exit;
    }
    $loginError = 'Wrong username or password.';
}

if (empty($_SESSION['admin'])) {
    page_head('Staff sign-in', 'public');
    ?>
    <main id="main" class="login">
      <form class="panel" method="post">
        <?= csrf_field() ?>
        <div class="login-crest"><?= crest() ?></div>
        <h1 class="sec center">Staff <span class="gold">sign-in</span></h1>
        <?php if ($loginError): ?><div class="alert" role="alert"><?= h($loginError) ?></div><?php endif; ?>
        <label>Username <input name="username" required autocomplete="username" autofocus></label>
        <label>Password <input name="password" type="password" required autocomplete="current-password"></label>
        <button class="btn btn-red btn-block" name="login" value="1" type="submit">Sign in</button>
        <p class="center"><a href="index.php">Back to the public site</a></p>
      </form>
    </main>
    <?php
    page_foot();
    exit;
}

// --- staff adds a walk-in or chat inquiry ----------------------------------
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
    check_csrf();
    $src = in_array($_POST['source'] ?? '', ['walk-in', 'chat'], true) ? $_POST['source'] : 'walk-in';
    [$ref, $errors] = create_student($_POST, $src);
    if ($ref) {
        $id = db()->query("SELECT id FROM students WHERE ref_code = " . db()->quote($ref))->fetchColumn();
        header('Location: student.php?id=' . $id);
        exit;
    }
}

// --- dashboard -------------------------------------------------------------
$trialEnd = 'DATE_ADD(s.trial_start, INTERVAL 2 DAY)';
$unpaid = "s.status = 'enrolled' AND NOT EXISTS (SELECT 1 FROM payments p WHERE p.student_id = s.id AND p.kind = 'monthly'
           AND DATE_FORMAT(p.paid_on, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m'))";
$filters = [
    'all'      => ['All', '1=1'],
    'trial'    => ['In trial', "s.status = 'trial' AND $trialEnd >= CURDATE()"],
    'decision' => ['Decision due', "s.status = 'trial' AND $trialEnd < CURDATE()"],
    'enrolled' => ['Enrolled', "s.status = 'enrolled'"],
    'unpaid'   => ['Unpaid this month', $unpaid],
    'declined' => ['Declined', "s.status = 'declined'"],
];
$f = isset($filters[$_GET['f'] ?? '']) ? $_GET['f'] : 'all';
$search = trim($_GET['q'] ?? '');

$counts = [];
foreach ($filters as $k => [$label, $where]) {
    $counts[$k] = (int)db()->query("SELECT COUNT(*) FROM students s WHERE $where")->fetchColumn();
}

$sql = "SELECT s.*, p.name AS program, $trialEnd AS trial_end FROM students s JOIN programs p ON p.id = s.program_id WHERE {$filters[$f][1]}";
$args = [];
if ($search !== '') {
    $sql .= ' AND (s.child_name LIKE ? OR s.guardian_name LIKE ? OR s.ref_code LIKE ?)';
    $args = array_fill(0, 3, "%$search%");
}
$sql .= ' ORDER BY s.created_at DESC LIMIT 200';
$rows = db()->prepare($sql);
$rows->execute($args);
$rows = $rows->fetchAll();
$progs = programs();

page_head('Dashboard', 'admin');
?>
<header class="nav">
  <a class="brand" href="admin.php"><?= crest() ?><span>Generals <em>Command</em></span></a>
  <nav aria-label="Main">
    <a href="staff.php">Accounts</a>
    <a href="index.php" target="_blank" rel="noopener">Public site</a>
    <form method="post" class="inline"><?= csrf_field() ?><button class="btn btn-ghost btn-sm" name="logout" value="1">Sign out</button></form>
  </nav>
</header>

<main id="main" class="wide">
  <h1 class="sec">Enrollment <span class="gold">dashboard</span></h1>

  <section class="stats" aria-label="Summary">
    <a class="stat" href="?f=trial"><span>In trial</span><strong><?= $counts['trial'] ?></strong></a>
    <a class="stat <?= $counts['decision'] ? 'alert-stat' : '' ?>" href="?f=decision"><span>Decision due</span><strong><?= $counts['decision'] ?></strong></a>
    <a class="stat" href="?f=enrolled"><span>Enrolled</span><strong><?= $counts['enrolled'] ?></strong></a>
    <a class="stat <?= $counts['unpaid'] ? 'alert-stat' : '' ?>" href="?f=unpaid"><span>Unpaid this month</span><strong><?= $counts['unpaid'] ?></strong></a>
  </section>

  <details class="panel add" <?= $errors ? 'open' : '' ?>>
    <summary>Add a walk-in or chat inquiry</summary>
    <form method="post" novalidate>
      <?= csrf_field() ?><input type="hidden" name="add" value="1">
      <?php if ($errors): ?>
        <div class="alert" role="alert"><ul><?php foreach ($errors as $e) echo '<li>' . h($e) . '</li>'; ?></ul></div>
      <?php endif; ?>
      <div class="grid3">
        <label>Student's full name <input name="child_name" required value="<?= h($_POST['child_name'] ?? '') ?>"></label>
        <label>Date of birth <input type="date" name="birth_date" required max="<?= date('Y-m-d') ?>" value="<?= h($_POST['birth_date'] ?? '') ?>"></label>
        <label>Parent or guardian <input name="guardian_name" required value="<?= h($_POST['guardian_name'] ?? '') ?>"></label>
        <label>Phone <input name="phone" type="tel" required value="<?= h($_POST['phone'] ?? '') ?>"></label>
        <label>Email <input name="email" type="email" required value="<?= h($_POST['email'] ?? '') ?>"></label>
        <label>Program
          <select name="program_id" required>
            <option value="">Choose</option>
            <?php foreach ($progs as $p): ?><option value="<?= (int)$p['id'] ?>"><?= h($p['name']) ?> (<?= (int)$p['age_min'] ?>–<?= (int)$p['age_max'] ?>)</option><?php endforeach; ?>
          </select>
        </label>
        <label>Trial start <input type="date" name="trial_start" required min="<?= date('Y-m-d') ?>" value="<?= h($_POST['trial_start'] ?? date('Y-m-d')) ?>"></label>
        <label>Came in by
          <select name="source"><option value="walk-in">Walk-in</option><option value="chat">Chat</option></select>
        </label>
      </div>
      <button class="btn btn-gold" type="submit">Register for trial</button>
    </form>
  </details>

  <div class="toolbar">
    <nav class="tabs" aria-label="Filter">
      <?php foreach ($filters as $k => [$label]): ?>
        <a href="?f=<?= $k ?>" class="<?= $k === $f ? 'on' : '' ?>" <?= $k === $f ? 'aria-current="page"' : '' ?>><?= h($label) ?> <small><?= $counts[$k] ?></small></a>
      <?php endforeach; ?>
    </nav>
    <form method="get" class="search" role="search">
      <input type="hidden" name="f" value="<?= h($f) ?>">
      <label class="sr">Search students</label>
      <input name="q" placeholder="Search name or code" value="<?= h($search) ?>">
      <button class="btn btn-ghost btn-sm" type="submit">Search</button>
    </form>
  </div>

  <div class="tablewrap">
    <table>
      <thead><tr><th>Student</th><th>Program</th><th>Status</th><th>Belt</th><th>Trial</th><th>Source</th><th></th></tr></thead>
      <tbody>
      <?php if (!$rows): ?><tr><td colspan="7" class="empty">No students here yet.</td></tr><?php endif; ?>
      <?php foreach ($rows as $r):
        $due = $r['status'] === 'trial' && $r['trial_end'] < date('Y-m-d'); ?>
        <tr>
          <td><strong><?= h($r['child_name']) ?></strong><br><small class="muted"><?= h($r['ref_code']) ?> · age <?= age_on($r['birth_date']) ?></small></td>
          <td><?= h($r['program']) ?></td>
          <td><span class="badge b-<?= $due ? 'due' : h($r['status']) ?>"><?= $due ? 'Decision due' : h(ucfirst($r['status'])) ?></span></td>
          <td><span class="belt belt-<?= h(strtolower($r['belt'])) ?>"></span> <?= h($r['belt']) ?></td>
          <td><?= h(date('M j', strtotime($r['trial_start']))) ?> – <?= h(date('M j', strtotime($r['trial_end']))) ?></td>
          <td><?= h(ucfirst($r['source'])) ?></td>
          <td><a class="btn btn-gold btn-sm" href="student.php?id=<?= (int)$r['id'] ?>">Open</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</main>
<?php page_foot();
