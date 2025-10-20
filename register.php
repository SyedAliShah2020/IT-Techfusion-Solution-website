<?php
// register.php
session_start();
require __DIR__ . '/db.php';

$errors = [];
$values = [
  'full_name' => '',
  'email'     => '',
  'phone'     => '',
  'username'  => '',
  'program'   => '',
];

$programs = [
  'Cyber Security Services',
  'AI & Machine Learning',
  'Software Development',
  'Web Development',
  'Digital Marketing',
  'Graphic Designing',
  'Network & Infrastructure',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // Collect
  foreach ($values as $k => $_) {
    $values[$k] = trim($_POST[$k] ?? '');
  }
  $password = $_POST['password'] ?? '';
  $confirm  = $_POST['confirm_password'] ?? '';

  // Validate
  if ($values['full_name'] === '')           $errors[] = 'Full name is required.';
  if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
  if ($values['phone'] === '')               $errors[] = 'Mobile / Contact No. is required.';
  if ($values['username'] === '' || !preg_match('/^[A-Za-z0-9._-]{3,60}$/', $values['username']))
    $errors[] = 'Username is required (3–60 chars; letters, numbers, dot, underscore, dash).';
  if (!in_array($values['program'], $programs, true))
    $errors[] = 'Please select a valid program.';
  if (strlen($password) < 6)                 $errors[] = 'Password must be at least 6 characters.';
  if ($password !== $confirm)                $errors[] = 'Passwords do not match.';

  if (!$errors) {
    try {
      // Check duplicates
      $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? OR username = ? LIMIT 1");
      $stmt->execute([$values['email'], $values['username']]);
      if ($stmt->fetch()) {
        $errors[] = 'Email or username already exists.';
      } else {
        // Insert
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("
          INSERT INTO users (full_name, email, phone, username, password_hash, program)
          VALUES (:full_name, :email, :phone, :username, :password_hash, :program)
        ");
        $stmt->execute([
          ':full_name'     => $values['full_name'],
          ':email'         => $values['email'],
          ':phone'         => $values['phone'],
          ':username'      => $values['username'],
          ':password_hash' => $hash,
          ':program'       => $values['program'],
        ]);

        // Auto-login and redirect
        $user_id = (int)$pdo->lastInsertId();
        session_regenerate_id(true);
        $_SESSION['user_id']   = $user_id;
        $_SESSION['username']  = $values['username'];
        $_SESSION['full_name'] = $values['full_name'];
        header('Location: courses.php');
        exit;
      }
    } catch (Throwable $e) {
      $errors[] = 'Unexpected error occurred. Please try again.';
    }
  }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Register — IT TechFusion</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
  body { font-family: system-ui, Arial, sans-serif; background:#0b0f1a; color:#e9eef7; margin:0; padding:24px; }
  .wrap { max-width: 560px; margin: 0 auto; }
  .card { background: rgba(255,255,255,0.06); padding: 20px; border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,.25); }
  label { display:block; margin: 12px 0 6px; }
  input, select { width:100%; padding:12px 14px; border-radius:10px; border:1px solid rgba(148,163,184,.35); background:#0f172a; color:#e9eef7; }
  .row { display:flex; gap:12px; }
  .row > div { flex:1; }
  .btn { display:inline-block; padding:12px 18px; border-radius:10px; text-decoration:none; }
  .btn.primary { background:#4cc9f0; color:#0b0f1a; border:1px solid transparent; }
  .btn.secondary { background:transparent; color:#e9eef7; border:1px solid rgba(148,163,184,.35); }
  .actions { display:flex; gap:12px; align-items:center; margin-top:16px; }
  .error { background:#2a0f12; color:#ffd2d2; border:1px solid #6b1f24; padding:10px 12px; border-radius:10px; margin-bottom:14px; }
  .muted { color:#b7c0d1; font-size:.95rem; }
</style>
</head>
<body>
<div class="wrap">
  <h1>Register</h1>
  <p class="muted">Create your account to access courses and training resources.</p>
  <div class="card">
    <?php if ($errors): ?>
      <div class="error">
        <?php foreach ($errors as $e) echo '<div>• '.htmlspecialchars($e).'</div>'; ?>
      </div>
    <?php endif; ?>

    <form method="post" action="register.php" novalidate>
      <label for="full_name">Full Name *</label>
      <input id="full_name" name="full_name" required value="<?=htmlspecialchars($values['full_name'])?>">

      <div class="row">
        <div>
          <label for="email">Email *</label>
          <input id="email" name="email" type="email" required value="<?=htmlspecialchars($values['email'])?>">
        </div>
        <div>
          <label for="phone">Mobile / Contact No. *</label>
          <input id="phone" name="phone" type="tel" required value="<?=htmlspecialchars($values['phone'])?>" placeholder="+92XXXXXXXXXX">
        </div>
      </div>

      <div class="row">
        <div>
          <label for="username">Username *</label>
          <input id="username" name="username" required value="<?=htmlspecialchars($values['username'])?>" placeholder="e.g. syed.alishah">
        </div>
        <div>
          <label for="program">Training Program *</label>
          <select id="program" name="program" required>
            <option value="" disabled <?= $values['program']===''?'selected':''; ?>>Choose a program</option>
            <?php foreach ($programs as $p): ?>
              <option value="<?=$p?>" <?= $values['program']===$p?'selected':''; ?>><?=$p?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="row">
        <div>
          <label for="password">Password *</label>
          <input id="password" name="password" type="password" required>
        </div>
        <div>
          <label for="confirm_password">Confirm Password *</label>
          <input id="confirm_password" name="confirm_password" type="password" required>
        </div>
      </div>

      <div class="actions">
        <button class="btn primary" type="submit">Create Account</button>
        <a class="btn secondary" href="signin.php">Sign in</a>
      </div>
    </form>
  </div>
</div>
</body>
</html>
