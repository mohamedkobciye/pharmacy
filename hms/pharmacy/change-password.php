<?php
/**
 * Change my password - pharmacy.
 *
 * The screen itself lives in include/change_password.php so every role gets the
 * same checks and the same audit entry; this file only says who is allowed in.
 */
session_start();
include 'include/config.php';
require_once __DIR__ . '/../include/change_password.php';
hms_require_role('pharmacist', 'logout.php');

hms_render_change_password($con, 'dashboard');
