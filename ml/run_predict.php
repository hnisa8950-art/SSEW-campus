<?php

function ssew_load_metrics_report(string $baseDir): ?array
{
    $reportPath = $baseDir . DIRECTORY_SEPARATOR . 'ml' . DIRECTORY_SEPARATOR . 'artifacts' . DIRECTORY_SEPARATOR . 'metrics_report.json';
    if (!is_file($reportPath)) {
        return null;
    }

    $raw = file_get_contents($reportPath);
    if ($raw === false) {
        return null;
    }

    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : null;
}

function ssew_run_python_explainer(string $baseDir, array $input): ?array
{
    $scriptPath = $baseDir . DIRECTORY_SEPARATOR . 'ml' . DIRECTORY_SEPARATOR . 'predict_explainer.py';
    if (!is_file($scriptPath) || !function_exists('shell_exec')) {
        return null;
    }

    $kode = escapeshellarg((string) ($input['kode_sampel'] ?? 'ANON-SIM-01'));
    $ips = escapeshellarg((string) ($input['ips'] ?? '2.35'));
    $kehadiran = escapeshellarg((string) ($input['hadir_lms'] ?? '62'));
    $sksLulus = escapeshellarg((string) ($input['sks_lulus'] ?? '12'));
    $sksDiambil = escapeshellarg((string) ($input['sks_ambil'] ?? '20'));
    $burnout = escapeshellarg((string) ($input['burnout'] ?? '74'));
    $ukt = escapeshellarg((string) ($input['status_ukt'] ?? 'Menunggak'));

    $cmd = "python " . escapeshellarg($scriptPath)
        . " --kode {$kode}"
        . " --ips {$ips}"
        . " --kehadiran {$kehadiran}"
        . " --sks-lulus {$sksLulus}"
        . " --sks-diambil {$sksDiambil}"
        . " --burnout {$burnout}"
        . " --ukt {$ukt} 2>&1";

    $output = @shell_exec($cmd);
    if (!is_string($output) || trim($output) === '') {
        return null;
    }

    $decoded = json_decode(trim($output), true);
    if (!is_array($decoded) || empty($decoded['predicted_tier'])) {
        return null;
    }

    return $decoded;
}