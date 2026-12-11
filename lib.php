<?php
// Shared helpers: database, escaping, CSRF, page layout, student creation.
session_start();

const DB_HOST = '127.0.0.1';
const DB_NAME = 'generals_tkd';
const DB_USER = 'root';
const DB_PASS = '';   // XAMPP default is an empty root password

const BELTS = ['White', 'Yellow', 'Orange', 'Green', 'Blue', 'Brown', 'Red', 'Black'];
const AGE_MIN = 5;
const AGE_MAX = 17;

function db(): PDO {
    static $pdo;
    if (!$pdo) {
        try {
            $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            exit('<p style="font-family:sans-serif;padding:2rem">Database not ready. Start MySQL in XAMPP and import <b>schema.sql</b>.</p>');
        }
    }
    return $pdo;
}

function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function peso($n): string { return '₱' . number_format((float)$n, 2); }
function age_on(string $dob): int { return (new DateTime($dob))->diff(new DateTime('today'))->y; }

function csrf(): string {
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf() . '">'; }
function check_csrf(): void {
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Session expired. Go back and try again.');
    }
}

function require_admin(): void {
    if (empty($_SESSION['admin'])) { header('Location: admin.php'); exit; }
}

function current_user(): ?array {
    static $u = false;
    if ($u === false) {
        $u = null;
        if (!empty($_SESSION['user'])) {
            $q = db()->prepare('SELECT * FROM users WHERE id = ?');
            $q->execute([$_SESSION['user']]);
            $u = $q->fetch() ?: null;
        }
    }
    return $u;
}

function require_user(): array {
    $u = current_user();
    if (!$u) { header('Location: account.php'); exit; }
    return $u;
}

/** Nav links for the parent-facing pages: sign in, or portal and sign out. */
function parent_nav(): string {
    if (current_user()) {
        return '<a href="portal.php">My children</a>'
             . '<form method="post" action="account.php" class="inline">' . csrf_field()
             . '<button class="btn btn-ghost btn-sm" name="logout" value="1">Sign out</button></form>';
    }
    return '<a href="account.php">Sign in</a>';
}

function programs(): array {
    return db()->query('SELECT * FROM programs ORDER BY age_min')->fetchAll();
}

/**
 * Validates and inserts a student. Returns [ref_code|null, errors[]].
 * Used by the public form and by staff for walk-in / chat inquiries.
 */
function create_student(array $in, string $source, ?int $userId = null): array {
    $err = [];
    $name = trim($in['child_name'] ?? '');
    $guardian = trim($in['guardian_name'] ?? '');
    $phone = trim($in['phone'] ?? '');
    $email = strtolower(trim($in['email'] ?? ''));
    $dob = $in['birth_date'] ?? '';
    $trial = $in['trial_start'] ?? '';
    $pid = (int)($in['program_id'] ?? 0);

    if ($name === '') $err[] = "Enter the student's name.";
    if ($guardian === '') $err[] = "Enter the parent or guardian's name.";
    if (!preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)) $err[] = 'Enter a valid phone number.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err[] = 'Enter a valid email address.';

    $d = DateTime::createFromFormat('Y-m-d', $dob);
    $age = ($d && $d->format('Y-m-d') === $dob) ? age_on($dob) : -1;
    if ($age < AGE_MIN || $age > AGE_MAX) $err[] = 'Students must be aged ' . AGE_MIN . ' to ' . AGE_MAX . '.';

    $t = DateTime::createFromFormat('Y-m-d', $trial);
    if (!$t || $t->format('Y-m-d') !== $trial) {
        $err[] = 'Pick a trial start date.';
    } elseif ($trial < date('Y-m-d') || $trial > date('Y-m-d', strtotime('+60 days'))) {
        $err[] = 'The trial must start within the next 60 days.';
    }

    $prog = db()->prepare('SELECT * FROM programs WHERE id = ?');
    $prog->execute([$pid]);
    $p = $prog->fetch();
    if (!$p) {
        $err[] = 'Choose a program.';
    } elseif ($age >= AGE_MIN && ($age < $p['age_min'] || $age > $p['age_max'])) {
        $err[] = "{$p['name']} is for ages {$p['age_min']} to {$p['age_max']}.";
    }
    if ($err) return [null, $err];

    $ref = 'GTG-' . strtoupper(bin2hex(random_bytes(3)));
    db()->prepare('INSERT INTO students (ref_code, child_name, birth_date, guardian_name, phone, email, program_id, source, trial_start, user_id)
                   VALUES (?,?,?,?,?,?,?,?,?,?)')
        ->execute([$ref, $name, $dob, $guardian, $phone, $email, $pid, $source, $trial, $userId]);
    return [$ref, []];
}

function trial_end(string $start): string { return date('Y-m-d', strtotime($start . ' +2 days')); }

function page_head(string $title, string $body_class = ''): void { ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?> · Generals Taekwondo Gym</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
</head>
<body class="<?= h($body_class) ?>">
<a class="skip" href="#main">Skip to content</a>
<?php }

function crest(): string {
    return '<svg class="crest" viewBox="0 0 48 48" aria-hidden="true"><path d="M24 3 42 10v14c0 10-7.5 17.5-18 21C13.5 41.500 6 34 6 24V10z" fill="none" stroke="currentColor" stroke-width="2"/><path d="M24 12l3.500 7.500 8 1-6 5.500 1.700 8L24 29.500 16.800 34l1.700-8-6-5.500 8-1z" fill="currentColor"/></svg>';
}

function page_foot(): void { ?>
<script src="app.js"></script>
</body>
</html>
<?php }
