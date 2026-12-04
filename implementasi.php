<?php
require "koneksi.php";
cekLogin();
$active = "impl";
$role = $_SESSION["role"] ?? "Koordinator Akademik";
$nama_user = $_SESSION["nama_lengkap"] ?? "Koordinator Akademik (Demo)";

$skema = $_POST["skema"] ?? "Pilot Project — 1 Program Studi (Data Sampel Anonim)";
$sla_jam = isset($_POST["sla_jam"]) ? max(6, min(72, (int)$_POST["sla_jam"])) : 24;
$pesan_simpan = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $pesan_simpan = "Konfigurasi rollout disimpan: " . htmlspecialchars((string)$skema) . " (SLA respons maksimal " . $sla_jam . " jam).";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Strategi Implementasi & Phased Rollout - SSEW Campus</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: "Plus Jakarta Sans", sans-serif; }
        .impl-banner {
            background: linear-gradient(90deg, rgba(15, 23, 42, 0.95) 0%, rgba(15, 23, 42, 0.84) 55%, rgba(30, 41, 59, 0.72) 100%),
                        #0f172a;
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 flex min-h-screen">
    <?php renderSidebar($active, $role, $nama_user); ?>
    <main class="flex-1 p-7 overflow-y-auto space-y-6">
        <div class="impl-banner text-white rounded-3xl p-7 shadow-lg border border-slate-800">
            <span class="px-3 py-1 rounded-full bg-slate-700/80 text-slate-200 text-[10px] font-extrabold uppercase tracking-wider">Campus Governance &amp; Phased Rollout</span>
            <h1 class="text-2xl font-extrabold mt-2.5">Strategi Implementasi Bertahap &amp; Mitigasi Risiko</h1>
            <p class="text-xs text-slate-300 mt-1.5 leading-relaxed">Kendali aktivasi fase sistem, pemilihan skema pilot berbasis data anonim, pelacakan SLA, dan pencegahan alert fatigue pendamping akademik.</p>
        </div>

        <?php if ($pesan_simpan !== ""): ?>
        <div class="p-4 rounded-2xl bg-emerald-100 text-emerald-900 text-xs font-bold"><?= $pesan_simpan ?></div>
        <?php endif; ?>

        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center mb-3">
                    <i data-lucide="zap" class="w-4 h-4"></i>
                </div>
                <h2 class="font-extrabold text-xs text-slate-900">1. Penanganan Proaktif</h2>
                <p class="text-[11px] text-slate-500 mt-1.5 leading-relaxed">Deteksi dini dari penurunan IPS, kehadiran LMS, status UKT, dan indeks burnout sebelum risiko memburuk.</p>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                <div class="w-9 h-9 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center mb-3">
                    <i data-lucide="network" class="w-4 h-4"></i>
                </div>
                <h2 class="font-extrabold text-xs text-slate-900">2. Kolaborasi Lintas Unit</h2>
                <p class="text-[11px] text-slate-500 mt-1.5 leading-relaxed">Dosen wali, koordinator akademik, dan unit konseling bekerja dalam alur tindak lanjut yang terstruktur.</p>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center mb-3">
                    <i data-lucide="clock" class="w-4 h-4"></i>
                </div>
                <h2 class="font-extrabold text-xs text-slate-900">3. Transparansi &amp; SLA</h2>
                <p class="text-[11px] text-slate-500 mt-1.5 leading-relaxed">Pemantauan status kasus dan tenggat tindak lanjut membantu menjaga konsistensi respons pendampingan.</p>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                <div class="w-9 h-9 rounded-xl bg-violet-50 text-violet-600 flex items-center justify-center mb-3">
                    <i data-lucide="bar-chart-2" class="w-4 h-4"></i>
                </div>
                <h2 class="font-extrabold text-xs text-slate-900">4. Keputusan Berbasis Data</h2>
                <p class="text-[11px] text-slate-500 mt-1.5 leading-relaxed">Evaluasi model ML lokal dan kontribusi fitur per sampel mendukung keputusan yang dapat dijelaskan.</p>
            </div>
        </section>

        <section class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <form method="POST" class="lg:col-span-6 bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4 text-xs">
                <div class="flex items-center gap-2 font-extrabold text-sm text-slate-900">
                    <i data-lucide="sliders-horizontal" class="w-4 h-4 text-amber-600"></i>
                    <span>Konfigurasi Phased Rollout &amp; Skema Uji Coba</span>
                </div>

                <div>
                    <label class="font-bold text-slate-700 block mb-1.5">Skema Penerapan Sistem (Pilot vs Simulasi)</label>
                    <select name="skema" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-semibold text-slate-800 bg-white">
                        <option value="Pilot Project — 1 Program Studi (Data Sampel Anonim)" <?= $skema === "Pilot Project — 1 Program Studi (Data Sampel Anonim)" ? "selected" : "" ?>>Pilot Project — 1 Program Studi (Data Sampel Anonim)</option>
                        <option value="Evaluasi Bertahap — Multi-Kelas Sampel Anonim" <?= $skema === "Evaluasi Bertahap — Multi-Kelas Sampel Anonim" ? "selected" : "" ?>>Evaluasi Bertahap — Multi-Kelas Sampel Anonim</option>
                    </select>
                </div>

                <div>
                    <label class="font-bold text-slate-700 block mb-1.5">Target SLA Tindak Lanjut (Jam)</label>
                    <input type="number" min="6" max="72" name="sla_jam" value="<?= (int)$sla_jam ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-semibold text-slate-800">
                </div>

                <button type="submit" class="px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-extrabold transition">
                    Simpan Konfigurasi Rollout
                </button>
            </form>

            <div class="lg:col-span-6 bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-3 text-xs">
                <div class="flex items-center gap-2 font-extrabold text-sm text-slate-900">
                    <i data-lucide="shield-check" class="w-4 h-4 text-emerald-600"></i>
                    <span>Kesiapan Infrastruktur, Privasi &amp; Mitigasi Tantangan</span>
                </div>

                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-3">
                    <div>
                        <div class="font-bold text-slate-800">1. Anonimitas &amp; Tanpa API Eksternal</div>
                        <p class="text-[11px] text-slate-500 mt-0.5">Menggunakan kode sampel anonim (ANON-xxx) dan inferensi ML lokal tanpa mengirim data pribadi ke API luar.</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-md bg-emerald-100 text-emerald-800 text-[10px] font-extrabold shrink-0">AKTIF</span>
                </div>

                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-3">
                    <div>
                        <div class="font-bold text-slate-800">2. Pencegahan Alert Fatigue</div>
                        <p class="text-[11px] text-slate-500 mt-0.5">Prioritas eskalasi difokuskan pada kategori risiko agar pendampingan lebih terarah.</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-md bg-amber-100 text-amber-800 text-[10px] font-extrabold shrink-0">TERKENDALI</span>
                </div>
            </div>
        </section>
    </main>
    <script>lucide.createIcons();</script>
</body>
</html>