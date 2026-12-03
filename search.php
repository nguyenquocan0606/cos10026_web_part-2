<?php
require_once __DIR__ . '/functions.php';

// The search term from the header search bar; an empty search shows every job.
$searchTerm = (isset($_GET['q']) && is_string($_GET['q'])) ? trim($_GET['q']) : '';
$jobs = fetchJobs($searchTerm);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Search current careers at Edbridge.">
    <title>Search Jobs | Edbridge</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Atkinson+Hyperlegible:wght@400;700&amp;family=Fraunces:opsz,wght@9..144,600&amp;display=swap">
    <link rel="stylesheet" href="styles/styles.css">
</head>
<body>
<?php include __DIR__ . '/header.inc'; ?>

<main class="jobs-page">
    <section class="jobs-intro" aria-labelledby="search-heading">
        <p class="jobs-eyebrow" style="font-weight: 700;">CAREERS AT EDBRIDGE</p>
        <h1 id="search-heading">Search job opportunities</h1>
        <?php if ($searchTerm === ''): ?>
            <p>Showing all available positions. Enter a job reference, title or description in the search box above.</p>
        <?php else: ?>
            <p>Search results for: <strong><?php echo safeOutput($searchTerm); ?></strong></p>
        <?php endif; ?>
    </section>

    <!-- Display job listings dynamically -->
    <?php displayJobListings($jobs); ?>
</main>

<?php include __DIR__ . '/footer.inc'; ?>
</body>
</html>
