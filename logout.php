<?php
require_once __DIR__ . '/config/config.php';
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);header('Allow: POST');exit('Use the sign-out form to log out.');}
verify_csrf();
unset($_SESSION['user_id']);
session_regenerate_id(true);
flash('You have been signed out.');
redirect('index.php');
