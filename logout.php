<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    $user = current_user();
    log_activity("Logout ({$user['username']})", 'Auth', 'Sukses');
}

do_logout();
header('Location: login.php');
exit;
