<?php
?>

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
