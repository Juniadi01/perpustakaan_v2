<?php
require_once 'koneksi.php';
require_once 'auth.php';
cekAdmin();
catatSessionAktif($koneksi);
$notif = getNotif();

// Pastikan tabel ada
mysqli_query($koneksi,
    "CREATE TABLE IF NOT EXISTS user_sessions (
        id            INT AUTO_INCREMENT PRIMARY KEY,
        id_user       INT NOT NULL,
        session_id    VARCHAR(128) NOT NULL,
        ip_address    VARCHAR(45)  DEFAULT NULL,
        user_agent    VARCHAR(255) DEFAULT NULL,
        last_activity DATETIME    DEFAULT NULL,
        created_at    DATETIME    DEFAULT NULL,
        UNIQUE KEY uq_sid (session_id),
        FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Hapus session yang sudah tidak aktif (> 30 menit)
mysqli_query($koneksi, "DELETE FROM user_sessions WHERE last_activity < DATE_SUB(NOW(), INTERVAL 30 MINUTE)");

// Paksa logout user tertentu
if (isset($_GET['kick']) && (int)$_GET['kick']) {
    $kickId = (int)$_GET['kick'];
    mysqli_query($koneksi, "DELETE FROM user_sessions WHERE id=$kickId");
    setNotif('Session berhasil dihentikan.', 'success');
    header('Location: admin_sessions.php'); exit;
}

// Paksa logout semua (kecuali diri sendiri)
if (isset($_GET['kick_all'])) {
    $mySid = session_id();
    mysqli_query($koneksi, "DELETE FROM user_sessions WHERE session_id != '".mysqli_real_escape_string($koneksi,$mySid)."'");
    setNotif('Semua session lain berhasil dihentikan.', 'success');
    header('Location: admin_sessions.php'); exit;
}

// Ambil sessions aktif
$sessions = mysqli_query($koneksi,
    "SELECT s.*, u.nama, u.username, u.role, u.foto_profil
     FROM user_sessions s
     JOIN users u ON s.id_user = u.id_user
     ORDER BY s.last_activity DESC");
$total = mysqli_num_rows($sessions);

// Hitung remember tokens aktif
$totalCookies = mysqli_fetch_assoc(mysqli_query($koneksi,
    "SELECT COUNT(*) n FROM remember_tokens WHERE expires_at > NOW()"))['n'];

// Hapus remember token
if (isset($_GET['del_token']) && (int)$_GET['del_token']) {
    $tid = (int)$_GET['del_token'];
    mysqli_query($koneksi, "DELETE FROM remember_tokens WHERE id=$tid");
    setNotif('Token berhasil dihapus.', 'success');
    header('Location: admin_sessions.php?tab=cookies'); exit;
}

$tab = $_GET['tab'] ?? 'sessions';

// Ambil cookies/remember tokens
$tokens = mysqli_query($koneksi,
    "SELECT rt.*, u.nama, u.username, u.role
     FROM remember_tokens rt
     JOIN users u ON rt.id_user = u.id_user
     WHERE rt.expires_at > NOW()
     ORDER BY rt.expires_at DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Session – Perpustakaan</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <?php include 'sidebar.php'; ?>
    <style>
        .online-dot{width:10px;height:10px;background:#22c55e;border-radius:50%;display:inline-block;animation:pulse 2s infinite;flex-shrink:0}
        @keyframes pulse{0%,100%{box-shadow:0 0 0 0 rgba(34,197,94,.4)}50%{box-shadow:0 0 0 6px rgba(34,197,94,0)}}
        .session-card{background:#fff;border-radius:14px;padding:18px 22px;border:1.5px solid var(--border);transition:.2s;display:flex;align-items:flex-start;gap:16px}
        .session-card:hover{box-shadow:0 4px 20px rgba(0,0,0,.08);border-color:#d1d5db}
        .session-card.mine{border-color:var(--gold);background:rgba(201,137,42,.03)}
        .ua-text{font-size:.75rem;color:var(--muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:320px}
        .avatar-40{width:40px;height:40px;border-radius:50%;object-fit:cover;flex-shrink:0}
        .avatar-40-ph{width:40px;height:40px;border-radius:50%;background:rgba(201,137,42,.15);display:flex;align-items:center;justify-content:center;color:var(--gold);font-size:.95rem;flex-shrink:0}
        .token-row{padding:14px 0;border-bottom:1px solid #f0f2f5}
        .token-row:last-child{border-bottom:none}
        .token-mask{font-family:monospace;font-size:.78rem;color:#6b7280;background:#f8fafc;padding:3px 8px;border-radius:6px}
        .tab-custom{display:flex;gap:4px;background:#f4f6f9;padding:4px;border-radius:12px;margin-bottom:24px}
        .tab-btn{flex:1;padding:8px 16px;border:none;border-radius:9px;font-family:'DM Sans',sans-serif;font-size:.88rem;font-weight:500;cursor:pointer;transition:.15s;background:transparent;color:var(--muted)}
        .tab-btn.active{background:#fff;color:var(--navy);font-weight:600;box-shadow:0 2px 8px rgba(0,0,0,.08)}
    </style>
</head>
<body>

<div class="topbar">
    <div class="d-flex align-items-center gap-3">
        <button class="btn btn-sm btn-outline-secondary d-lg-none border-0" style="background:#f8fafc" onclick="toggleSidebar()">
            <i class="bi bi-list fs-5"></i>
        </button>
        <div>
            <div class="tb-title"><i class="bi bi-shield-lock-fill me-2" style="color:var(--gold)"></i>Kelola Session & Cookies</div>
            <nav><ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Session</li>
            </ol></nav>
        </div>
    </div>
    <div class="d-flex gap-2">
        <button onclick="location.reload()" class="btn-outline-navy btn-sm">
            <i class="bi bi-arrow-clockwise me-1"></i>Refresh
        </button>
        <?php if ($total > 1): ?>
        <a href="admin_sessions.php?kick_all=1"
           onclick="return confirm('Paksa logout semua user lain?')"
           class="btn btn-danger btn-sm fw-600 px-3">
            <i class="bi bi-power me-1"></i>Kick Semua
        </a>
        <?php endif; ?>
    </div>
</div>

<div class="page-content">

<?php if ($notif['msg']): ?>
<div class="alert alert-<?= $notif['status']==='success'?'success':'danger' ?> alert-dismissible fade show d-flex gap-2 mb-4">
    <i class="bi bi-<?= $notif['status']==='success'?'check-circle-fill':'exclamation-triangle-fill' ?>"></i>
    <?= htmlspecialchars($notif['msg']) ?>
    <button class="btn-close ms-auto" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Stats -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card-stat">
            <div class="stat-icon" style="background:#f0fdf4;color:#15803d">
                <span class="online-dot" style="width:18px;height:18px"></span>
            </div>
            <div><div class="s-val"><?= $total ?></div><div class="s-lbl">Session Aktif (30 menit terakhir)</div></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card-stat">
            <div class="stat-icon" style="background:#fffbeb;color:#b45309"><i class="bi bi-cookie"></i></div>
            <div><div class="s-val"><?= $totalCookies ?></div><div class="s-lbl">Cookie "Ingat Saya" Aktif</div></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card-stat">
            <div class="stat-icon" style="background:#eff6ff;color:#1d4ed8"><i class="bi bi-clock-history"></i></div>
            <div><div class="s-val">30 min</div><div class="s-lbl">Timeout Otomatis</div></div>
        </div>
    </div>
</div>

<!-- Tabs -->
<div class="tab-custom">
    <button class="tab-btn <?= $tab==='sessions'?'active':'' ?>" onclick="switchTab('sessions')">
        <i class="bi bi-person-check me-1"></i>Session Aktif (<?= $total ?>)
    </button>
    <button class="tab-btn <?= $tab==='cookies'?'active':'' ?>" onclick="switchTab('cookies')">
        <i class="bi bi-cookie me-1"></i>Cookie Ingat Saya (<?= $totalCookies ?>)
    </button>
</div>

<!-- ── Tab: Sessions ── -->
<div id="tabSessions" style="display:<?= $tab==='sessions'?'block':'none' ?>">
    <div class="row g-3">
    <?php
    $mySid = session_id();
    while ($s = mysqli_fetch_assoc($sessions)):
        $isMe = ($s['session_id'] === $mySid);
        $fp   = 'uploads/profil/'.$s['foto_profil'];
        $lastActivity = strtotime($s['last_activity']);
        $minsAgo = max(0, round((time() - $lastActivity) / 60));
    ?>
    <div class="col-lg-6">
        <div class="session-card <?= $isMe?'mine':'' ?>">
            <?php if (!empty($s['foto_profil'])&&file_exists($fp)): ?>
            <img src="<?= $fp ?>" class="avatar-40">
            <?php else: ?>
            <div class="avatar-40-ph"><i class="bi bi-person-fill"></i></div>
            <?php endif; ?>

            <div style="flex:1;min-width:0">
                <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                    <span class="fw-600"><?= htmlspecialchars($s['nama']) ?></span>
                    <span class="text-muted small">@<?= htmlspecialchars($s['username']) ?></span>
                    <span class="tag tag-<?= $s['role']==='admin'?'red':'blue' ?>"><?= ucfirst($s['role']) ?></span>
                    <?php if ($isMe): ?>
                    <span class="tag" style="background:#f0fdf4;color:#15803d;border:1px solid #86efac">
                        <span class="online-dot me-1" style="width:7px;height:7px"></span>Anda
                    </span>
                    <?php endif; ?>
                </div>
                <div class="d-flex gap-3 flex-wrap mb-1">
                    <span class="small text-muted"><i class="bi bi-hdd-network me-1"></i><?= htmlspecialchars($s['ip_address']) ?></span>
                    <span class="small text-muted"><i class="bi bi-clock me-1"></i>
                        <?= $minsAgo === 0 ? 'Baru saja' : "$minsAgo menit lalu" ?>
                    </span>
                </div>
                <div class="ua-text"><i class="bi bi-browser-chrome me-1"></i><?= htmlspecialchars($s['user_agent']) ?></div>
            </div>

            <?php if (!$isMe): ?>
            <a href="admin_sessions.php?kick=<?= $s['id'] ?>"
               onclick="return confirm('Paksa logout <?= htmlspecialchars(addslashes($s['nama'])) ?>?')"
               class="btn-icon btn-icon-delete flex-shrink-0" title="Kick / Paksa Logout">
                <i class="bi bi-power"></i>
            </a>
            <?php else: ?>
            <div class="btn-icon flex-shrink-0" style="background:#f0fdf4;border-color:#86efac;color:#15803d;cursor:default" title="Session Anda">
                <i class="bi bi-shield-check"></i>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endwhile; ?>

    <?php if ($total === 0): ?>
    <div class="col-12">
        <div class="text-center py-5 text-muted ccard">
            <i class="bi bi-people d-block" style="font-size:3rem;opacity:.3"></i>
            <div class="mt-2">Tidak ada session aktif saat ini</div>
        </div>
    </div>
    <?php endif; ?>
    </div>

    <div class="alert alert-info mt-4 d-flex gap-2 align-items-start">
        <i class="bi bi-info-circle-fill mt-1"></i>
        <div class="small">Session otomatis dihapus jika tidak aktif selama <b>30 menit</b>.
        Tombol <b>Kick</b> akan memaksa user logout dan menghapus session mereka dari database.</div>
    </div>
</div>

<!-- ── Tab: Cookies ── -->
<div id="tabCookies" style="display:<?= $tab==='cookies'?'block':'none' ?>">
    <div class="ccard">
        <div class="ccard-head">
            <h6><i class="bi bi-cookie" style="color:var(--gold)"></i>Cookie "Ingat Saya" Aktif</h6>
            <span class="text-muted small"><?= $totalCookies ?> token aktif</span>
        </div>
        <div class="ccard-body">
        <?php
        $tcnt = 0;
        while ($tk = mysqli_fetch_assoc($tokens)):
            $tcnt++;
            $expDays = max(0, round((strtotime($tk['expires_at']) - time()) / 86400));
        ?>
        <div class="token-row">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div>
                    <div class="fw-600 mb-1">
                        <?= htmlspecialchars($tk['nama']) ?>
                        <span class="text-muted small ms-1">@<?= htmlspecialchars($tk['username']) ?></span>
                        <span class="tag tag-<?= $tk['role']==='admin'?'red':'blue' ?> ms-1"><?= ucfirst($tk['role']) ?></span>
                    </div>
                    <div class="d-flex gap-3 flex-wrap">
                        <span class="token-mask" title="Token (sebagian)"><?= substr($tk['token'],0,16) ?>••••••••</span>
                        <span class="small text-muted"><i class="bi bi-calendar-check me-1"></i>
                            Dibuat: <?= date('d/m/Y H:i', strtotime($tk['created_at'])) ?>
                        </span>
                        <span class="small <?= $expDays <= 2 ? 'text-danger' : 'text-muted' ?>">
                            <i class="bi bi-hourglass-split me-1"></i>
                            Kedaluwarsa: <?= date('d/m/Y H:i', strtotime($tk['expires_at'])) ?>
                            (<?= $expDays ?> hari lagi)
                        </span>
                    </div>
                </div>
                <a href="admin_sessions.php?del_token=<?= $tk['id'] ?>&tab=cookies"
                   onclick="return confirm('Hapus token ini? User harus login manual.')"
                   class="btn-icon btn-icon-delete" title="Hapus Token">
                    <i class="bi bi-trash-fill"></i>
                </a>
            </div>
        </div>
        <?php endwhile; ?>
        <?php if ($tcnt === 0): ?>
        <div class="text-center py-5 text-muted">
            <i class="bi bi-cookie d-block" style="font-size:3rem;opacity:.3"></i>
            <div class="mt-2">Tidak ada cookie "Ingat Saya" yang aktif</div>
        </div>
        <?php endif; ?>
        </div>
    </div>

    <div class="alert alert-warning mt-4 d-flex gap-2 align-items-start">
        <i class="bi bi-exclamation-triangle-fill mt-1"></i>
        <div class="small">Cookie "Ingat Saya" memungkinkan user login otomatis tanpa memasukkan password.
        Hapus token jika ada aktivitas mencurigakan. Token kedaluwarsa sesuai durasi yang dipilih user saat login.</div>
    </div>
</div>

</div><!-- /page-content -->
</div><!-- /main-wrap -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function switchTab(tab) {
    document.getElementById('tabSessions').style.display = tab==='sessions'?'block':'none';
    document.getElementById('tabCookies').style.display  = tab==='cookies'?'block':'none';
    document.querySelectorAll('.tab-btn').forEach((b,i)=>{
        b.classList.toggle('active', (i===0&&tab==='sessions')||(i===1&&tab==='cookies'));
    });
    history.replaceState(null,'','admin_sessions.php?tab='+tab);
}
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('show');
    document.getElementById('sbOverlay').classList.toggle('show');
}
// Auto refresh setiap 30 detik
setTimeout(()=>location.reload(), 30000);
</script>
</body>
</html>
