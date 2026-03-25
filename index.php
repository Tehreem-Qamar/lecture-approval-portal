<?php
require_once 'includes/config.php';
if (!isLoggedIn()) { header('Location: login.php'); exit; }
$u = currentUser();
if ($u['role'] === 'admin') header('Location: admin.php');
elseif ($u['role'] === 'dean') header('Location: dean.php');
elseif ($u['role'] === 'chairperson') header('Location: chairperson.php');
else header('Location: dashboard.php');
exit;
