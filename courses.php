<?php
// courses.php
session_start();
if (empty($_SESSION['user_id'])) {
  header('Location: signin.php');
  exit;
}
$full_name = htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username']);
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Courses — IT TechFusion</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
  body { font-family: system-ui, Arial, sans-serif; background:#0b0f1a; color:#e9eef7; margin:0; padding:24px; }
  .wrap { max-width: 900px; margin: 0 auto; }
  .card { background: rgba(255,255,255,0.06); padding: 20px; border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,.25); }
  a.btn { display:inline-block; padding:10px 14px; border-radius:10px; text-decoration:none; background:#4cc9f0; color:#0b0f1a; }
</style>
</head>
<body>
<div class="wrap">
  <h1>Welcome, <?=$full_name?>!</h1>
  <p>Your account is active. Explore our training courses below.</p>

  <div class="card">
    <h2>Available Courses</h2>
    <ul>
      <li>Cyber Security Essentials</li>
      <li>AI &amp; Machine Learning Foundations</li>
      <li>Modern Web Development</li>
      <li>Graphic Design Bootcamp</li>
      <li>Digital Marketing Strategy</li>
      <li>Software Engineering Practices</li>
      <li>Network &amp; Infrastructure Basics</li>
    </ul>
    <p><a class="btn" href="logout.php">Logout</a></p>
  </div>
</div>
</body>
</html>
