<?php
declare(strict_types=1);
session_start();

if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect'] = $_SERVER['REQUEST_URI'];
    header('Location: login.php');
    exit;
}

?>