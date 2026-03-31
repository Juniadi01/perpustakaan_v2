<?php
if (session_status() === PHP_SESSION_NONE) session_start();

// ── Auto-login via Remember Me Cookie ───────────────────────
if (!isset($_SESSION['id_user']) && isset($_COOKIE['remember_token'])) {
    if (!isset($koneksi)) require_once __DIR__ . '/koneksi.php';

    $token = $_COOKIE['remember_token'];
    $stmt  = $koneksi->prepare(
        "SELECT rt.*, u.* FROM remember_tokens rt
         JOIN users u ON rt.id_user = u.id_user
         WHERE rt.token = ? AND rt.expires_at > NOW()
         LIMIT 1");
    $stmt->bind_param('s', $token);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($row) {
        $_SESSION['id_user']  = $row['id_user'];
        $_SESSION['username'] = $row['username'];
        $_SESSION['nama']     = $row['nama'];
        $_SESSION['role']     = $row['role'];
        $_SESSION['foto']     = $row['foto_profil'];

        // Catat session aktif
        _catatSession($koneksi, $row['id_user']);

        // Perpanjang token
        $newToken   = bin2hex(random_bytes(32));
        $expireDays = (int)(($_COOKIE['remember_days'] ?? 7));
        $expireDB   = date('Y-m-d H:i:s', time() + $expireDays * 86400);
        $upd = $koneksi->prepare("UPDATE remember_tokens SET token=?, expires_at=? WHERE token=?");
        $upd->bind_param('sss', $newToken, $expireDB, $token);
        $upd->execute(); $upd->close();

        setcookie('remember_token', $newToken, time() + $expireDays * 86400, '/', '', false, true);
        setcookie('remember_days',  $expireDays, time() + $expireDays * 86400, '/');
    } else {
        setcookie('remember_token', '', time() - 3600, '/');
        setcookie('remember_days',  '', time() - 3600, '/');
    }
}

// ── Auth helpers ─────────────────────────────────────────────
function cekLogin() {
    if (!isset($_SESSION['id_user'])) {
        header('Location: login.php');
        exit;
    }
}

function cekAdmin() {
    cekLogin();
    if ($_SESSION['role'] !== 'admin') {
        header('Location: dashboard.php');
        exit;
    }
}

function isAdmin(): bool {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function namaUser(): string {
    return htmlspecialchars($_SESSION['nama'] ?? 'User');
}

function setNotif(string $msg, string $status = 'success'): void {
    $_SESSION['notif']  = $msg;
    $_SESSION['status'] = $status;
}

function getNotif(): array {
    $n = ['msg' => $_SESSION['notif'] ?? '', 'status' => $_SESSION['status'] ?? ''];
    unset($_SESSION['notif'], $_SESSION['status']);
    return $n;
}

// ── Session tracker ──────────────────────────────────────────
function _catatSession($koneksi, $id_user) {
    $sid    = session_id();
    $ip     = $_SERVER['REMOTE_ADDR'] ?? '-';
    $ua     = substr($_SERVER['HTTP_USER_AGENT'] ?? '-', 0, 255);
    $now    = date('Y-m-d H:i:s');

    // Buat tabel jika belum ada
    mysqli_query($koneksi,
        "CREATE TABLE IF NOT EXISTS user_sessions (
            id          INT AUTO_INCREMENT PRIMARY KEY,
            id_user     INT NOT NULL,
            session_id  VARCHAR(128) NOT NULL,
            ip_address  VARCHAR(45)  DEFAULT NULL,
            user_agent  VARCHAR(255) DEFAULT NULL,
            last_activity DATETIME   DEFAULT NULL,
            created_at  DATETIME     DEFAULT NULL,
            UNIQUE KEY uq_sid (session_id),
            FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $chk = $koneksi->prepare("SELECT id FROM user_sessions WHERE session_id=?");
    $chk->bind_param('s', $sid); $chk->execute(); $chk->store_result();
    if ($chk->num_rows > 0) {
        $chk->close();
        $upd = $koneksi->prepare("UPDATE user_sessions SET last_activity=? WHERE session_id=?");
        $upd->bind_param('ss', $now, $sid); $upd->execute(); $upd->close();
    } else {
        $chk->close();
        $ins = $koneksi->prepare("INSERT INTO user_sessions (id_user,session_id,ip_address,user_agent,last_activity,created_at) VALUES (?,?,?,?,?,?)");
        $ins->bind_param('isssss', $id_user, $sid, $ip, $ua, $now, $now);
        $ins->execute(); $ins->close();
    }
}

function catatSessionAktif($koneksi) {
    if (isset($_SESSION['id_user'])) {
        _catatSession($koneksi, $_SESSION['id_user']);
    }
}
