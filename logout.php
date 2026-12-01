<?php
require_once __DIR__ . '/security.php';
session_destroy();
header("Location: admin_login.php");
exit;
