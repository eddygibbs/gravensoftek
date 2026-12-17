<?php
/**
 * Teaching applications moved to the public page (teach.php). This path
 * stays so older notification links keep working.
 */
declare(strict_types=1);

require __DIR__ . '/includes/init.php';
redirect('../teach');
