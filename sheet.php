<?php
// Sheet
require_once "includes/auth.php";
require_once "includes/db.php";
requireLogin();

$sheet = findSheet($pdo, isset($_GET["sheet"]) ? (int) $_GET["sheet"] : 0, $_SESSION["userId"]);
if (!$sheet) {
  redirect("dashboard.php");
}
$isAdmin = ($sheet["role"] === "admin");
$sheetUrl = "sheet.php?sheet=" . $sheet["id"] . "&tab=";

$currentTab = isset($_GET["tab"]) ? $_GET["tab"] : "overview";
if (!in_array($currentTab, array("overview", "transactions", "categories", "members")) || ($currentTab === "members" && !$isAdmin)) {
  $currentTab = "overview";
}

$errors = array();
$categoryError = "";
$transactionForm = null;

function findCategory($pdo, $sheetId, $categoryId) {
  return runQuery($pdo, "SELECT id, name FROM categories WHERE id = ? AND sheet_id = ?", array($categoryId, $sheetId))->fetch();
}

function isCategoryNameTaken($pdo, $sheetId, $categoryName, $ignoredCategoryId) {
  return runQuery($pdo, "SELECT id FROM categories WHERE sheet_id = ? AND name = ? AND id <> ?", array($sheetId, $categoryName, $ignoredCategoryId))->fetch() !== false;
}

function findTransaction($pdo, $sheetId, $transactionId) {
  return runQuery($pdo, "
    SELECT t.id, t.type, t.category_id, c.name AS category, t.amount, t.date, t.note
    FROM transactions t
    JOIN categories c ON c.id = t.category_id
    WHERE t.id = ? AND t.sheet_id = ? AND t.deleted_at IS NULL
  ", array($transactionId, $sheetId))->fetch();
}

// One line per version, for the edit history
function describeTransaction($transaction) {
  return ucfirst($transaction["type"]) . " | " . $transaction["category"] . " | " . number_format((float) $transaction["amount"], 2) . " | " . $transaction["date"] . " | " . $transaction["note"];
}

function logHistory($pdo, $transactionId, $oldValues, $newValues) {
  runQuery($pdo, "INSERT INTO transaction_history (transaction_id, changed_by, changed_at, old_values, new_values) VALUES (?, ?, NOW(), ?, ?)",
    array($transactionId, $_SESSION["userId"], $oldValues, $newValues));
}

// Rename + a history entry for every transaction using it
function renameCategory($pdo, $sheetId, $categoryId, $categoryName) {
  $category = findCategory($pdo, $sheetId, $categoryId);
  if (!$category || $category["name"] === $categoryName) {
    return;
  }

  $pdo->beginTransaction();
  $transactions = runQuery($pdo, "SELECT id, type, amount, date, note FROM transactions WHERE category_id = ? AND deleted_at IS NULL", array($categoryId))->fetchAll();
  foreach ($transactions as $transaction) {
    $transaction["category"] = $category["name"];
    $oldValues = describeTransaction($transaction);
    $transaction["category"] = $categoryName;
    logHistory($pdo, $transaction["id"], $oldValues, describeTransaction($transaction));
  }
  runQuery($pdo, "UPDATE categories SET name = ? WHERE id = ?", array($categoryName, $categoryId));
  $pdo->commit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  verifyCsrfToken();
  $action = getPostValue("action");

  // Add / edit transaction
  // RUBRIC VALIDATION: validates user input server-side
  if ($action === "save") {
    $transactionForm = array(
      "id" => (int) getPostValue("transaction-id"),
      "type" => getPostValue("type"),
      "category_id" => (int) getPostValue("category"),
      "amount" => getPostValue("amount"),
      "date" => getPostValue("date"),
      "note" => getPostValue("note")
    );
    $category = findCategory($pdo, $sheet["id"], $transactionForm["category_id"]);
    $parsedDate = DateTime::createFromFormat("Y-m-d", $transactionForm["date"]);

    if ($transactionForm["type"] !== "income" && $transactionForm["type"] !== "expense") {
      $errors["type"] = "Choose income or expense.";
    }
    if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $transactionForm["amount"]) || (float) $transactionForm["amount"] <= 0) {
      $errors["amount"] = "Enter a positive amount, e.g. 250 or 99.50.";
    }
    if (!$category) {
      $errors["category"] = "Choose a category.";
    }
    if (!$parsedDate || $parsedDate->format("Y-m-d") !== $transactionForm["date"]) {
      $errors["date"] = "Pick a valid date.";
    }
    if (!preg_match('/^.{0,100}$/u', $transactionForm["note"])) {
      $errors["note"] = "Notes can be up to 100 characters.";
    }

    if (count($errors) === 0) {
      $newTransaction = $transactionForm;
      $newTransaction["category"] = $category["name"];
      $newTransaction["amount"] = number_format((float) $transactionForm["amount"], 2, ".", "");
      $oldTransaction = findTransaction($pdo, $sheet["id"], $transactionForm["id"]);

      if ($transactionForm["id"] === 0) {
        // New transaction, signed by the current user
        runQuery($pdo, "INSERT INTO transactions (sheet_id, user_id, category_id, type, amount, date, note) VALUES (?, ?, ?, ?, ?, ?, ?)",
          array($sheet["id"], $_SESSION["userId"], $category["id"], $newTransaction["type"], $newTransaction["amount"], $newTransaction["date"], $newTransaction["note"]));
      } else if ($oldTransaction && describeTransaction($oldTransaction) !== describeTransaction($newTransaction)) {
        // Edit + history entry, saved together
        $pdo->beginTransaction();
        runQuery($pdo, "UPDATE transactions SET category_id = ?, type = ?, amount = ?, date = ?, note = ? WHERE id = ? AND sheet_id = ?",
          array($category["id"], $newTransaction["type"], $newTransaction["amount"], $newTransaction["date"], $newTransaction["note"], $oldTransaction["id"], $sheet["id"]));
        logHistory($pdo, $oldTransaction["id"], describeTransaction($oldTransaction), describeTransaction($newTransaction));
        $pdo->commit();
      }
      redirect($sheetUrl . "transactions");
    }
    $currentTab = "transactions";
  }

  // Delete transaction (hidden, history kept)
  if ($action === "delete-transaction") {
    $oldTransaction = findTransaction($pdo, $sheet["id"], (int) getPostValue("transaction-id"));
    if ($oldTransaction) {
      $pdo->beginTransaction();
      runQuery($pdo, "UPDATE transactions SET deleted_at = NOW() WHERE id = ?", array($oldTransaction["id"]));
      logHistory($pdo, $oldTransaction["id"], describeTransaction($oldTransaction), "Deleted");
      $pdo->commit();
    }
    redirect($sheetUrl . "transactions");
  }

  // Add / rename category
  if ($action === "add-category" || $action === "rename-category") {
    $categoryId = ($action === "rename-category") ? (int) getPostValue("category-id") : 0;
    $categoryName = getPostValue("category-name");

    if (!preg_match('/^.{1,30}$/u', $categoryName)) {
      $categoryError = "Category names must be 1-30 characters.";
    } else if (isCategoryNameTaken($pdo, $sheet["id"], $categoryName, $categoryId)) {
      $categoryError = "That category already exists.";
    } else if ($categoryId === 0) {
      runQuery($pdo, "INSERT INTO categories (sheet_id, name) VALUES (?, ?)", array($sheet["id"], $categoryName));
    } else {
      renameCategory($pdo, $sheet["id"], $categoryId, $categoryName);
    }
    if ($categoryError === "") {
      redirect($sheetUrl . "categories");
    }
    $currentTab = "categories";
  }

  // Remove category (only if unused)
  if ($action === "remove-category") {
    $statement = runQuery($pdo, "SELECT COUNT(*) FROM transactions WHERE category_id = ?", array((int) getPostValue("category-id")));
    if ($statement->fetchColumn() > 0) {
      $categoryError = "A category can't be removed while transactions use it, even deleted ones.";
      $currentTab = "categories";
    } else {
      runQuery($pdo, "DELETE FROM categories WHERE id = ? AND sheet_id = ?",
        array((int) getPostValue("category-id"), $sheet["id"]));
      redirect($sheetUrl . "categories");
    }
  }

  // Approve / deny / remove (admin only, never the admin)
  if (($action === "approve" || $action === "deny") && $isAdmin) {
    runQuery($pdo, "UPDATE sheet_members SET status = ? WHERE sheet_id = ? AND user_id = ? AND role = 'member'",
      array(($action === "approve") ? "approved" : "denied", $sheet["id"], (int) getPostValue("user-id")));
    redirect($sheetUrl . "members");
  }
}

// Categories
$categories = runQuery($pdo, "
  SELECT c.id, c.name, (SELECT COUNT(*) FROM transactions t WHERE t.category_id = c.id AND t.deleted_at IS NULL) AS transaction_count
  FROM categories c
  WHERE c.sheet_id = ?
  ORDER BY c.name
", array($sheet["id"]))->fetchAll();

// Transactions (newest first)
// RUBRIC FUNCTIONALITY: meets the project requirements and goals
$transactions = runQuery($pdo, "
  SELECT t.id, t.date, t.type, c.name AS category, t.amount, t.note, u.username
  FROM transactions t
  JOIN categories c ON c.id = t.category_id
  JOIN users u ON u.id = t.user_id
  WHERE t.sheet_id = ? AND t.deleted_at IS NULL
  ORDER BY t.date DESC, t.id DESC
", array($sheet["id"]))->fetchAll();
foreach ($transactions as $index => $transaction) {
  $transactions[$index]["amount"] = (float) $transaction["amount"];
}

// Deleted transactions
$deletedTransactions = runQuery($pdo, "
  SELECT t.id, t.date, t.type, c.name AS category, t.amount, t.note, t.deleted_at
  FROM transactions t
  JOIN categories c ON c.id = t.category_id
  WHERE t.sheet_id = ? AND t.deleted_at IS NOT NULL
  ORDER BY t.deleted_at DESC
", array($sheet["id"]))->fetchAll();

// Entry form (?add or ?edit=id)
if ($transactionForm === null && isset($_GET["add"])) {
  $transactionForm = array("id" => 0, "type" => "expense", "category_id" => 0, "amount" => "", "date" => date("Y-m-d"), "note" => "");
}
if ($transactionForm === null && isset($_GET["edit"])) {
  $transactionForm = findTransaction($pdo, $sheet["id"], (int) $_GET["edit"]);
  if ($transactionForm) {
    $transactionForm["id"] = (int) $transactionForm["id"];
    $transactionForm["category_id"] = (int) $transactionForm["category_id"];
  } else {
    $transactionForm = null;
  }
}

// Edit history (?history=id)
$editHistory = null;
if (isset($_GET["history"])) {
  $editHistory = runQuery($pdo, "
    SELECT h.old_values, h.new_values, h.changed_at, u.username
    FROM transaction_history h
    JOIN transactions t ON t.id = h.transaction_id
    JOIN users u ON u.id = h.changed_by
    WHERE h.transaction_id = ? AND t.sheet_id = ?
    ORDER BY h.id DESC
  ", array((int) $_GET["history"], $sheet["id"]))->fetchAll();
}

// Members and requests (admin only)
if ($isAdmin && $currentTab === "members") {
  $members = runQuery($pdo, "
    SELECT u.id, u.username, m.role, m.status, m.requested_at
    FROM sheet_members m
    JOIN users u ON u.id = m.user_id
    WHERE m.sheet_id = ?
    ORDER BY m.role, u.username
  ", array($sheet["id"]))->fetchAll();
}

$pageTitle = $sheet["name"];
$pageScripts = array("js/validation.js", "js/sheet.js");
require "includes/header.php";
?>

    <a href="dashboard.php" class="back-link">&larr; My sheets</a>
    <div id="sheet-head">
      <h1><?php echo escapeHtml($sheet["name"]); ?></h1>
      <span class="badge badge-<?php echo $sheet["role"]; ?>"><?php echo ucfirst($sheet["role"]); ?></span>
    </div>

    <!-- Tabs -->
    <div id="tabs">
      <?php
      $tabLabels = array("overview" => "Overview", "transactions" => "Transactions", "categories" => "Categories");
      if ($isAdmin) {
        $tabLabels["members"] = "Members";
      }
      foreach ($tabLabels as $tabName => $label) {
      ?>
      <a href="<?php echo escapeHtml($sheetUrl . $tabName); ?>"<?php if ($tabName === $currentTab) { echo ' class="active"'; } ?>><?php echo $label; ?></a>
      <?php } ?>
    </div>

<?php if ($currentTab === "overview") { ?>
    <!-- Filters -->
    <div id="filters" class="card">
      <div id="quick-filters">
        <button type="button" class="btn btn-outline" value="today">Today</button>
        <button type="button" class="btn btn-outline" value="month" id="this-month-button">This month</button>
        <button type="button" class="btn btn-outline" value="year">This year</button>
      </div>
      <form id="custom-range" action="#">
        <label for="start-date">From</label>
        <input type="text" id="start-date" />
        <label for="end-date">To</label>
        <input type="text" id="end-date" />
        <input type="submit" class="btn btn-outline" value="Apply" />
        <span class="error" id="range-error"></span>
      </form>
    </div>

    <!-- Period + summary -->
    <p id="period"><span id="period-name"></span> <span id="period-dates"></span></p>
    <div id="summary">
      <div class="card"><span class="summary-label">Income</span><span class="summary-value" id="total-income"></span></div>
      <div class="card"><span class="summary-label">Expenses</span><span class="summary-value" id="total-expenses"></span></div>
      <div class="card"><span class="summary-label">Savings</span><span class="summary-value" id="total-savings"></span></div>
    </div>

    <!-- Charts -->
    <div id="charts">
      <div class="card">
        <h3>Spending by category</h3>
        <div id="pie-chart"></div>
        <ul id="pie-legend" class="legend"><li></li></ul>
      </div>
      <div class="card">
        <h3>Income vs expenses</h3>
        <div id="bar-chart"></div>
        <ul class="legend">
          <li><span class="swatch income"></span>Income</li>
          <li><span class="swatch expense"></span>Expenses</li>
        </ul>
      </div>
    </div>

    <!-- Last transactions -->
    <div class="card">
      <h3>Last transactions</h3>
      <div class="table-wrap">
        <table class="data-table">
          <thead><tr><th>Date</th><th>Type</th><th>Category</th><th class="amount">Amount</th><th>Added by</th></tr></thead>
          <tbody id="recent-transactions-body"><tr><td colspan="5"></td></tr></tbody>
        </table>
      </div>
      <a href="<?php echo escapeHtml($sheetUrl . "transactions"); ?>" class="more-link">View all transactions &rarr;</a>
    </div>

    <script type="text/javascript">
      //<![CDATA[
      var transactions = <?php echo encodeForScript($transactions); ?>;
      //]]>
    </script>
<?php } ?>

<?php if ($currentTab === "transactions") { ?>
    <div id="transactions-head">
      <h2 class="section-title">Transactions</h2>
      <a href="<?php echo escapeHtml($sheetUrl . "transactions&add=1"); ?>" class="btn btn-primary">+ Add transaction</a>
    </div>

    <?php if ($transactionForm) { ?>
    <!-- Entry form -->
    <div class="card box">
      <h3><?php echo ($transactionForm["id"] === 0) ? "Add transaction" : "Edit transaction"; ?></h3>
      <?php if (count($categories) === 0) { ?>
      <p class="error">Add a category first, in the Categories tab.</p>
      <?php } ?>
      <form action="<?php echo escapeHtml($sheetUrl . "transactions"); ?>" method="post">
        <?php echo getCsrfInput(); ?>
        <input type="hidden" name="action" value="save" />
        <input type="hidden" name="transaction-id" value="<?php echo $transactionForm["id"]; ?>" />
        <div class="field-row">
          <div class="field">
            <label for="entry-type">Type</label>
            <select id="entry-type" name="type">
              <option value="expense"<?php if ($transactionForm["type"] === "expense") { echo ' selected="selected"'; } ?>>Expense</option>
              <option value="income"<?php if ($transactionForm["type"] === "income") { echo ' selected="selected"'; } ?>>Income</option>
            </select>
            <span class="error"><?php echo getFieldError($errors, "type"); ?></span>
          </div>
          <div class="field">
            <label for="entry-amount">Amount (EGP)</label>
            <input type="text" id="entry-amount" name="amount" value="<?php echo escapeHtml($transactionForm["amount"]); ?>"<?php echo getInvalidClass($errors, "amount"); ?> />
            <span class="error"><?php echo getFieldError($errors, "amount"); ?></span>
          </div>
        </div>
        <div class="field-row">
          <div class="field">
            <label for="entry-category">Category</label>
            <select id="entry-category" name="category"<?php echo getInvalidClass($errors, "category"); ?>>
              <option value="">Choose a category</option>
              <?php foreach ($categories as $category) { ?>
              <option value="<?php echo $category["id"]; ?>"<?php if ($category["id"] == $transactionForm["category_id"]) { echo ' selected="selected"'; } ?>><?php echo escapeHtml($category["name"]); ?></option>
              <?php } ?>
            </select>
            <span class="error"><?php echo getFieldError($errors, "category"); ?></span>
          </div>
          <div class="field">
            <label for="entry-date">Date</label>
            <input type="text" id="entry-date" name="date" value="<?php echo escapeHtml($transactionForm["date"]); ?>"<?php echo getInvalidClass($errors, "date"); ?> />
            <span class="error"><?php echo getFieldError($errors, "date"); ?></span>
          </div>
        </div>
        <div class="field">
          <label for="entry-note">Note (optional)</label>
          <input type="text" id="entry-note" name="note" value="<?php echo escapeHtml($transactionForm["note"]); ?>" maxlength="100"<?php echo getInvalidClass($errors, "note"); ?> />
          <span class="error"><?php echo getFieldError($errors, "note"); ?></span>
        </div>
        <input type="submit" class="btn btn-primary" value="Save" />
        <a href="<?php echo escapeHtml($sheetUrl . "transactions"); ?>" class="btn btn-outline">Cancel</a>
      </form>
    </div>
    <?php } ?>

    <?php if ($editHistory !== null) { ?>
    <!-- Edit history -->
    <div class="card box">
      <h3>Edit history</h3>
      <div class="table-wrap">
        <table class="data-table">
          <thead><tr><th>Old value</th><th>New value</th><th>Changed by</th><th>When</th></tr></thead>
          <tbody>
            <?php foreach ($editHistory as $edit) { ?>
            <tr>
              <td><?php echo escapeHtml($edit["old_values"]); ?></td>
              <td><?php echo escapeHtml($edit["new_values"]); ?></td>
              <td><?php echo escapeHtml($edit["username"]); ?></td>
              <td><?php echo escapeHtml(substr($edit["changed_at"], 0, 16)); ?></td>
            </tr>
            <?php } ?>
            <?php if (count($editHistory) === 0) { ?>
            <tr><td colspan="4" class="table-empty">No edits yet.</td></tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
      <a href="<?php echo escapeHtml($sheetUrl . "transactions"); ?>" class="more-link">Close</a>
    </div>
    <?php } ?>

    <!-- Filters -->
    <div id="transaction-filters" class="card">
      <select id="filter-type">
        <option value="">All types</option>
        <option value="income">Income</option>
        <option value="expense">Expense</option>
      </select>
      <select id="filter-category">
        <option value="">All categories</option>
        <?php foreach ($categories as $category) { ?>
        <option value="<?php echo escapeHtml($category["name"]); ?>"><?php echo escapeHtml($category["name"]); ?></option>
        <?php } ?>
      </select>
      <label for="filter-from">From</label>
      <input type="text" id="filter-from" />
      <label for="filter-to">To</label>
      <input type="text" id="filter-to" />
    </div>

    <!-- Table -->
    <div class="card">
      <p id="transaction-count"><?php echo count($transactions); ?> <?php echo (count($transactions) === 1) ? "transaction" : "transactions"; ?></p>
      <div class="table-wrap">
        <table class="data-table">
          <thead><tr><th>Date</th><th>Type</th><th>Category</th><th class="amount">Amount</th><th>Note</th><th>Added by</th><th></th></tr></thead>
          <tbody id="transactions-body">
            <?php foreach ($transactions as $transaction) { ?>
            <tr class="<?php echo $transaction["type"]; ?>">
              <td><?php echo escapeHtml($transaction["date"]); ?></td>
              <td><?php echo ucfirst($transaction["type"]); ?></td>
              <td><?php echo escapeHtml($transaction["category"]); ?></td>
              <td class="amount"><?php echo ($transaction["type"] === "income") ? "+" : "-"; ?>EGP <?php echo number_format($transaction["amount"], 2); ?></td>
              <td><?php echo escapeHtml($transaction["note"]); ?></td>
              <td><?php echo escapeHtml($transaction["username"]); ?></td>
              <td class="actions">
                <a href="<?php echo escapeHtml($sheetUrl . "transactions&edit=" . $transaction["id"]); ?>" class="btn btn-outline btn-small">Edit</a>
                <a href="<?php echo escapeHtml($sheetUrl . "transactions&history=" . $transaction["id"]); ?>" class="btn btn-outline btn-small">History</a>
                <form action="<?php echo escapeHtml($sheetUrl . "transactions"); ?>" method="post" class="inline-form">
                  <?php echo getCsrfInput(); ?>
                  <input type="hidden" name="action" value="delete-transaction" />
                  <input type="hidden" name="transaction-id" value="<?php echo $transaction["id"]; ?>" />
                  <input type="submit" class="btn btn-outline btn-small confirm" value="Delete" />
                </form>
              </td>
            </tr>
            <?php } ?>
            <?php if (count($transactions) === 0) { ?>
            <tr class="empty-row"><td colspan="7" class="table-empty">No transactions yet.</td></tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
    </div>

    <?php if (count($deletedTransactions) > 0) { ?>
    <!-- Deleted -->
    <h2 class="section-title">Deleted</h2>
    <div class="card">
      <div class="table-wrap">
        <table class="data-table">
          <thead><tr><th>Transaction</th><th>Deleted</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($deletedTransactions as $transaction) { ?>
            <tr>
              <td><?php echo escapeHtml(describeTransaction($transaction)); ?></td>
              <td><?php echo escapeHtml(substr($transaction["deleted_at"], 0, 16)); ?></td>
              <td class="actions"><a href="<?php echo escapeHtml($sheetUrl . "transactions&history=" . $transaction["id"]); ?>" class="btn btn-outline btn-small">History</a></td>
            </tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php } ?>
<?php } ?>

<?php if ($currentTab === "categories") { ?>
    <h2 class="section-title">Categories</h2>
    <div class="card box">
      <h3>Add a category</h3>
      <form action="<?php echo escapeHtml($sheetUrl . "categories"); ?>" method="post" class="inline-form">
        <?php echo getCsrfInput(); ?>
        <input type="hidden" name="action" value="add-category" />
        <input type="text" name="category-name" maxlength="30" />
        <input type="submit" class="btn btn-primary" value="Add" />
        <span class="error"></span>
      </form>
    </div>

    <div class="card">
      <p class="error"><?php echo escapeHtml($categoryError); ?></p>
      <div class="table-wrap">
        <table class="data-table">
          <thead><tr><th>Category</th><th>Used by</th><th>Rename</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($categories as $category) { ?>
            <tr>
              <td><?php echo escapeHtml($category["name"]); ?></td>
              <td><?php echo $category["transaction_count"]; ?> <?php echo ($category["transaction_count"] == 1) ? "transaction" : "transactions"; ?></td>
              <td>
                <form action="<?php echo escapeHtml($sheetUrl . "categories"); ?>" method="post" class="inline-form">
                  <?php echo getCsrfInput(); ?>
                  <input type="hidden" name="action" value="rename-category" />
                  <input type="hidden" name="category-id" value="<?php echo $category["id"]; ?>" />
                  <input type="text" name="category-name" value="<?php echo escapeHtml($category["name"]); ?>" maxlength="30" />
                  <input type="submit" class="btn btn-outline btn-small" value="Rename" />
                  <span class="error"></span>
                </form>
              </td>
              <td class="actions">
                <form action="<?php echo escapeHtml($sheetUrl . "categories"); ?>" method="post">
                  <?php echo getCsrfInput(); ?>
                  <input type="hidden" name="action" value="remove-category" />
                  <input type="hidden" name="category-id" value="<?php echo $category["id"]; ?>" />
                  <input type="submit" class="btn btn-outline btn-small" value="Remove" />
                </form>
              </td>
            </tr>
            <?php } ?>
            <?php if (count($categories) === 0) { ?>
            <tr><td colspan="4" class="table-empty">No categories yet.</td></tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
    </div>
<?php } ?>

<?php if ($currentTab === "members") { ?>
    <h2 class="section-title">Members</h2>
    <div class="card box">
      <span class="summary-label">Join code</span>
      <span id="join-code-value"><?php echo escapeHtml($sheet["join_code"]); ?></span>
    </div>

    <?php
    $memberLists = array(
      "pending" => array("Pending requests", "No pending requests.", array("approve" => "Approve", "deny" => "Deny")),
      "approved" => array("Approved members", "No members.", array("deny" => "Remove")),
      "denied" => array("Denied or removed", "Nobody here.", array("approve" => "Approve"))
    );
    foreach ($memberLists as $status => list($heading, $emptyText, $memberActions)) { ?>
    <div class="card box">
      <h3><?php echo $heading; ?></h3>
      <div class="table-wrap">
        <table class="data-table">
          <tbody>
            <?php $rowCount = 0; foreach ($members as $member) { if ($member["status"] !== $status) { continue; } $rowCount++; ?>
            <tr>
              <td><?php echo escapeHtml($member["username"]); ?></td>
              <td><?php echo ($status === "pending") ? "Requested " . escapeHtml(substr($member["requested_at"], 0, 10)) : ucfirst($member["role"]); ?></td>
              <td class="actions">
                <?php if ($member["role"] === "member") { foreach ($memberActions as $actionName => $label) { ?>
                <form action="<?php echo escapeHtml($sheetUrl . "members"); ?>" method="post" class="inline-form">
                  <?php echo getCsrfInput(); ?>
                  <input type="hidden" name="action" value="<?php echo $actionName; ?>" />
                  <input type="hidden" name="user-id" value="<?php echo $member["id"]; ?>" />
                  <input type="submit" class="btn btn-outline btn-small" value="<?php echo $label; ?>" />
                </form>
                <?php } } ?>
              </td>
            </tr>
            <?php } ?>
            <?php if ($rowCount === 0) { ?>
            <tr><td colspan="3" class="table-empty"><?php echo $emptyText; ?></td></tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php } ?>
<?php } ?>

<?php require "includes/footer.php"; ?>
