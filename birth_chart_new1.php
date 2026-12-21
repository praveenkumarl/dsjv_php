<?php
require "lib.php";

function birthReportAssetVersion($path) {
    $fullPath = __DIR__ . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
    return file_exists($fullPath) ? filemtime($fullPath) : time();
}

$language = isset($_COOKIE['language']) && strtolower(trim($_COOKIE['language'])) === 'english' ? 'english' : 'tamil';
init_language($language);

$birthPlace = $_POST['place'] ?? $_POST['nPlace'] ?? $_GET['place'] ?? '';
$birthName = $_POST['name'] ?? $_POST['nName'] ?? $_GET['name'] ?? '';
$birthSex = $_POST['sex'] ?? $_POST['nSex'] ?? $_GET['sex'] ?? '';
$birthDate = $_POST['in_date'] ?? $_POST['nDate'] ?? $_GET['date'] ?? $_GET['nDate'] ?? '';
$birthTime = $_POST['in_time'] ?? $_POST['nTime'] ?? $_GET['time'] ?? $_GET['nTime'] ?? '';
$birthRowId = $_POST['rowid'] ?? $_GET['rowid'] ?? '';
$birthNotes = $_POST['notes'] ?? $_POST['hNotes'] ?? $_GET['notes'] ?? '';

if ($birthPlace === '' && $birthRowId !== '' && isset($_SESSION['phone'])) {
    $conn = dbConnect("");
    if ($conn instanceof mysqli) {
        $stmt = $conn->prepare("SELECT name, sex, place, birth_date, birth_time, notes FROM birth_chart WHERE rowid = ?");
        if ($stmt) {
            $stmt->bind_param("i", $birthRowId);
            $stmt->execute();
            $stmt->bind_result($birthName, $birthSex, $birthPlace, $birthDate, $birthTime, $birthNotes);
            $stmt->fetch();
            $stmt->close();
        }
        dbDisconnect($conn);
    }
}

$apiUrl = 'Birth_Chart_API.php?' . http_build_query([
    'name' => $birthName, 'sex' => $birthSex, 'date' => $birthDate, 'time' => $birthTime,
    'place' => $birthPlace, 'rowid' => $birthRowId, 'lang' => $language === 'english' ? 'en' : 'ta', 'type' => 'json'
]);
$isEnglish = $language === 'english';
$e = fn($value) => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="<?php echo $isEnglish ? 'en' : 'ta'; ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $isEnglish ? 'My Birth Chart' : 'என் ஜாதகம்'; ?></title>
    <link rel="stylesheet" href="css/main.css?<?php echo birthReportAssetVersion('css/main.css'); ?>">
    <link rel="stylesheet" href="css/module-landing.css?<?php echo birthReportAssetVersion('css/module-landing.css'); ?>">
    <link rel="stylesheet" href="css/birthchart-full.css?<?php echo birthReportAssetVersion('css/birthchart-full.css'); ?>">
    <link rel="stylesheet" href="style.css?<?php echo birthReportAssetVersion('style.css'); ?>">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="script.js?<?php echo birthReportAssetVersion('script.js'); ?>"></script>
    <style>
        :root {
            color-scheme: light;
            --bg: var(--theme-page-background, var(--client-page, #f6f0e4));
            --surface: var(--theme-surface-panel-solid, var(--client-surface, #fffdf8));
            --ink: var(--theme-text, var(--client-text, #261c15));
            --muted: var(--theme-text-muted, var(--client-muted, #6f5f52));
            --line: var(--theme-border, var(--client-accent, #e8dcc8));
            --accent: var(--theme-text-accent-strong, var(--client-accent, #a33a20));
            --accent-strong: var(--theme-text-accent-strong, var(--client-accent, #7d2a17));
            --accent-soft: var(--theme-accent-soft, #f8e5da);
            --gold: var(--theme-text-gold, var(--client-accent, #b9822a));
            --gold-soft: var(--theme-surface-table-light, #f6e8cb);
            --green: var(--theme-text-success, #2e6b50);
            --green-soft: var(--theme-surface-table-light, #e2efe6);
            --radius: 20px;
            --shadow: 0 1px 2px rgba(60,35,15,.04), 0 14px 34px -26px rgba(60,35,15,.40);
            --font: "Noto Sans Tamil","Nirmala UI","Latha","Segoe UI",system-ui,sans-serif;
        }
        * { box-sizing: border-box; }
        html { -webkit-text-size-adjust: 100%; scroll-padding-top: 88px; }
        body.module-birth-report {
            margin: 0; min-height: 100vh; background: var(--bg); color: var(--ink);
            font-family: var(--font); font-size: 15px; line-height: 1.6;
            padding-bottom: 82px;
        }
        body.module-birth-report::before {
            content:""; position:fixed; inset:0; z-index:-1; pointer-events:none;
            background: radial-gradient(900px 520px at 92% -80px, var(--accent-soft), transparent 70%);
        }
        a { color: inherit; }
        button, select, textarea { font-family: inherit; }
        [hidden] { display:none !important; }
        .wrap { width:100%; max-width:1100px; margin:0 auto; padding:0 24px; }
        .dim { color:var(--muted); font-weight:400; }
        .good { color:var(--green); }
        .topbar { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:22px 0 6px; }
        .tabs-wrap {
            position:sticky; top:var(--app-topbar-height, 0); z-index:40; padding:6px 0 12px;
            background:linear-gradient(180deg,var(--bg) 0%,var(--bg) 68%,transparent 100%);
        }
        .tabs { display:flex; align-items:center; gap:3px; width:fit-content; max-width:100%; padding:5px; border-radius:999px; border:1px solid var(--line); background:var(--theme-surface-field,var(--surface)); box-shadow:inset 0 1px 2px rgba(70,45,20,.06); }
        .tab { appearance:none; border:0; background:transparent; cursor:pointer; font:inherit; font-weight:600; font-size:14px; line-height:1.25; color:var(--muted); padding:10px 18px; border-radius:999px; white-space:nowrap; }
        .tab[aria-selected="true"] { background:var(--surface); color:var(--accent-strong); box-shadow:0 1px 2px rgba(70,40,15,.12),0 6px 16px -10px rgba(70,40,15,.35); }
        .panel { outline:none; }
        .card { background:var(--surface); border:1px solid var(--line); border-radius:var(--radius); padding:22px 24px; box-shadow:var(--shadow); }
        .card-title { display:flex; align-items:center; gap:8px; margin:0; font-size:18px; line-height:1.35; font-weight:700; }
        .card-lead { margin:-4px 0 12px; font-size:13px; color:var(--muted); }
        .card-head { display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:10px; }
        .card-foot { margin-top:14px; padding-top:12px; border-top:1px dashed var(--line); }
        .kicker { margin:0 0 3px; font-size:12px; font-weight:700; color:var(--accent); }
        .meta { margin:0; font-size:13px; color:var(--muted); }
        .meta.small { font-size:12px; }
        .pill-soft { flex:none; padding:2px 9px; border-radius:999px; background:var(--gold-soft); color:var(--muted); font-size:11.5px; font-weight:600; white-space:nowrap; }
        .text-link { display:inline-flex; align-items:center; gap:6px; text-decoration:none; color:var(--accent-strong); font-weight:600; font-size:14px; line-height:1.4; cursor:pointer; }
        .view-head { margin:22px 2px 18px; }
        .view-head .eyebrow { margin:0 0 4px; color:var(--accent); font-size:12.5px; font-weight:700; }
        .view-head h2 { margin:0 0 6px; font-size:clamp(26px,3.2vw,36px); line-height:1.25; font-weight:700; }
        .view-head .desc { margin:0; max-width:680px; color:var(--muted); font-size:14.5px; }

        .hero { position:relative; isolation:isolate; overflow:hidden; margin-top:10px; display:grid; grid-template-columns:minmax(0,1.12fr) minmax(250px,.88fr); gap:28px; align-items:center; padding:34px 36px; border-radius:28px; color:var(--theme-button-text,var(--client-on-accent,#fff)); background:linear-gradient(135deg,var(--theme-surface-menu,var(--theme-button-background,var(--client-primary,#642115))),var(--accent)); box-shadow:0 26px 52px -34px rgba(70,25,15,.7); }
        .hero::before { content:""; position:absolute; z-index:-1; right:-140px; top:-180px; width:520px; height:520px; border-radius:50%; pointer-events:none; background:repeating-conic-gradient(from 0deg,var(--accent-soft) 0deg 1.6deg,transparent 1.6deg 15deg); }
        .hero .eyebrow { margin:0; color:var(--gold); font-size:12.5px; font-weight:700; }
        .hero h1 { display:flex; flex-wrap:wrap; align-items:baseline; column-gap:8px; margin:10px 0 6px; font-size:clamp(29px,3.5vw,40px); line-height:1.28; font-weight:700; }
        .hero h1 span { white-space:nowrap; }
        .hero-sub { margin:0; font-size:16px; font-weight:600; }
        .hero-birth { margin:5px 0 0; font-size:13px; opacity:.82; }
        .hero-chart { justify-self:end; width:100%; max-width:330px; padding:14px 14px 10px; border-radius:18px; color:var(--ink); background:var(--surface); box-shadow:0 18px 34px -20px rgba(20,5,0,.55); }
        .hero-chart-head { display:flex; align-items:baseline; justify-content:space-between; gap:8px; margin:0 2px 8px; }
        .hero-chart-head strong { font-size:12.5px; }
        .hero-chart-head span { font-size:10.5px; color:var(--muted); }

        .chart-grid { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); grid-template-rows:repeat(4,minmax(0,1fr)); gap:4px; padding:4px; border-radius:13px; background:var(--gold-soft); aspect-ratio:1/1; }
        .chart-cell { position:relative; min-width:0; min-height:0; display:flex; flex-wrap:wrap; align-items:center; align-content:center; justify-content:center; gap:1px 3px; padding:13px 2px 2px; border-radius:7px; border:1px solid var(--line); background:var(--surface); }
        .sign-name { position:absolute; top:2px; left:4px; font-size:9px; line-height:1.25; color:var(--muted); white-space:nowrap; }
        .token { font-size:11px; line-height:1.3; font-weight:700; color:var(--accent); white-space:nowrap; }
        .token.lagna { display:inline-grid; place-items:center; min-width:18px; height:18px; padding:0 3px; border-radius:999px; background:var(--accent); color:var(--theme-button-text,#fff); font-size:9.5px; }
        .chart-center { grid-area:2/2/4/4; display:flex; flex-direction:column; align-items:center; justify-content:center; color:var(--muted); text-align:center; line-height:1.3; }
        .chart-center span { font-size:11px; font-weight:600; }
        .chart-center small { font-size:9px; }
        .chart-large { width:100%; max-width:470px; margin:4px auto 0; gap:5px; padding:5px; }
        .chart-large .chart-cell { padding:22px 4px 4px; gap:3px 8px; border-radius:10px; }
        .chart-large .sign-name { top:5px; left:7px; font-size:11px; }
        .chart-large .token { font-size:17px; }
        .chart-legend { margin:13px 0 0; text-align:center; color:var(--muted); font-size:11px; line-height:1.8; }

        .now-card { margin-top:20px; padding:24px 28px 20px; }
        .now-grid { display:grid; grid-template-columns:minmax(0,1.08fr) minmax(0,.92fr); gap:26px; }
        .now-gochara { border-left:1px solid var(--line); padding-left:26px; }
        .now-main { margin:0 0 4px; font-size:22px; line-height:1.35; font-weight:700; }
        .meter { height:6px; max-width:380px; margin:10px 0 6px; border-radius:999px; background:var(--gold-soft); overflow:hidden; }
        .meter > span { display:block; height:100%; border-radius:inherit; background:var(--theme-button-gradient,var(--accent)); }
        .gochara-list { list-style:none; margin:0; padding:0; display:grid; gap:11px; }
        .gochara-list li { display:flex; align-items:center; gap:11px; }
        .g-name { flex:none; min-width:48px; height:42px; padding:0 6px; border-radius:12px; display:grid; place-items:center; background:var(--accent-soft); color:var(--accent-strong); font-weight:700; font-size:13px; }
        .g-pos { margin:0; font-size:14.5px; font-weight:600; }
        .g-note { margin:1px 0 0; font-size:12.5px; color:var(--muted); }

        .dash { display:grid; grid-template-columns:minmax(0,1.08fr) minmax(0,.92fr); gap:20px; margin-top:20px; align-items:start; }
        .stack { display:grid; gap:20px; }
        .kv { margin:2px 0 0; }
        .kv > div { display:flex; align-items:baseline; justify-content:space-between; gap:14px; padding:9px 0; border-top:1px dashed var(--line); }
        .kv dt { flex:none; width:138px; font-size:12.5px; color:var(--muted); }
        .kv dd { margin:0; text-align:right; font-size:14px; font-weight:600; }
        .facts { display:grid; grid-template-columns:1fr 1fr; gap:12px 18px; margin:0; }
        .facts dt { margin:0 0 1px; font-size:11.5px; color:var(--muted); }
        .facts dd { margin:0; font-size:14.5px; font-weight:600; line-height:1.4; overflow-wrap:anywhere; }
        .divider { border:0; border-top:1px dashed var(--line); margin:16px 0 14px; }
        .sub-head { margin:0 0 10px; font-size:15px; font-weight:700; }
        .panch-chips { display:grid; grid-template-columns:1fr 1fr; gap:9px 16px; margin:0; }
        .panch-chips dt { margin:0; font-size:11px; color:var(--muted); }
        .panch-chips dd { margin:0; font-size:13.5px; font-weight:600; }
        .time-list { list-style:none; margin:8px 0 2px; padding:0; display:grid; gap:7px; }
        .time-list li { display:flex; flex-wrap:wrap; justify-content:space-between; gap:2px 10px; font-size:12.5px; }
        .birth-foot { margin:14px 0 0; font-size:11.5px; color:var(--muted); }

        .chart-layout { display:grid; grid-template-columns:minmax(0,1.02fr) minmax(0,.98fr); gap:20px; align-items:start; }
        .seg { display:inline-flex; gap:2px; padding:3px; border-radius:999px; background:var(--gold-soft); }
        .seg-btn { appearance:none; border:0; background:transparent; cursor:pointer; font:inherit; font-size:13px; font-weight:600; color:var(--muted); padding:6px 15px; border-radius:999px; }
        .seg-btn[aria-pressed="true"] { background:var(--surface); color:var(--accent-strong); box-shadow:0 1px 3px rgba(70,40,15,.16); }
        .lagna-line { display:flex; flex-wrap:wrap; gap:4px 12px; margin:0 0 4px; padding:8px 12px; border-radius:12px; background:var(--gold-soft); font-size:12.5px; color:var(--muted); }
        .planet-list { list-style:none; margin:0; padding:0; }
        .planet-list li { display:grid; grid-template-columns:86px minmax(0,1fr) auto; column-gap:10px; align-items:baseline; padding:9px 0; border-top:1px solid var(--line); }
        .planet-name { font-size:14px; font-weight:700; }
        .planet-pos { font-size:13.5px; }
        .planet-pos .naks { color:var(--muted); font-size:12.5px; display:block; }
        .planet-deg { font-size:12px; color:var(--muted); text-align:right; white-space:nowrap; }
        .fold { margin-top:13px; padding-top:11px; border-top:1px dashed var(--line); }
        .fold > summary { display:flex; align-items:center; justify-content:space-between; cursor:pointer; list-style:none; font-size:13.5px; font-weight:600; color:var(--accent-strong); }
        .fold > summary::-webkit-details-marker { display:none; }
        .more-list { list-style:none; margin:6px 0 0; padding:0; display:grid; gap:7px; }
        .more-list li { display:flex; flex-wrap:wrap; justify-content:space-between; gap:2px 12px; padding:8px 11px; border-radius:11px; background:var(--gold-soft); font-size:12.5px; }

        .time-layout { display:grid; grid-template-columns:minmax(0,1.03fr) minmax(0,.97fr); gap:20px; align-items:start; }
        .current-dasha { margin-bottom:14px; padding:16px 18px 15px; border-radius:16px; background:var(--gold-soft); border:1px solid var(--line); }
        .dasha-list { list-style:none; margin:4px 0 0; padding:0 0 0 22px; position:relative; }
        .dasha-list li { position:relative; display:flex; align-items:center; justify-content:space-between; gap:10px; padding:7px 0; font-size:14px; }
        .tl-years { flex:none; font-size:12px; color:var(--muted); white-space:nowrap; }
        .pill-now { margin-left:4px; padding:1px 8px; border-radius:999px; background:var(--accent); color:var(--theme-button-text,#fff); font-size:10.5px; }
        .antar-list { list-style:none; margin:8px 0 2px; padding:0; display:grid; gap:2px; }
        .antar-list li { display:flex; justify-content:space-between; gap:10px; padding:5px 8px; border-radius:8px; font-size:12.5px; color:var(--muted); }
        .dasha-extra { list-style:none; margin:8px 0 2px; padding:0; display:grid; gap:8px; }
        .dasha-extra li { display:flex; flex-wrap:wrap; justify-content:space-between; gap:2px 10px; font-size:12.5px; }
        .date-chip { flex:none; display:inline-flex; align-items:center; padding:3px 10px; border-radius:999px; background:var(--gold-soft); color:var(--accent-strong); font-size:11.5px; }
        .transit-list { list-style:none; margin:0; padding:0; display:grid; gap:8px; }
        .transit { display:grid; grid-template-columns:86px minmax(0,1fr) auto; column-gap:10px; align-items:baseline; padding:10px 12px; border-radius:12px; background:var(--gold-soft); border:1px solid var(--line); }
        .t-planet { font-size:14px; font-weight:700; color:var(--accent-strong); }
        .t-pos { font-size:13.5px; font-weight:600; }
        .t-pos small { display:block; color:var(--muted); font-size:11.5px; }
        .t-house { font-size:12px; font-weight:700; color:var(--accent-strong); background:var(--gold-soft); border-radius:999px; padding:1px 8px; }
        .table-wrap { overflow-x:auto; margin-top:8px; }
        .data-table { width:100%; border-collapse:collapse; font-size:12px; }
        .data-table th { padding:6px 8px; text-align:left; color:var(--muted); border-bottom:1px solid var(--line); }
        .data-table td { padding:7px 8px; border-bottom:1px solid var(--line); white-space:nowrap; }

        .remedy-lead { font-size:14px; line-height:1.65; margin:0 0 18px; padding:14px 18px; border-radius:16px; border:1px solid var(--line); background:var(--gold-soft); }
        .remedy-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:16px; }
        .remedy { padding:18px 21px; }
        .remedy-top { display:flex; align-items:center; justify-content:space-between; margin-bottom:4px; }
        .r-tag { padding:2px 9px; border-radius:999px; background:var(--gold-soft); color:var(--accent-strong); font-size:11px; font-weight:700; }
        .remedy h3 { margin:3px 0 5px; font-size:16.5px; }
        .remedy p { margin:0; font-size:13px; color:var(--muted); }
        .remedy-note { margin:16px 2px 0; font-size:12px; color:var(--muted); }
        .page-foot { display:flex; flex-wrap:wrap; justify-content:space-between; gap:6px 16px; margin:28px 2px 0; padding:16px 0 36px; border-top:1px solid var(--line); font-size:11.5px; color:var(--muted); }

        .br-full-report { position:fixed; inset:0; z-index:1200; display:none; background:rgba(20,10,6,.55); align-items:center; justify-content:center; padding:18px; }
        .br-full-report.open { display:flex; }
        .br-full-report-dialog { width:min(100%,960px); height:min(92vh,900px); overflow:hidden; border:1px solid var(--line); border-radius:20px; background:var(--surface); box-shadow:0 24px 70px rgba(0,0,0,.35); }
        .br-full-report-head { height:54px; display:flex; align-items:center; justify-content:space-between; padding:8px 12px 8px 16px; border-bottom:1px solid var(--line); }
        .br-full-report-head button { width:38px; height:38px; border:1px solid var(--line); border-radius:50%; background:var(--gold-soft); color:var(--ink); }
        .br-full-report-frame { width:100%; height:calc(100% - 54px); border:0; background:white; }

        @media (max-width:920px) {
            .hero,.dash,.chart-layout,.time-layout,.now-grid { grid-template-columns:1fr; }
            .hero-chart { justify-self:center; max-width:330px; }
            .now-gochara { border-left:0; padding-left:0; padding-top:16px; border-top:1px solid var(--line); }
        }
        @media (max-width:700px) {
            .wrap { padding:0 16px; }
            .topbar { padding:16px 0 4px; }
            .tabs { width:100%; gap:1px; justify-content:space-between; }
            .tab { flex:1 1 auto; padding:10px 5px; font-size:12.8px; text-align:center; }
            .hero { margin-top:6px; padding:24px 20px 20px; border-radius:24px; }
            .hero h1 { font-size:clamp(25px,7vw,32px); }
            .hero-chart { max-width:282px; padding:11px 11px 8px; }
            .card { padding:18px 18px; border-radius:18px; }
            .now-card { padding:18px 18px 16px; }
            .now-main { font-size:19.5px; }
            .view-head { margin:16px 2px 14px; }
            .facts { gap:10px 14px; }
            .remedy-grid { grid-template-columns:1fr; }
            .planet-list li { grid-template-columns:78px minmax(0,1fr) auto; }
            .kv dt { width:122px; }
            .chart-large .chart-cell { padding:20px 1px 3px; gap:2px 3px; }
            .chart-large .token { font-size:14.5px; }
            .chart-large .sign-name { font-size:10.5px; }
            .br-full-report { align-items:flex-end; padding:0; }
            .br-full-report-dialog { width:100%; height:94vh; border-radius:20px 20px 0 0; }
        }
        @media (max-width:420px) {
            .tab { font-size:12px; padding:10px 4px; }
            .planet-list li { grid-template-columns:74px minmax(0,1fr) auto; }
            .transit { grid-template-columns:76px minmax(0,1fr) auto; }
            .now-main { font-size:18.5px; }
        }
        @media (max-width:360px) {
            .tab { font-size:11.4px; padding:10px 3px; }
            .hero-chart { max-width:250px; }
            .chart-large .token { font-size:13.5px; }
            .planet-list li { grid-template-columns:70px minmax(0,1fr) auto; }
        }
        @media (prefers-reduced-motion:reduce) { *,*::before,*::after { animation:none !important; transition:none !important; } }
    </style>
</head>
<body class="module-landing module-birth-report">
<main class="wrap">
    <header class="topbar"><?php displayUserInfo(isset($_SESSION['userinfo']) ? $_SESSION['userinfo'] : [], false, 'topbar app-topbar'); ?></header>
</main>
<div class="tabs-wrap">
    <div class="wrap">
        <div class="tabs" role="tablist" aria-label="<?php echo $isEnglish ? 'Birth chart sections' : 'ஜாதகப் பிரிவுகள்'; ?>">
            <button type="button" class="tab" role="tab" aria-selected="true" aria-controls="summary" data-tab="summary"><?php echo $isEnglish ? 'Summary' : 'சுருக்கம்'; ?></button>
            <button type="button" class="tab" role="tab" aria-selected="false" aria-controls="chart" data-tab="chart"><?php echo $isEnglish ? 'Chart' : 'ஜாதகம்'; ?></button>
            <button type="button" class="tab" role="tab" aria-selected="false" aria-controls="time" data-tab="time"><?php echo $isEnglish ? 'Dasa & Transit' : 'தசா & கோட்சாரம்'; ?></button>
            <button type="button" class="tab" role="tab" aria-selected="false" aria-controls="remedies" data-tab="remedies"><?php echo $isEnglish ? 'Remedies' : 'பரிகாரம்'; ?></button>
        </div>
    </div>
</div>
<main class="wrap">
    <section class="panel" id="summary" role="tabpanel" data-panel="summary">
        <div class="hero">
            <div>
                <p class="eyebrow"><?php echo $isEnglish ? 'Your birth chart summary' : 'உங்கள் ஜாதகச் சுருக்கம்'; ?></p>
                <h1><span id="heroRasi">—</span><span id="heroNakshatra">—</span></h1>
                <p class="hero-sub" id="heroLagna">—</p>
                <p class="hero-birth" id="heroBirth">—</p>
                <button type="button" class="text-link" data-goto="time"><?php echo $isEnglish ? 'View current Dasa' : 'இப்போதைய தசையைப் பார்'; ?> →</button>
            </div>
            <aside class="hero-chart" aria-label="Rasi chart">
                <div class="hero-chart-head"><strong><?php echo $isEnglish ? 'Rasi chart' : 'ராசி கட்டம்'; ?></strong><span>Lagna</span></div>
                <div class="chart-grid chart-mini" id="heroChart" role="img"></div>
            </aside>
        </div>
        <article class="card now-card">
            <div class="card-head"><h2 class="card-title"><?php echo $isEnglish ? 'Now' : 'இப்போது'; ?></h2><span class="meta small" id="today"></span></div>
            <div class="now-grid">
                <div>
                    <p class="kicker"><?php echo $isEnglish ? 'Current Dasa / Bhukti' : 'தற்போதைய தசா புக்தி'; ?></p>
                    <p class="now-main" id="currentDasha">—</p>
                    <p class="meta" id="dashaBalance">—</p>
                    <div class="meter"><span id="dashaProgress" style="width:0"></span></div>
                </div>
                <div class="now-gochara">
                    <p class="kicker"><?php echo $isEnglish ? 'Complete chart content' : 'முழு ஜாதக உள்ளடக்கம்'; ?></p>
                    <ul class="gochara-list">
                        <li><span class="g-name">PDF</span><div><p class="g-pos"><?php echo $isEnglish ? 'Original report and PDF remain available' : 'அசல் அறிக்கை மற்றும் PDF தொடர்ந்து கிடைக்கும்'; ?></p></div></li>
                        <li><span class="g-name">360°</span><div><p class="g-pos"><?php echo $isEnglish ? 'Charts, Varga, Transit, Dasa, KP and Remedies' : 'கட்டங்கள், வர்க்கங்கள், கோட்சாரம், தசா, கே.பி. மற்றும் பரிகாரம்'; ?></p></div></li>
                    </ul>
                </div>
            </div>
            <div class="card-foot"><button type="button" class="text-link" data-goto="time"><?php echo $isEnglish ? 'Dasa sequence and full Transit' : 'தசா வரிசை மற்றும் முழு கோட்சாரம்'; ?> →</button></div>
        </article>
        <div class="dash">
            <div class="stack">
                <article class="card"><h2 class="card-title"><?php echo $isEnglish ? 'Key details' : 'சிறப்பு அம்சங்கள்'; ?></h2><p class="card-lead"><?php echo $isEnglish ? 'Important points calculated for this chart.' : 'இந்த ஜாதகத்தில் கணிக்கப்பட்ட முக்கியப் புள்ளிகள்.'; ?></p><dl class="kv" id="summarySpecial"></dl></article>
                <article class="card"><h2 class="card-title"><?php echo $isEnglish ? 'Cautions / Dosha' : 'தோஷம் & கவனிப்பு'; ?></h2><p class="card-lead"><?php echo $isEnglish ? 'Review these with the complete report.' : 'அசல் முழு அறிக்கையில் இந்த விவரங்களைப் பார்க்கவும்.'; ?></p><dl class="kv" id="summaryDosha"></dl><button type="button" class="text-link" data-goto="remedies"><?php echo $isEnglish ? 'View related remedies' : 'தொடர்புடைய பரிகாரங்களைப் பார்'; ?> →</button></article>
            </div>
            <aside class="stack">
                <article class="card"><h2 class="card-title"><?php echo $isEnglish ? 'Birth details' : 'பிறப்பு விவரங்கள்'; ?></h2><dl class="facts" id="birthFacts" style="margin-top:14px"></dl><hr class="divider"><h3 class="sub-head"><?php echo $isEnglish ? 'Panchang at birth' : 'பிறந்த நாள் பஞ்சாங்கம்'; ?></h3><dl class="panch-chips" id="panchangFacts"></dl></article>
            </aside>
        </div>
    </section>

    <section class="panel" id="chart" role="tabpanel" data-panel="chart" hidden>
        <header class="view-head"><p class="eyebrow"><?php echo $isEnglish ? 'Chart' : 'ஜாதகம்'; ?></p><h2><?php echo $isEnglish ? 'Charts and planets' : 'கட்டங்களும் கிரகங்களும்'; ?></h2><p class="desc"><?php echo $isEnglish ? 'Rasi, Navamsa and planet positions in one place.' : 'ராசி, நவாம்சக் கட்டங்களும் முக்கியக் கிரக நிலைகளும் ஒரே பக்கத்தில்.'; ?></p></header>
        <div class="chart-layout">
            <article class="card"><div class="card-head"><h3 class="card-title" id="chartHeading"><?php echo $isEnglish ? 'Rasi chart' : 'ராசி கட்டம்'; ?></h3><div class="seg"><button type="button" class="seg-btn" data-chart="rasi" aria-pressed="true"><?php echo $isEnglish ? 'Rasi' : 'ராசி'; ?></button><button type="button" class="seg-btn" data-chart="navamsa" aria-pressed="false"><?php echo $isEnglish ? 'Navamsa' : 'நவாம்சம்'; ?></button></div></div><div class="chart-grid chart-large" id="mainChart" role="img"></div><p class="chart-legend"><?php echo $isEnglish ? 'Lagna / Sun / Moon / Mars / Mercury / Jupiter / Venus / Saturn / Rahu / Ketu / Mandhi' : 'லக் லக்னம் · சூரி சூரியன் · சந் சந்திரன் · செ செவ்வாய் · புத புதன் · குரு குரு · சுக் சுக்கிரன் · சனி சனி · ரா ராகு · கே கேது · மா மாந்தி'; ?></p><details class="fold"><summary><?php echo $isEnglish ? 'More chart sections' : 'மற்ற கட்டங்களும் ஆழ்ந்த பார்வைகளும்'; ?></summary><ul class="more-list"><li><strong><?php echo $isEnglish ? 'Bhava chart' : 'பாவ கட்டம்'; ?></strong><span><?php echo $isEnglish ? 'Available in complete report' : 'முழு அறிக்கையில் உள்ளது'; ?></span></li><li><strong><?php echo $isEnglish ? 'Other Vargas' : 'மற்ற வர்க்கங்கள்'; ?></strong><span>D2–D60</span></li><li><strong><?php echo $isEnglish ? 'Ashtakavarga' : 'அஷ்டவர்க்கம்'; ?></strong><span><?php echo $isEnglish ? 'Binnashtaka and Sarvashtaka' : 'பின்னாஷ்டகம் மற்றும் சர்வாஷ்டகம்'; ?></span></li><li><strong><?php echo $isEnglish ? 'Nadi' : 'நாடி'; ?></strong><span>Brigu / Nandi</span></li></ul></details></article>
            <article class="card"><h3 class="card-title"><?php echo $isEnglish ? 'Planet position' : 'கிரக நிலை'; ?></h3><p class="card-lead"><?php echo $isEnglish ? 'Rasi, Nakshatra, longitude and retrograde status.' : 'ராசி, நட்சத்திரம், பாகை மற்றும் வக்கிர நிலை.'; ?></p><p class="lagna-line" id="lagnaLine"></p><ul class="planet-list" id="planetList"></ul><details class="fold"><summary><?php echo $isEnglish ? 'More planet details' : 'மேலும் கிரக விவரங்கள்'; ?></summary><ul class="more-list"><li><strong><?php echo $isEnglish ? 'Mandhi & special points' : 'மாந்தி & சிறப்புப் புள்ளிகள்'; ?></strong><button type="button" class="text-link" data-open-full><?php echo $isEnglish ? 'Open complete report' : 'முழு அறிக்கையைத் திற'; ?> →</button></li><li><strong><?php echo $isEnglish ? 'Nakshatra Tara' : 'நட்சத்திர சாரம்'; ?></strong><button type="button" class="text-link" data-open-full><?php echo $isEnglish ? 'Open complete report' : 'முழு அறிக்கையைத் திற'; ?> →</button></li><li><strong>KP</strong><button type="button" class="text-link" data-open-full><?php echo $isEnglish ? 'Open complete report' : 'முழு அறிக்கையைத் திற'; ?> →</button></li></ul></details></article>
        </div>
    </section>

    <section class="panel" id="time" role="tabpanel" data-panel="time" hidden>
        <header class="view-head"><p class="eyebrow"><?php echo $isEnglish ? 'Dasa / Bhukti / Transit' : 'தசா புக்தி · கோட்சாரம்'; ?></p><h2><?php echo $isEnglish ? 'Now and next' : 'இப்போது எப்படி, அடுத்து என்ன?'; ?></h2><p class="desc" id="timeDesc"></p></header>
        <div class="time-layout">
            <article class="card"><div class="card-head"><h3 class="card-title"><?php echo $isEnglish ? 'Dasa / Bhukti' : 'தசா புக்தி'; ?></h3><span class="pill-soft"><?php echo $isEnglish ? 'Vimsottari' : 'விம்சோத்தரி'; ?></span></div><div class="current-dasha"><p class="kicker"><?php echo $isEnglish ? 'Currently running' : 'தற்போது நடப்பது'; ?></p><p class="now-main" id="timeCurrentDasha">—</p><p class="meta" id="timeDashaBalance"></p><div class="meter"><span id="timeDashaProgress" style="width:0"></span></div></div><ol class="dasha-list" id="dashaList"></ol><details class="fold"><summary><?php echo $isEnglish ? 'Bhukti periods' : 'புக்தி காலங்கள்'; ?></summary><ul class="antar-list" id="bhuktiList"></ul></details><details class="fold"><summary><?php echo $isEnglish ? 'Birth Dasa balance and results' : 'பிறப்பு தசா இருப்பும் பலன்களும்'; ?></summary><ul class="dasha-extra"><li><strong><?php echo $isEnglish ? 'Dasa balance' : 'பிறப்பு தசா இருப்பு'; ?></strong><span id="birthDasaExtra">—</span></li><li><strong><?php echo $isEnglish ? 'Full results' : 'முழு பலன்கள்'; ?></strong><button type="button" class="text-link" data-open-full><?php echo $isEnglish ? 'Open complete report' : 'முழு அறிக்கையைத் திற'; ?> →</button></li></ul></details></article>
            <article class="card"><div class="card-head"><h3 class="card-title"><?php echo $isEnglish ? 'Transit' : 'கோட்சாரம்'; ?></h3><span class="date-chip" id="transitDate"></span></div><p class="card-lead"><?php echo $isEnglish ? 'Today’s calculated positions' : 'இன்றைய கணிக்கப்பட்ட நிலைகள்'; ?></p><ul class="transit-list" id="transitList"></ul><details class="fold"><summary><?php echo $isEnglish ? 'Full Transit table' : 'முழு கோட்சார அட்டவணை'; ?></summary><div class="table-wrap"><table class="data-table"><thead><tr><th><?php echo $isEnglish ? 'Planet' : 'கிரகம்'; ?></th><th><?php echo $isEnglish ? 'Rasi' : 'ராசி'; ?></th><th><?php echo $isEnglish ? 'Details' : 'விவரம்'; ?></th></tr></thead><tbody id="transitTable"></tbody></table></div></details></article>
        </div>
    </section>

    <section class="panel" id="remedies" role="tabpanel" data-panel="remedies" hidden>
        <header class="view-head"><p class="eyebrow"><?php echo $isEnglish ? 'Remedies' : 'பரிகாரம்'; ?></p><h2><?php echo $isEnglish ? 'Your remedies, in one place' : 'உங்கள் பரிகாரங்கள், ஒரே இடத்தில்'; ?></h2><p class="desc"><?php echo $isEnglish ? 'Special point and birth-based remedies are listed in the complete report.' : 'ஜாதகத்தில் கணிக்கப்பட்ட அனைத்து பரிகாரங்களும் முழு அறிக்கையில் உள்ளன.'; ?></p></header>
        <p class="remedy-lead"><?php echo $isEnglish ? 'Open the complete report for Nakshatra, Rasi, Thithi, Yoga, Karana, and special-point remedies calculated for this chart.' : 'நட்சத்திரம், ராசி, திதி, யோகம், கரணம் மற்றும் சிறப்புப் புள்ளி அடிப்படையிலான கோவில் மற்றும் பரிகார விவரங்களுக்கு முழு அறிக்கையைத் திறக்கவும்.'; ?></p>
        <div class="remedy-grid"><article class="card remedy"><div class="remedy-top"><span class="r-tag"><?php echo $isEnglish ? 'Nakshatra' : 'நட்சத்திரம்'; ?></span></div><h3><?php echo $isEnglish ? 'Nakshatra remedies' : 'நட்சத்திர பரிகாரங்கள்'; ?></h3><p><?php echo $isEnglish ? 'Temple and worship details are available in the complete report.' : 'கோவில் மற்றும் வழிபாட்டு விவரங்கள் முழு அறிக்கையில் உள்ளன.'; ?></p></article><article class="card remedy"><div class="remedy-top"><span class="r-tag"><?php echo $isEnglish ? 'Rasi / Thithi / Yoga' : 'ராசி / திதி / யோகம்'; ?></span></div><h3><?php echo $isEnglish ? 'Birth-based remedies' : 'பிறப்பு அடிப்படையிலான பரிகாரங்கள்'; ?></h3><p><?php echo $isEnglish ? 'View all calculated temple and remedy sections in the complete report.' : 'கணிக்கப்பட்ட அனைத்து கோவில் மற்றும் பரிகாரப் பிரிவுகளையும் முழு அறிக்கையில் பார்க்கலாம்.'; ?></p></article></div><p class="remedy-note"><?php echo $isEnglish ? 'Remedies are for faith and guidance; seek appropriate professional advice for medical or financial decisions.' : 'பரிகாரங்கள் நம்பிக்கை சார்ந்தவை; மருத்துவம் அல்லது நிதி முடிவுகளுக்கு தகுந்த நிபுணரின் ஆலோசனையைப் பெறவும்.'; ?></p><button type="button" class="text-link" data-open-full><?php echo $isEnglish ? 'Open complete report' : 'முழு அறிக்கையைத் திற'; ?> →</button>
    </section>

    <footer class="page-foot"><span><?php echo $isEnglish ? 'Birth chart redesigned report' : 'பிறப்பு ஜாதக மறுவடிவ அறிக்கை'; ?></span><span><?php echo $isEnglish ? 'All original sections remain unchanged' : 'அசல் அனைத்து பிரிவுகளும் மாற்றமின்றி உள்ளன'; ?></span></footer>
</main>

<nav class="bottom-nav" aria-label="<?php echo $isEnglish ? 'Main navigation' : 'முதன்மை வழிசெலுத்தல்'; ?>">
    <a class="bottom-nav-home is-active" href="index.php"><i class="fa fa-home" aria-hidden="true"></i><span class="bottom-nav-label"><?php echo $isEnglish ? 'Home' : 'முகப்பு'; ?></span></a>
    <a class="bottom-nav-favorite" href="birthChartDisplay.php"><i class="fa fa-history" aria-hidden="true"></i><span class="bottom-nav-label"><?php echo $isEnglish ? 'Saved charts' : 'சேமித்த ஜாதகம்'; ?></span></a>
    <button type="button" class="bottom-nav-favorite" data-open-full><i class="fa fa-list" aria-hidden="true"></i><span class="bottom-nav-label"><?php echo $isEnglish ? 'Complete' : 'முழு அறிக்கை'; ?></span></button>
</nav>

<form id="fullReportForm" action="Birth_Chart.php" method="post" target="fullReportFrame" hidden>
    <input type="hidden" name="place" value="<?php echo $e($birthPlace); ?>"><input type="hidden" name="name" value="<?php echo $e($birthName); ?>"><input type="hidden" name="sex" value="<?php echo $e($birthSex); ?>"><input type="hidden" name="in_date" value="<?php echo $e($birthDate); ?>"><input type="hidden" name="in_time" value="<?php echo $e($birthTime); ?>"><input type="hidden" name="rowid" value="<?php echo $e($birthRowId); ?>"><input type="hidden" name="notes" value="<?php echo $e($birthNotes); ?>"><input type="hidden" name="num" value="0">
</form>
<div class="br-full-report" id="fullReportSheet" aria-hidden="true"><div class="br-full-report-dialog" role="dialog" aria-modal="true"><div class="br-full-report-head"><strong><?php echo $isEnglish ? 'Complete birth chart report' : 'முழு பிறப்பு ஜாதக அறிக்கை'; ?></strong><button type="button" id="closeFullReport" aria-label="Close">×</button></div><iframe class="br-full-report-frame" name="fullReportFrame" id="fullReportFrame" title="Complete birth chart"></iframe></div></div>

<script>
window.BIRTH_REPORT_CONFIG = {
    apiUrl: <?php echo json_encode($apiUrl, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>,
    isEnglish: <?php echo $isEnglish ? 'true' : 'false'; ?>,
    birth: <?php echo json_encode(['name'=>$birthName,'sex'=>$birthSex,'date'=>$birthDate,'time'=>$birthTime,'place'=>$birthPlace,'rowid'=>$birthRowId], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>
};
</script>
<script>
(function(){
"use strict";
var cfg=window.BIRTH_REPORT_CONFIG,isEnglish=cfg.isEnglish;
function esc(v){return String(v==null?'':v).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');}
function activate(name){
    document.querySelectorAll('[role="tab"].tab').forEach(function(t){t.setAttribute('aria-selected',t.dataset.tab===name?'true':'false');});
    document.querySelectorAll('[role="tabpanel"].panel').forEach(function(p){p.hidden=p.dataset.panel!==name;});
    history.replaceState(null,'','#'+name); window.scrollTo(0,0);
}
document.querySelectorAll('.tab').forEach(function(t){t.addEventListener('click',function(){activate(t.dataset.tab);});});
document.querySelectorAll('[data-goto]').forEach(function(b){b.addEventListener('click',function(){activate(b.dataset.goto);});});
function openFull(){var s=document.getElementById('fullReportSheet');s.classList.add('open');s.setAttribute('aria-hidden','false');document.body.style.overflow='hidden';document.getElementById('fullReportForm').submit();}
function closeFull(){var s=document.getElementById('fullReportSheet');s.classList.remove('open');s.setAttribute('aria-hidden','true');document.body.style.overflow='';}
document.querySelectorAll('[data-open-full]').forEach(function(b){b.addEventListener('click',openFull);});
document.getElementById('closeFullReport').addEventListener('click',closeFull);
document.getElementById('fullReportSheet').addEventListener('click',function(e){if(e.target===this)closeFull();});
document.addEventListener('keydown',function(e){if(e.key==='Escape')closeFull();});

var rasiNames=isEnglish?["Aries","Taurus","Gemini","Cancer","Leo","Virgo","Libra","Scorpio","Sagittarius","Capricorn","Aquarius","Pisces"]:["மீனம்","மேஷம்","ரிஷபம்","மிதுனம்","கடகம்","சிம்மம்","கன்னி","துலாம்","விருச்சிகம்","தனுசு","மகரம்","கும்பம்"];
var nameByIndex=["மீனம்","மேஷம்","ரிஷபம்","மிதுனம்","கடகம்","சிம்மம்","கன்னி","துலாம்","விருச்சிகம்","தனுசு","மகரம்","கும்பம்"];
var planetNames=isEnglish?{ascendant:'Lagna',sun:'Sun',moon:'Moon',mars:'Mars',mercury:'Mercury',jupiter:'Jupiter',venus:'Venus',saturn:'Saturn',rahu:'Rahu',ketu:'Ketu',mandi:'Mandhi',node:'Rahu'}:{ascendant:'லக்னம்',sun:'சூரியன்',moon:'சந்திரன்',mars:'செவ்வாய்',mercury:'புதன்',jupiter:'குரு',venus:'சுக்கிரன்',saturn:'சனி',rahu:'ராகு',ketu:'கேது',mandi:'மாந்தி',node:'ராகு'};
var tamilToken={ascendant:'லக்',sun:'சூரி',moon:'சந்',mars:'செ',mercury:'புத',jupiter:'குரு',venus:'சுக்',saturn:'சனி',rahu:'ரா',ketu:'கே',mandi:'மா',node:'ரா'};
var grid=[{i:11,r:1,c:1},{i:0,r:1,c:2},{i:1,r:1,c:3},{i:2,r:1,c:4},{i:10,r:2,c:1},{i:3,r:2,c:4},{i:9,r:3,c:1},{i:4,r:3,c:4},{i:8,r:4,c:1},{i:7,r:4,c:2},{i:6,r:4,c:3},{i:5,r:4,c:4}];
function renderChart(el,cells){
    if(!el)return; el.innerHTML='';
    grid.forEach(function(pos){
        var cell=document.createElement('div');cell.className='chart-cell';cell.style.gridRow=pos.r;cell.style.gridColumn=pos.c;
        var sign=document.createElement('span');sign.className='sign-name';sign.textContent=isEnglish?rasiNames[pos.i]:nameByIndex[pos.i];cell.appendChild(sign);
        var c=cells&&cells[pos.i];(c&&c.planets?c.planets:[]).forEach(function(p){var t=document.createElement('span');t.className='token'+(c.is_lagna&&p==='ascendant'?' lagna':'');t.textContent=isEnglish?(planetNames[p]||p):(tamilToken[p]||planetNames[p]||p);cell.appendChild(t);});
        el.appendChild(cell);
    });
    var center=document.createElement('div');center.className='chart-center';center.innerHTML='<span>'+esc(isEnglish?'Chart':'கட்டம்')+'</span><small>'+esc(isEnglish?'South Indian':'தென் இந்திய')+'</small>';el.appendChild(center);
}
function facts(container,rows){container.innerHTML=rows.map(function(r){return '<div><dt>'+esc(r.label)+'</dt><dd>'+esc(r.value||'—')+'</dd></div>';}).join('');}
function formatDate(v){if(!v)return '—';var d=new Date(String(v).replace(/-/g,'/'));return isNaN(d)?String(v):d.toLocaleDateString(isEnglish?'en-IN':'ta-IN',{day:'2-digit',month:'long',year:'numeric'});}
function formatDegree(v){var n=Number(v);return isFinite(n)?n.toFixed(2).replace(/\.00$/,'')+'°':'—';}

fetch(cfg.apiUrl,{headers:{Accept:'application/json'}}).then(function(r){if(!r.ok)throw new Error('API '+r.status);return r.json();}).then(function(d){
    var meta=d.meta||{},pan=d.panchang||{},dasha=d.dasha||{},planets=d.planets||[];
    var rasi=meta.rasi||'',lagna=meta.lagnam||'',nak=pan.nakshatra||'',birthDate=meta.date||cfg.birth.date,birthTime=meta.time||cfg.birth.time,place=meta.place||cfg.birth.place;
    document.getElementById('heroRasi').textContent=rasi||(isEnglish?'Birth Chart':'பிறப்பு ஜாதகம்');
    document.getElementById('heroNakshatra').textContent=nak?' · '+nak:'';
    document.getElementById('heroLagna').textContent=lagna?(isEnglish?'Ascendant: ':'லக்னம்: ')+lagna:'—';
    document.getElementById('heroBirth').textContent=[formatDate(birthDate),birthTime,place].filter(Boolean).join(' · ');
    document.getElementById('today').textContent=new Date().toLocaleDateString(isEnglish?'en-IN':'ta-IN',{day:'2-digit',month:'long',year:'numeric'});
    var current=dasha.current||[];var currentText=Array.isArray(current)?current.join(' › '):String(current);var balance=dasha.balance||[];var balanceText=Array.isArray(balance)?balance.join(' · '):String(balance);
    document.getElementById('currentDasha').textContent=currentText||'—';document.getElementById('dashaBalance').textContent=balanceText||'—';document.getElementById('timeCurrentDasha').textContent=currentText||'—';document.getElementById('timeDashaBalance').textContent=balanceText||'—';document.getElementById('birthDasaExtra').textContent=balanceText||'—';
    facts(document.getElementById('birthFacts'),[
        {label:isEnglish?'Birth date':'பிறந்த தேதி',value:formatDate(birthDate)},
        {label:isEnglish?'Birth time':'பிறப்பு நேரம்',value:birthTime},
        {label:isEnglish?'Birth place':'பிறப்பு இடம்',value:place},
        {label:isEnglish?'Lagna':'லக்னம்',value:lagna},
        {label:isEnglish?'Rasi':'ராசி',value:rasi},
        {label:isEnglish?'Nakshatra':'நட்சத்திரம்',value:nak}
    ]);
    facts(document.getElementById('panchangFacts'),[
        {label:isEnglish?'Weekday':'வாரம்',value:meta.weekday||''},{label:isEnglish?'Thithi':'திதி',value:pan.thithi||''},{label:isEnglish?'Nakshatra':'நட்சத்திரம்',value:nak},{label:isEnglish?'Yoga':'யோகம்',value:pan.yoga||''},{label:isEnglish?'Karana':'கரணம்',value:pan.karana||''},{label:isEnglish?'Paksham':'பட்சம்',value:meta.paksham||''}
    ]);
    facts(document.getElementById('summarySpecial'),[
        {label:isEnglish?'Rasi':'ராசி',value:rasi},{label:isEnglish?'Nakshatra':'நட்சத்திரம்',value:nak},{label:isEnglish?'Lagna':'லக்னம்',value:lagna},{label:isEnglish?'Timezone':'நேர மண்டலம்',value:meta.timezone||''}
    ]);
    facts(document.getElementById('summaryDosha'),[
        {label:isEnglish?'Retrograde planets':'வக்கிர கிரகங்கள்',value:(d.retro_planets||[]).join(', ')||isEnglish?'None':'இல்லை'},
        {label:isEnglish?'Complete analysis':'முழு விசாரணை',value:isEnglish?'See complete report':'முழு அறிக்கையில் பார்க்கவும்'}
    ]);
    var d1=d.charts&&d.charts.d1?d.charts.d1.cells:(d.sw_planet||[]),d9=d.charts&&d.charts.d9?d.charts.d9.cells:(d.navamsam||[]);
    if(d1.length&&typeof d1[0]==='string')d1=d1.map(function(v,i){return{sign_index:i,planets:[],raw:v};});
    if(d9.length&&typeof d9[0]==='string')d9=d9.map(function(v,i){return{sign_index:i,planets:[],raw:v};});
    renderChart(document.getElementById('heroChart'),d1);renderChart(document.getElementById('mainChart'),d1);
    document.querySelectorAll('[data-chart]').forEach(function(btn){btn.addEventListener('click',function(){document.querySelectorAll('[data-chart]').forEach(function(b){b.setAttribute('aria-pressed',b===btn?'true':'false');});var navamsa=btn.dataset.chart==='navamsa';renderChart(document.getElementById('mainChart'),navamsa?d9:d1);document.getElementById('chartHeading').textContent=navamsa?(isEnglish?'Navamsa chart':'நவாம்சக் கட்டம்'):(isEnglish?'Rasi chart':'ராசி கட்டம்');});});
    document.getElementById('lagnaLine').innerHTML='<span><strong>'+esc(isEnglish?'Lagna':'லக்னம்')+':</strong> '+esc(lagna)+'</span>';
    var pl=document.getElementById('planetList');pl.innerHTML='';
    planets.forEach(function(p){var li=document.createElement('li');var key=p.eng||p.key;li.innerHTML='<span class="planet-name">'+esc(planetNames[String(key).toLowerCase()]||key)+(p.retro?(isEnglish?' (R)':' (வ)'):'')+'</span><span class="planet-pos">'+esc(p.rasi||nameByIndex[p.rasi_index]||'')+'</span><span class="planet-deg">'+esc(formatDegree(p.norm!=null?p.norm%30:p.deg))+'</span>';pl.appendChild(li);});
    var maha=dasha.mahadashas||[],dl=document.getElementById('dashaList');dl.innerHTML='';
    maha.forEach(function(m){var li=document.createElement('li');li.innerHTML='<span>'+esc(typeof m==='string'?m:(m.label||m.name||m.lord||'—'))+'</span><span class="tl-years">'+esc(typeof m==='string'?'':(m.period||m.range||''))+'</span>';dl.appendChild(li);});
    var bh=dasha.bhukti||dasha.periods||[],bl=document.getElementById('bhuktiList');bl.innerHTML='';
    bh.forEach(function(b){var li=document.createElement('li');li.innerHTML='<span>'+esc(typeof b==='string'?b:(b.label||b.name||'—'))+'</span><span>'+esc(typeof b==='string'?'':(b.period||b.range||''))+'</span>';bl.appendChild(li);});
    document.getElementById('transitDate').textContent=new Date().toLocaleDateString(isEnglish?'en-IN':'ta-IN',{day:'2-digit',month:'long',year:'numeric'});
    document.getElementById('timeDesc').textContent=isEnglish?'Current Dasa / Bhukti and calculated Transit positions.':'தற்போதைய தசா புக்தி மற்றும் கணிக்கப்பட்ட கோட்சார நிலைகள்.';
}).catch(function(){
    document.getElementById('heroRasi').textContent=isEnglish?'Birth Chart':'பிறப்பு ஜாதகம்';
    document.getElementById('heroBirth').textContent=isEnglish?'Calculated data unavailable. Open the complete report.':'கணிப்பு தரவு கிடைக்கவில்லை. முழு அறிக்கையைத் திறக்கவும்.';
});
var initial=location.hash.replace('#','');if(['summary','chart','time','remedies'].indexOf(initial)>=0)activate(initial);
})();
</script>
</body>
</html>
