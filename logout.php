<?php
require_once 'koneksi.php';
require_once 'auth.php';

// Hapus remember token dari DB
if (isset($_COOKIE['remember_token'])) {
    $token = $_COOKIE['remember_token'];
    $del = $koneksi->prepare("DELETE FROM remember_tokens WHERE token=?");
    $del->bind_param('s', $token);
    $del->execute();
    $del->close();

    // Hapus cookie
    setcookie('remember_token', '', time() - 3600, '/');
    setcookie('remember_days',  '', time() - 3600, '/');
}

// Hapus session dari DB
if (isset($_SESSION['id_user'])) {
    $sid = session_id();
    mysqli_query($koneksi, "DELETE FROM user_sessions WHERE session_id='".mysqli_real_escape_string($koneksi,$sid)."'");
}

session_destroy();
header('Location: login.php');
exit;
