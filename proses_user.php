<?php
require_once 'koneksi.php';
require_once 'auth.php';
cekAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: admin_users.php'); exit; }

$aksi    = $_POST['aksi'] ?? '';
$id_user = (int)($_POST['id_user'] ?? 0);

switch ($aksi) {

    case 'tambah':
        $nama     = trim($_POST['nama'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $role     = in_array($_POST['role']??'',['admin','pembaca']) ? $_POST['role'] : 'pembaca';
        $password = $_POST['password'] ?? '';

        if (empty($nama)||empty($username)||empty($password)) { setNotif('Nama, username, dan password wajib diisi.','danger'); break; }
        if (strlen($password) < 6) { setNotif('Password minimal 6 karakter.','danger'); break; }
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) { setNotif('Username hanya boleh huruf, angka, dan _.','danger'); break; }

        $chk = $koneksi->prepare("SELECT id_user FROM users WHERE username=?");
        $chk->bind_param('s',$username); $chk->execute(); $chk->store_result();
        if ($chk->num_rows > 0) { $chk->close(); setNotif("Username \"$username\" sudah digunakan.",'danger'); break; }
        $chk->close();

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $koneksi->prepare("INSERT INTO users (username,password,nama,email,role) VALUES (?,?,?,?,?)");
        $stmt->bind_param('sssss',$username,$hash,$nama,$email,$role);
        $stmt->execute() ? setNotif("Pengguna \"$nama\" berhasil ditambahkan.",'success') : setNotif('Gagal: '.$stmt->error,'danger');
        $stmt->close();
        break;

    case 'edit':
        $nama     = trim($_POST['nama'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $role     = in_array($_POST['role']??'',['admin','pembaca']) ? $_POST['role'] : 'pembaca';
        $password = $_POST['password'] ?? '';

        if (!$id_user||empty($nama)||empty($username)) { setNotif('Data tidak lengkap.','danger'); break; }

        $chk = $koneksi->prepare("SELECT id_user FROM users WHERE username=? AND id_user!=?");
        $chk->bind_param('si',$username,$id_user); $chk->execute(); $chk->store_result();
        if ($chk->num_rows > 0) { $chk->close(); setNotif("Username \"$username\" sudah digunakan user lain.",'danger'); break; }
        $chk->close();

        if (!empty($password)) {
            if (strlen($password) < 6) { setNotif('Password minimal 6 karakter.','danger'); break; }
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $koneksi->prepare("UPDATE users SET nama=?,username=?,email=?,role=?,password=? WHERE id_user=?");
            $stmt->bind_param('sssssi',$nama,$username,$email,$role,$hash,$id_user);
        } else {
            $stmt = $koneksi->prepare("UPDATE users SET nama=?,username=?,email=?,role=? WHERE id_user=?");
            $stmt->bind_param('ssssi',$nama,$username,$email,$role,$id_user);
        }

        if ($stmt->execute()) {
            // Update session jika user mengedit dirinya sendiri
            if ($id_user == $_SESSION['id_user']) {
                $_SESSION['nama']     = $nama;
                $_SESSION['username'] = $username;
                $_SESSION['role']     = $role;
            }
            setNotif("Data pengguna \"$nama\" berhasil diperbarui.",'success');
        } else {
            setNotif('Gagal: '.$stmt->error,'danger');
        }
        $stmt->close();
        break;

    case 'hapus':
        if (!$id_user || $id_user == $_SESSION['id_user']) {
            setNotif('Tidak dapat menghapus akun sendiri.','danger'); break;
        }
        // Ambil info
        $info = mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT nama,foto_profil FROM users WHERE id_user=$id_user"));
        if (!$info) { setNotif('User tidak ditemukan.','danger'); break; }

        // Hapus session & token
        mysqli_query($koneksi, "DELETE FROM user_sessions WHERE id_user=$id_user");
        mysqli_query($koneksi, "DELETE FROM remember_tokens WHERE id_user=$id_user");

        $del = $koneksi->prepare("DELETE FROM users WHERE id_user=?");
        $del->bind_param('i',$id_user);
        if ($del->execute()) {
            if (!empty($info['foto_profil'])) @unlink(__DIR__.'/uploads/profil/'.$info['foto_profil']);
            setNotif("Pengguna \"{$info['nama']}\" berhasil dihapus.",'success');
        } else {
            setNotif('Gagal menghapus: '.$del->error,'danger');
        }
        $del->close();
        break;

    default:
        setNotif('Aksi tidak valid.','danger');
}

header('Location: admin_users.php');
exit;
