<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/db.php';
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function current_user() { return $_SESSION['user'] ?? null; }
function is_admin() { return (current_user()['role'] ?? '') === 'Admin'; }
function require_admin() { if (!is_admin()) { header('Location: ../login.php'); exit; } }

function is_staff() { return in_array(current_user()['role'] ?? '', ['Admin', 'Staff'], true); }
function require_staff() { if (!is_staff()) { header('Location: ../login.php'); exit; } }