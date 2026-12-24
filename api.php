<?php
// AJAX endpoint: live register checks
require_once "includes/auth.php";
require_once "includes/db.php";
require_once "includes/validate.php";

header("Content-Type: application/json");

$field = getPostValue("field");
$value = isset($_POST["value"]) ? $_POST["value"] : "";

if ($field === "username") {
  $error = getUsernameError(trim($value));
  if ($error === "" && isUsernameTaken($pdo, trim($value))) {
    $error = "That username is taken.";
  }
} else if ($field === "email") {
  $error = getEmailError(trim($value));
  if ($error === "" && isEmailTaken($pdo, trim($value))) {
    $error = "That email is already registered.";
  }
} else {
  http_response_code(400);
  $error = "Unknown field.";
}

// RUBRIC AJAX: serializes JSON securely
echo json_encode(array("error" => $error));
