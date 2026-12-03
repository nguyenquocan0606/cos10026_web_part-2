<?php
require_once __DIR__ . '/functions.php';

// Database connection through the shared helper, which reads settings.php.
// If it fails, the page still loads and shows a friendly message; the details go to the error log.
$conn = dbConnect();


// Read and search and filter inputs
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


// Get filter options
$getOptions = function (string $column) use ($conn): array {
    $allowedColumns = ['employment_type', 'location', 'category'];

    if ($conn === null || !in_array($column, $allowedColumns, true)) {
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


// Build search and filter conditions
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


// Bind types for the filter values: salaries are numbers, everything else is text.
$filterTypes = '';
foreach ($params as $param) {
    $filterTypes .= (is_float($param) || is_int($param)) ? 'd' : 's';
}

/**
 * Prepare, bind and run one jobs query.
 * Returns the result set, or null (and logs why) if any step failed.
 */
$runJobsQuery = static function (mysqli $conn, string $sql, string $types, array $values): ?mysqli_result {
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        error_log('Jobs query could not be prepared: ' . $conn->error);
        return null;
    }
    if ($values) {
        $stmt->bind_param($types, ...$values);
    }
    if (!$stmt->execute()) {
        error_log('Jobs query failed: ' . $stmt->error);
        $stmt->close();
        return null;
    }
    $result = $stmt->get_result();
    $stmt->close();
    return $result ?: null;
};

// Count matching jobs
$totalJobs = 0;
$jobs = null; // null means the jobs could not be read
$countResult = $conn === null
    ? null
    : $runJobsQuery($conn, "SELECT COUNT(*) AS total_jobs FROM jobs" . $whereSql, $filterTypes, $params);

if ($countResult !== null) {
    $totalJobs = (int)$countResult->fetch_assoc()['total_jobs'];
    $countResult->free();
}


// Pagination
$jobsPerPage = 3;
$totalPages = max(1, (int)ceil($totalJobs / $jobsPerPage));

$pageInput = $readGetValue('page');
$page = (ctype_digit($pageInput) && (int)$pageInput > 0)
    ? (int)$pageInput
    : 1;

$page = min($page, $totalPages);
$offset = ($page - 1) * $jobsPerPage;


// Retrieve jobs for the current page. LIMIT and OFFSET are bound as integers.
if ($countResult !== null) {
    $result = $runJobsQuery(
        $conn,
        "SELECT * FROM jobs" . $whereSql . " ORDER BY job_reference ASC LIMIT ? OFFSET ?",
        $filterTypes . 'ii',
        array_merge($params, [$jobsPerPage, $offset])
    );
    if ($result !== null) {
        $jobs = $result->fetch_all(MYSQLI_ASSOC);
        $result->free();
    }
}

if ($conn !== null) {
    $conn->close();
}


// Preserve filters during pagination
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
    <link rel="stylesheet" href="styles/style.css">
</head>

<body>

<?php include __DIR__ . '/header.inc'; ?>

<main class="jobs-page">

    <!-- Introduction -->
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

    <!-- Filer panel -->
    <?php include __DIR__ . '/job-filter.php'; ?>

    <!-- Job results -->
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

        <?php if ($jobs === null || !empty($jobs)) { ?>
            <?php displayJobListings($jobs); ?>
        <?php } else { ?>
            <p class="job-no-results">
                No job opportunities match your search.
                Please try changing your keywords or filters.
            </p>
        <?php } ?>

        <?php include __DIR__ . '/job-pagination.php'; ?>

    </section>

    <!-- Research & Reference -->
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


</body>
</html>
