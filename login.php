<?php
// Log in
require_once "includes/auth.php";
require_once "includes/db.php";

if (isLoggedIn()) {
  redirect("dashboard.php");
}

$loginError = "";
$loginName = getPostValue("login-name");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  verifyCsrfToken();
  $password = isset($_POST["password"]) ? $_POST["password"] : "";

  $user = runQuery($pdo, "SELECT id, username, password_hash FROM users WHERE username = ? OR email = ?", array($loginName, $loginName))->fetch();

  // Same work whether or not the user exists
  $passwordHash = $user ? $user["password_hash"] : '$2y$10$kh80HXb7f7EuPRRXtC0osOU9..62.jM/xwueB0f4X2ywrkcuQbBxu';
  if (password_verify($password, $passwordHash) && $user) {
    logInUser($user["id"], $user["username"]);
  }
  $loginError = "Wrong username, email or password.";
}

$pageTitle = "Log in";
require "includes/header.php";
?>

    <!-- Login form -->
    <div id="form-box" class="card">
      <h2>Log in</h2>
      <p class="error"><?php echo escapeHtml($loginError); ?></p>
      <form action="login.php" method="post">
        <?php echo getCsrfInput(); ?>
        <div class="field">
          <label for="login-name">Username or email</label>
          <input type="text" id="login-name" name="login-name" value="<?php echo escapeHtml($loginName); ?>" />
        </div>
        <div class="field">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" />
        </div>
        <input type="submit" class="btn btn-primary" value="Log in" />
      </form>
      <p class="form-switch">New here? <a href="register.php">Create an account</a></p>
    </div>
 <?php require "includes/footer.php"; ?>
