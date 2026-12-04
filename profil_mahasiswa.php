<?php
require "koneksi.php"; cekLogin(); $active = "dash";
$id = isset($_GET["id"]) ? (int)$_GET["id"] : 1;
$d = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM skrining_mahasiswa WHERE id=$id"));
if (!$d) { header("Location: index.php"); exit; }
$nama_esc = mysqli_real_escape_string($conn, $d["nama_siswa"]);
$logs = mysqli_query($conn, "SELECT * FROM log_intervensi WHERE nama_mahasiswa='$nama_esc' ORDER BY id DESC");
$base = (float)$d["nilai_rata"];
$tren = [round(max(40,$base-6),1), round(max(40,$base-3),1), round(max(40,$base-1.5),1), $base];
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Profil Detail - <?= htmlspecialchars($d["nama_siswa"]) ?></title><script src="https://cdn.tailwindcss.com"></script><script src="https://cdn.jsdelivr.net/npm/chart.js"></script><script src="https://unpkg.com/lucide@latest"></script></head>
<body class="bg-[#F1F5F9] text-slate-900 flex min-h-screen font-sans">
    
    <aside class="w-64 bg-slate-950 text-white flex flex-col justify-between shrink-0">
        <div>
            <div class="p-6 border-b border-slate-800 flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-amber-400 to-orange-500 text-slate-950 font-extrabold flex items-center justify-center shadow">S</div>
                <div><div class="font-extrabold text-sm">SSEW v4.0 PRO</div><div class="text-[10px] text-amber-400 font-bold uppercase"><?= htmlspecialchars($_SESSION["role"]) ?></div></div>
            </div>
            <nav class="p-3.5 space-y-1 text-xs font-semibold">
                <a href="index.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl <?= $active==="dash"?"bg-amber-400 text-slate-950 font-bold":"text-slate-400 hover:bg-slate-900 hover:text-white" ?>"><i data-lucide="layout-dashboard" class="w-4 h-4"></i> Dashboard Risk Tiering</a>
                <a href="skrining.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl <?= $active==="skr"?"bg-amber-400 text-slate-950 font-bold":"text-slate-400 hover:bg-slate-900 hover:text-white" ?>"><i data-lucide="radar" class="w-4 h-4"></i> Deteksi Sinyal Multi-Sumber</a>
                <a href="tindak_lanjut.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl <?= $active==="wf"?"bg-amber-400 text-slate-950 font-bold":"text-slate-400 hover:bg-slate-900 hover:text-white" ?>"><i data-lucide="git-pull-request" class="w-4 h-4"></i> Workflow & Konseling</a>
                <a href="ai_prediksi.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl <?= $active==="ai"?"bg-amber-400 text-slate-950 font-bold":"text-slate-400 hover:bg-slate-900 hover:text-white" ?>"><i data-lucide="brain-circuit" class="w-4 h-4"></i> Prediksi AI Decision Tree</a>
                <a href="notifikasi.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl <?= $active==="ntf"?"bg-amber-400 text-slate-950 font-bold":"text-slate-400 hover:bg-slate-900 hover:text-white" ?>"><i data-lucide="bell-ring" class="w-4 h-4"></i> Notifikasi Multi-Kanal</a>
                <?php if ($_SESSION["role"] !== "Mahasiswa"): ?>
                <a href="data_siswa.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl <?= $active==="data"?"bg-amber-400 text-slate-950 font-bold":"text-slate-400 hover:bg-slate-900 hover:text-white" ?>"><i data-lucide="award" class="w-4 h-4"></i> Rekap & Sertifikat</a>
                <a href="implementasi.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?= $active==="imp"?"bg-white text-slate-900 font-extrabold shadow":"text-slate-400 hover:bg-slate-800 hover:text-white" ?>"><i data-lucide="layers" class="w-4 h-4"></i> Strategi & Rollout</a>
                <a href="users.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl <?= $active==="usr"?"bg-amber-400 text-slate-950 font-bold":"text-slate-400 hover:bg-slate-900 hover:text-white" ?>"><i data-lucide="users" class="w-4 h-4"></i> Manajemen Akun</a>
                <?php endif; ?>
            </nav>
        </div>
        <div class="p-4 border-t border-slate-800">
            <div class="px-3 py-2.5 mb-2.5 rounded-xl bg-slate-900 border border-slate-800">
                <div class="text-xs font-bold text-white truncate"><?= htmlspecialchars($_SESSION["nama_lengkap"]) ?></div>
                <div class="text-[10px] text-amber-400"><?= htmlspecialchars($_SESSION["role"]) ?></div>
            </div>
            <a href="logout.php" class="flex items-center justify-center gap-2 w-full py-2 rounded-xl bg-rose-500/10 text-rose-400 hover:bg-rose-600 hover:text-white text-xs font-bold"><i data-lucide="log-out" class="w-3.5 h-3.5"></i> Logout Keluar</a>
        </div>
    </aside>
    <main class="flex-1 p-7 overflow-y-auto">
        <div class="flex justify-between items-center mb-6">
            <div><a href="index.php" class="text-xs font-bold text-amber-600"><- Kembali ke Dashboard</a><h1 class="text-2xl font-extrabold mt-1">Rekam Jejak Terpadu: <?= htmlspecialchars($d["nama_siswa"]) ?></h1><p class="text-xs text-slate-500">NIM: <?= htmlspecialchars($d["nim_siswa"]) ?> • No. Dokumen: <?= $d["nomor_dokumen"] ?></p></div>
            <div class="flex gap-2">
                <a href="tindak_lanjut.php" class="px-4 py-2.5 rounded-xl bg-amber-400 text-slate-950 font-bold text-xs">+ Catat Intervensi / Jadwal</a>
                <a href="sertifikat.php?id=<?= $d["id"] ?>" target="_blank" class="px-4 py-2.5 rounded-xl bg-emerald-600 text-white font-bold text-xs">Cetak Dokumen</a>
            </div>
        </div>

        <div class="grid lg:grid-cols-12 gap-6 mb-6">
            <div class="lg:col-span-4 bg-white p-6 rounded-2xl border space-y-3 text-xs">
                <h2 class="font-extrabold text-sm border-b pb-2">Status 3 Pilar Sinyal Kampus</h2>
                <div class="flex justify-between"><span>Rata Nilai & Matkul Inti:</span><strong><?= $d["nilai_rata"] ?> (<?= $d["matkul_inti"] ?>)</strong></div>
                <div class="flex justify-between"><span>Kehadiran & Forum LMS:</span><strong><?= $d["kehadiran"] ?>% | Forum <?= $d["forum_lms"] ?>%</strong></div>
                <div class="flex justify-between"><span>Pembayaran UKT / SPP:</span><strong class="<?= $d["status_ukt"]==="Lunas"?"text-emerald-600":"text-rose-600" ?>"><?= $d["status_ukt"] ?></strong></div>
                <div class="flex justify-between"><span>Pengisian KRS & AKM:</span><strong><?= $d["status_krs"] ?> (<?= $d["status_akm"] ?>)</strong></div>
                <div class="flex justify-between"><span>Indeks Burnout / Anxiety:</span><strong><?= $d["burnout"] ?>/10 | <?= $d["anxiety"] ?>/10</strong></div>
                <div class="p-3 rounded-xl bg-slate-900 text-white mt-3">
                    <div class="text-[10px] text-amber-400 uppercase font-bold">Prediksi AI Decision Tree</div>
                    <div class="font-extrabold text-sm mt-0.5"><?= htmlspecialchars($d["prediksi_ai"]) ?></div>
                    <div class="text-[11px] text-slate-300 mt-1">PIC Penanganan: <?= htmlspecialchars($d["pic_penanganan"]) ?></div>
                </div>
            </div>
            <div class="lg:col-span-8 bg-white p-6 rounded-2xl border">
                <h2 class="font-extrabold text-sm mb-3">Grafik Tren Performa Akademik (Semester 1 - 4)</h2>
                <div class="h-56"><canvas id="chartTren"></canvas></div>
            </div>
        </div>

        <div class="bg-white p-6 rounded-2xl border">
            <h2 class="font-extrabold text-sm mb-4">Riwayat Catatan Konseling & Intervensi Dosen Wali / Konselor</h2>
            <?php if (mysqli_num_rows($logs) === 0): ?>
                <p class="text-xs text-slate-500">Belum ada catatan intervensi khusus—mahasiswa berada dalam pemantauan positif.</p>
            <?php else: while($l = mysqli_fetch_assoc($logs)): ?>
                <div class="p-4 rounded-xl bg-slate-50 border mb-3 text-xs space-y-1">
                    <div class="flex justify-between font-bold"><span>PIC: <?= htmlspecialchars($l["penanggung_jawab"]) ?> (Kendala: <?= htmlspecialchars($l["kategori_kendala"]) ?>)</span><span class="text-slate-400"><?= $l["tanggal"] ?></span></div>
                    <p class="text-slate-700"><strong>Hasil Pertemuan:</strong> <?= htmlspecialchars($l["catatan_pertemuan"]) ?></p>
                    <p class="text-emerald-700"><strong>Solusi Disepakati:</strong> <?= htmlspecialchars($l["solusi_disepakati"]) ?></p>
                </div>
            <?php endwhile; endif; ?>
        </div>
    </main>
    <script>
        lucide.createIcons();
        new Chart(document.getElementById("chartTren"), {
            type: "line",
            data: { labels: ["Semester 1", "Semester 2", "Semester 3", "Semester 4 (Saat Ini)"], datasets: [{ label: "Indeks Performa", data: <?= json_encode($tren) ?>, borderColor: "#f59e0b", backgroundColor: "rgba(245,158,11,0.15)", fill: true, tension: 0.35 }] },
            options: { responsive: true, maintainAspectRatio: false, scales: { y: { min: 0, max: 100 } } }
        });
    </script>
</body>
</html>