
<?php

define('DB_HOST_V2', 'localhost');
define('DB_PORT_V2', '3306');
define('DB_NAME_V2', 'u590230877_gabay_v2_db');
define('DB_USER_V2', 'u590230877_gabay_admin');
define('DB_PASS_V2', 'Jm2302439!');

$conn_v2 = new mysqli(
    DB_HOST_V2,
    DB_USER_V2,
    DB_PASS_V2,
    DB_NAME_V2,
    DB_PORT_V2
);

if ($conn_v2->connect_error) {
    error_log('GABAY V2 database connection failed: ' . $conn_v2->connect_error);
    die('Database connection failed.');
}

$conn_v2->set_charset('utf8mb4');