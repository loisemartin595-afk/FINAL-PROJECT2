<?php
require 'lib.php';
require_admin();

$msg = '';
$errors = [];
$me = (int)($_SESSION['admin_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $do = $_POST['do'] ?? '';

    if ($do === 'add') {
        $user = trim($_POST['username'] ?? '');
        $pass = $_POST['password'] ?? '';
        if (!preg_match('/^[A-Za-z0-9_.-]{3,30}$/', $user)) $errors[] = 'Username must be 3 to 30 letters, numbers, dots, dashes or underscores.';
        if (strlen($pass) < 8) $errors[] = 'Password must be at least 8 characters.';
        if (!$errors) {
            try {
                db()->prepare('INSERT INTO admins (username, password_hash) VALUES (?, ?)')
                    ->execute([$user, password_hash($pass, PASSWORD_DEFAULT)]);
                $msg = "Staff account '$user' created.";
            } catch (PDOException $e) {
                if ($e->getCode() !== '23000') throw $e;
                $errors[] = 'That username is taken.';
            }
        }
    }
    elseif ($do === 'password') {
        $q = db()->prepare('SELECT password_hash FROM admins WHERE id = ?');
        $q->execute([$me]);
        if (!password_verify($_POST['current'] ?? '', (string)$q->fetchColumn())) $errors[] = 'Your current password is wrong.';
        if (strlen($_POST['new'] ?? '') < 8) $errors[] = 'New password must be at least 8 characters.';
        if (!$errors) {
            db()->prepare('UPDATE admins SET password_hash = ? WHERE id = ?')->execute([password_hash($_POST['new'], PASSWORD_DEFAULT), $me]);
            $msg = 'Password changed.';
        }
    }
    elseif ($do === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === $me) $errors[] = 'You cannot delete the account you are signed in with.';
        else { db()->prepare('DELETE FROM admins WHERE id = ?')->execute([$id]); $msg = 'Staff account removed.'; }
    }
}

$staff = db()->query('SELECT id, username FROM admins ORDER BY username')->fetchAll();
$parents = db()->query('SELECT u.full_name, u.username, u.email, u.created_at, COUNT(s.id) AS kids
                        FROM users u LEFT JOIN students s ON s.user_id = u.id GROUP BY u.id ORDER BY u.created_at DESC LIMIT 100')->fetchAll();

page_head('Accounts', 'admin');
?>
<header class="nav">
  <a class="brand" href="admin.php"><?= crest() ?><span>Generals <em>Command</em></span></a>
  <nav aria-label="Main"><a href="admin.php">← Dashboard</a></nav>
</header>

<main id="main" class="wide">
  <h1 class="sec">User <span class="gold">accounts</span></h1>
  <?php if ($msg): ?><div class="alert ok" role="status"><?= h($msg) ?></div><?php endif; ?>
  <?php if ($errors): ?><div class="alert" role="alert"><ul><?php foreach ($errors as $e) echo '<li>' . h($e) . '</li>'; ?></ul></div><?php endif; ?>

  <div class="cols">
    <section class="panel">
      <h2>Staff</h2>
      <div class="tablewrap"><table>
        <thead><tr><th>Username</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($staff as $a): ?>
          <tr><td><?= h($a['username']) ?><?= (int)$a['id'] === $me ? ' <small class="muted">(you)</small>' : '' ?></td>
            <td class="num"><?php if ((int)$a['id'] !== $me): ?>
              <form method="post" class="inline" onsubmit="return confirm('Remove this staff account?')">
                <?= csrf_field() ?><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                <button class="btn btn-ghost btn-sm">Remove</button></form>
            <?php endif; ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>

      <h2 class="mt">Add staff</h2>
      <form method="post">
        <?= csrf_field() ?><input type="hidden" name="do" value="add">
        <label>Username <input name="username" required autocomplete="off"></label>
        <label>Password <input name="password" type="password" required minlength="8" autocomplete="new-password"></label>
        <button class="btn btn-red" type="submit">Create staff account</button>
      </form>

      <h2 class="mt">Change my password</h2>
      <form method="post">
        <?= csrf_field() ?><input type="hidden" name="do" value="password">
        <label>Current password <input name="current" type="password" required autocomplete="current-password"></label>
        <label>New password <input name="new" type="password" required minlength="8" autocomplete="new-password"></label>
        <button class="btn btn-gold" type="submit">Change password</button>
      </form>
    </section>

    <section class="panel">
      <h2>Parent accounts</h2>
      <div class="tablewrap"><table>
        <thead><tr><th>Name</th><th>Username</th><th>Email</th><th class="num">Children</th></tr></thead>
        <tbody>
        <?php if (!$parents): ?><tr><td colspan="4" class="empty">No parent accounts yet.</td></tr><?php endif; ?>
        <?php foreach ($parents as $p): ?>
          <tr><td><?= h($p['full_name']) ?></td><td><?= h($p['username']) ?></td><td><?= h($p['email']) ?></td><td class="num"><?= (int)$p['kids'] ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    </section>
  </div>
</main>
<?php page_foot();
