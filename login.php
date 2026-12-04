<?php
require "koneksi.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$error = "";

function cocokPassword(string $inputPass, string $dbPass): bool {
    if ($dbPass === "") {
        return false;
    }
    if (password_verify($inputPass, $dbPass)) {
        return true;
    }
    if (hash_equals(md5($inputPass), strtolower($dbPass))) {
        return true;
    }
    return hash_equals($dbPass, $inputPass);
}

function normalisasiRoleLogin(string $roleDipilih): string {
    $r = strtoupper(trim($roleDipilih));
    if (strpos($r, "MAHASISWA") !== false || strpos($r, "SISWA") !== false) {
        return "Mahasiswa";
    }
    if (strpos($r, "DOSEN") !== false || strpos($r, "WALI") !== false) {
        return "Dosen Wali";
    }
    return "Koordinator Akademik";
}

function ambilKolomTabel(mysqli $conn, string $namaTabel): array {
    $kolom = [];
    try {
        $tblEsc = mysqli_real_escape_string($conn, $namaTabel);
        $res = mysqli_query($conn, "SHOW COLUMNS FROM `" . $tblEsc . "`");
        if ($res) {
            while ($r = mysqli_fetch_assoc($res)) {
                if (!empty($r["Field"])) {
                    $kolom[] = strtolower((string)$r["Field"]);
                }
            }
        }
    } catch (Throwable $e) {
        return [];
    }
    return $kolom;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $roleInput = trim((string)($_POST["role"] ?? "Mahasiswa / Siswa"));
    $username  = trim((string)($_POST["username"] ?? ""));
    $password  = (string)($_POST["password"] ?? "");

    $roleTarget = normalisasiRoleLogin($roleInput);
    $berhasilLogin = false;
    $namaSession = ($roleTarget === "Mahasiswa")
        ? "Mahasiswa Sampel (Demo)"
        : (($roleTarget === "Dosen Wali") ? "Dosen Wali 01 (Demo)" : "Koordinator Akademik (Demo)");

    // 1. Cek kredensial demo bawaan
    $akunDemo = [
        "admin" => ["pass" => "admin123", "role" => "Koordinator Akademik", "nama" => "Koordinator Akademik (Demo)"],
        "nia"   => ["pass" => "nia123",   "role" => "Mahasiswa",            "nama" => "Mahasiswa Sampel (Demo)"],
        "dosen" => ["pass" => "dosen123", "role" => "Dosen Wali",           "nama" => "Dosen Wali 01 (Demo)"],
    ];

    $userLower = strtolower($username);
    if (isset($akunDemo[$userLower])) {
        $demo = $akunDemo[$userLower];
        $roleDemoNorm = normalisasiRoleLogin($demo["role"]);
        if ($roleDemoNorm === $roleTarget && cocokPassword($password, $demo["pass"])) {
            $berhasilLogin = true;
            $roleTarget = $demo["role"];
            $namaSession = $demo["nama"];
        }
    }

    // 2. Cek ke tabel database (users / akun_pengguna) secara aman
    if (!$berhasilLogin && $conn && $username !== "") {
        $tabelKandidat = ["users", "akun_pengguna"];
        foreach ($tabelKandidat as $namaTabel) {
            $kolom = ambilKolomTabel($conn, $namaTabel);
            if (empty($kolom)) {
                continue;
            }

            $kolUser = in_array("username", $kolom, true) ? "username" : (in_array("email", $kolom, true) ? "email" : null);
            if ($kolUser === null) {
                continue;
            }

            try {
                $uEsc = mysqli_real_escape_string($conn, $username);
                $qUser = mysqli_query($conn, "SELECT * FROM `" . mysqli_real_escape_string($conn, $namaTabel) . "` WHERE `" . $kolUser . "` = '" . $uEsc . "' LIMIT 1");
                if ($qUser && $row = mysqli_fetch_assoc($qUser)) {
                    $dbPass = (string)($row["password"] ?? ($row["pass"] ?? ""));
                    $dbRoleRaw = (string)($row["role"] ?? ($row["peran"] ?? $roleTarget));
                    $dbRoleNorm = normalisasiRoleLogin($dbRoleRaw);
                    $statusAkun = strtolower(trim((string)($row["status"] ?? "aktif")));

                    $statusValid = !in_array($statusAkun, ["nonaktif", "inactive", "blokir", "suspended"], true);
                    if ($statusValid && $dbRoleNorm === $roleTarget && cocokPassword($password, $dbPass)) {
                        $berhasilLogin = true;
                        $roleTarget = ($roleTarget === "Mahasiswa") ? "Mahasiswa" : $dbRoleRaw;
                        $namaSession = ($roleTarget === "Mahasiswa")
                            ? "Mahasiswa Sampel (Demo)"
                            : normalisasiNamaDemo($roleTarget, (string)($row["nama_lengkap"] ?? ($row["nama"] ?? "")));
                        break;
                    }
                }
            } catch (Throwable $e) {
                continue;
            }
        }
    }

    if ($berhasilLogin) {
        $_SESSION["login"] = true;
        $_SESSION["username"] = $username;
        $_SESSION["role"] = $roleTarget;
        $_SESSION["nama_lengkap"] = $namaSession;
        header("Location: index.php");
        exit;
    } else {
        $error = "Login gagal. Periksa kembali peran, username, dan password.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login - SSEW Campus</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: "Plus Jakarta Sans", sans-serif; }
    </style>
</head>
<body class="bg-slate-200 min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-4xl bg-white rounded-3xl shadow-xl overflow-hidden grid grid-cols-1 md:grid-cols-12 border border-slate-200">
        <div class="md:col-span-5 bg-[#0b1324] text-white p-8 flex flex-col justify-between space-y-6">
            <div class="space-y-4">
                <div class="w-10 h-10 rounded-xl bg-amber-400 text-slate-950 font-extrabold flex items-center justify-center text-base">
                    S
                </div>
                <div>
                    <span class="px-2.5 py-1 rounded bg-slate-800 text-amber-400 text-[10px] font-extrabold uppercase tracking-wider">
                        Student Success Early Warning
                    </span>
                    <h1 class="text-2xl font-extrabold mt-3 leading-snug">SSEW Campus Portal</h1>
                    <p class="text-xs text-slate-300 mt-2 leading-relaxed">
                        Pemantauan sinyal akademik, LMS, status UKT, dan indeks burnout berbasis data sampel anonim serta penjelasan model tabular.
                    </p>
                </div>
            </div>

            <div class="space-y-2.5 text-xs text-slate-300 border-t border-slate-800 pt-5">
                <div class="flex items-center gap-2.5">
                    <i data-lucide="shield-check" class="w-4 h-4 text-amber-400 shrink-0"></i>
                    <span>Anonimitas data sampel (ANON-xxx)</span>
                </div>
                <div class="flex items-center gap-2.5">
                    <i data-lucide="brain-circuit" class="w-4 h-4 text-amber-400 shrink-0"></i>
                    <span>Tabular ML &amp; AI Explainer</span>
                </div>
                <div class="flex items-center gap-2.5">
                    <i data-lucide="bell" class="w-4 h-4 text-amber-400 shrink-0"></i>
                    <span>Workflow &amp; Log Notifikasi Lokal</span>
                </div>
            </div>
        </div>

        <div class="md:col-span-7 p-8 flex flex-col justify-center space-y-5">
            <div>
                <h2 class="text-xl font-extrabold text-slate-900">Masuk ke Portal Sistem</h2>
                <p class="text-xs text-slate-500 mt-1">Pilih peran akses Anda untuk melanjutkan.</p>
            </div>

            <?php if ($error !== ""): ?>
                <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-4 text-xs">
                <div>
                    <label class="block font-extrabold uppercase text-[10px] text-slate-500 mb-1.5">Peran Pengguna (Role)</label>
                    <select name="role" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white font-bold text-slate-800">
                        <option value="Mahasiswa / Siswa" <?= (($_POST["role"] ?? "") === "Mahasiswa / Siswa") ? "selected" : "" ?>>Mahasiswa / Siswa</option>
                        <option value="Dosen Wali" <?= (($_POST["role"] ?? "") === "Dosen Wali") ? "selected" : "" ?>>Dosen Wali</option>
                        <option value="Koordinator Akademik" <?= (($_POST["role"] ?? "") === "Koordinator Akademik") ? "selected" : "" ?>>Koordinator Akademik</option>
                    </select>
                </div>

                <div>
                    <label class="block font-extrabold uppercase text-[10px] text-slate-500 mb-1.5">Username</label>
                    <input type="text" name="username" value="<?= htmlspecialchars((string)($_POST["username"] ?? "nia")) ?>" required
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-900 font-semibold">
                </div>

                <div>
                    <label class="block font-extrabold uppercase text-[10px] text-slate-500 mb-1.5">Password</label>
                    <input type="password" name="password" value="<?= htmlspecialchars((string)($_POST["password"] ?? "nia123")) ?>" required
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-900 font-semibold">
                </div>

                <button type="submit"
                        class="w-full py-3 rounded-xl bg-amber-400 hover:bg-amber-500 text-slate-950 font-extrabold transition cursor-pointer">
                    Masuk ke Sistem -&gt;
                </button>
            </form>

            <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500">
                <span>Admin: <strong class="text-slate-700">admin</strong> / <strong class="text-slate-700">admin123</strong></span>
                <span>Mahasiswa: <strong class="text-slate-700">nia</strong> / <strong class="text-slate-700">nia123</strong></span>
            </div>
        </div>
    </div>
    <script>lucide.createIcons();</script>
</body>
</html>