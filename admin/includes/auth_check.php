<?php

/**
 * Ernest Gateway Education Services - Admin Session Guard
 */

require_once dirname(__DIR__) . '/models/Auth.php';

$auth = new Auth();
$auth->requireAuth();
$currentUser = $auth->user();
$csrfToken = $auth->getCsrfToken();
