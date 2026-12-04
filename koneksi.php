<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = "127.0.0.1";
$user = "root";
$pass = "";
$db   = "db_ssew";

$conn = @mysqli_connect($host, $user, $pass, $db);

function cekLogin(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION["login"])) {
        $_SESSION["login"] = true;
        $_SESSION["role"] = "Koordinator Akademik";
        $_SESSION["nama_lengkap"] = "Koordinator Akademik (Demo)";
    }
}

function normalisasiNamaDemo(string $role, string $nama): string {
    $roleUpper = strtoupper(trim($role));
    $namaBersih = trim($nama);

    if ($namaBersih !== "" && stripos($namaBersih, "(Demo)") !== false) {
        return $namaBersih;
    }

    if ($roleUpper === "MAHASISWA") {
        return "Mahasiswa Sampel (Demo)";
    }
    if ($roleUpper === "DOSEN WALI") {
        return "Dosen Wali 01 (Demo)";
    }
    return "Koordinator Akademik (Demo)";
}

function renderSidebar(string $active, string $role, string $nama_user): void {
    $roleBersih = trim($role) !== "" ? trim($role) : "Koordinator Akademik";
    $roleUpper = strtoupper($roleBersih);
    $namaTampil = normalisasiNamaDemo($roleBersih, $nama_user);
    $inisial = strtoupper(substr($roleBersih, 0, 1));
    if ($inisial === "") {
        $inisial = "S";
    }

    $isAdmin = ($roleUpper === "KOORDINATOR AKADEMIK" || $roleUpper === "ADMIN");

    $menus = [
        ["key" => "dashboard", "href" => "index.php", "icon" => "layout-grid", "label" => "Dashboard Risk Tiering", "admin_only" => false],
        ["key" => "sinyal", "href" => "skrining.php", "icon" => "radar", "label" => "Deteksi Sinyal Multi-Sumber", "admin_only" => false],
        ["key" => "workflow", "href" => "tindak_lanjut.php", "icon" => "git-branch", "label" => "Workflow & Konseling", "admin_only" => false],
        ["key" => "prediksi", "href" => "prediksi_shap.php", "icon" => "brain-circuit", "label" => "Prediksi AI & SHAP Explainer", "admin_only" => false],
        ["key" => "notif", "href" => "notifikasi.php", "icon" => "bell", "label" => "Notifikasi Multi-Kanal", "admin_only" => false],
        ["key" => "rekap", "href" => "rekap.php", "icon" => "award", "label" => "Rekap & Sertifikat", "admin_only" => true],
        ["key" => "strategi", "href" => "strategi.php", "icon" => "map", "label" => "Strategi & Rollout", "admin_only" => true],
        ["key" => "users", "href" => "users.php", "icon" => "users", "label" => "Manajemen Akun", "admin_only" => true],
    ];
    ?>
    <aside class="w-64 shrink-0 bg-[#0b1324] text-slate-200 flex flex-col justify-between min-h-screen p-5 select-none">
        <div class="space-y-6">
            <div class="flex items-center gap-3 px-1">
                <div class="w-9 h-9 rounded-xl bg-amber-400 text-slate-950 font-extrabold flex items-center justify-center text-sm shadow">
                    <?= htmlspecialchars($inisial) ?>
                </div>
                <div class="leading-tight">
                    <div class="text-xs font-extrabold tracking-wide text-white uppercase">SSEW CAMPUS</div>
                    <div class="text-[10px] font-bold tracking-wider text-amber-400 uppercase mt-0.5">
                        <?= htmlspecialchars($roleBersih) ?>
                    </div>
                </div>
            </div>

            <nav class="space-y-1.5 text-xs">
                <?php foreach ($menus as $m):
                    if ($m["admin_only"] && !$isAdmin) {
                        continue;
                    }
                    $isActive = ($active === $m["key"]);
                ?>
                <a href="<?= htmlspecialchars($m["href"]) ?>"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-bold transition <?= $isActive ? "bg-white text-slate-950 shadow-sm" : "text-slate-300 hover:bg-slate-800/80 hover:text-white" ?>">
                    <i data-lucide="<?= htmlspecialchars($m["icon"]) ?>" class="w-4 h-4 shrink-0"></i>
                    <span class="truncate"><?= htmlspecialchars($m["label"]) ?></span>
                </a>
                <?php endforeach; ?>
            </nav>
        </div>

        <div class="pt-6 space-y-3">
            <div class="p-3.5 rounded-2xl bg-slate-900/90 border border-slate-800">
                <div class="text-xs font-extrabold text-white truncate">
                    <?= htmlspecialchars($namaTampil) ?>
                </div>
                <div class="text-[11px] font-semibold text-amber-400 mt-0.5">
                    <?= htmlspecialchars($roleBersih) ?>
                </div>
            </div>

            <a href="logout.php"
               class="w-full flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl bg-rose-950/70 hover:bg-rose-900 text-rose-200 border border-rose-800/60 text-xs font-extrabold transition">
                <i data-lucide="log-out" class="w-4 h-4"></i>
                <span>Logout</span>
            </a>
        </div>
    </aside>
    <?php
}