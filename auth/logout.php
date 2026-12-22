<?php
require_once __DIR__ . '/../includes/auth.php';
logout_user(true);
session_start();
set_flash('success', 'You have been securely logged out.');
redirect('auth/login.php');
