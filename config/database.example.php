<?php
//A template for starting a databse connection object using PDO

//define connecting params
$host = 'host_name';
$username = 'your_username';
$password = 'your_password';
$dbname = 'database_name';
$charset = 'utf8mb4';

//dsn - data source name
$dsn = "mysql:host=$host;database=$dbname;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, //error handling
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, //associate key values pair using column names
    PDO::ATTR_EMULATE_PREPARES   => false,  // use real prepared statements for security and correct data type
];

try {
    $conn = new PDO($dsn, $username, $password, $options);
} catch (\PDOException $e) {
    error_log($e->getMessage());
    exit("Database connection failed");
}