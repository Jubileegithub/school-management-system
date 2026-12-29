<?php
session_start();

function require_login() {
    if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
        header("Location: login.php");
        exit;
    }
}

function require_role($allowed) {
    require_login();
    if (!in_array($_SESSION['role'], $allowed)) {
        echo '<!DOCTYPE html><html><head><title>Access Denied</title>';
        echo '<style>body{font-family:Arial;background:#f0f4f8;padding:60px;text-align:center;}';
        echo '.box{background:white;padding:40px;border-radius:12px;max-width:400px;margin:auto;box-shadow:0 5px 20px rgba(0,0,0,0.15);}';
        echo 'h1{color:#dc3545;font-size:60px;margin:0;}';
        echo 'a{display:inline-block;margin-top:20px;background:#2a5298;color:white;padding:10px 20px;border-radius:5px;text-decoration:none;}</style></head><body>';
        echo '<div class="box"><h1>🔒</h1><h2>Access Denied</h2><p>You do not have permission to view this page.</p>';
        echo '<a href="dashboard.php">← Back to Dashboard</a></div></body></html>';
        exit;
    }
}
?>