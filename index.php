<?php
// Landing page
require_once "includes/auth.php";
$pageTitle = "Shared budgeting made simple";
require "includes/header.php";
?>

    <!-- Hero -->
    <div id="hero">
      <h1>Track every penny.<br />Together.</h1>
      <p>A free, shared income and expense sheet for students, roommates and families. Every entry is signed and every edit is logged.</p>
      <div class="hero-actions">
        <a href="register.php" class="btn btn-primary">Create a free account</a>
        <a href="login.php" class="btn btn-outline">I already have an account</a>
      </div>
    </div>

    <!-- Features -->
    <div id="features">
      <div class="card">
        <h3>Shared sheets</h3>
        <p>Invite people with a join code. The admin approves or denies each request.</p>
      </div>
      <div class="card">
        <h3>Signed and tracked</h3>
        <p>Every entry shows who added it, with a full history of every edit.</p>
      </div>
      <div class="card">
        <h3>Savings, automatically</h3>
        <p>Filter by day, month, year or custom dates and see income minus expenses instantly.</p>
      </div>
      <div class="card">
        <h3>See where it goes</h3>
        <p>Charts break down spending by category and compare income vs expenses over time.</p>
      </div>
    </div>

<?php require "includes/footer.php"; ?>
