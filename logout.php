<?php
require_once __DIR__ . '/config/auth.php';
session_destroy();
header('Location: /WPL/logistics-portal/login.php');
exit;
