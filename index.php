<?php
require 'lib.php';

$errors = [];
$old = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $old = $_POST;
    $uid = current_user()['id'] ?? null;
    [$ref, $errors] = create_student($_POST, 'online', $uid ? (int)$uid : null);
    if ($ref) {
        $_SESSION['done'] = ['ref' => $ref, 'email' => strtolower(trim($_POST['email']))];
        header('Location: index.php#enroll');
        exit;
    }
}
$done = $_SESSION['done'] ?? null;
unset($_SESSION['done']);
$progs = programs();
$u = current_user();

page_head('Enroll', 'public');
?>
<header class="nav">
  <a class="brand" href="index.php"><?= crest() ?><span>Generals <em>Taekwondo</em></span></a>
  <nav aria-label="Main">
    <a href="#programs">Programs</a>
    <a href="#journey">The path</a>
    <a href="track.php">Track progress</a>
    <?= parent_nav() ?>
    <a class="btn btn-gold btn-sm" href="#enroll">Book a trial</a>
  </nav>
</header>

<main id="main">
  <section class="hero">
    <p class="eyebrow">Ages 5 to 17 · EAC Sports and Cultural Center</p>
    <h1>Discipline is <span class="gold">earned</span>,<br>one belt at a time.</h1>
    <p class="lead">Enroll your child online, any hour of the day. No queues, no chat threads, no waiting for a reply. Start with a 3-day trial and decide after you have seen them train.</p>
    <div class="cta-row">
      <a class="btn btn-red" href="#enroll">Book a 3-day trial</a>
      <a class="btn btn-ghost" href="track.php">Already enrolled? Track progress</a>
    </div>
    <ul class="proof" aria-label="Highlights">
      <li><strong>3 days</strong><span>trial before you commit</span></li>
      <li><strong>Founders'</strong><span>step-by-step lesson plan</span></li>
      <li><strong>Official</strong><span>rank evaluation for every belt</span></li>
    </ul>
  </section>

  <section id="journey" class="band reveal">
    <h2 class="sec">The path to the <span class="gold">black belt</span></h2>
    <ol class="steps">
      <li><span>01</span><h3>Enroll online</h3><p>Fill in one short form. Staff see it straight away.</p></li>
      <li><span>02</span><h3>3-day trial</h3><p>Coaches observe technique and fitness while your child trains.</p></li>
      <li><span>03</span><h3>Your decision</h3><p>Join the academy, or we follow up with you. No pressure.</p></li>
      <li><span>04</span><h3>Train and test</h3><p>Belts are awarded only after an official rank evaluation. You get every result.</p></li>
    </ol>
  </section>

  <section id="programs" class="band reveal">
    <h2 class="sec">Programs by <span class="gold">age</span></h2>
    <div class="cards">
      <?php foreach ($progs as $p): ?>
        <article class="card">
          <p class="age">Ages <?= (int)$p['age_min'] ?>–<?= (int)$p['age_max'] ?></p>
          <h3><?= h($p['name']) ?></h3>
          <p class="muted"><?= h($p['schedule']) ?></p>
          <p class="price"><?= peso($p['monthly_fee']) ?><small> / month</small></p>
        </article>
      <?php endforeach; ?>
    </div>
    <p class="note">Head guards, chest protectors and pads are mandatory for sparring. Uniform and gear are issued at enrollment.</p>
  </section>

  <section id="enroll" class="band reveal">
    <div class="enroll-wrap">
      <div>
        <h2 class="sec">Reserve a <span class="gold">trial</span></h2>
        <p class="muted">Tell us about your child. A coach will confirm the trial and the schedule.</p>
        <?php if (!$u): ?><p class="muted"><a href="account.php?m=register">Create an account</a> to keep all your children in one place, or continue as a guest.</p><?php endif; ?>
      </div>

      <?php if ($done): ?>
        <div class="panel success" role="status">
          <h3>You are on the mat.</h3>
          <p>Your reference code is</p>
          <p class="code"><?= h($done['ref']) ?></p>
          <p class="muted">Keep it safe. Use it with the email you gave us to follow your child's progress.</p>
          <a class="btn btn-gold" href="<?= $u ? 'portal.php' : 'track.php' ?>">Open the progress page</a>
        </div>
      <?php else: ?>
        <form class="panel" method="post" novalidate>
          <?= csrf_field() ?>
          <?php if ($errors): ?>
            <div class="alert" role="alert"><strong>Please fix the following:</strong>
              <ul><?php foreach ($errors as $e) echo '<li>' . h($e) . '</li>'; ?></ul>
            </div>
          <?php endif; ?>
          <div class="grid2">
            <label>Student's full name
              <input name="child_name" required autocomplete="off" value="<?= h($old['child_name'] ?? '') ?>">
            </label>
            <label>Date of birth
              <input type="date" id="dob" name="birth_date" required max="<?= date('Y-m-d') ?>" value="<?= h($old['birth_date'] ?? '') ?>">
              <span class="hint" id="agehint">Students are aged <?= AGE_MIN ?> to <?= AGE_MAX ?>.</span>
            </label>
            <label>Parent or guardian
              <input name="guardian_name" required autocomplete="name" value="<?= h($old['guardian_name'] ?? $u['full_name'] ?? '') ?>">
            </label>
            <label>Phone
              <input name="phone" type="tel" required autocomplete="tel" value="<?= h($old['phone'] ?? $u['phone'] ?? '') ?>">
            </label>
            <label>Email
              <input name="email" type="email" required autocomplete="email" value="<?= h($old['email'] ?? $u['email'] ?? '') ?>">
            </label>
            <label>Program
              <select name="program_id" id="program" required>
                <option value="">Choose a program</option>
                <?php foreach ($progs as $p): ?>
                  <option value="<?= (int)$p['id'] ?>" data-min="<?= (int)$p['age_min'] ?>" data-max="<?= (int)$p['age_max'] ?>"
                    <?= ($old['program_id'] ?? '') == $p['id'] ? 'selected' : '' ?>>
                    <?= h($p['name']) ?> (<?= (int)$p['age_min'] ?>–<?= (int)$p['age_max'] ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </label>
            <label class="full">Trial start date <span class="muted">(3 days from this date)</span>
              <input type="date" name="trial_start" required min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime('+60 days')) ?>" value="<?= h($old['trial_start'] ?? '') ?>">
            </label>
          </div>
          <button class="btn btn-red btn-block" type="submit">Reserve the trial</button>
        </form>
      <?php endif; ?>
    </div>
  </section>
</main>

<footer class="foot">
  <span><?= crest() ?> Generals Taekwondo Gym</span>
  <a href="admin.php">Staff sign-in</a>
</footer>
<?php page_foot();
