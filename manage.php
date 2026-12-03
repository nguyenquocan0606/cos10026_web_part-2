<?php
/**
 * HR manager page: list, filter, sort, view, update and delete EOIs.
 * Only logged-in managers may open it (login.php / auth.php).
 */
require_once __DIR__ . '/auth.php';
require_login();
require_once __DIR__ . '/functions.php';

// Fields the manager may sort by: column name => label.
// Only these keys ever reach the ORDER BY clause.
$sortFields = [
    'EOInumber'     => 'EOI number',
    'job_reference' => 'Job reference',
    'first_name'    => 'First name',
    'last_name'     => 'Last name',
    'status'        => 'Status',
];
$statuses = ['New', 'Current', 'Final'];

/** A job reference is exactly 5 letters or digits, as on the apply form. */
function validJobReference(string $ref): bool
{
    return preg_match('/^[A-Za-z0-9]{5}$/', $ref) === 1;
}

/**
 * Build a "contains" pattern for LIKE.
 * % and _ are wildcards in LIKE, so they are escaped with ! to be matched as
 * normal characters (otherwise typing % would match every applicant).
 */
function likeContains(string $text): string
{
    return '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $text) . '%';
}

/** Save a message for the next page load (used with Post/Redirect/Get). */
function setFlash(string $message, string $type = 'success'): void
{
    $_SESSION['manage_flash'] = ['message' => $message, 'type' => $type];
}

/**
 * Prepare, bind and run one query on the eoi table.
 * Returns the executed statement, or null (and logs why) if any step failed,
 * for example when the eoi table has not been imported yet.
 */
function runEoiQuery(mysqli $conn, string $sql, string $types = '', array $params = []): ?mysqli_stmt
{
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        error_log('Manage query could not be prepared: ' . $conn->error);
        return null;
    }
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    if (!$stmt->execute()) {
        error_log('Manage query failed: ' . $stmt->error);
        $stmt->close();
        return null;
    }
    return $stmt;
}

$dbErrorMessage = 'The EOI table could not be read or changed. Check that the SQL file has been imported.';

// ---------- Filter, sort and view values (GET) ----------
$filterRef = strtoupper(cleanText($_GET['job_reference'] ?? ''));
$filterFirst = cleanText($_GET['first_name'] ?? '');
$filterLast = cleanText($_GET['last_name'] ?? '');
$filterStatus = in_array($_GET['status'] ?? '', $statuses, true) ? $_GET['status'] : '';
$sort = (isset($_GET['sort']) && is_string($_GET['sort']) && array_key_exists($_GET['sort'], $sortFields))
    ? $_GET['sort'] : 'EOInumber';
$order = (($_GET['order'] ?? '') === 'desc') ? 'desc' : 'asc';

// (int) turns anything that is not a number (e.g. ?view=abc) into 0.
$viewId = (int)($_GET['view'] ?? 0);
$confirmRef = strtoupper(cleanText($_GET['confirm_delete'] ?? ''));

// The current list, so every action can send the manager back to it.
$listParams = [
    'job_reference' => $filterRef,
    'first_name'    => $filterFirst,
    'last_name'     => $filterLast,
    'status'        => $filterStatus,
    'sort'          => $sort,
    'order'         => $order,
];
$pageUrl = 'manage.php?' . http_build_query($listParams);

// ---------- Message from the previous request (flash) ----------
$message = '';
$messageType = 'success';
if (isset($_SESSION['manage_flash'])) {
    $message = $_SESSION['manage_flash']['message'];
    $messageType = $_SESSION['manage_flash']['type'];
    unset($_SESSION['manage_flash']); // show it once only
}

$conn = dbConnect();
if ($conn === null) {
    $message = 'Cannot connect to the database. Check settings.php.';
    $messageType = 'error';
}

// ---------- Actions (POST), then Redirect, then Get ----------
// After every change the browser is redirected to a normal GET page, so
// refreshing (F5) never sends the same update or delete a second time.
if ($conn !== null && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    $token = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '';

    if (!csrf_valid($token)) {
        setFlash('Your session has expired. Please try again.', 'error');

    } elseif ($action === 'update_status') {
        $eoiNumber = (int)($_POST['eoi_number'] ?? 0);
        $newStatus = (string)($_POST['status'] ?? '');

        if ($eoiNumber > 0 && in_array($newStatus, $statuses, true)) {
            $stmt = runEoiQuery($conn, 'UPDATE eoi SET status = ? WHERE EOInumber = ?', 'si', [$newStatus, $eoiNumber]);
            if ($stmt === null) {
                setFlash($dbErrorMessage, 'error');
            } else {
                if ($stmt->affected_rows > 0) {
                    setFlash("EOI #$eoiNumber is now $newStatus.");
                } else {
                    setFlash("No change: EOI #$eoiNumber was not found or is already $newStatus.", 'error');
                }
                $stmt->close();
            }
        } else {
            setFlash('Choose a valid EOI and status.', 'error');
        }

    } elseif ($action === 'delete_confirm') {
        $ref = strtoupper(cleanText($_POST['delete_reference'] ?? ''));

        if (validJobReference($ref)) {
            $stmt = runEoiQuery($conn, 'DELETE FROM eoi WHERE job_reference = ?', 's', [$ref]);
            if ($stmt === null) {
                setFlash($dbErrorMessage, 'error');
            } else {
                $deleted = $stmt->affected_rows;
                $stmt->close();
                setFlash("Deleted $deleted EOI" . ($deleted === 1 ? '' : 's') . " for job $ref.");
            }
        } else {
            setFlash('Enter a job reference of exactly 5 letters or digits.', 'error');
        }

    } else {
        setFlash('Unknown action.', 'error');
    }

    $conn->close();
    header('Location: ' . $pageUrl);
    exit;
}

// ---------- Delete step 1: confirmation (GET, changes nothing) ----------
$confirmCount = 0;
if ($conn !== null && $confirmRef !== '') {
    if (!validJobReference($confirmRef)) {
        $message = 'Enter a job reference of exactly 5 letters or digits.';
        $messageType = 'error';
        $confirmRef = '';
    } else {
        $stmt = runEoiQuery($conn, 'SELECT COUNT(*) FROM eoi WHERE job_reference = ?', 's', [$confirmRef]);
        if ($stmt !== null) {
            $stmt->bind_result($confirmCount);
            $stmt->fetch();
            $stmt->close();
        }

        if ($stmt === null) {
            $message = $dbErrorMessage;
            $messageType = 'error';
            $confirmRef = '';
        } elseif ($confirmCount === 0) {
            $message = "There are no EOIs for job $confirmRef, so nothing was deleted.";
            $messageType = 'error';
            $confirmRef = '';
        }
    }
}

// ---------- Summary statistics ----------
$statusTotals = ['New' => 0, 'Current' => 0, 'Final' => 0];
$jobTotals = [];
if ($conn !== null) {
    $result = $conn->query('SELECT status, COUNT(*) AS total FROM eoi GROUP BY status');
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $statusTotals[$row['status']] = (int)$row['total'];
        }
        $result->free();
    }

    // SUM(status = 'New') counts the rows where the condition is true.
    $result = $conn->query(
        "SELECT job_reference,
                COUNT(*) AS total,
                SUM(status = 'New') AS new_count
           FROM eoi
          GROUP BY job_reference
          ORDER BY job_reference"
    );
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $jobTotals[] = $row;
        }
        $result->free();
    }
}
$grandTotal = array_sum($statusTotals);

// ---------- One EOI in full (?view=number) ----------
$detail = null;
if ($conn !== null && isset($_GET['view'])) {
    if ($viewId > 0) {
        $stmt = runEoiQuery($conn, 'SELECT * FROM eoi WHERE EOInumber = ?', 'i', [$viewId]);
        if ($stmt !== null) {
            $detail = $stmt->get_result()->fetch_assoc();
            $stmt->close();
        }
    }
    if (!$detail) {
        $message = 'That EOI was not found.';
        $messageType = 'error';
    }
}

// ---------- Results ----------
$rows = [];
if ($conn !== null) {
    $conditions = [];
    $types = '';
    $params = [];

    if ($filterRef !== '') {
        $conditions[] = 'job_reference = ?';
        $types .= 's';
        $params[] = $filterRef;
    }
    if ($filterFirst !== '') {
        // Partial match: "an" finds "An", "Hoang" and "Andrew".
        $conditions[] = "first_name LIKE ? ESCAPE '!'";
        $types .= 's';
        $params[] = likeContains($filterFirst);
    }
    if ($filterLast !== '') {
        $conditions[] = "last_name LIKE ? ESCAPE '!'";
        $types .= 's';
        $params[] = likeContains($filterLast);
    }
    if ($filterStatus !== '') {
        $conditions[] = 'status = ?';
        $types .= 's';
        $params[] = $filterStatus;
    }

    $sql = "SELECT EOInumber, job_reference, first_name, last_name, email, phone,
                   CONCAT_WS(', ', skill1, skill2, skill3, skill4, skill5) AS skills, status
              FROM eoi";
    if ($conditions) {
        $sql .= ' WHERE ' . implode(' AND ', $conditions);
    }
    // $sort and $order come from the allow-lists above, never straight from the user.
    $sql .= " ORDER BY $sort " . strtoupper($order) . ', EOInumber ASC';

    $stmt = runEoiQuery($conn, $sql, $types, $params);
    if ($stmt !== null) {
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    } else {
        $message = $dbErrorMessage;
        $messageType = 'error';
    }
    $conn->close();
}

$isFiltered = ($filterRef !== '' || $filterFirst !== '' || $filterLast !== '' || $filterStatus !== '');
$csrfToken = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Edbridge HR manager page for reviewing expressions of interest.">
  <meta name="author" content="Nguyen Quoc An | W3bb">
  <meta name="robots" content="noindex">
  <title>Manage EOIs | Edbridge</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Atkinson+Hyperlegible:wght@400;700&amp;family=Fraunces:opsz,wght@9..144,600&amp;display=swap">
  <link rel="stylesheet" href="styles/styles.css">
</head>
<body class="manage-page">
<?php include __DIR__ . '/header.inc'; ?>

  <main id="main">
    <div class="manage-title">
      <h1>Manage EOIs</h1>
      <p>Logged in as <strong><?php echo safeOutput($_SESSION[SESSION_USERNAME] ?? ''); ?></strong> &middot; <a href="logout.php">Log out</a>
        <br><small>For your security you will be logged out after <?php echo SESSION_TIMEOUT_MINUTES; ?> minutes of inactivity.</small></p>
    </div>

<?php if ($message !== ''): ?>
    <p class="manage-message manage-message-<?php echo $messageType === 'error' ? 'error' : 'success'; ?>" role="<?php echo $messageType === 'error' ? 'alert' : 'status'; ?>"><?php echo safeOutput($message); ?></p>
<?php endif; ?>

    <!-- Summary statistics -->
    <section class="manage-summary" aria-labelledby="summary-heading">
      <h2 id="summary-heading">Overview</h2>
      <ul class="manage-stats">
        <li class="manage-stat">
          <a href="manage.php"><span class="manage-stat-number"><?php echo $grandTotal; ?></span> Total EOIs</a>
        </li>
<?php foreach ($statusTotals as $status => $total): ?>
        <li class="manage-stat manage-stat-<?php echo strtolower($status); ?>">
          <a href="manage.php?status=<?php echo $status; ?>"><span class="manage-stat-number"><?php echo $total; ?></span> <?php echo $status; ?></a>
        </li>
<?php endforeach; ?>
      </ul>

<?php if ($jobTotals): ?>
      <div class="manage-table-scroll" role="region" aria-labelledby="job-totals-caption" tabindex="0">
        <table class="manage-table manage-job-totals">
          <caption id="job-totals-caption">EOIs per job</caption>
          <thead>
            <tr>
              <th scope="col">Job ref</th>
              <th scope="col">Total</th>
              <th scope="col">Still New</th>
            </tr>
          </thead>
          <tbody>
<?php foreach ($jobTotals as $job): ?>
            <tr>
              <th scope="row"><a href="manage.php?job_reference=<?php echo urlencode($job['job_reference']); ?>"><?php echo safeOutput($job['job_reference']); ?></a></th>
              <td><?php echo (int)$job['total']; ?></td>
              <td><?php echo (int)$job['new_count']; ?></td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </div>
<?php endif; ?>
    </section>

<?php if ($detail): ?>
    <!-- One EOI in full -->
    <section class="manage-detail" id="eoi-detail" aria-labelledby="detail-heading">
      <h2 id="detail-heading">EOI #<?php echo safeOutput($detail['EOInumber']); ?>: <?php echo safeOutput($detail['first_name'] . ' ' . $detail['last_name']); ?></h2>
      <dl>
        <dt>Job reference</dt><dd><?php echo safeOutput($detail['job_reference']); ?></dd>
        <dt>Status</dt><dd><?php echo safeOutput($detail['status']); ?></dd>
        <dt>Date of birth</dt><dd><?php echo safeOutput(date('d/m/Y', strtotime($detail['date_of_birth']))); ?></dd>
        <dt>Gender</dt><dd><?php echo safeOutput($detail['gender']); ?></dd>
        <dt>Address</dt><dd><?php echo safeOutput($detail['street_address'] . ', ' . $detail['suburb'] . ' ' . $detail['state'] . ' ' . $detail['postcode']); ?></dd>
        <dt>Email</dt><dd><a href="mailto:<?php echo safeOutput($detail['email']); ?>"><?php echo safeOutput($detail['email']); ?></a></dd>
        <dt>Phone</dt><dd><?php echo safeOutput($detail['phone']); ?></dd>
        <dt>Skills</dt>
        <dd><?php
            $skills = array_filter([$detail['skill1'], $detail['skill2'], $detail['skill3'], $detail['skill4'], $detail['skill5']]);
            echo $skills ? safeOutput(implode(', ', $skills)) : 'None selected';
        ?></dd>
        <dt>Other skills</dt>
        <dd><?php echo $detail['other_skills'] !== null && $detail['other_skills'] !== ''
            ? nl2br(safeOutput($detail['other_skills']))
            : 'None given'; ?></dd>
      </dl>
      <p><a href="<?php echo safeOutput($pageUrl); ?>">Close details</a></p>
    </section>
<?php endif; ?>

<?php if ($confirmRef !== ''): ?>
    <!-- Delete step 2: confirmation without JavaScript -->
    <section class="manage-confirm" aria-labelledby="confirm-heading">
      <h2 id="confirm-heading">Confirm delete</h2>
      <p>This will permanently delete <strong><?php echo $confirmCount; ?></strong> EOI<?php echo $confirmCount === 1 ? '' : 's'; ?> for job <strong><?php echo safeOutput($confirmRef); ?></strong>. This cannot be undone.</p>
      <form action="<?php echo safeOutput($pageUrl); ?>" method="post" novalidate>
        <input type="hidden" name="csrf_token" value="<?php echo safeOutput($csrfToken); ?>">
        <input type="hidden" name="action" value="delete_confirm">
        <input type="hidden" name="delete_reference" value="<?php echo safeOutput($confirmRef); ?>">
        <button type="submit" class="manage-danger">Yes, delete them</button>
        <a class="manage-cancel" href="<?php echo safeOutput($pageUrl); ?>">Cancel</a>
      </form>
    </section>
<?php endif; ?>

    <div class="manage-tools">
      <!-- Filter and sort -->
      <section class="manage-panel" aria-labelledby="filter-heading">
        <h2 id="filter-heading">Find EOIs</h2>
        <p>Names match partly, e.g. "ng" finds Nguyen and Hoang.</p>
        <form action="manage.php" method="get" novalidate>
          <div class="manage-fields">
            <div>
              <label for="filter_job_reference">Job reference</label>
              <input type="text" id="filter_job_reference" name="job_reference" maxlength="5" value="<?php echo safeOutput($filterRef); ?>">
            </div>
            <div>
              <label for="filter_first_name">First name</label>
              <input type="text" id="filter_first_name" name="first_name" maxlength="20" value="<?php echo safeOutput($filterFirst); ?>">
            </div>
            <div>
              <label for="filter_last_name">Last name</label>
              <input type="text" id="filter_last_name" name="last_name" maxlength="20" value="<?php echo safeOutput($filterLast); ?>">
            </div>
            <div>
              <label for="filter_status">Status</label>
              <select id="filter_status" name="status">
                <option value="">All</option>
<?php foreach ($statuses as $status): ?>
                <option value="<?php echo $status; ?>"<?php if ($status === $filterStatus) echo ' selected'; ?>><?php echo $status; ?></option>
<?php endforeach; ?>
              </select>
            </div>
            <div>
              <label for="sort">Sort by</label>
              <select id="sort" name="sort">
<?php foreach ($sortFields as $field => $label): ?>
                <option value="<?php echo $field; ?>"<?php if ($field === $sort) echo ' selected'; ?>><?php echo $label; ?></option>
<?php endforeach; ?>
              </select>
            </div>
            <div>
              <label for="order">Order</label>
              <select id="order" name="order">
                <option value="asc"<?php if ($order === 'asc') echo ' selected'; ?>>Ascending</option>
                <option value="desc"<?php if ($order === 'desc') echo ' selected'; ?>>Descending</option>
              </select>
            </div>
          </div>
          <div class="manage-actions">
            <button type="submit">Search</button>
            <a href="manage.php">Show all EOIs</a>
          </div>
        </form>
      </section>

      <!-- Delete step 1: choose a job reference (GET only shows the confirmation) -->
      <section class="manage-panel" aria-labelledby="delete-heading">
        <h2 id="delete-heading">Delete EOIs by job</h2>
        <p>Removes every EOI for one job reference. You will be asked to confirm first.</p>
        <form action="manage.php" method="get" novalidate>
<?php foreach ($listParams as $name => $value): ?>
          <input type="hidden" name="<?php echo $name; ?>" value="<?php echo safeOutput($value); ?>">
<?php endforeach; ?>
          <label for="confirm_delete">Job reference</label>
          <div class="manage-actions">
            <input type="text" id="confirm_delete" name="confirm_delete" maxlength="5">
            <button type="submit" class="manage-danger">Delete&hellip;</button>
          </div>
        </form>
      </section>
    </div>

    <!-- Results -->
    <section aria-labelledby="results-heading">
      <h2 id="results-heading"><?php echo $isFiltered ? 'Matching EOIs' : 'All EOIs'; ?></h2>
      <p><?php echo count($rows); ?> EOI<?php echo count($rows) === 1 ? '' : 's'; ?> found, sorted by <?php echo safeOutput(strtolower($sortFields[$sort])); ?> (<?php echo $order === 'asc' ? 'ascending' : 'descending'; ?>). Select an EOI number to see the full application.</p>

<?php if ($rows): ?>
      <div class="manage-table-scroll" role="region" aria-labelledby="results-heading" tabindex="0">
        <table class="manage-table">
          <thead>
            <tr>
              <th scope="col">EOI #</th>
              <th scope="col">Job ref</th>
              <th scope="col">First name</th>
              <th scope="col">Last name</th>
              <th scope="col">Email</th>
              <th scope="col">Phone</th>
              <th scope="col">Skills</th>
              <th scope="col">Status</th>
            </tr>
          </thead>
          <tbody>
<?php foreach ($rows as $row): ?>
<?php $id = (int)$row['EOInumber']; ?>
            <tr<?php if ($detail && (int)$detail['EOInumber'] === $id) echo ' class="manage-row-selected"'; ?>>
              <th scope="row"><a href="<?php echo safeOutput($pageUrl . '&view=' . $id); ?>#eoi-detail" aria-label="View EOI <?php echo $id; ?> in full"><?php echo $id; ?></a></th>
              <td><?php echo safeOutput($row['job_reference']); ?></td>
              <td><?php echo safeOutput($row['first_name']); ?></td>
              <td><?php echo safeOutput($row['last_name']); ?></td>
              <td><?php echo safeOutput($row['email']); ?></td>
              <td><?php echo safeOutput($row['phone']); ?></td>
              <td><?php echo safeOutput($row['skills']); ?></td>
              <td>
                <form class="manage-status" action="<?php echo safeOutput($pageUrl); ?>" method="post" novalidate>
                  <input type="hidden" name="csrf_token" value="<?php echo safeOutput($csrfToken); ?>">
                  <input type="hidden" name="action" value="update_status">
                  <input type="hidden" name="eoi_number" value="<?php echo $id; ?>">
                  <label class="visually-hidden" for="status_<?php echo $id; ?>">Status for EOI <?php echo $id; ?></label>
                  <select id="status_<?php echo $id; ?>" name="status">
<?php foreach ($statuses as $status): ?>
                    <option value="<?php echo $status; ?>"<?php if ($status === $row['status']) echo ' selected'; ?>><?php echo $status; ?></option>
<?php endforeach; ?>
                  </select>
                  <button type="submit">Update</button>
                </form>
              </td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </div>
<?php else: ?>
      <p class="manage-empty">No EOIs match these filters.</p>
<?php endif; ?>
    </section>
  </main>

<?php include __DIR__ . '/footer.inc'; ?>
</body>
</html>
