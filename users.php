<?php
require "koneksi.php";
cekLogin();
$active = "users";
$role = $_SESSION["role"] ?? "Koordinator Akademik";
$nama_user = $_SESSION["nama_lengkap"] ?? "Koordinator Akademik (Demo)";

if ($conn) {
    @mysqli_query($conn, "CREATE TABLE IF NOT EXISTS akun_pengguna (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nama_tampil VARCHAR(80) NOT NULL,
        username_akun VARCHAR(50) NOT NULL DEFAULT '',
        role_akun VARCHAR(30) NOT NULL,
        status_aktif VARCHAR(20) NOT NULL DEFAULT 'Aktif'
    )");

    $cekCol = @mysqli_query($conn, "SHOW COLUMNS FROM akun_pengguna LIKE 'username_akun'");
    if ($cekCol && mysqli_num_rows($cekCol) === 0) {
        @mysqli_query($conn, "ALTER TABLE akun_pengguna ADD COLUMN username_akun VARCHAR(50) NOT NULL DEFAULT '' AFTER nama_tampil");
    }

    $c3 = @mysqli_fetch_assoc(@mysqli_query($conn, "SELECT COUNT(*) AS jml FROM akun_pengguna"));
    if ((int)($c3["jml"] ?? 0) === 0) {
        @mysqli_query($conn, "INSERT INTO akun_pengguna (nama_tampil, username_akun, role_akun, status_aktif) VALUES
            ('Koordinator Akademik (Demo)', 'koordinator_demo', 'Koordinator Akademik', 'Aktif'),
            ('Dosen Wali 01 (Demo)', 'dosenwali_demo', 'Dosen Wali', 'Aktif'),
            ('Mahasiswa Sampel (Demo)', 'mhs_sampel_demo', 'Mahasiswa', 'Aktif')");
    }
}

$pesan = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && $conn) {
    if (isset($_POST["toggle_id"])) {
        $toggle_id = (int)$_POST["toggle_id"];
        $status_saat_ini = (($_POST["status_saat_ini"] ?? "Aktif") === "Aktif") ? "Nonaktif" : "Aktif";
        if ($toggle_id > 0) {
            $stmt = mysqli_prepare($conn, "UPDATE akun_pengguna SET status_aktif = ? WHERE id = ?");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "si", $status_saat_ini, $toggle_id);
                mysqli_stmt_execute($stmt);
                $pesan = "Status akun diperbarui menjadi " . htmlspecialchars($status_saat_ini) . ".";
            }
        }
    } elseif (isset($_POST["hapus_id"])) {
        $hapus_id = (int)$_POST["hapus_id"];
        if ($hapus_id > 0) {
            $stmt = mysqli_prepare($conn, "DELETE FROM akun_pengguna WHERE id = ?");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "i", $hapus_id);
                mysqli_stmt_execute($stmt);
                $pesan = "Akun demo berhasil dihapus.";
            }
        }
    } else {
        $nama_tampil = trim((string)($_POST["nama_tampil"] ?? ""));
        $username_akun = preg_replace('/[^a-zA-Z0-9_.-]/', '', trim((string)($_POST["username_akun"] ?? "")));
        $role_akun = trim((string)($_POST["role_akun"] ?? "Mahasiswa"));
        $allowed_roles = ["Mahasiswa", "Dosen Wali", "Koordinator Akademik"];
        if (!in_array($role_akun, $allowed_roles, true)) {
            $role_akun = "Mahasiswa";
        }

        if ($nama_tampil !== "") {
            if ($username_akun === "") {
                $username_akun = "akun_demo_" . rand(100, 999);
            }
            $stmt = mysqli_prepare($conn, "INSERT INTO akun_pengguna (nama_tampil, username_akun, role_akun, status_aktif) VALUES (?, ?, ?, 'Aktif')");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "sss", $nama_tampil, $username_akun, $role_akun);
                if (mysqli_stmt_execute($stmt)) {
                    $pesan = "Akun demo '" . htmlspecialchars($nama_tampil) . "' berhasil ditambahkan.";
                }
            }
        }
    }
}

$users = [];
if ($conn) {
    $q = @mysqli_query($conn, "SELECT * FROM akun_pengguna ORDER BY id ASC");
    if ($q) {
        while ($r = mysqli_fetch_assoc($q)) {
            $users[] = $r;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Manajemen Akun - SSEW Campus</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: "Plus Jakarta Sans", sans-serif; }
        .users-banner {
            background: linear-gradient(90deg, rgba(15, 23, 42, 0.95) 0%, rgba(30, 41, 59, 0.85) 60%, rgba(51, 65, 85, 0.72) 100%),
                        #0f172a;
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 flex min-h-screen">
    <?php renderSidebar($active, $role, $nama_user); ?>
    <main class="flex-1 p-7 overflow-y-auto space-y-6">
        <div class="users-banner text-white rounded-3xl p-7 shadow-lg border border-slate-800">
            <span class="px-3 py-1 rounded-full bg-slate-700/80 text-slate-200 text-[10px] font-extrabold uppercase tracking-wider">Administrator &amp; Otorisasi</span>
            <h1 class="text-2xl font-extrabold mt-2.5">Manajemen Akun Pengguna Sistem</h1>
            <p class="text-xs text-slate-300 mt-1.5">Kelola hak akses Koordinator Akademik, Dosen Wali, dan Mahasiswa (label akun demo/anonim).</p>
        </div>

        <?php if ($pesan !== ""): ?>
        <div class="p-4 rounded-2xl bg-emerald-100 text-emerald-900 text-xs font-bold"><?= $pesan ?></div>
        <?php endif; ?>

        <section class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <form method="POST" class="lg:col-span-4 bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-3.5 text-xs">
                <h2 class="font-extrabold text-sm text-slate-900">Tambah Akun Baru</h2>

                <div>
                    <input type="text" name="nama_tampil" placeholder="Label Akun (mis. Dosen Wali 02 (Demo))" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-semibold text-slate-800">
                </div>

                <div>
                    <input type="text" name="username_akun" placeholder="Username demo (mis. dosenwali_02)" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-semibold text-slate-800">
                </div>

                <div>
                    <input type="password" name="sandi_demo" placeholder="••••••••" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-semibold text-slate-800">
                </div>

                <div>
                    <select name="role_akun" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-semibold text-slate-800 bg-white">
                        <option value="Mahasiswa">Mahasiswa</option>
                        <option value="Dosen Wali">Dosen Wali</option>
                        <option value="Koordinator Akademik">Koordinator Akademik</option>
                    </select>
                </div>

                <button type="submit" class="w-full py-3 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-extrabold transition">
                    + Simpan Akun
                </button>
            </form>

            <div class="lg:col-span-8 bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 text-[10px] uppercase text-slate-400">
                                <th class="py-2.5 pr-3">Akun</th>
                                <th class="py-2.5 px-3">Username</th>
                                <th class="py-2.5 px-3">Role</th>
                                <th class="py-2.5 px-3">Status</th>
                                <th class="py-2.5 pl-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach ($users as $u):
                                $idU = (int)($u["id"] ?? 0);
                                $uname = (string)($u["username_akun"] ?? "");
                                if ($uname === "") {
                                    $uname = strtolower(str_replace(" ", "_", (string)($u["nama_tampil"] ?? "akun")));
                                }
                                $rAkun = (string)($u["role_akun"] ?? "Mahasiswa");
                                $stAkun = (string)($u["status_aktif"] ?? "Aktif");
                            ?>
                            <tr>
                                <td class="py-3.5 pr-3 font-bold text-slate-800"><?= htmlspecialchars((string)($u["nama_tampil"] ?? "")) ?></td>
                                <td class="py-3.5 px-3 text-slate-500 font-semibold"><?= htmlspecialchars($uname) ?></td>
                                <td class="py-3.5 px-3 text-slate-700 font-semibold"><?= htmlspecialchars($rAkun) ?></td>
                                <td class="py-3.5 px-3">
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold <?= $stAkun === "Aktif" ? "bg-emerald-100 text-emerald-800" : "bg-slate-200 text-slate-600" ?>">
                                        <?= htmlspecialchars($stAkun) ?>
                                    </span>
                                </td>
                                <td class="py-3.5 pl-3 text-right">
                                    <?php if ($rAkun !== "Koordinator Akademik"): ?>
                                    <div class="inline-flex items-center gap-2">
                                        <form method="POST" class="inline">
                                            <input type="hidden" name="toggle_id" value="<?= $idU ?>">
                                            <input type="hidden" name="status_saat_ini" value="<?= htmlspecialchars($stAkun) ?>">
                                            <button type="submit" class="font-bold text-amber-700 hover:text-amber-800">
                                                <?= $stAkun === "Aktif" ? "Nonaktifkan" : "Aktifkan" ?>
                                            </button>
                                        </form>
                                        <form method="POST" onsubmit="return confirm('Hapus akun ini?');" class="inline">
                                            <input type="hidden" name="hapus_id" value="<?= $idU ?>">
                                            <button type="submit" class="font-bold text-rose-600 hover:text-rose-700">Hapus</button>
                                        </form>
                                    </div>
                                    <?php else: ?>
                                    <span class="text-[11px] text-slate-400 font-semibold">Utama</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>
    <script>lucide.createIcons();</script>
</body>
</html>