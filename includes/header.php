<?php // RUBRIC HTML: uses well-formed XHTML syntax ?>
<?php // RUBRIC HTML: validates against W3C XHTML standards ?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="en" lang="en">
<head>
  <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?php echo escapeHtml($pageTitle); ?> | Penni Pinched</title>
<?php // RUBRIC HTML: separates content (XHTML) from presentation (CSS) ?>
<?php // RUBRIC CSS: uses external CSS files for styling ?>
  <link rel="stylesheet" type="text/css" href="css/style.css" />
  <link rel="shortcut icon" type="image/x-icon" href="favicon.ico" />
</head>
<body>

<?php // RUBRIC HTML: code readability and organization (indentation, comments) ?>
  <!-- Header -->
  <div id="site-header">
    <div class="container">
      <?php if (isLoggedIn()) { ?>
      <a href="dashboard.php" class="logo">Penni<span>Pinched</span></a>
      <div id="main-nav">
        <a href="dashboard.php">My sheets</a>
        <span class="nav-user"><?php echo escapeHtml($_SESSION["username"]); ?></span>
        <form id="logout-form" action="logout.php" method="post">
          <?php echo getCsrfInput(); ?>
          <input type="submit" class="link-button" value="Log out" />
        </form>
      </div>
      <?php } else { ?>
      <a href="index.php" class="logo">Penni<span>Pinched</span></a>
      <div id="main-nav">
        <a href="index.php">Home</a>
        <a href="login.php">Login</a>
        <a href="register.php" class="btn btn-primary">Register</a>
      </div>
      <?php } ?>
    </div>
  </div>

  <div class="container">
