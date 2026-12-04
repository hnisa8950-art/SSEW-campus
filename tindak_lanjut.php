<?php
require "koneksi.php";
cekLogin();
$active = "workflow";

$role = $_SESSION["role"] ?? "Koordinator Akademik";
$nama_user = $_SESSION["nama_lengkap"] ?? "Koordinator Akademik (Demo)";

if ($conn) {
    @mysqli_query($conn, "CREATE TABLE IF NOT EXISTS log_intervensi (
        id INT AUTO_INCREMENT PRIMARY KEY,
        kode_anonim VARCHAR(30) NOT NULL,
        kategori VARCHAR(30) NOT NULL DEFAULT 'Akademik',
        pendamping VARCHAR(80) NOT NULL DEFAULT 'Dosen Wali 01 (Demo)',
        catatan TEXT NOT NULL,
        jadwal_konseling VARCHAR(60) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
}

$pesan_status = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && $conn) {
    $aksi = $_POST["aksi"] ?? "update_tahap";

    if ($aksi === "update_tahap" && isset($_POST["id"], $_POST["status_baru"])) {
        $id = (int)$_POST["id"];
        $status_baru = trim((string)$_POST["status_baru"]);
        if ($id > 0 && $status_baru !== "") {
            $stmt = mysqli_prepare($conn, "UPDATE skrining_mahasiswa SET status_tindak_lanjut = ? WHERE id = ?");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "si", $status_baru, $id);
                if (mysqli_stmt_execute($stmt)) {
                    $pesan_status = "Status tindak lanjut berhasil diperbarui menjadi '" . htmlspecialchars($status_baru) . "'.";
                }
            }
        }
    } elseif ($aksi === "catat_intervensi") {
        $kode = strtoupper(trim((string)($_POST["kode_anonim"] ?? "ANON-001")));
        if ($kode === "") $kode = "ANON-001";
        $kategori = trim((string)($_POST["kategori"] ?? "Akademik"));
        $pendamping = trim((string)($_POST["pendamping"] ?? "Dosen Wali 01 (Demo)"));
        $catatan = trim((string)($_POST["catatan"] ?? ""));
        if ($catatan !== "") {
            $stmt = mysqli_prepare($conn, "INSERT INTO log_intervensi (kode_anonim, kategori, pendamping, catatan) VALUES (?, ?, ?, ?)");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "ssss", $kode, $kategori, $pendamping, $catatan);
                if (mysqli_stmt_execute($stmt)) {
                    $pesan_status = "Catatan intervensi untuk " . htmlspecialchars($kode) . " tersimpan.";
                }
            }
        }
    } elseif ($aksi === "jadwal_konseling") {
        $kode = strtoupper(trim((string)($_POST["kode_anonim"] ?? "ANON-001")));
        if ($kode === "") $kode = "ANON-001";
        $pendamping = trim((string)($_POST["pendamping"] ?? "Konselor Akademik (Demo)"));
        $jadwal = trim((string)($_POST["jadwal"] ?? ""));
        $topik = trim((string)($_POST["topik"] ?? "Sesi Konseling & Pemetaan Studi"));
        if ($jadwal !== "") {
            $catatanJadwal = "[JADWAL KONSELING ONLINE] " . $topik . " (" . $jadwal . ")";
            $stmt = mysqli_prepare($conn, "INSERT INTO log_intervensi (kode_anonim, kategori, pendamping, catatan, jadwal_konseling) VALUES (?, 'Konseling', ?, ?, ?)");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "ssss", $kode, $pendamping, $catatanJadwal, $jadwal);
                if (mysqli_stmt_execute($stmt)) {
                    $pesan_status = "Jadwal konseling online untuk " . htmlspecialchars($kode) . " tercatat.";
                }
            }
        }
    }
}

$kasus = [];
if ($conn) {
    $q = @mysqli_query($conn, "SELECT * FROM skrining_mahasiswa ORDER BY skor_akhir ASC");
    if ($q) {
        while ($r = mysqli_fetch_assoc($q)) {
            $kasus[] = $r;
        }
    }
}

$riwayat_intervensi = [];
if ($conn) {
    $qi = @mysqli_query($conn, "SELECT * FROM log_intervensi ORDER BY id DESC LIMIT 6");
    if ($qi) {
        while ($ri = mysqli_fetch_assoc($qi)) {
            $riwayat_intervensi[] = $ri;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Workflow &amp; Konseling - SSEW Campus</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: "Plus Jakarta Sans", sans-serif; }
        .wf-banner {
            background: linear-gradient(90deg, rgba(15, 23, 42, 0.96) 0%, rgba(15, 23, 42, 0.85) 55%, rgba(30, 41, 59, 0.72) 100%),
                        #0f172a;
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 flex min-h-screen">
    <?php renderSidebar($active, $role, $nama_user); ?>
    <main class="flex-1 p-7 overflow-y-auto space-y-6">
        <div class="wf-banner text-white rounded-3xl p-7 shadow-lg border border-slate-800">
            <span class="px-3 py-1 rounded-full bg-slate-700/80 text-slate-200 text-[10px] font-extrabold uppercase tracking-wider">End-to-End Action Workflow</span>
            <h1 class="text-2xl font-extrabold mt-2.5">Alur Tindak Lanjut &amp; Konseling Online</h1>
            <p class="text-xs text-slate-300 mt-1.5">Penugasan berjenjang • Log intervensi pendamping • Penjadwalan konseling berbasis kode sampel anonim.</p>
        </div>

        <?php if ($pesan_status !== ""): ?>
        <div class="p-4 rounded-2xl bg-emerald-100 text-emerald-900 text-xs font-bold"><?= $pesan_status ?></div>
        <?php endif; ?>

        <section class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4">
            <div>
                <h2 class="font-extrabold text-sm text-slate-900">1. Antrean Penugasan &amp; Update Tahap Tindak Lanjut</h2>
                <p class="text-xs text-slate-500 mt-0.5">Alur eskalasi berjenjang (Dosen Wali, Ketua Prodi, Layanan Konseling) untuk sampel anonim.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <?php foreach (array_slice($kasus, 0, 2) as $topK):
                    $skTop = (float)($topK["skor_akhir"] ?? 50);
                    $levelLabel = $skTop < 55
                        ? "Level 3: Layanan Konseling &amp; Prodi"
                        : ($skTop < 75 ? "Level 2: Intervensi Dosen Wali / Prodi" : "Level 1: Pemantauan Rutin");
                    $borderCls = $skTop < 55 ? "border-amber-300" : "border-amber-200";
                ?>
                <div class="p-4 rounded-2xl bg-white border <?= $borderCls ?> flex items-center justify-between gap-3">
                    <div>
                        <div class="font-extrabold text-slate-900">
                            <?= htmlspecialchars((string)($topK["kode_anonim"] ?? "ANON-001")) ?>
                            <span class="font-semibold text-slate-500">(Skor: <?= number_format($skTop, 2) ?>)</span>
                        </div>
                        <div class="text-[11px] text-slate-500 mt-1">
                            PIC: <?= htmlspecialchars((string)($topK["status_tindak_lanjut"] ?? "Menunggu Review")) ?>
                        </div>
                    </div>
                    <div class="text-right font-extrabold text-amber-600 text-[11px]">
                        <?= $levelLabel ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="overflow-x-auto pt-2">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 text-[10px] uppercase text-slate-400">
                            <th class="py-2.5 pr-3">Kode</th>
                            <th class="py-2.5 px-3">Zona Risiko</th>
                            <th class="py-2.5 px-3">Status Saat Ini</th>
                            <th class="py-2.5 pl-3">Update Tahap</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($kasus as $k):
                            $statusNow = (string)($k["status_tindak_lanjut"] ?? "Menunggu Review");
                        ?>
                        <tr>
                            <td class="py-3 pr-3 font-bold text-slate-800"><?= htmlspecialchars((string)($k["kode_anonim"] ?? "")) ?></td>
                            <td class="py-3 px-3 font-semibold text-slate-700"><?= htmlspecialchars((string)($k["zona_risiko"] ?? "")) ?></td>
                            <td class="py-3 px-3">
                                <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 font-bold">
                                    <?= htmlspecialchars($statusNow) ?>
                                </span>
                            </td>
                            <td class="py-3 pl-3">
                                <form method="POST" class="flex items-center gap-2">
                                    <input type="hidden" name="aksi" value="update_tahap">
                                    <input type="hidden" name="id" value="<?= (int)($k["id"] ?? 0) ?>">
                                    <select name="status_baru" class="px-2.5 py-1.5 rounded-lg border border-slate-300 font-semibold text-slate-800 bg-white">
                                        <option value="Eskalasi Dosen Wali" <?= $statusNow === "Eskalasi Dosen Wali" ? "selected" : "" ?>>Eskalasi Dosen Wali</option>
                                        <option value="Jadwal Konseling" <?= $statusNow === "Jadwal Konseling" ? "selected" : "" ?>>Jadwal Konseling</option>
                                        <option value="Pantauan Mingguan" <?= $statusNow === "Pantauan Mingguan" ? "selected" : "" ?>>Pantauan Mingguan</option>
                                        <option value="Selesai / Aman" <?= $statusNow === "Selesai / Aman" ? "selected" : "" ?>>Selesai / Aman</option>
                                    </select>
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-bold transition">Simpan</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start text-xs">
            <form method="POST" class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-3.5">
                <input type="hidden" name="aksi" value="catat_intervensi">
                <h2 class="font-extrabold text-sm text-slate-900">2. Pencatatan Catatan Intervensi</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <input type="text" name="kode_anonim" value="ANON-001" placeholder="Kode Sampel (ANON-001)" class="px-3.5 py-2.5 rounded-xl border border-slate-300 font-semibold text-slate-800">
                    <select name="kategori" class="px-3.5 py-2.5 rounded-xl border border-slate-300 font-semibold text-slate-800 bg-white">
                        <option value="Akademik">Akademik</option>
                        <option value="Kehadiran LMS">Kehadiran LMS</option>
                        <option value="UKT & Finansial">UKT &amp; Finansial</option>
                        <option value="Burnout / Kesejahteraan">Burnout / Kesejahteraan</option>
                    </select>
                </div>
                <input type="text" name="pendamping" value="Dosen Wali 01 (Demo)" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-semibold text-slate-800">
                <textarea name="catatan" rows="2" placeholder="Ringkasan evaluasi atau arahan pendampingan untuk sampel anonim..." required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-semibold text-slate-800"></textarea>
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-extrabold transition">
                    Simpan Catatan Intervensi
                </button>
            </form>

            <form method="POST" class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-3.5">
                <input type="hidden" name="aksi" value="jadwal_konseling">
                <h2 class="font-extrabold text-sm text-slate-900">3. Penjadwalan Konseling Online</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <input type="text" name="kode_anonim" value="ANON-002" placeholder="Kode Sampel (ANON-002)" class="px-3.5 py-2.5 rounded-xl border border-slate-300 font-semibold text-slate-800">
                    <input type="text" name="jadwal" placeholder="Contoh: Kamis, 10:00 WIB (Ruang Daring)" required class="px-3.5 py-2.5 rounded-xl border border-slate-300 font-semibold text-slate-800">
                </div>
                <select name="pendamping" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-semibold text-slate-800 bg-white">
                    <option value="Konselor Akademik (Demo)">Konselor Akademik (Demo)</option>
                    <option value="Dosen Wali 01 (Demo)">Dosen Wali 01 (Demo)</option>
                    <option value="Koordinator Akademik (Demo)">Koordinator Akademik (Demo)</option>
                </select>
                <input type="text" name="topik" value="Sesi Konseling &amp; Pemetaan Studi" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-semibold text-slate-800">
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 font-extrabold transition">
                    Catat Jadwal Konseling
                </button>
            </form>
        </section>

        <?php if (!empty($riwayat_intervensi)): ?>
        <section class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-3 text-xs">
            <h2 class="font-extrabold text-sm text-slate-900">Log Intervensi &amp; Jadwal Terbaru</h2>
            <div class="space-y-2">
                <?php foreach ($riwayat_intervensi as $ri): ?>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex flex-wrap justify-between gap-2">
                    <div>
                        <span class="font-extrabold text-slate-900"><?= htmlspecialchars((string)($ri["kode_anonim"] ?? "")) ?></span>
                        <span class="text-slate-500">• <?= htmlspecialchars((string)($ri["kategori"] ?? "")) ?> • <?= htmlspecialchars((string)($ri["pendamping"] ?? "")) ?></span>
                        <p class="text-slate-700 mt-1"><?= htmlspecialchars((string)($ri["catatan"] ?? "")) ?></p>
                    </div>
                    <span class="text-[10px] text-slate-400 font-semibold"><?= htmlspecialchars((string)($ri["created_at"] ?? "")) ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>
    </main>
    <script>lucide.createIcons();</script>
</body>
</html>