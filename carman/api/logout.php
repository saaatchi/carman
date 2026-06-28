<?php
require_once '../config/database.php';
require_once '../config/functions.php';

if (isLoggedIn()) {
    logActivity($pdo, $_SESSION['user_id'], 'logout');
}

session_unset();
session_destroy();

redirect('../login.php');