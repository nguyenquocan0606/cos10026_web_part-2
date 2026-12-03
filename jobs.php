
<?php
require_once './settings.php';
require_once './functions.php';

// Connect to the database.
$conn = new mysqli($host, $user, $pwd, $sql_db);

if ($conn->connect_error) {
    die('Database connection failed: ' .
        htmlspecialchars($conn->connect_error, ENT_QUOTES, 'UTF-8'));
}

$conn->set_charset('utf8mb4');

// Read search and filter values from the URL.
// Only scalar values are accepted to avoid array-to-string warnings
// from unexpected query strings such as ?q[]=example.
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

// Validate salary inputs.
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

if ($salaryMin !== null && $salaryMax !== null &&
    $salaryMin > $salaryMax) {
    $salaryError = 'Minimum salary cannot exceed maximum salary.';
    $salaryMin = null;
    $salaryMax = null;
}

// Retrieve available filter options from the database.
$getOptions = function (string $column) use ($conn): array {
    $allowedColumns = [
        'employment_type',
        'location',
        'category'
    ];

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

// Build the SQL conditions dynamically.
$conditions = [];
$params = [];

// Search across several job-related fields.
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

// Filter by employment type.
if ($employmentType !== '') {
    $conditions[] = "employment_type = ?";
    $params[] = $employmentType;
}

// Filter by location.
if ($location !== '') {
    $conditions[] = "location = ?";
    $params[] = $location;
}

// Filter by job category.
if ($category !== '') {
    $conditions[] = "category = ?";
    $params[] = $category;
}

// Filter by salary range.
// A job is included when its salary range overlaps
// with the salary range selected by the user.
if ($salaryMin !== null) {
    $conditions[] = "salary_max >= ?";
    $params[] = $salaryMin;
}

if ($salaryMax !== null) {
    $conditions[] = "salary_min <= ?";
    $params[] = $salaryMax;
}

// Combine all selected conditions using AND.
$whereSql = '';
if (!empty($conditions)) {
    $whereSql = " WHERE " . implode(" AND ", $conditions);
}

// Count all matching jobs before applying pagination.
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

// Display three jobs on each page.
$jobsPerPage = 3;
$totalPages = max(1, (int)ceil($totalJobs / $jobsPerPage));

$pageInput = $readGetValue('page');
$page = (ctype_digit($pageInput) && (int)$pageInput > 0)
    ? (int)$pageInput
    : 1;

// Keep the requested page within the available page range.
$page = min($page, $totalPages);
$offset = ($page - 1) * $jobsPerPage;

// LIMIT and OFFSET are safe here because they are calculated as integers above.
$sql = "SELECT * FROM jobs" . $whereSql .
       " ORDER BY job_reference ASC" .
       " LIMIT " . (int)$jobsPerPage .
       " OFFSET " . (int)$offset;

// Prepare and execute the paginated query.
$stmt = $conn->prepare($sql);

if (!$stmt) {
    die('Query preparation failed: ' .
        htmlspecialchars($conn->error, ENT_QUOTES, 'UTF-8'));
}

if (!empty($params)) {
    $stmt->execute($params);
} else {
    $stmt->execute();
}

$result = $stmt->get_result();

if (!$result) {
    die('Could not retrieve jobs.');
}

// Keep the active search and filters when the user changes page.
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

    <!-- Introduction and existing inclusive-workplace aside -->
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

    <!-- Full-width filter panel above the job listings -->
    <section class="job-filter-section" aria-labelledby="filter-heading">

        <div class="job-filter-heading">
            <p class="jobs-eyebrow">FIND YOUR OPPORTUNITY</p>
            <h2 id="filter-heading">Find the right role for you</h2>
            <p>
                Search by keyword or narrow the results using employment type,
                location, category and salary range.
            </p>
        </div>

        <form action="jobs.php" method="get" class="job-filter-form">

            <!-- Keyword search -->
            <div class="jobs-filter-field filter-keyword">
                <label for="filter-q">Keyword</label>
                <input
                    type="search"
                    id="filter-q"
                    name="q"
                    value="<?php echo jobEscape($searchTerm); ?>"
                    placeholder="Job title, skills or keywords..."
                >
            </div>

            <!-- Employment type -->
            <div class="jobs-filter-field">
                <label for="employment-type">Employment type</label>
                <select id="employment-type" name="employment_type">
                    <option value="">All employment types</option>
                    <?php foreach ($employmentOptions as $option) { ?>
                        <option
                            value="<?php echo jobEscape($option); ?>"
                            <?php echo $employmentType === $option ? 'selected' : ''; ?>
                        >
                            <?php echo jobEscape($option); ?>
                        </option>
                    <?php } ?>
                </select>
            </div>

            <!-- Location -->
            <div class="jobs-filter-field">
                <label for="job-location">Location</label>
                <select id="job-location" name="location">
                    <option value="">All locations</option>
                    <?php foreach ($locationOptions as $option) { ?>
                        <option
                            value="<?php echo jobEscape($option); ?>"
                            <?php echo $location === $option ? 'selected' : ''; ?>
                        >
                            <?php echo jobEscape($option); ?>
                        </option>
                    <?php } ?>
                </select>
            </div>

            <!-- Job category -->
            <div class="jobs-filter-field">
                <label for="job-category">Job category</label>
                <select id="job-category" name="category">
                    <option value="">All categories</option>
                    <?php foreach ($categoryOptions as $option) { ?>
                        <option
                            value="<?php echo jobEscape($option); ?>"
                            <?php echo $category === $option ? 'selected' : ''; ?>
                        >
                            <?php echo jobEscape($option); ?>
                        </option>
                    <?php } ?>
                </select>
            </div>

            <!-- Salary range -->
            <fieldset class="jobs-salary-group">
                <legend>Salary range (AUD/year)</legend>
                <div class="jobs-salary-fields">
                    <div class="jobs-filter-field">
                        <label for="salary-min">Minimum</label>
                        <input
                            type="number"
                            id="salary-min"
                            name="salary_min"
                            min="0"
                            step="1000"
                            value="<?php echo jobEscape($salaryMinInput); ?>"
                            placeholder="50000"
                        >
                    </div>
                    <div class="jobs-filter-field">
                        <label for="salary-max">Maximum</label>
                        <input
                            type="number"
                            id="salary-max"
                            name="salary_max"
                            min="0"
                            step="1000"
                            value="<?php echo jobEscape($salaryMaxInput); ?>"
                            placeholder="100000"
                        >
                    </div>
                </div>
            </fieldset>

            <?php if ($salaryError !== '') { ?>
                <p class="jobs-filter-error" role="alert">
                    <?php echo jobEscape($salaryError); ?>
                </p>
            <?php } ?>

            <div class="jobs-filter-actions">
                <button type="submit" class="jobs-filter-apply">
                    Apply filters
                </button>
                <a href="jobs.php" class="jobs-filter-clear">
                    Clear all filters
                </a>
            </div>

        </form>
    </section>

    <!-- Search results -->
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

        <?php displayJobListings($result); ?>

        <?php if ($totalPages > 1) { ?>
            <nav class="job-pagination" aria-label="Job listing pages">
                <ul class="job-pagination-list">

                    <?php if ($page > 1) { ?>
                        <li>
                            <a class="job-page-link job-page-previous"
                               href="<?php echo jobEscape('jobs.php?' . http_build_query(array_merge($paginationParams, ['page' => $page - 1]))); ?>"
                               rel="prev">
                                Previous
                            </a>
                        </li>
                    <?php } ?>

                    <?php
                    $startPage = max(1, $page - 2);
                    $endPage = min($totalPages, $page + 2);
                    ?>

                    <?php if ($startPage > 1) { ?>
                        <li>
                            <a class="job-page-link"
                               href="<?php echo jobEscape('jobs.php?' . http_build_query(array_merge($paginationParams, ['page' => 1]))); ?>">
                                1
                            </a>
                        </li>
                        <?php if ($startPage > 2) { ?>
                            <li class="job-page-ellipsis" aria-hidden="true">&hellip;</li>
                        <?php } ?>
                    <?php } ?>

                    <?php for ($pageNumber = $startPage; $pageNumber <= $endPage; $pageNumber++) { ?>
                        <li>
                            <?php if ($pageNumber === $page) { ?>
                                <span class="job-page-link is-current" aria-current="page">
                                    <?php echo $pageNumber; ?>
                                </span>
                            <?php } else { ?>
                                <a class="job-page-link"
                                   href="<?php echo jobEscape('jobs.php?' . http_build_query(array_merge($paginationParams, ['page' => $pageNumber]))); ?>">
                                    <?php echo $pageNumber; ?>
                                </a>
                            <?php } ?>
                        </li>
                    <?php } ?>

                    <?php if ($endPage < $totalPages) { ?>
                        <?php if ($endPage < $totalPages - 1) { ?>
                            <li class="job-page-ellipsis" aria-hidden="true">&hellip;</li>
                        <?php } ?>
                        <li>
                            <a class="job-page-link"
                               href="<?php echo jobEscape('jobs.php?' . http_build_query(array_merge($paginationParams, ['page' => $totalPages]))); ?>">
                                <?php echo $totalPages; ?>
                            </a>
                        </li>
                    <?php } ?>

                    <?php if ($page < $totalPages) { ?>
                        <li>
                            <a class="job-page-link job-page-next"
                               href="<?php echo jobEscape('jobs.php?' . http_build_query(array_merge($paginationParams, ['page' => $page + 1]))); ?>"
                               rel="next">
                                Next
                            </a>
                        </li>
                    <?php } ?>

                </ul>
            </nav>
        <?php } ?>

    </section>

    <!-- Research and References -->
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

<?php
$result->free();
$stmt->close();
$conn->close();
?>

</body>
</html>
