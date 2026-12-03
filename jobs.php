<?php
require_once __DIR__ . '/settings.php';
require_once __DIR__ . '/functions.php';

// ==========================================
// 1. DATABASE CONNECTION
// ==========================================

$conn = new mysqli($host, $user, $pwd, $sql_db);

if ($conn->connect_error) {
    die('Database connection failed: ' .
        htmlspecialchars($conn->connect_error, ENT_QUOTES, 'UTF-8'));
}

$conn->set_charset('utf8mb4');

// ==========================================
// 2. READ SEARCH AND FILTER INPUTS
// ==========================================

$readGetValue = static function (string $key): string {
    $value = $_GET[$key] ?? '';
    return is_scalar($value) ? trim((string)$value) : '';
};

$searchTerm = $readGetValue('q');
$employmentType = $readGetValue('employment_type');
$location = $readGetValue('location');
$category = $readGetValue('category');

$salaryMinInput = $readGetValue('salary_min');
$salaryMaxInput = $readGetValue('salary_max');

$salaryError = '';
$salaryMin = null;
$salaryMax = null;

if ($salaryMinInput !== '') {
    if (is_numeric($salaryMinInput) && (float)$salaryMinInput >= 0) {
        $salaryMin = (float)$salaryMinInput;
    } else {
        $salaryError = 'Please enter a valid minimum salary.';
    }
}

if ($salaryMaxInput !== '') {
    if (is_numeric($salaryMaxInput) && (float)$salaryMaxInput >= 0) {
        $salaryMax = (float)$salaryMaxInput;
    } else {
        $salaryError = 'Please enter a valid maximum salary.';
    }
}

if ($salaryMin !== null && $salaryMax !== null && $salaryMin > $salaryMax) {
    $salaryError = 'Minimum salary cannot exceed maximum salary.';
    $salaryMin = null;
    $salaryMax = null;
}

// ==========================================
// 3. GET FILTER OPTIONS
// ==========================================

$getOptions = function (string $column) use ($conn): array {
    $allowedColumns = ['employment_type', 'location', 'category'];

    if (!in_array($column, $allowedColumns, true)) {
        return [];
    }

    $sql = "SELECT DISTINCT `$column`
            FROM jobs
            WHERE `$column` IS NOT NULL
              AND TRIM(`$column`) <> ''
            ORDER BY `$column` ASC";

    $result = $conn->query($sql);
    $options = [];

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $options[] = $row[$column];
        }
        $result->free();
    }

    return $options;
};

$employmentOptions = $getOptions('employment_type');
$locationOptions = $getOptions('location');
$categoryOptions = $getOptions('category');

// ==========================================
// 4. BUILD SEARCH AND FILTER CONDITIONS
// ==========================================

$conditions = [];
$params = [];

if ($searchTerm !== '') {
    $conditions[] = "(
        title LIKE ?
        OR category LIKE ?
        OR tagline LIKE ?
        OR description LIKE ?
        OR location LIKE ?
        OR employment_type LIKE ?
    )";

    $searchValue = '%' . $searchTerm . '%';

    for ($i = 0; $i < 6; $i++) {
        $params[] = $searchValue;
    }
}

if ($employmentType !== '') {
    $conditions[] = "employment_type = ?";
    $params[] = $employmentType;
}

if ($location !== '') {
    $conditions[] = "location = ?";
    $params[] = $location;
}

if ($category !== '') {
    $conditions[] = "category = ?";
    $params[] = $category;
}

if ($salaryMin !== null) {
    $conditions[] = "salary_max >= ?";
    $params[] = $salaryMin;
}

if ($salaryMax !== null) {
    $conditions[] = "salary_min <= ?";
    $params[] = $salaryMax;
}

$whereSql = '';

if (!empty($conditions)) {
    $whereSql = ' WHERE ' . implode(' AND ', $conditions);
}

// ==========================================
// 5. COUNT MATCHING JOBS
// ==========================================

$countSql = "SELECT COUNT(*) AS total_jobs FROM jobs" . $whereSql;
$countStmt = $conn->prepare($countSql);

if (!$countStmt) {
    die('Count query preparation failed: ' .
        htmlspecialchars($conn->error, ENT_QUOTES, 'UTF-8'));
}

if (!empty($params)) {
    $countStmt->execute($params);
} else {
    $countStmt->execute();
}

$countResult = $countStmt->get_result();
$countRow = $countResult->fetch_assoc();
$totalJobs = (int)$countRow['total_jobs'];

$countResult->free();
$countStmt->close();

// ==========================================
// 6. PAGINATION
// ==========================================

$jobsPerPage = 3;
$totalPages = max(1, (int)ceil($totalJobs / $jobsPerPage));

$pageInput = $readGetValue('page');
$page = (ctype_digit($pageInput) && (int)$pageInput > 0)
    ? (int)$pageInput
    : 1;

$page = min($page, $totalPages);
$offset = ($page - 1) * $jobsPerPage;

// ==========================================
// 7. RETRIEVE JOBS FOR CURRENT PAGE
// ==========================================

$sql = "SELECT *
        FROM jobs" . $whereSql . "
        ORDER BY job_reference ASC
        LIMIT ? OFFSET ?";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die('Job query preparation failed: ' .
        htmlspecialchars($conn->error, ENT_QUOTES, 'UTF-8'));
}

// Bind filter values and pagination values.
// LIMIT and OFFSET are integers; filter values are strings except salary values.
$types = '';
$executeParams = [];

foreach ($params as $param) {
    if (is_float($param) || is_int($param)) {
        $types .= 'd';
    } else {
        $types .= 's';
    }
    $executeParams[] = $param;
}

$types .= 'ii';
$executeParams[] = $jobsPerPage;
$executeParams[] = $offset;

// PHP 8.1+ supports passing the parameter values directly to execute().
$stmt->execute($executeParams);

$result = $stmt->get_result();
$jobs = [];

while ($row = $result->fetch_assoc()) {
    $jobs[] = $row;
}

$result->free();
$stmt->close();

// ==========================================
// 8. PRESERVE FILTERS DURING PAGINATION
// ==========================================

$paginationParams = [];

foreach ([
    'q' => $searchTerm,
    'employment_type' => $employmentType,
    'location' => $location,
    'category' => $category,
    'salary_min' => $salaryMinInput,
    'salary_max' => $salaryMaxInput
] as $key => $value) {
    if ($value !== '') {
        $paginationParams[$key] = $value;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Explore careers at Edbridge in accessible digital learning and educational technology.">
    <meta name="author" content="Edbridge Web Project Team">

    <title>Careers at Edbridge | Job Opportunities</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Atkinson+Hyperlegible:wght@400;700&family=Fraunces:opsz,wght@9..144,600&display=swap">
    <link rel="stylesheet" href="styles/styles.css">
</head>

<body>

<?php include __DIR__ . '/header.inc'; ?>

<main class="jobs-page">

    <!-- INTRODUCTION -->
    <div class="jobs-intro-layout">

        <section class="jobs-intro" aria-labelledby="jobs-heading">
            <p class="jobs-eyebrow" style="font-weight: 700;">
                CAREERS AT EDBRIDGE
            </p>

            <h1 id="jobs-heading">
                Build a more inclusive future for learning
            </h1>

            <p>
                At Edbridge, we develop digital learning tools that help people
                access education in flexible and inclusive ways. Join our team
                to create online experiences that support learners and educators.
            </p>

            <p>
                Explore our current opportunities below and review the
                responsibilities and requirements before applying.
            </p>

            <a class="jobs-apply-link" href="apply.php">
                View application form
            </a>
        </section>

        <aside class="jobs-aside" aria-labelledby="inclusive-workplace">
            <h2 id="inclusive-workplace">
                Learning should include everyone
            </h2>

            <p>
                Edbridge welcomes applications from Aboriginal and Torres Strait
                Islander peoples and people from diverse backgrounds. We aim to
                create inclusive digital learning experiences and a respectful
                workplace.
            </p>

            <h3>Before you apply</h3>

            <ol>
                <li>Read the job description.</li>
                <li>Check the essential requirements.</li>
                <li>Note the five-character job reference.</li>
                <li>Complete the application form.</li>
            </ol>

            <p>
                <a href="apply.php">Continue to apply</a>
            </p>
        </aside>

    </div>

    <!-- FILTER PANEL -->
    <?php include __DIR__ . '/job-filter.php'; ?>

    <!-- JOB RESULTS -->
    <section class="job-results" aria-labelledby="results-heading">

        <div class="job-results-heading">
            <h2 id="results-heading">Available opportunities</h2>

            <p>
                <?php echo $totalJobs; ?>
                <?php echo $totalJobs === 1 ? 'job' : 'jobs'; ?>
                found

                <?php if ($totalJobs > 0) { ?>
                    <span class="job-results-page-info">
                        (Page <?php echo $page; ?> of <?php echo $totalPages; ?>)
                    </span>
                <?php } ?>
            </p>
        </div>

        <?php if (!empty($jobs)) { ?>
            <?php displayJobListings($jobs); ?>
        <?php } else { ?>
            <p class="job-no-results">
                No job opportunities match your search.
                Please try changing your keywords or filters.
            </p>
        <?php } ?>

        <?php include __DIR__ . '/job-pagination.php'; ?>

    </section>

    <!-- RESEARCH AND REFERENCES -->
    <section class="job-sources" aria-labelledby="sources-heading">
        <h2 id="sources-heading">Research and References</h2>

        <ul>
            <li>
                <a href="https://au.seek.com/web-developer-jobs?jobId=95536663&amp;type=standard">
                    Web Developer Job Advertisement
                </a>
                <p>Publisher: SEEK Australia.</p>
            </li>

            <li>
                <a href="https://au.seek.com/ux-designer-jobs?jobId=95229078&amp;type=standard">
                    UX Designer Job Advertisement
                </a>
                <p>Publisher: SEEK Australia.</p>
            </li>
        </ul>
    </section>

</main>

<?php include __DIR__ . '/footer.inc'; ?>

<?php $conn->close(); ?>

</body>
</html>
