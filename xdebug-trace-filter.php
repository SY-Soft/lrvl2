<?php

if (function_exists('xdebug_set_filter')) {
    $script = $_SERVER['SCRIPT_FILENAME'] ?? '';

    // Корень текущего проекта: /var/www/projects/lrvl2
    $projectRoot = dirname(dirname($script));
    $vendor = realpath($projectRoot . '/vendor');

    if ($vendor !== false) {
        xdebug_set_filter(
            XDEBUG_FILTER_TRACING,
            XDEBUG_PATH_EXCLUDE,
            [$vendor . DIRECTORY_SEPARATOR]
        );
    }
}