<?php
require_once dirname(__DIR__).'/config/config.php';
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);header('Allow: POST');exit('Use the sign-out form to log out.');}
verify_csrf();unset($_SESSION['admin_id']);session_regenerate_id(true);flash('Administrator signed out.');redirect('admin/login.php');
