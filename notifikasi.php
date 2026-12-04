<?php
require "koneksi.php";
cekLogin();
$active = "notif";
$role = $_SESSION["role"] ?? "Koordinator Akademik";
$nama_user = $_SESSION["nama_lengkap"] ?? "Koordinator Akademik (Demo)";

if ($_SERVER["REQUEST_METHOD"] === "POST" && $conn) {
    $kode = trim((string)($_POST["kode_anonim"] ?? "ANON-001"));
    if ($kode === "") {
        $kode = "ANON-001";
    }
    $kanal = trim((string)($_POST["kanal"] ?? "Email & Portal"));
    $pesan = trim((string)($_POST["pesan"] ?? "Peringatan dini risiko akademik."));

    $stmt = mysqli_prepare($conn, "INSERT INTO log_notifikasi (kode_anonim, kanal, pesan, status_kirim) VALUES (?, ?, ?, 'Terkirim')");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "sss", $kode, $kanal, $pesan);
        mysqli_stmt_execute($stmt);
    }
}

$logs = [];
if ($conn) {
    $q = @mysqli_query($conn, "SELECT * FROM log_notifikasi ORDER BY id DESC LIMIT 15");
    if ($q) {
        while ($r = mysqli_fetch_assoc($q)) {
            $logs[] = $r;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Notifikasi Multi-Kanal - SSEW Campus</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: "Plus Jakarta Sans", sans-serif; }
        .notif-banner {
            background: linear-gradient(90deg, rgba(15, 23, 42, 0.96) 0%, rgba(15, 23, 42, 0.85) 55%, rgba(30, 41, 59, 0.72) 100%),
                        #0f172a;
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 flex min-h-screen">
    <?php renderSidebar($active, $role, $nama_user); ?>
    <main class="flex-1 p-7 overflow-y-auto space-y-6">
        <div class="notif-banner text-white rounded-3xl p-7 shadow-lg border border-slate-800">
            <span class="px-3 py-1 rounded-full bg-slate-700/80 text-slate-200 text-[10px] font-extrabold uppercase tracking-wider">Multi-Channel Alert Log</span>
            <h1 class="text-2xl font-extrabold mt-2.5">Sistem Notifikasi Multi-Kanal</h1>
            <p class="text-xs text-slate-300 mt-1.5">Pengiriman dan riwayat log notifikasi berbasis kode sampel anonim (simulasi lokal Email, Portal, &amp; WhatsApp).</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <form method="POST" class="lg:col-span-5 bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-3.5 text-xs">
                <h2 class="font-extrabold text-sm text-slate-900">Kirim Alert Baru</h2>
                <div>
                    <label class="font-bold text-slate-700 block mb-1">Kode Sampel Anonim</label>
                    <input type="text" name="kode_anonim" value="ANON-001" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-semibold text-slate-800">
                </div>
                <div>
                    <label class="font-bold text-slate-700 block mb-1">Kanal Pengiriman</label>
                    <select name="kanal" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-semibold text-slate-800 bg-white">
                        <option value="Email & Portal">Email &amp; Portal</option>
                        <option value="Portal Akademik">Portal Akademik</option>
                        <option value="WhatsApp Gateway">WhatsApp Gateway</option>
                    </select>
                </div>
                <div>
                    <label class="font-bold text-slate-700 block mb-1">Isi Pesan Alert</label>
                    <textarea name="pesan" rows="3" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-semibold text-slate-800">Peringatan risiko akademik terdeteksi, mohon tindak lanjut pembimbingan.</textarea>
                </div>
                <button type="submit" class="w-full py-3 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-extrabold transition">
                    Kirim Notifikasi Sekarang
                </button>
            </form>

            <div class="lg:col-span-7 bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
                <h2 class="font-extrabold text-sm text-slate-900 mb-3.5">Log Distribusi Alert</h2>
                <div class="space-y-3 text-xs">
                    <?php if (empty($logs)): ?>
                        <p class="text-slate-500">Belum ada log notifikasi tersimpan.</p>
                    <?php else: ?>
                        <?php foreach ($logs as $l): ?>
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-extrabold">
                                    <?= htmlspecialchars((string)($l["kanal"] ?? "Portal Akademik")) ?>
                                </span>
                                <span class="text-[10px] text-slate-400 font-semibold">
                                    <?= htmlspecialchars((string)($l["waktu_kirim"] ?? "")) ?> • <strong class="text-emerald-700"><?= htmlspecialchars((string)($l["status_kirim"] ?? "Terkirim")) ?></strong>
                                </span>
                            </div>
                            <div class="font-bold text-slate-800">
                                Sampel: <?= htmlspecialchars((string)($l["kode_anonim"] ?? "ANON-001")) ?>
                            </div>
                            <p class="text-slate-600 leading-relaxed">
                                <?= htmlspecialchars((string)($l["pesan"] ?? "")) ?>
                            </p>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
    <script>lucide.createIcons();</script>
</body>
</html>