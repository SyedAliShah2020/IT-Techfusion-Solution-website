<?php
/***********************
 * CONFIG
 ***********************/
$DB_HOST = "localhost";
$DB_NAME = "techfusion";
$DB_USER = "root";
$DB_PASS = ""; // change if needed

// Turn on logging; show details only if ?debug=1
$DEBUG = isset($_GET['debug']);

ini_set('log_errors', 1);
ini_set('display_errors', $DEBUG ? 1 : 0);
error_reporting(E_ALL);

/***********************
 * HELPER(S)
 ***********************/
function ipToBinary($ip) {
  $packed = @inet_pton($ip);
  return $packed !== false ? $packed : null;
}
function abort($code, $msg) {
  http_response_code($code);
  echo $msg;
  exit;
}

/***********************
 * PRE-FLIGHT DIAGNOSTICS
 ***********************/
if (!extension_loaded('pdo_mysql')) {
  abort(500, $DEBUG
    ? "PDO MySQL extension is not loaded. Enable pdo_mysql in php.ini."
    : "Server error."
  );
}

// Optional honeypot (add <input type='hidden' name='website'> inside the form)
if (!empty($_POST['website'])) {
  abort(400, "Bad request.");
}

try {
  $pdo = new PDO(
    "mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4",
    $DB_USER,
    $DB_PASS,
    [
      PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
  );

  // QUICK SCHEMA CHECK (will throw a precise error if table/columns don't match)
  $pdo->query("SELECT 1 FROM contact_messages LIMIT 1");

} catch (Throwable $e) {
  error_log("DB bootstrap error: " . $e->getMessage());
  abort(500, $DEBUG
    ? "DB error: " . htmlspecialchars($e->getMessage())
    : "Server error."
  );
}

/***********************
 * READ & VALIDATE INPUT
 ***********************/
$fullname   = trim($_POST['fullname']   ?? '');
$email      = trim($_POST['email']      ?? '');
$phone      = trim($_POST['phone']      ?? '');
$subject    = trim($_POST['subject']    ?? '');
$interested = trim($_POST['interested'] ?? '');
$service    = trim($_POST['service']    ?? '');
$message    = trim($_POST['message']    ?? '');
$terms      = isset($_POST['terms']) ? 1 : 0;

if ($fullname === '' || $email === '' || $subject === '' || $message === '' || !$terms) {
  abort(422, $DEBUG
    ? "Validation failed: missing required fields or terms not accepted."
    : "Please complete all required fields and accept the terms."
  );
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
  abort(422, $DEBUG ? "Invalid email format." : "Please enter a valid email.");
}

/***********************
 * INSERT
 ***********************/
try {
  $stmt = $pdo->prepare("
    INSERT INTO contact_messages
      (fullname, email, phone, subject, interested, service, message, agreed_terms, ip_address, user_agent)
    VALUES
      (:fullname, :email, :phone, :subject, :interested, :service, :message, :agreed_terms, :ip_address, :user_agent)
  ");

  $stmt->execute([
    ':fullname'     => $fullname,
    ':email'        => $email,
    ':phone'        => $phone,
    ':subject'      => $subject,
    ':interested'   => $interested,
    ':service'      => $service,
    ':message'      => $message,
    ':agreed_terms' => $terms,
    ':ip_address'   => ipToBinary($_SERVER['REMOTE_ADDR'] ?? '') ?? null,
    ':user_agent'   => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
  ]);

} catch (Throwable $e) {
  error_log("Contact insert error: " . $e->getMessage());
  abort(500, $DEBUG
    ? "Insert error: " . htmlspecialchars($e->getMessage())
    : "Server error."
  );
}

/***********************
 * SUCCESS → REDIRECT
 ***********************/
header("Location: contact.html?success=1");
exit;
