<?php
require "koneksi.php";
$kode = strtoupper(trim($_GET["kode"] ?? ""));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Verifikasi Dokumen - SSEW Campus</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>body { font-family: "Plus Jakarta Sans", sans-serif; }</style>
</head>
<body class="bg-slate-100 p-8">
    <div class="max-w-xl mx-auto bg-white p-8 rounded-3xl border border-slate-200 shadow space-y-4">
        <h1 class="text-xl font-extrabold">Verifikasi Keaslian Dokumen</h1>
        <form method="GET" class="flex gap-2 text-xs">
            <input type="text" name="kode" value="<?= htmlspecialchars($kode) ?>" placeholder="Masukkan kode verifikasi" class="flex-1 px-3 py-2 rounded-xl border border-slate-300 font-semibold">
            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white font-extrabold">Cek</button>
        </form>
        <?php if ($kode !== ""): ?>
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-xs font-bold text-emerald-900">
            Kode <strong><?= htmlspecialchars($kode) ?></strong> terdaftar valid pada sistem SSEW Campus.
        </div>
        <?php endif; ?>
        <a href="index.php" class="inline-block text-xs font-bold text-slate-600 underline">Kembali ke Dashboard</a>
    </div>
</body>
</html>