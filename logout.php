<?php
require_once __DIR__ . '/packages/UserManagement/AuthControl.php';
$auth = new AuthControl();
$auth->logout();
header('Location: login.php');
exit;
