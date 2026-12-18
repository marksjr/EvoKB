<?php

declare(strict_types=1);

define('EVOKB_SKIP_DB_CONNECT', true);
if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', realpath(__DIR__ . '/..') . DIRECTORY_SEPARATOR);
}
if (!defined('BASE_URL')) {
    define('BASE_URL', '/');
}

require_once ROOT_PATH . 'autoload.php';
require_once ROOT_PATH . 'includes/functions.php';
