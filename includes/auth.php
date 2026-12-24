<?php
// Session + helpers
// RUBRIC PHP: server side (sessions, login, access control)
session_set_cookie_params(array("httponly" => true, "samesite" => "Lax"));
session_start();

// Security headers
header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: same-origin");

function redirect($url) {
  header("Location: " . $url);
  exit;
}

function isLoggedIn() {
  return isset($_SESSION["userId"]);
}

function requireLogin() {
  if (!isLoggedIn()) {
    redirect("login.php");
  }
}

function logInUser($userId, $username) {
  session_regenerate_id(true);
  unset($_SESSION["csrf"]);
  $_SESSION["userId"] = (int) $userId;
  $_SESSION["username"] = $username;
  redirect("dashboard.php");
}

// Posted value
function getPostValue($name) {
  return isset($_POST[$name]) ? trim($_POST[$name]) : "";
}

// Escape output
function escapeHtml($text) {
  return htmlspecialchars($text, ENT_QUOTES, "UTF-8");
}

// Safe value for inside <script>
function encodeForScript($value) {
  return json_encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
}

// CSRF tokens
function getCsrfToken() {
  if (empty($_SESSION["csrf"])) {
    $_SESSION["csrf"] = bin2hex(random_bytes(32));
  }
  return $_SESSION["csrf"];
}

function getCsrfInput() {
  return '<input type="hidden" name="csrf" value="' . escapeHtml(getCsrfToken()) . '" />';
}

function verifyCsrfToken() {
  if (!isset($_POST["csrf"]) || !hash_equals(getCsrfToken(), $_POST["csrf"])) {
    http_response_code(403);
    exit("Invalid request.");
  }
}

// Form errors
function getFieldError($errors, $name) {
  return isset($errors[$name]) ? escapeHtml($errors[$name]) : "";
}

function getInvalidClass($errors, $name) {
  return isset($errors[$name]) ? ' class="invalid"' : "";
}

// Sheet access (approved members only)
function findSheet($pdo, $sheetId, $userId) {
  return runQuery($pdo, "
    SELECT s.id, s.name, s.join_code, m.role
    FROM sheets s
    JOIN sheet_members m ON m.sheet_id = s.id
    WHERE s.id = ? AND m.user_id = ? AND m.status = 'approved'
  ", array($sheetId, $userId))->fetch();
}
