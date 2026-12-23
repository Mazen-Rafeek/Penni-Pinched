<?php
// Log out (POST only)
require_once "includes/auth.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  verifyCsrfToken();
  $_SESSION = array();
  session_destroy();
}
redirect("index.php");
