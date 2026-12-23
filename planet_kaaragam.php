<?php 
require "lib.php";
$language = isset($_COOKIE['language']) && strtolower(trim($_COOKIE['language'])) === 'english'
    ? 'english'
    : 'tamil';
init_language($language);
?>

<!doctype html>
<html lang="<?php echo $language === 'english' ? 'en' : 'ta'; ?>" class="no-js">
<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>கிரக காரகம் / Planet Karagas — PK Astro</title>
    <meta name="description" content="Comprehensive Vedic Planet Karagas — browse all 9 grahas' significations by category, search in Tamil & English, and explore AI Karagam router.">
    <link rel="stylesheet" href="css/main.css?<?php echo date('ymdhis'); ?>">
    <link rel="stylesheet" href="css/module-landing.css?<?php echo date('ymdhis'); ?>">
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
	<link rel="stylesheet" href="css/modules-modern.css?<?php echo date('ymdhis'); ?>">
    <link rel="stylesheet" href="css/chart_style.css?<?php echo date('ymdhis'); ?>">
    <link rel="stylesheet" href="style.css?<?php echo date('ymdhis'); ?>">

    <style>
        :root {
            --pk-page: var(--theme-page-background, var(--client-page, #f9f7f2));
            --pk-surface: var(--theme-surface-panel-solid, var(--client-surface, #fff));
            --pk-field: var(--theme-surface-field, var(--client-surface-alt, #fdfaf4));
            --pk-text: var(--theme-text, var(--client-text, #2c1a00));
            --pk-heading: var(--theme-text-heading, var(--pk-text));
            --pk-muted: var(--theme-text-muted, var(--client-muted, #7a5410));
            --pk-accent: var(--theme-text-accent-strong, var(--client-accent, #C5A028));
            --pk-border: var(--theme-border, var(--client-accent, rgba(212,175,55,0.22)));
            --pk-button: var(--theme-button-gradient, var(--client-primary, #B38728));
            --pk-button-text: var(--theme-button-text, var(--client-on-accent, #fff));
            --gold: var(--pk-accent);
            --gold-light: var(--pk-field);
            --gold-border: var(--pk-border);
            --gold-shadow: var(--theme-shadow-panel, rgba(212,175,55,0.12));
        }
        body {
            font-family: inherit;
            background: var(--pk-page);
            color: var(--pk-text);
            min-height: 100vh;
        }

        /* ── LAYOUT ─────────────────────────────────────── */
        .pk-container {
            max-width: 680px;
            margin: 0 auto;
            padding: 0 14px 80px;
        }
        .pk-header {
            text-align: center;
            padding: 28px 0 20px;
        }
        .pk-header h1 {
            background: linear-gradient(90deg, #92681A, #C5A028, #7A5410);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-size: 24px;
            font-weight: 900;
            margin: 0 0 6px;
            line-height: 1.2;
        }
        .pk-header p {
            color: #7a5410;
            font-size: 13px;
            margin: 0;
            opacity: 0.8;
        }

        /* ── TAB SWITCHER ───────────────────────────────── */
        .tab-group {
            display: flex;
            background: #fff;
            border-radius: 14px;
            border: 1px solid var(--gold-border);
            padding: 4px;
            margin-bottom: 20px;
            gap: 2px;
            box-shadow: 0 2px 10px var(--gold-shadow);
        }
        .tab-btn {
            flex: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            padding: 8px 6px;
            font-size: 12px;
            font-weight: 700;
            color: #887456;
            cursor: pointer;
            border-radius: 10px;
            border: none;
            background: transparent;
            transition: all 0.22s;
            letter-spacing: 0.3px;
            text-transform: uppercase;
            font-family: inherit;
            height: auto;
            line-height: 1.3;
            white-space: normal;
            text-align: center;
            text-indent: 0;
        }
        .tab-btn.active {
            background: linear-gradient(135deg, #BF953F, #FCF6BA, #B38728);
            color: #4a2c00;
            box-shadow: 0 3px 10px rgba(184,134,11,0.2);
        }

        /* ── PANEL ──────────────────────────────────────── */
        .panel { display: none; }
        .panel.active { display: block; }

        /* ── PLANET GRID ────────────────────────────────── */
        .planet-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-bottom: 18px;
        }
        @media (max-width: 400px) { .planet-grid { grid-template-columns: repeat(3, 1fr); gap: 7px; } }

        .planet-card {
            background: #fff;
            border: 2px solid var(--gold-border);
            border-radius: 14px;
            padding: 12px 8px 10px;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s;
            position: relative;
            user-select: none;
        }
        .planet-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(184,134,11,0.15);
            border-color: var(--gold);
        }
        .planet-card.selected {
            border-color: var(--gold);
            box-shadow: 0 4px 18px rgba(184,134,11,0.25);
        }
        .planet-card .pcard-emoji {
            font-size: 26px;
            display: block;
            margin-bottom: 4px;
        }
        .planet-card .pcard-ta {
            font-size: 13px;
            font-weight: 800;
            color: #2c1a00;
            display: block;
            line-height: 1.2;
        }
        .planet-card .pcard-en {
            font-size: 10px;
            font-weight: 600;
            color: #7a5410;
            opacity: 0.8;
        }
        .planet-card .pcard-sel-dot {
            position: absolute;
            top: 7px; right: 7px;
            width: 8px; height: 8px;
            border-radius: 50%;
            background: var(--gold);
            display: none;
        }
        .planet-card.selected .pcard-sel-dot { display: block; }

        /* ── BOTTOM SHEET ────────────────────────────────── */
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(12px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .sheet-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(30, 20, 5, 0.45);
            backdrop-filter: blur(2px);
            -webkit-backdrop-filter: blur(2px);
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.28s ease;
            z-index: 900;
        }
        .sheet-backdrop.open {
            opacity: 1;
            pointer-events: auto;
        }
        .planet-sheet {
            position: fixed;
            left: 0; right: 0; bottom: 0;
            margin: 0 auto;
            max-width: 680px;
            max-height: 88vh;
            background: #f9f7f2;
            border-radius: 22px 22px 0 0;
            box-shadow: 0 -8px 40px rgba(30,20,5,0.25);
            transform: translateY(100%);
            transition: transform 0.32s cubic-bezier(0.22, 1, 0.36, 1);
            z-index: 1000;
            display: flex;
            flex-direction: column;
            visibility: hidden;
        }
        .planet-sheet.open {
            transform: translateY(0);
            visibility: visible;
        }
        .sheet-grab {
            padding: 10px 0 4px;
            cursor: pointer;
            flex-shrink: 0;
            background: #fff;
            border-radius: 22px 22px 0 0;
        }
        .sheet-grab::before {
            content: '';
            display: block;
            width: 44px; height: 5px;
            border-radius: 3px;
            background: #d9cba8;
            margin: 0 auto;
        }
        .sheet-head {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 6px 16px 12px;
            background: #fff;
            border-bottom: 1px solid var(--gold-border);
            flex-shrink: 0;
        }
        .sheet-head-emoji {
            width: 46px; height: 46px;
            background: var(--gold-light);
            border: 1px solid var(--gold-border);
            border-radius: 13px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
            flex-shrink: 0;
        }
        .sheet-head-info { flex: 1; min-width: 0; }
        .sheet-head-ta {
            font-size: 19px;
            font-weight: 900;
            color: #1a0e00;
            line-height: 1.15;
        }
        .sheet-head-en {
            font-size: 12px;
            font-weight: 600;
            color: #7a5410;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .sheet-close {
            width: 34px; height: 34px;
            border-radius: 50%;
            border: 1px solid var(--gold-border);
            background: var(--gold-light);
            color: #7a5410;
            font-size: 16px;
            cursor: pointer;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.18s;
        }
        .sheet-close:hover { background: #f3e8cd; transform: rotate(90deg); }
        .sheet-body {
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
            padding: 14px 16px 40px;
            overscroll-behavior: contain;
        }

        body.sheet-open { overflow: hidden; }

        .attr-row {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-bottom: 12px;
        }
        .attr-tag {
            font-size: 11px;
            font-weight: 700;
            padding: 5px 12px;
            border-radius: 20px;
            border: 1px solid var(--gold-border);
            background: #fff;
            color: #5c3a00;
            min-width: 0;
            max-width: 100%;
            overflow-wrap: anywhere;
        }

        /* Dignity bar */
        .dignity-bar {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 8px;
            margin-bottom: 14px;
        }
        .dignity-cell {
            background: #fff;
            border: 1px solid var(--gold-border);
            border-radius: 12px;
            padding: 10px 14px;
        }
        .dignity-label {
            font-size: 10px;
            font-weight: 700;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 3px;
        }
        .dignity-value {
            font-size: 13px;
            font-weight: 700;
            color: #1a0e00;
        }

        /* Category filter chips */
        .cat-filter-row {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-bottom: 14px;
        }
        .cat-chip {
            flex-shrink: 0;
            padding: 6px 13px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            cursor: pointer;
            border: 1.5px solid var(--gold-border);
            background: #fff;
            color: #7a5410;
            transition: all 0.17s;
            white-space: nowrap;
            font-family: inherit;
            height: auto;
            line-height: 1.3;
        }
        .cat-chip:hover { border-color: var(--gold); }
        .cat-chip.active {
            background: linear-gradient(135deg, #BF953F, #FCF6BA, #B38728);
            color: #4a2c00;
            border-color: rgba(184,134,11,0.4);
            box-shadow: 0 2px 8px rgba(184,134,11,0.2);
        }

        /* Category section card */
        .cat-section {
            background: #fff;
            border: 1px solid var(--gold-border);
            border-radius: 14px;
            margin-bottom: 12px;
            overflow: hidden;
            box-shadow: 0 2px 10px var(--gold-shadow);
        }
        .cat-section-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 13px 16px 11px;
            cursor: pointer;
            border-bottom: 1px solid var(--gold-border);
            background: var(--gold-light);
        }
        .cat-section-title {
            font-size: 13px;
            font-weight: 800;
            color: #5c3a00;
            display: flex;
            align-items: center;
            gap: 7px;
        }
        .cat-section-en {
            font-size: 10px;
            font-weight: 600;
            color: #94a3b8;
            font-weight: normal;
        }
        .cat-count-badge {
            font-size: 10px;
            font-weight: 700;
            padding: 2px 8px;
            background: rgba(197,160,40,0.12);
            border: 1px solid var(--gold-border);
            border-radius: 20px;
            color: #7a5410;
        }
        .cat-section-body {
            padding: 12px 16px 14px;
        }
        .items-wrap {
            display: flex;
            flex-wrap: wrap;
            gap: 7px;
        }
        .item-pill {
            display: inline-flex;
            align-items: center;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            background: #f8f5ef;
            color: #2c1a00;
            border: 1px solid var(--gold-border);
            transition: all 0.15s;
        }
        .item-pill:hover {
            background: var(--gold-light);
            border-color: var(--gold);
        }
        .item-pill mark {
            background: #fef9c3;
            color: #854d0e;
            border-radius: 2px;
            padding: 0 1px;
        }

        /* Bhava karaka mini table */
        .bhava-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }
        .bhava-table th {
            font-size: 10px;
            font-weight: 700;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 6px 8px;
            background: var(--gold-light);
            text-align: left;
        }
        .bhava-table td {
            padding: 7px 8px;
            border-top: 1px solid var(--gold-border);
            color: #2c1a00;
            font-weight: 600;
        }
        .role-badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 10px;
            font-weight: 700;
            background: rgba(197,160,40,0.1);
            color: #7a5410;
            border: 1px solid var(--gold-border);
        }

        /* Relations row */
        .relations-row {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 4px;
        }
        .relation-chip {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 11px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
        }
        .relation-chip.natpu  { background: #f0fdf4; color: #15803d; border: 1px solid #86efac; }
        .relation-chip.pagai  { background: #fff1f2; color: #be123c; border: 1px solid #fda4af; }
        .relation-chip.samam  { background: #f8fafc; color: #475569; border: 1px solid #cbd5e1; }

        /* ── GLOBAL SEARCH ──────────────────────────────── */
        .search-wrap {
            position: relative;
            margin-bottom: 16px;
        }
        .search-wrap .s-icon {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 17px;
            pointer-events: none;
        }
        .search-wrap input {
            width: 100%;
            height: 50px;
            padding: 0 16px 0 46px;
            font-size: 15px;
            font-weight: 600;
            border: 2px solid var(--gold-border);
            border-radius: 12px;
            outline: none;
            box-sizing: border-box;
            font-family: inherit;
            background: #fff;
            transition: border-color 0.2s;
        }
        .search-wrap input:focus {
            border-color: var(--gold);
            box-shadow: 0 0 0 3px rgba(197,160,40,0.12);
        }

        .search-result-card {
            background: #fff;
            border: 1px solid var(--gold-border);
            border-radius: 12px;
            padding: 11px 14px;
            margin-bottom: 8px;
            display: flex;
            align-items: flex-start;
            gap: 12px;
            transition: all 0.15s;
            animation: fadeUp 0.18s ease;
        }
        .search-result-card:hover {
            border-color: var(--gold);
            background: var(--gold-light);
        }
        .src-planet-badge {
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 2px;
        }
        .src-planet-emoji { font-size: 20px; }
        .src-planet-ta { font-size: 9px; font-weight: 700; color: #7a5410; }
        .src-body { flex: 1; min-width: 0; }
        .src-item { font-size: 14px; font-weight: 700; color: #1a0e00; margin-bottom: 3px; }
        .src-item mark { background: #fef9c3; color: #854d0e; border-radius: 2px; padding: 0 2px; }
        .src-cat { font-size: 10px; font-weight: 600; color: #94a3b8; }

        .result-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 12px;
            font-size: 12px;
            color: #94a3b8;
        }
        .result-count {
            background: var(--gold-light);
            border: 1px solid var(--gold-border);
            border-radius: 20px;
            padding: 3px 12px;
            font-weight: 700;
            color: #5c3a00;
            font-size: 12px;
        }

        /* ── AI TAB (unchanged) ──────────────────────────── */
        .ai-search-box { margin-bottom: 20px; }
        .ai-result-card {
            background: #fff;
            border: 1px solid var(--gold-border);
            border-radius: 14px;
            padding: 20px;
            display: none;
            box-shadow: 0 4px 15px var(--gold-shadow);
        }
        .ai-result-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid var(--gold-border);
            padding-bottom: 12px;
            margin-bottom: 14px;
        }
        .ai-result-title { font-weight: 800; font-size: 14px; color: #7a5410; display: flex; align-items: center; gap: 5px; }
        .ai-badge { background: var(--gold-light); color: #92681A; font-size: 10px; font-weight: bold; padding: 3px 8px; border-radius: 20px; border: 1px solid var(--gold-border); }
        .ai-planet-display { display: flex; align-items: center; gap: 14px; margin-bottom: 14px; }
        .ai-planet-icon { width: 48px; height: 48px; background: var(--gold-light); border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 24px; border: 1px solid var(--gold-border); }
        .ai-planet-names { display: flex; flex-direction: column; }
        .ai-planet-tamil { font-size: 20px; font-weight: 800; color: #2c210e; }
        .ai-planet-english { font-size: 13px; font-weight: 500; color: #7a5410; }
        .ai-category-box { background: var(--gold-light); border-radius: 10px; padding: 11px 14px; border: 1px solid var(--gold-border); display: flex; align-items: center; justify-content: space-between; }
        .ai-category-label { font-size: 12px; color: #887456; font-weight: bold; }
        .ai-category-value { font-size: 13px; color: #1a150e; font-weight: bold; }

        /* ── LOADER ──────────────────────────────────────── */
        .loader-wrap { display: flex; align-items: center; justify-content: center; gap: 8px; padding: 36px 20px; color: #7a5410; font-weight: bold; }
        .spinner { width: 22px; height: 22px; border: 3px solid rgba(197,160,40,0.2); border-top: 3px solid var(--gold); border-radius: 50%; animation: spin 0.7s linear infinite; }
        @keyframes spin { 0%{transform:rotate(0deg)} 100%{transform:rotate(360deg)} }

        /* ── PRIMARY BTN ─────────────────────────────────── */
        .primary-btn {
            width: 100%;
            background: linear-gradient(135deg, #BF953F, #FCF6BA, #B38728, #FBF5B7, #AA771C);
            color: #5c3a00;
            border: 1px solid rgba(184,134,11,0.4);
            border-radius: 30px;
            font-weight: bold;
            font-size: 15px;
            padding: 12px;
            cursor: pointer;
            transition: all 0.2s;
            box-shadow: 0 4px 15px rgba(184,134,11,0.18);
            font-family: inherit;
            height: auto;
            line-height: 1.3;
            white-space: normal;
        }
        .primary-btn:hover { transform: translateY(-1px); box-shadow: 0 5px 18px rgba(184,134,11,0.3); }

        .empty-state { text-align: center; padding: 40px 20px; color: #94a3b8; font-size: 14px; }
        .empty-state-icon { font-size: 36px; margin-bottom: 10px; }

        /* error box */
        .err-box { color: #d9534f; font-weight: bold; text-align: center; padding: 14px; background: #fdf2f2; border-radius: 10px; border: 1px solid #fde8e8; margin-top: 14px; }

        /* ── SEARCH PLANET CHIPS ───────────────────────── */
        .search-planet-chips {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-bottom: 14px;
        }
        .search-pchip {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            border: 1px solid var(--gold-border);
            background: #fff;
            color: #7a5410;
            user-select: none;
            transition: all 0.18s;
        }
        .search-pchip:hover {
            background: var(--gold-light);
            border-color: var(--gold);
        }
        .search-pchip.active {
            background: linear-gradient(135deg, #BF953F, #FCF6BA, #B38728);
            color: #4a2c00;
            border-color: rgba(184,134,11,0.4);
            box-shadow: 0 2px 8px rgba(184,134,11,0.2);
        }

        /* section header */
        .section-label {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.7px;
            color: #94a3b8;
            margin: 18px 0 10px;
        }

        .pk-container { color: var(--pk-text); }
        .pk-header h1 {
            background: none;
            color: var(--pk-heading);
            -webkit-text-fill-color: currentColor;
        }
        .pk-header p,
        .tab-btn,
        .planet-card .pcard-en,
        .sheet-head-en,
        .dignity-label,
        .cat-section-en,
        .bhava-table th,
        .src-cat,
        .src-planet-ta,
        .result-meta,
        .loader-wrap,
        .empty-state,
        .section-label,
        .ai-category-label {
            color: var(--pk-muted);
        }
        .tab-group,
        .planet-card,
        .planet-sheet,
        .sheet-grab,
        .sheet-head,
        .dignity-cell,
        .cat-section,
        .search-wrap input,
        .search-result-card,
        .ai-result-card {
            background: var(--pk-surface);
            color: var(--pk-text);
            border-color: var(--pk-border);
        }
        .sheet-head,
        .ai-result-header {
            border-color: var(--pk-border);
        }
        .cat-section-head,
        .bhava-table th,
        .cat-count-badge,
        .item-pill,
        .attr-tag,
        .cat-chip,
        .search-pchip,
        .result-count,
        .role-badge,
        .sheet-close,
        .sheet-head-emoji,
        .ai-badge,
        .ai-planet-icon,
        .ai-category-box {
            background: var(--pk-field);
            color: var(--pk-text);
            border-color: var(--pk-border);
        }
        .planet-card .pcard-ta,
        .sheet-head-ta,
        .dignity-value,
        .cat-section-title,
        .bhava-table td,
        .item-pill,
        .src-item,
        .result-count,
        .ai-planet-tamil,
        .ai-result-title,
        .ai-planet-english,
        .ai-category-value,
        .attr-tag {
            color: var(--pk-heading);
        }
        .tab-btn.active,
        .cat-chip.active,
        .search-pchip.active,
        .primary-btn {
            background: var(--pk-button);
            color: var(--pk-button-text);
            border-color: var(--theme-border-accent, var(--pk-border));
        }
        .relation-chip.natpu,
        .relation-chip.pagai,
        .relation-chip.samam {
            background: var(--pk-field);
            border-color: var(--pk-border);
        }
        .relation-chip.natpu { color: var(--theme-text-success, #15803d); }
        .relation-chip.pagai { color: var(--theme-text-error, #be123c); }
        .relation-chip.samam { color: var(--pk-muted); }
        .sheet-close:hover { background: var(--pk-field); }
        .cat-count-badge { color: var(--pk-accent); }
        .item-pill mark,
        .src-item mark {
            background: var(--theme-accent-soft, var(--pk-field));
            color: var(--pk-heading);
        }
        .search-wrap input::placeholder { color: var(--pk-muted); }
    </style>

    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="script.js"></script>
</head>

<body class="module-landing module-planet">

<div class="title"></div>

<div class="column-menu">
    <div class='desktop'>
        <?php displayUserInfo($_SESSION['userinfo']); ?>
        <button class="menu" onClick="window.open('index.php','_self')">Home</button>
    </div>
    <div class='mobile'>
        <?php include "planetKaragamMenu_mobile.php"; ?>
    </div>
</div>

<div class="pk-container">
    <div class="pk-header" style="padding-top:4px">
        <h1 id="pk-page-title" class="app-title-repeat">கிரக காரகம் / Planet Karagas</h1>
        <p id="pk-page-subtitle">9 கிரகங்களின் முழுமையான காரகத்துவ தரவுத் தொகுப்பு • நேரடித் தேடல் & விவரங்கள்</p>
    </div>

    <!-- TAB GROUP -->
    <div class="tab-group">
        <button class="tab-btn active" onclick="switchTab('browse')" id="tab-browse">🪐 கிரகங்கள்</button>
        <button class="tab-btn" onclick="switchTab('search')" id="tab-search">🔍 காரக தேடல்</button>
        <button class="tab-btn" onclick="switchTab('ai')" id="tab-ai" disabled>✨ AI காரகம்</button>
    </div>

    <!-- ───────────────── BROWSE PANEL ───────────────────── -->
    <div id="panel-browse" class="panel active">
        <!-- Planet grid -->
        <div class="planet-grid" id="planet-grid">
            <div class="loader-wrap"><div class="spinner"></div></div>
        </div>
    </div>

    <!-- ───────────────── SEARCH PANEL ───────────────────── -->
    <div id="panel-search" class="panel">
        <div class="search-planet-chips" id="search-planet-chips">
            <span class="search-pchip active" data-id="0">🌐 அனைத்தும்</span>
            <span class="search-pchip" data-id="1">☀️ சூரியன்</span>
            <span class="search-pchip" data-id="2">🌙 சந்திரன்</span>
            <span class="search-pchip" data-id="3">🔥 செவ்வாய்</span>
            <span class="search-pchip" data-id="4">🎓 புதன்</span>
            <span class="search-pchip" data-id="5">👑 குரு</span>
            <span class="search-pchip" data-id="6">💎 சுக்கிரன்</span>
            <span class="search-pchip" data-id="7">🪐 சனி</span>
            <span class="search-pchip" data-id="8">🐉 ராகு</span>
            <span class="search-pchip" data-id="9">☄️ கேது</span>
        </div>
        <div class="search-wrap">
            <span class="s-icon">🔍</span>
            <input type="text" id="global-search-input"
                   placeholder="காரகத்தைத் தேடுக (எ.கா: தந்தை, தாய், தொழில், இதயம், தங்கம், கல்வி, career...)" autocomplete="off">
        </div>
        <div id="search-result-area"></div>
    </div>

    <!-- ───────────────── AI PANEL ──────────────────────────── -->
    <div id="panel-ai" class="panel">
        <div class="ai-search-box">
            <div class="search-wrap">
                <span class="s-icon">🔍</span>
                <input type="text" id="ai-query"
                       placeholder="Ask: Who governs father / தந்தை காரகர் யார்…"
                       onkeydown="if(event.key==='Enter') performAISearch();">
            </div>
            <button type="button" class="primary-btn" onclick="performAISearch()">
                SEARCH AI
            </button>
        </div>

        <div id="ai-loader" style="display:none;">
            <div class="loader-wrap"><div class="spinner"></div> Asking AI Routing Engine…</div>
        </div>
        <div id="ai-error" class="err-box" style="display:none;"></div>

        <div id="ai-result" class="ai-result-card">
            <div class="ai-result-header">
                <div class="ai-result-title">✨ Primary Ruling Planet</div>
                <span class="ai-badge">Vedic AI Router</span>
            </div>
            <div class="ai-planet-display">
                <div class="ai-planet-icon" id="ai-planet-icon">🪐</div>
                <div class="ai-planet-names">
                    <span class="ai-planet-tamil" id="ai-planet-tamil">சூரியன்</span>
                    <span class="ai-planet-english" id="ai-planet-english">Sun</span>
                </div>
            </div>
            <div class="ai-category-box">
                <span class="ai-category-label">CLASSIFIED CATEGORY</span>
                <span class="ai-category-value" id="ai-category-value">Relatives / உறவுகள்</span>
            </div>
        </div>
    </div>

</div><!-- /.pk-container -->

<!-- ───────────────── PLANET BOTTOM SHEET ─────────────── -->
<div class="sheet-backdrop" id="sheet-backdrop" onclick="closePlanetSheet()"></div>
<div class="planet-sheet" id="planet-sheet" role="dialog" aria-modal="true">
    <div class="sheet-grab" onclick="closePlanetSheet()"></div>
    <div class="sheet-head">
        <div class="sheet-head-emoji" id="sheet-head-emoji">🪐</div>
        <div class="sheet-head-info">
            <div class="sheet-head-ta" id="sheet-head-ta">—</div>
            <div class="sheet-head-en" id="sheet-head-en">—</div>
        </div>
        <button type="button" class="sheet-close" onclick="closePlanetSheet()" aria-label="Close">✕</button>
    </div>
    <div class="sheet-body" id="sheet-body">
        <div class="loader-wrap"><div class="spinner"></div></div>
    </div>
</div>

<script>
// ─── Data store ────────────────────────────────────────────────
var PLANETS     = [];
var CATEGORIES  = [];
var activeCatFilter = 'all';
var searchTimer = null;
var IS_ENGLISH = <?php echo $language === 'english' ? 'true' : 'false'; ?>;

var UI_TEXT = IS_ENGLISH ? {
    planets:'🪐 Planets',
    search:'🔍 Karaka Search',
    ai:'✨ AI Karaka',
    title:'Planet Karagas',
    subtitle:'Complete karaka data for 9 planets • Search & details',
    all:'🌐 All',
    loadingPlanets:'Failed to load planets. Please refresh.',
    loading:'Loading...',
    searchPrompt:'Select a planet or type a karaka name...',
    searchExamples:'(e.g. father, mother, career, heart, gold, education, government...)',
    searching:'Searching...',
    noResults:'No karakas found. Try another term.',
    details:'Details →',
    detailTitle:'View planet details',
    retrySearch:'Search failed. Please try again.',
    ownHouse:'Own house',
    moolathrikona:'Moolathrikona',
    exalted:'Exaltation 🔝',
    debilitated:'Debilitation 🔻',
    bhavaSection:'🏠 Bhava karaka role',
    bhava:'House',
    name:'Name',
    role:'Role',
    karaka:'Karaka',
    relations:'🤝 Planet relationships',
    yearDasa:'yr Dasa',
    resultCount:'karakas',
    results:'Results',
    allKarakas:'All karakas'
} : {
    planets:'🪐 கிரகங்கள்',
    search:'🔍 காரக தேடல்',
    ai:'✨ AI காரகம்',
    title:'கிரக காரகம் / Planet Karagas',
    subtitle:'9 கிரகங்களின் முழுமையான காரகத்துவ தரவுத் தொகுப்பு • நேரடித் தேடல் & விவரங்கள்',
    all:'🌐 அனைத்தும்',
    loadingPlanets:'கிரகங்களை ஏற்ற முடியவில்லை. பக்கம் புதுப்பிக்கவும்.',
    loading:'ஏற்றுகிறது…',
    searchPrompt:'ஒரு கிரகத்தைத் தேர்ந்தெடுக்கவும் அல்லது காரகப் பெயரைத் தட்டச்சு செய்யவும்...',
    searchExamples:'(எ.கா: தந்தை, தாய், தொழில், இதயம், தங்கம், கல்வி, அரசு...)',
    searching:'தேடுகிறது…',
    noResults:'காரகங்கள் எதுவும் கிடைக்கவில்லை. வேறு சொல்லைப் பயன்படுத்தவும்.',
    details:'விவரம் →',
    detailTitle:'கிரக விவரங்களைப் பார்க்க கிளிக் செய்க',
    retrySearch:'தேடலில் பிழை ஏற்பட்டது. மீண்டும் முயற்சிக்கவும்.',
    ownHouse:'சொந்த வீடு',
    moolathrikona:'மூலத்திரிகோணம்',
    exalted:'உச்சம் 🔝',
    debilitated:'நீசம் 🔻',
    bhavaSection:'🏠 பாவ காரக பங்கு',
    bhava:'பாவம்',
    name:'பெயர்',
    role:'பங்கு',
    karaka:'காரகன்',
    relations:'🤝 கிரக உறவுகள்',
    yearDasa:'ஆண்டு தசை',
    resultCount:'காரகங்கள்',
    results:'முடிவுகள்',
    allKarakas:'அனைத்து காரகங்கள்'
};

var EMOJI = {1:'☀️',2:'🌙',3:'🔥',4:'🎓',5:'👑',6:'💎',7:'🪐',8:'🐉',9:'☄️'};
var AI_EMOJIS = {'Sun':'☀️','சூரியன்':'☀️','Moon':'🌙','சந்திரன்':'🌙','Mars':'🔥','செவ்வாய்':'🔥','Mercury':'🎓','புதன்':'🎓','Jupiter':'👑','Jupitor':'👑','குரு':'👑','Venus':'💎','சுக்கிரன்':'💎','Saturn':'🪐','சனி':'🪐','Rahu':'🐉','Ragu':'🐉','ராகு':'🐉','Ketu':'☄️','Kethu':'☄️','கேது':'☄️'};

// Group-icon map
var GROUP_ICONS = {
    'அருவம் / பொது':'🌐',
    'மனிதர்':'👤',
    'மனிதர் - தொழில் / கல்வி':'💼',
    'உடல் / ஆரோக்கியம்':'🏥',
    'உயிரினங்கள் (மனிதரல்லாத)':'🐾',
    'தாவரங்கள்':'🌿',
    'உணவு':'🍽️',
    'உயிரற்றவை':'💎',
    'இடம் / இயற்கை':'🏞️',
    'ஆன்மிகம்':'🙏',
    'காலம் / நிகழ்வு':'⏳',
};

function groupIcon(g) { return GROUP_ICONS[g] || '📌'; }

var GROUP_NAMES_EN = {
    'அருவம் / பொது':'General',
    'மனிதர்':'People',
    'மனிதர் - தொழில் / கல்வி':'People - profession / education',
    'உடல் / ஆரோக்கியம்':'Body / health',
    'உயிரினங்கள் (மனிதரல்லாத)':'Living beings',
    'தாவரங்கள்':'Plants',
    'உணவு':'Food',
    'உயிரற்றவை':'Inanimate objects',
    'இடம் / இயற்கை':'Places / nature',
    'ஆன்மிகம்':'Spiritual',
    'காலம் / நிகழ்வு':'Time / events'
};

var PLANET_NAMES_EN = {1:'Sun',2:'Moon',3:'Mars',4:'Mercury',5:'Jupiter',6:'Venus',7:'Saturn',8:'Rahu',9:'Ketu'};

function planetName(p) { return IS_ENGLISH ? (p.name_en || PLANET_NAMES_EN[parseInt(p.id)] || p.name_ta) : p.name_ta; }
function categoryName(c) { return IS_ENGLISH ? (c.cat_en || c.name_en || c.cat_ta) : (c.cat_ta || c.name_ta); }
function groupName(g) { return IS_ENGLISH ? (GROUP_NAMES_EN[g] || g) : g; }
function relationName(relation) {
    if (!IS_ENGLISH) return relation;
    return relation === 'நட்பு' ? 'Friend' : (relation === 'பகை' ? 'Enemy' : 'Neutral');
}

function esc(s) { return String(s == null ? '' : s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }

function highlight(text, term) {
    if (!term) return esc(text);
    var re = new RegExp('(' + term.replace(/[.*+?^${}()|[\]\\]/g,'\\$&') + ')', 'gi');
    return esc(text).replace(re, '<mark>$1</mark>');
}

// ─── Tab switch ─────────────────────────────────────────────────
function switchTab(t) {
    ['browse','search','ai'].forEach(function(id){
        var p = document.getElementById('panel-'+id);
        var b = document.getElementById('tab-'+id);
        if (p) p.classList.remove('active');
        if (b) b.classList.remove('active');
    });
    var targetP = document.getElementById('panel-'+t);
    var targetB = document.getElementById('tab-'+t);
    if (targetP) targetP.classList.add('active');
    if (targetB) targetB.classList.add('active');

    if (t === 'search') {
        setTimeout(function(){ document.getElementById('global-search-input').focus(); }, 100);
        if ($('#search-result-area').children().length === 0) {
            doGlobalSearch();
        }
    }
}

// ─── Init: load planets ──────────────────────────────────────────
$(document).ready(function(){
    $('#pk-page-title').text(UI_TEXT.title);
    $('#pk-page-subtitle').text(UI_TEXT.subtitle);
    $('#tab-browse').text(UI_TEXT.planets);
    $('#tab-search').text(UI_TEXT.search);
    $('#tab-ai').text(UI_TEXT.ai);
    $('#global-search-input').attr('placeholder', IS_ENGLISH
        ? 'Search karakas (e.g. father, mother, career, heart, gold, education, government...)'
        : 'காரகத்தைத் தேடுக (எ.கா: தந்தை, தாய், தொழில், இதயம், தங்கம், கல்வி, career...)');
    renderSearchPlanetChips();
    loadPlanets();

    $('#global-search-input').on('input', function(){
        clearTimeout(searchTimer);
        searchTimer = setTimeout(doGlobalSearch, 220);
    });

    function renderSearchPlanetChips() {
        var names = IS_ENGLISH
            ? ['All','Sun','Moon','Mars','Mercury','Jupiter','Venus','Saturn','Rahu','Ketu']
            : ['அனைத்தும்','சூரியன்','சந்திரன்','செவ்வாய்','புதன்','குரு','சுக்கிரன்','சனி','ராகு','கேது'];
        var icons = ['🌐','☀️','🌙','🔥','🎓','👑','💎','🪐','🐉','☄️'];
        var html = '';
        for (var i = 0; i < names.length; i++) {
            html += '<span class="search-pchip '+(i===0?'active':'')+'" data-id="'+i+'">'+icons[i]+' '+names[i]+'</span>';
        }
        $('#search-planet-chips').html(html);
    }

    $('#search-planet-chips').on('click', '.search-pchip', function(){
        $('#search-planet-chips .search-pchip').removeClass('active');
        $(this).addClass('active');
        searchGrahaId = parseInt($(this).data('id')) || 0;
        doGlobalSearch();
    });
});

// ─── Load planet grid ────────────────────────────────────────────
function loadPlanets() {
    $.getJSON('api_graha_karaka.php?action=planets', function(data){
        PLANETS = data.planets || [];
        renderPlanetGrid();
    }).fail(function(){
        $('#planet-grid').html('<div class="empty-state"><div class="empty-state-icon">⚠️</div>'+esc(UI_TEXT.loadingPlanets)+'</div>');
    });
}

function renderPlanetGrid() {
    var html = '';
    PLANETS.forEach(function(p){
        var id = parseInt(p.id);
        html += '<div class="planet-card" data-id="'+id+'" onclick="openPlanetSheet('+id+')">'
              + '<span class="pcard-emoji">'+p.emoji+'</span>'
              + '<span class="pcard-ta">'+esc(IS_ENGLISH ? p.name_en : p.name_ta)+'</span>'
              + '<span class="pcard-en">'+esc(IS_ENGLISH ? p.name_ta : p.name_en)+'</span>'
              + '</div>';
    });
    $('#planet-grid').html(html);
}

// ─── Bottom sheet ────────────────────────────────────────────────
function openPlanetSheet(id) {
    activeCatFilter = 'all';

    var p = PLANETS.find(function(x){ return parseInt(x.id) === id; });
    if (p) {
        $('#sheet-head-emoji').text(p.emoji);
        $('#sheet-head-ta').text(planetName(p));
        $('#sheet-head-en').text((IS_ENGLISH ? p.name_ta : p.name_en) + (p.dasa_years ? '  ·  ' + p.dasa_years + ' ' + UI_TEXT.yearDasa : ''));
    }
    $('#sheet-body').html('<div class="loader-wrap"><div class="spinner"></div> '+esc(UI_TEXT.loading)+'</div>');

    $('#sheet-backdrop').addClass('open');
    $('#planet-sheet').addClass('open');
    document.body.classList.add('sheet-open');
    $('#sheet-body').scrollTop(0);

    $.getJSON('api_graha_karaka.php?action=planet_summary&graha_id=' + id, function(data){
        renderPlanetDetail(data);
        $('#sheet-body').scrollTop(0);
    }).fail(function(){
        $('#sheet-body').html('<div class="err-box">'+esc(UI_TEXT.retrySearch)+'</div>');
    });
}

function closePlanetSheet() {
    $('#sheet-backdrop').removeClass('open');
    $('#planet-sheet').removeClass('open');
    document.body.classList.remove('sheet-open');
}

$(document).on('keydown', function(e){
    if (e.key === 'Escape') closePlanetSheet();
});

// ─── Render planet detail (inside sheet) ─────────────────────────
function renderPlanetDetail(data) {
    var p   = data.planet;
    var cats = data.categories || [];
    var bhava = data.bhava_roles || [];
    var rels = data.relations || [];

    var html = '';

    // Tags row (nature / gender / tattva / direction / day)
    html += '<div class="attr-row">';
    if (p.nature_ta)    html += '<span class="attr-tag">'+esc(p.nature_ta)+'</span>';
    if (p.gender_ta)    html += '<span class="attr-tag">'+esc(p.gender_ta)+'</span>';
    if (p.tattva_ta)    html += '<span class="attr-tag">'+esc(p.tattva_ta)+'</span>';
    if (p.direction_ta) html += '<span class="attr-tag">'+esc(p.direction_ta)+'</span>';
    if (p.day_ta)       html += '<span class="attr-tag">'+esc(p.day_ta)+'</span>';
    html += '</div>';

    // Dignity
    if (p.ucham_ta || p.neecham_ta || p.aatchi_ta || p.moolathrikona_ta) {
        html += '<div class="dignity-bar">';
        if (p.aatchi_ta) html += '<div class="dignity-cell"><div class="dignity-label">'+esc(UI_TEXT.ownHouse)+'</div><div class="dignity-value">'+esc(p.aatchi_ta)+'</div></div>';
        if (p.moolathrikona_ta) html += '<div class="dignity-cell"><div class="dignity-label">'+esc(UI_TEXT.moolathrikona)+'</div><div class="dignity-value">'+esc(p.moolathrikona_ta)+'</div></div>';
        if (p.ucham_ta) html += '<div class="dignity-cell"><div class="dignity-label">'+esc(UI_TEXT.exalted)+'</div><div class="dignity-value">'+esc(p.ucham_ta)+'</div></div>';
        if (p.neecham_ta) html += '<div class="dignity-cell"><div class="dignity-label">'+esc(UI_TEXT.debilitated)+'</div><div class="dignity-value">'+esc(p.neecham_ta)+'</div></div>';
        html += '</div>';
    }

    // Category filter chips
    var groups = [];
    var seen = {};
    cats.forEach(function(c){ if (!seen[c.group_ta]) { seen[c.group_ta] = true; groups.push(c.group_ta); } });

    html += '<div class="cat-filter-row" id="cat-filter-row">'
          + '<button class="cat-chip '+(activeCatFilter==='all'?'active':'')+'" onclick="filterCats(\'all\')">'+UI_TEXT.all+'</button>';
    groups.forEach(function(g){
        var safe = g.replace(/'/g, "\\'");
        html += '<button class="cat-chip '+(activeCatFilter===g?'active':'')+'" onclick="filterCats(\''+safe+'\')">'+groupIcon(g)+' '+esc(groupName(g))+'</button>';
    });
    html += '</div>';

    // Category sections
    html += '<div id="cat-sections">';
    cats.forEach(function(cat){
        var hidden = (activeCatFilter !== 'all' && cat.group_ta !== activeCatFilter) ? 'style="display:none;"' : '';
        html += '<div class="cat-section" '+hidden+' data-group="'+esc(cat.group_ta)+'">';
        html += '<div class="cat-section-head">'
              + '<div class="cat-section-title">'
              + groupIcon(cat.group_ta)+' '
              + esc(categoryName(cat))
              + (IS_ENGLISH ? '' : ' <span class="cat-section-en">'+esc(cat.cat_en)+'</span>')
              + '</div>'
              + '<span class="cat-count-badge">'+cat.items.length+'</span>'
              + '</div>';
        html += '<div class="cat-section-body"><div class="items-wrap">';
        cat.items.forEach(function(item){
            html += '<span class="item-pill">'+esc(item)+'</span>';
        });
        html += '</div></div></div>';
    });
    html += '</div>';

    // Bhava karakas
    if (bhava.length > 0) {
        html += '<div class="section-label">'+esc(UI_TEXT.bhavaSection)+'</div>'
              + '<div class="cat-section"><div class="cat-section-body">'
              + '<table class="bhava-table"><thead><tr><th>'+esc(UI_TEXT.bhava)+'</th><th>'+esc(UI_TEXT.name)+'</th><th>'+esc(UI_TEXT.role)+'</th></tr></thead><tbody>';
        bhava.forEach(function(b){
            html += '<tr><td><strong>'+esc(b.bhava)+'</strong></td><td>'+esc(IS_ENGLISH ? (b.name_en || b.name_ta) : b.name_ta)+'</td><td><span class="role-badge">'+esc(b.role_ta||UI_TEXT.karaka)+'</span></td></tr>';
        });
        html += '</tbody></table></div></div>';
    }

    // Relations
    if (rels.length > 0) {
        html += '<div class="section-label">'+esc(UI_TEXT.relations)+'</div>'
              + '<div class="cat-section"><div class="cat-section-body"><div class="relations-row">';
        rels.forEach(function(r){
            var cls = r.relation_ta === 'நட்பு' ? 'natpu' : (r.relation_ta === 'பகை' ? 'pagai' : 'samam');
            var rel_emoji = r.relation_ta === 'நட்பு' ? '💚' : (r.relation_ta === 'பகை' ? '❌' : '⚪');
            html += '<span class="relation-chip '+cls+'">'+rel_emoji+' '+esc(IS_ENGLISH ? r.name_en : r.name_ta)+' ('+esc(IS_ENGLISH ? r.name_ta : r.name_en)+') — '+esc(relationName(r.relation_ta))+'</span>';
        });
        html += '</div></div></div>';
    }

    $('#sheet-body').html(html);
}

// ─── Category filter ────────────────────────────────────────────
function filterCats(group) {
    activeCatFilter = group;

    // Update chip active states
    $('#cat-filter-row .cat-chip').removeClass('active');
    $('#cat-filter-row .cat-chip').each(function(){
        var onclick = $(this).attr('onclick') || '';
        if (group === 'all' && onclick.indexOf("'all'") >= 0) $(this).addClass('active');
        else if (onclick.indexOf("'"+group+"'") >= 0) $(this).addClass('active');
    });

    // Show/hide sections
    $('#cat-sections .cat-section').each(function(){
        var g = $(this).data('group');
        if (group === 'all' || g === group) $(this).show();
        else $(this).hide();
    });
}

// ─── Global search ───────────────────────────────────────────────
var searchGrahaId = 0;

function doGlobalSearch() {
    var term = $('#global-search-input').val().trim();
    if (term.length < 1 && searchGrahaId === 0) {
        $('#search-result-area').html('<div class="empty-state"><div class="empty-state-icon">🔍</div>'+esc(UI_TEXT.searchPrompt)+'<br><span style="font-size:12px; color:var(--pk-muted); margin-top:6px; display:inline-block;">'+esc(UI_TEXT.searchExamples)+'</span></div>');
        return;
    }

    $('#search-result-area').html('<div class="loader-wrap"><div class="spinner"></div> '+esc(UI_TEXT.searching)+'</div>');

    var url = 'api_graha_karaka.php?action=search&term=' + encodeURIComponent(term);
    if (searchGrahaId > 0) {
        url += '&graha_id=' + searchGrahaId;
    }

    $.getJSON(url, function(data){
        var results = data.results || [];
        if (results.length === 0) {
            var msg = term ? ' "<strong>' + esc(term) + '</strong>"' : '';
            $('#search-result-area').html('<div class="empty-state"><div class="empty-state-icon">😶</div>' + msg + ' ' + esc(UI_TEXT.noResults) + '</div>');
            return;
        }

        var label = term ? UI_TEXT.results + ': "' + esc(term) + '"' : UI_TEXT.allKarakas;
        var html = '<div class="result-meta"><span class="result-count">' + results.length + (results.length === 150 ? '+' : '') + ' ' + UI_TEXT.resultCount + '</span><span>' + label + '</span></div>';
        results.forEach(function(r){
            html += '<div class="search-result-card" onclick="openPlanetSheet(' + r.graha_id + ')" style="cursor:pointer;" title="'+esc(UI_TEXT.detailTitle)+'">'
                  + '<div class="src-planet-badge">'
                  + '<span class="src-planet-emoji">' + r.emoji + '</span>'
                  + '<span class="src-planet-ta">' + esc(IS_ENGLISH ? r.name_en : r.graha_ta) + '</span>'
                  + '</div>'
                  + '<div class="src-body">'
                  + '<div class="src-item">' + highlight(r.item_ta, term) + '</div>'
                  + '<div class="src-cat">' + esc(IS_ENGLISH ? (r.cat_en || r.cat_ta) : r.cat_ta) + ' · ' + esc(groupName(r.group_ta)) + '</div>'
                  + '</div>'
                  + '<div style="font-size:11px; color:var(--pk-accent); font-weight:700; align-self:center;">'+esc(UI_TEXT.details)+'</div>'
                  + '</div>';
        });
        $('#search-result-area').html(html);
    }).fail(function(){
        $('#search-result-area').html('<div class="err-box">'+esc(UI_TEXT.retrySearch)+'</div>');
    });
}

function selectPlanetAndBrowse(id) {
    switchTab('browse');
    openPlanetSheet(id);
}

// ─── AI Search (unchanged logic) ────────────────────────────────
function performAISearch() {
    var query = $('#ai-query').val().trim();
    if (query.length < 2) return;
    $('#ai-loader').show();
    $('#ai-result').hide();
    $('#ai-error').hide();

    $.ajax({
        url: 'api_planet_kaaragam_search.php',
        type: 'GET',
        data: { query: query },
        dataType: 'json',
        success: function(response) {
            $('#ai-loader').hide();
            if (response.error) {
                console.error(response.message);
                $('#ai-error').text(AppUI.text('error')).show();
            } else {
                var emoji = AI_EMOJIS[response.planet_english] || AI_EMOJIS[response.planet_tamil] || '🪐';
                $('#ai-planet-icon').text(emoji);
                $('#ai-planet-tamil').text(response.planet_tamil);
                $('#ai-planet-english').text(response.planet_english);
                $('#ai-category-value').text(response.category || 'Vedic Karaka Signification');
                $('#ai-result').fadeIn();
            }
        },
        error: function() {
            $('#ai-loader').hide();
            $('#ai-error').text(AppUI.text('error')).show();
        }
    });
}

</script>

</body>
</html>