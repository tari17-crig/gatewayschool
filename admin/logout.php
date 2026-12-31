<?php

/**
 * Ernest Gateway Education Services - Admin Logout
 */

require_once __DIR__ . '/models/Auth.php';

$auth = new Auth();
$auth->logout();

header("Location: login.php?logged_out=1");
exit();
