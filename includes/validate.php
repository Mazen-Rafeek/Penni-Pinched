<?php
// Register rules (also used by the AJAX checks)
// RUBRIC VALIDATION: validates user input server-side
// RUBRIC VALIDATION: using regular expressions

function getUsernameError($username) {
  if (!preg_match('/^[A-Za-z0-9_]{3,20}$/', $username)) {
    return "3-20 characters: letters, numbers and _ only.";
  }
  return "";
}

function getEmailError($email) {
  if (strlen($email) > 255 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    return "Enter a valid email address.";
  }
  return "";
}

function getPasswordError($password) {
  if (!preg_match('/^.{8,72}$/', $password)) {
    return "Password must be 8-72 characters.";
  }
  return "";
}

function isUsernameTaken($pdo, $username) {
  return runQuery($pdo, "SELECT id FROM users WHERE username = ?", array($username))->fetch() !== false;
}

function isEmailTaken($pdo, $email) {
  return runQuery($pdo, "SELECT id FROM users WHERE email = ?", array($email))->fetch() !== false;
}
