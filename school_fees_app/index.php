<?php
// Simple router: send to dashboard if logged in, else login
session_start();
if (!empty($_SESSION['admin_id'])) {
    header('Location: /myproject/school_fees_app/pages/dashboard.php');
    exit;
} else {
    header('Location: /myproject/school_fees_app/pages/login.php');
    exit;
}
