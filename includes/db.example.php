<?php
$host = "127.0.0.1";
$username = "root";
$password = "";
$database = "lunar_lumy";
$port = 3306;
$conn = new myspli($host, $username, $password, $database, $port);
if ($conn->connect_error) { die("Database connection failed: " . $conn->connect_error); }
$conn->set_charset("utf8mb4");
