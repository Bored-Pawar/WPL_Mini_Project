<?php
require_once __DIR__ . '/config/auth.php';
session_destroy();
header('Location: /logistics-portal/login.php');
exit;
