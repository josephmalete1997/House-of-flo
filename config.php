<?php
declare(strict_types=1);

define('HOF_ROOT', __DIR__);
define('HOF_DATA', HOF_ROOT . DIRECTORY_SEPARATOR . 'data');

define('HOF_SITE_NAME', 'House of Flo');
define('HOF_SESSION_NAME', 'hof_session');

/** MariaDB / MySQL (phpMyAdmin). Create database `house_of_flo` or let install.php create it. */
define('HOF_DB_HOST', getenv('HOF_DB_HOST') !== false && getenv('HOF_DB_HOST') !== '' ? getenv('HOF_DB_HOST') : '127.0.0.1');
define('HOF_DB_NAME', getenv('HOF_DB_NAME') !== false && getenv('HOF_DB_NAME') !== '' ? getenv('HOF_DB_NAME') : 'house_of_flo');
define('HOF_DB_USER', getenv('HOF_DB_USER') !== false && getenv('HOF_DB_USER') !== '' ? getenv('HOF_DB_USER') : 'root');
define('HOF_DB_PASS', getenv('HOF_DB_PASS') !== false ? getenv('HOF_DB_PASS') : '');
define('HOF_DB_CHARSET', 'utf8mb4');
