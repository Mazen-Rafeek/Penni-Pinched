<?php
// Dashboard
require_once "includes/auth.php";
require_once "includes/db.php";
requireLogin();

$userId = $_SESSION["userId"];
$errors = array();

// Unused random join code
function generateJoinCode($pdo) {
  $allowedCharacters = "ABCDEFGHJKLMNPQRSTUVWXYZ23456789";
  do {
    $joinCode = "";
    for ($i = 0; $i < 8; $i++) {
      $joinCode .= $allowedCharacters[random_int(0, strlen($allowedCharacters) - 1)];
    }
    $statement = runQuery($pdo, "SELECT id FROM sheets WHERE join_code = ?", array($joinCode));
  } while ($statement->fetch());
  return $joinCode;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  verifyCsrfToken();

  // Create sheet (creator becomes admin)
  if (getPostValue("action") === "create-sheet") {
    $sheetName = getPostValue("sheet-name");
    if (!preg_match('/^.{1,50}$/u', $sheetName)) {
      $errors["sheet-name"] = "Sheet names must be 1-50 characters.";
    } else {
      $pdo->beginTransaction();
      runQuery($pdo, "INSERT INTO sheets (name, owner_id, join_code) VALUES (?, ?, ?)",
        array($sheetName, $userId, generateJoinCode($pdo)));
      runQuery($pdo, "INSERT INTO sheet_members (sheet_id, user_id, role, status, requested_at) VALUES (?, ?, 'admin', 'approved', NOW())",
        array($pdo->lastInsertId(), $userId));
      $pdo->commit();
      redirect("dashboard.php");
    }
  }

  // Join sheet (pending until the admin decides)
  if (getPostValue("action") === "join-sheet") {
    $sheetId = runQuery($pdo, "SELECT id FROM sheets WHERE join_code = ?", array(strtoupper(getPostValue("join-code"))))->fetchColumn();

    $statement = runQuery($pdo, "SELECT id FROM sheet_members WHERE sheet_id = ? AND user_id = ?", array($sheetId, $userId));

    if (!$sheetId) {
      $errors["join-code"] = "No sheet has that code.";
    } else if ($statement->fetch()) {
      $errors["join-code"] = "You have already joined or asked to join this sheet.";
    } else {
      runQuery($pdo, "INSERT INTO sheet_members (sheet_id, user_id, role, status, requested_at) VALUES (?, ?, 'member', 'pending', NOW())",
        array($sheetId, $userId));
      redirect("dashboard.php");
    }
  }

  // Leave sheet (members only)
  if (getPostValue("action") === "leave-sheet") {
    runQuery($pdo, "DELETE FROM sheet_members WHERE sheet_id = ? AND user_id = ? AND role = 'member' AND status = 'approved'",
      array((int) getPostValue("sheet-id"), $userId));
    redirect("dashboard.php");
  }
}

// My sheets
$sheets = runQuery($pdo, "
  SELECT s.id, s.name, m.role,
    (SELECT COUNT(*) FROM sheet_members WHERE sheet_id = s.id AND status = 'approved') AS member_count
  FROM sheet_members m
  JOIN sheets s ON s.id = m.sheet_id
  WHERE m.user_id = ? AND m.status = 'approved'
  ORDER BY s.name
", array($userId))->fetchAll();

// Join requests
$requests = runQuery($pdo, "
  SELECT s.name, m.status
  FROM sheet_members m
  JOIN sheets s ON s.id = m.sheet_id
  WHERE m.user_id = ? AND m.status <> 'approved'
  ORDER BY m.requested_at DESC
", array($userId))->fetchAll();

$pageScripts = array("js/validation.js");
$pageTitle = "My sheets";
require "includes/header.php";
?>

    <h1 id="page-title">My sheets</h1>

    <!-- Sheets -->
    <?php if (count($sheets) === 0) { ?>
    <p class="empty-note">You're not in any sheets yet. Create one or join with a code below.</p>
    <?php } ?>
    <div id="sheet-list">
      <?php foreach ($sheets as $sheet) { ?>
      <div class="card sheet-card">
        <h3><a href="sheet.php?sheet=<?php echo $sheet["id"]; ?>"><?php echo escapeHtml($sheet["name"]); ?></a></h3>
        <p><?php echo $sheet["member_count"]; ?> <?php echo ($sheet["member_count"] == 1) ? "member" : "members"; ?></p>
        <span class="badge badge-<?php echo $sheet["role"]; ?>"><?php echo ucfirst($sheet["role"]); ?></span>
        <?php if ($sheet["role"] === "member") { ?>
        <form action="dashboard.php" method="post" class="inline-form">
          <?php echo getCsrfInput(); ?>
          <input type="hidden" name="action" value="leave-sheet" />
          <input type="hidden" name="sheet-id" value="<?php echo $sheet["id"]; ?>" />
          <input type="submit" class="btn btn-outline btn-small confirm" value="Leave" />
        </form>
        <?php } ?>
      </div>
      <?php } ?>
    </div>

    <!-- Create / join -->
    <h2 class="section-title">Create or join a sheet</h2>
    <div id="dashboard-actions">
      <div class="card">
        <h3>New sheet</h3>
        <form action="dashboard.php" method="post">
          <?php echo getCsrfInput(); ?>
          <input type="hidden" name="action" value="create-sheet" />
          <div class="field">
            <label for="sheet-name">Sheet name</label>
            <input type="text" id="sheet-name" name="sheet-name" maxlength="50"<?php echo getInvalidClass($errors, "sheet-name"); ?> />
            <span class="error"><?php echo getFieldError($errors, "sheet-name"); ?></span>
          </div>
          <input type="submit" class="btn btn-primary" value="Create sheet" />
        </form>
      </div>
      <div class="card">
        <h3>Join with a code</h3>
        <form action="dashboard.php" method="post">
          <?php echo getCsrfInput(); ?>
          <input type="hidden" name="action" value="join-sheet" />
          <div class="field">
            <label for="join-code">Join code</label>
            <input type="text" id="join-code" name="join-code" maxlength="8"<?php echo getInvalidClass($errors, "join-code"); ?> />
            <span class="error"><?php echo getFieldError($errors, "join-code"); ?></span>
          </div>
          <input type="submit" class="btn btn-primary" value="Request to join" />
        </form>
      </div>
    </div>

    <!-- Join requests -->
    <h2 class="section-title">Join requests</h2>
    <?php if (count($requests) === 0) { ?>
    <p class="empty-note">No join requests.</p>
    <?php } ?>
    <div id="request-list">
      <?php foreach ($requests as $request) { ?>
      <div class="card request">
        <span class="request-name"><?php echo escapeHtml($request["name"]); ?></span>
        <span class="badge badge-<?php echo $request["status"]; ?>"><?php echo ($request["status"] === "pending") ? "Waiting for approval" : "Denied"; ?></span>
      </div>
      <?php } ?>
    </div>

<?php require "includes/footer.php"; ?>
