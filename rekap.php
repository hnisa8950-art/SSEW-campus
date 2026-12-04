<?php
require "koneksi.php";
cekLogin();

$filter_zona = trim((string)($_GET["zona"] ?? ""));
$cari_kode   = trim((string)($_GET["q"] ?? ""));

$total = 0;
$aman  = 0;
$sedang = 0;
$tinggi = 0;
$rows = [];

if ($conn) {
    $resAll = mysqli_query($conn, "SELECT * FROM skrining_mahasiswa ORDER BY id DESC");
    if ($resAll) {
        $allData = [];
        while ($r = mysqli_fetch_assoc($resAll)) {
            $allData[] = $r;
            $total++;
            $z = strtolower((string)($r["zona_risiko"] ?? ""));
            if (str_contains($z, "tinggi") || str_contains($z, "high")) {
                $tinggi++;
            } elseif (str_contains($z, "sedang") || str_contains($z, "medium") || str_contains($z, "waspada")) {
                $sedang++;
            } else {
                $aman++;
            }
        }

        foreach ($allData as $r) {
            $kodeRow = (string)($r["kode_anonim"] ?? "");
            $zonaRow = (string)($r["zona_risiko"] ?? "");

            if ($cari_kode !== "" && stripos($kodeRow, $cari_kode) === false) {
                continue;
            }
            if ($filter_zona !== "" && stripos($zonaRow, $filter_zona) === false) {
                continue;
            }
            $rows[] = $r;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap & Sertifikat - SSEW Campus</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>body { font-family: "Plus Jakarta Sans", sans-serif; }</style>
</head>
<body class="bg-slate-100 text-slate-900 p-6 md:p-10">
    <div class="max-w-5xl mx-auto space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900">Rekap & Dokumen Sertifikat / Rujukan</h1>
                <p class="text-sm text-slate-600 mt-1">Ringkasan data skrining anonim dan akses cepat cetak sertifikat atau rujukan.</p>
            </div>
            <div class="flex flex-wrap gap-2 text-xs font-bold">
                <a href="index.php" class="px-4 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700">Dashboard</a>
                <a href="data_siswa.php" class="px-4 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700">Data Mahasiswa</a>
                <a href="sertifikat.php" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white">Buka Sertifikat</a>
            </div>
        </div>

        <!-- Ringkasan -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white p-5 rounded-2xl border border-slate-200">
                <div class="text-[11px] font-bold uppercase text-slate-400">Total Data Skrining</div>
                <div class="text-2xl font-extrabold text-slate-900 mt-1"><?= (int)$total ?></div>
            </div>
            <div class="bg-white p-5 rounded-2xl border border-slate-200">
                <div class="text-[11px] font-bold uppercase text-emerald-600">Zona Aman</div>
                <div class="text-2xl font-extrabold text-emerald-700 mt-1"><?= (int)$aman ?></div>
            </div>
            <div class="bg-white p-5 rounded-2xl border border-slate-200">
                <div class="text-[11px] font-bold uppercase text-amber-600">Zona Sedang / Waspada</div>
                <div class="text-2xl font-extrabold text-amber-700 mt-1"><?= (int)$sedang ?></div>
            </div>
            <div class="bg-white p-5 rounded-2xl border border-slate-200">
                <div class="text-[11px] font-bold uppercase text-rose-600">Zona Risiko Tinggi</div>
                <div class="text-2xl font-extrabold text-rose-700 mt-1"><?= (int)$tinggi ?></div>
            </div>
        </div>

        <!-- Filter -->
        <form method="GET" class="bg-white p-4 rounded-2xl border border-slate-200 flex flex-wrap gap-3 items-center">
            <input
                type="text"
                name="q"
                value="<?= htmlspecialchars($cari_kode) ?>"
                placeholder="Cari kode anonim (misal: ANON-001)..."
                class="px-3.5 py-2 text-sm rounded-xl border border-slate-300 focus:outline-none focus:border-slate-500 flex-1 min-w-[200px]"
            >
            <select name="zona" class="px-3.5 py-2 text-sm rounded-xl border border-slate-300 bg-white">
                <option value="">Semua Zona</option>
                <option value="Aman" <?= $filter_zona === "Aman" ? "selected" : "" ?>>Zona Aman</option>
                <option value="Sedang" <?= $filter_zona === "Sedang" ? "selected" : "" ?>>Sedang</option>
                <option value="Tinggi" <?= $filter_zona === "Tinggi" ? "selected" : "" ?>>Risiko Tinggi</option>
            </select>
            <button type="submit" class="px-4 py-2 text-xs font-bold rounded-xl bg-slate-900 hover:bg-slate-800 text-white">
                Filter
            </button>
            <a href="rekap.php" class="px-4 py-2 text-xs font-bold rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-800">
                Reset
            </a>
        </form>

        <!-- Tabel Rekap -->
        <div class="bg-white rounded-3xl border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left border-collapse">
                    <thead class="bg-slate-50 text-slate-600 border-b border-slate-200 text-xs uppercase">
                        <tr>
                            <th class="py-3.5 px-4">#</th>
                            <th class="py-3.5 px-4">Kode Anonim</th>
                            <th class="py-3.5 px-4">Zona Risiko</th>
                            <th class="py-3.5 px-4">Skor Akhir</th>
                            <th class="py-3.5 px-4">Status Tindak Lanjut</th>
                            <th class="py-3.5 px-4">Dokumen</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($rows)): ?>
                            <tr>
                                <td colspan="6" class="py-8 px-4 text-center text-slate-500">
                                    Belum ada data yang cocok dengan filter atau tabel <code>skrining_mahasiswa</code> masih kosong.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($rows as $idx => $r): ?>
                                <?php
                                $kodeRow = (string)($r["kode_anonim"] ?? "ANON-001");
                                $zonaRow = (string)($r["zona_risiko"] ?? "-");
                                $isTinggi = stripos($zonaRow, "tinggi") !== false || stripos($zonaRow, "high") !== false;
                                $tipeDok = $isTinggi ? "rujukan" : "sertifikat";
                                ?>
                                <tr class="hover:bg-slate-50">
                                    <td class="py-3.5 px-4 text-slate-500"><?= $idx + 1 ?></td>
                                    <td class="py-3.5 px-4 font-bold text-slate-900"><?= htmlspecialchars($kodeRow) ?></td>
                                    <td class="py-3.5 px-4"><?= htmlspecialchars($zonaRow) ?></td>
                                    <td class="py-3.5 px-4">
                                        <?= isset($r["skor_akhir"]) ? htmlspecialchars(number_format((float)$r["skor_akhir"], 2)) : "-" ?>
                                    </td>
                                    <td class="py-3.5 px-4 text-slate-700">
                                        <?= htmlspecialchars((string)($r["status_tindak_lanjut"] ?? "-")) ?>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <a
                                            href="sertifikat.php?kode=<?= urlencode($kodeRow) ?>&tipe=<?= urlencode($tipeDok) ?>"
                                            class="inline-block px-3 py-1.5 rounded-lg text-xs font-bold <?= $isTinggi ? "bg-amber-100 text-amber-800 hover:bg-amber-200" : "bg-emerald-100 text-emerald-800 hover:bg-emerald-200" ?>"
                                        >
                                            <?= $isTinggi ? "Surat Rujukan" : "Sertifikat" ?>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>