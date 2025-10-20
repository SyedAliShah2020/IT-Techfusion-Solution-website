<?php
// signin.php
session_start();
require __DIR__ . '/db.php';

$errors = [];
$username_or_email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $username_or_email = trim($_POST['username_or_email'] ?? '');
  $password = $_POST['password'] ?? '';

  if ($username_or_email === '') $errors[] = 'Username or Email is required.';
  if ($password === '')          $errors[] = 'Password is required.';

  if (!$errors) {
    try {
      $stmt = $pdo->prepare("SELECT id, username, full_name, password_hash FROM users WHERE username = :ue OR email = :ue LIMIT 1");
      $stmt->execute([':ue' => $username_or_email]);
      $user = $stmt->fetch();

      if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id']   = (int)$user['id'];
        $_SESSION['username']  = $user['username'];
        $_SESSION['full_name'] = $user['full_name'];
        header('Location: courses.php');
        exit;
      } else {
        $errors[] = 'Invalid credentials.';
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
<title>Sign in — IT TechFusion</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
  body { font-family: system-ui, Arial, sans-serif; background:#0b0f1a; color:#e9eef7; margin:0; padding:24px; }
  .wrap { max-width: 480px; margin: 0 auto; }
  .card { background: rgba(255,255,255,0.06); padding: 20px; border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,.25); }
  label { display:block; margin: 12px 0 6px; }
  input { width:100%; padding:12px 14px; border-radius:10px; border:1px solid rgba(148,163,184,.35); background:#0f172a; color:#e9eef7; }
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
  <h1>Sign in</h1>
  <p class="muted">Access your dashboard and course details.</p>
  <div class="card">
    <?php if ($errors): ?>
      <div class="error">
        <?php foreach ($errors as $e) echo '<div>• '.htmlspecialchars($e).'</div>'; ?>
      </div>
    <?php endif; ?>

    <form method="post" action="signin.php" novalidate>
      <label for="username_or_email">Username or Email *</label>
      <input id="username_or_email" name="username_or_email" required value="<?=htmlspecialchars($username_or_email)?>">

      <label for="password">Password *</label>
      <input id="password" name="password" type="password" required>

      <div class="actions">
        <button class="btn primary" type="submit">Sign in</button>
        <a class="btn secondary" href="register.php">Create account</a>
      </div>
    </form>
  </div>
</div>
</body>
</html>
