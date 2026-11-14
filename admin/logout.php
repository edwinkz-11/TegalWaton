<?php
require_once '../includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(current_user() ? 'dashboard.php' : 'login.php');
}
csrf_verify();

$_SESSION = [];
session_regenerate_id(true);
flash('success', 'Anda sudah keluar.');
redirect('login.php');
