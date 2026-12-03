<?php
?>

    <!-- Filter panel -->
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

