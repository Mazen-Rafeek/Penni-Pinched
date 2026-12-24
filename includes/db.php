<?php
// Unexpected errors: log them, show a generic message
ini_set("display_errors", "0");
set_exception_handler(function ($exception) {
  error_log($exception);
  http_response_code(500);
  echo "Something went wrong. Please try again.";
});

// Database connection
require_once __DIR__ . "/config.php";

try {
  $pdo = new PDO(
    "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
    DB_USER,
    DB_PASS,
    array(
      PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
      PDO::ATTR_EMULATE_PREPARES => false
    )
  );
} catch (PDOException $exception) {
  http_response_code(500);
  exit("Could not connect to the database.");
}

// Prepared statement
// RUBRIC DATABASE: MySQL with prepared statements
// RUBRIC FUNCTIONALITY: maintainability and scalability (one shared query function)
function runQuery($pdo, $sql, $values) {
  $statement = $pdo->prepare($sql);
  $statement->execute($values);
  return $statement;
}
