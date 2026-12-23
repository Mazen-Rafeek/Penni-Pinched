<?php
// Register
require_once "includes/auth.php";
require_once "includes/db.php";
require_once "includes/validate.php";

if (isLoggedIn()) {
  redirect("dashboard.php");
}

$errors = array();
$username = getPostValue("username");
$email = getPostValue("email");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  verifyCsrfToken();
  $password = isset($_POST["password"]) ? $_POST["password"] : "";
  $confirmPassword = isset($_POST["confirm-password"]) ? $_POST["confirm-password"] : "";

  // Same rules as the AJAX checks
  $errors["username"] = getUsernameError($username);
  $errors["email"] = getEmailError($email);
  $errors["password"] = getPasswordError($password);
  $errors["confirm-password"] = ($confirmPassword === $password) ? "" : "Passwords do not match.";
  $errors = array_filter($errors);

  if (!isset($errors["username"]) && isUsernameTaken($pdo, $username)) {
    $errors["username"] = "That username is taken.";
  }
  if (!isset($errors["email"]) && isEmailTaken($pdo, $email)) {
    $errors["email"] = "That email is already registered.";
  }

  // Create the account and log in
  if (count($errors) === 0) {
    runQuery($pdo, "INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)",
      array($username, $email, password_hash($password, PASSWORD_DEFAULT)));
    logInUser($pdo->lastInsertId(), $username);
  }
}

$pageTitle = "Register";
$pageScripts = array("js/ajax.js", "js/validation.js");
require "includes/header.php";
?>

    <!-- Register form -->
    <div id="form-box" class="card">
      <h2>Create an account</h2>
      <form id="register-form" action="register.php" method="post">
        <?php echo getCsrfInput(); ?>
        <div class="field">
          <label for="username">Username</label>
          <input type="text" id="username" name="username" value="<?php echo escapeHtml($username); ?>"<?php echo getInvalidClass($errors, "username"); ?> />
          <span class="error"><?php echo getFieldError($errors, "username"); ?></span>
        </div>
        <div class="field">
          <label for="email">Email</label>
          <input type="text" id="email" name="email" value="<?php echo escapeHtml($email); ?>"<?php echo getInvalidClass($errors, "email"); ?> />
          <span class="error"><?php echo getFieldError($errors, "email"); ?></span>
        </div>
        <div class="field">
          <label for="password">Password</label>
          <input type="password" id="password" name="password"<?php echo getInvalidClass($errors, "password"); ?> />
          <span class="error"><?php echo getFieldError($errors, "password"); ?></span>
        </div>
        <div class="field">
          <label for="confirm-password">Confirm password</label>
          <input type="password" id="confirm-password" name="confirm-password"<?php echo getInvalidClass($errors, "confirm-password"); ?> />
          <span class="error"><?php echo getFieldError($errors, "confirm-password"); ?></span>
        </div>
        <input type="submit" class="btn btn-primary" value="Register" />
      </form>
      <p class="form-switch">Already have an account? <a href="login.php">Log in</a></p>
    </div>

<?php require "includes/footer.php"; ?>
