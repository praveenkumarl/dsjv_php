<?php
require_once dirname(__DIR__) . '/client_theme_config.php';

header('Content-Type: text/css; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$config = clientThemeDefaultConfig();
$conn = null;
try {
	$conn = clientThemeConnect();
	$config = clientThemeLoadConfig($conn, $loadError);
	if ($conn) {
		$conn->close();
	}
} catch (mysqli_sql_exception $exception) {
	error_log('Client theme stylesheet could not read settings (MySQL error ' . (int)$exception->getCode() . ').');
	if ($conn) {
		$conn->close();
	}
}

$colors = $config['colors'];
$page = $colors['page'];
$surface = $colors['surface'];
$surfaceAlt = $colors['surface_alt'];
$primary = $colors['primary'];
$secondary = $colors['secondary'];
$accent = $colors['accent'];
$surfaceGlass = clientThemeHexToRgba($surface, '0.06');
$text = $colors['text'];
$muted = $colors['muted'];
$onAccent = $colors['on_accent'];
$chartBox = $colors['chart_box'];
$chartText = $colors['chart_text'];
$buttonText = clientThemeContrastTextColor(array($primary, $secondary));
$chartCellText = clientThemeContrastTextColor(array(
	'#ffffff',
	'#ffe6f2',
	'#ccffff',
	'#d5f5e3',
	'#fadbd8',
	'#0ffc00',
	'#fc0000',
	'#f5df9b',
	'#f8edcc',
	'#fffaf0',
	'#f0edf5'
));
$accentSoft = clientThemeHexToRgba($accent, '0.14');
$accentMedium = clientThemeHexToRgba($accent, '0.24');
$accentStrong = clientThemeHexToRgba($accent, '0.36');
$accentBorder = clientThemeHexToRgba($accent, '0.55');
$accentBorderStrong = clientThemeHexToRgba($accent, '0.76');
$primaryBorder = clientThemeHexToRgba($primary, '0.5');
$secondarySoft = clientThemeHexToRgba($secondary, '0.2');
$chartBorder = clientThemeHexToRgba($onAccent, '0.55');
$pageBackground = 'linear-gradient(135deg,' . $page . ',' . $surface . ')';
$buttonGradient = 'linear-gradient(135deg,' . $secondary . ',' . $primary . ')';
$buttonHover = 'linear-gradient(135deg,' . $primary . ',' . $accent . ')';

$pageIsLight = clientThemeContrastRatio($page, '#000000') > 8;
$glowStrength = $pageIsLight ? '6%' : '40%';
$glowAccentStrength = $pageIsLight ? '3%' : '14%';

echo ":root {\n";
echo "  --app-glow-strength: {$glowStrength};\n";
echo "  --app-glow-accent-strength: {$glowAccentStrength};\n";
echo '  --app-engrave-tint: ' . ($pageIsLight ? $accent : '#000') . ";\n";
echo '  --app-engrave-tint-strength: ' . ($pageIsLight ? '10%' : '18%') . ";\n";
echo '  --app-engrave-shadow: ' . ($pageIsLight ? 'rgba(0,0,0,.16)' : 'rgba(0,0,0,.45)') . ";\n";
echo '  --app-engrave-text-shadow: ' . ($pageIsLight ? '0 1px 0 rgba(255,255,255,.8)' : '0 -1px 0 rgba(0,0,0,.35)') . ";\n";
echo "  --client-page: {$page};\n";
echo "  --client-surface: {$surface};\n";
echo "  --theme-surface-glass: {$surfaceGlass};\n";
echo "  --client-surface-alt: {$surfaceAlt};\n";
echo "  --client-primary: {$primary};\n";
echo "  --client-secondary: {$secondary};\n";
echo "  --client-accent: {$accent};\n";
echo "  --client-text: {$text};\n";
echo "  --client-muted: {$muted};\n";
echo "  --client-on-accent: {$onAccent};\n";
echo "  --client-chart-box: {$chartBox};\n";
echo "  --client-chart-text: {$chartText};\n";
echo "}\n";

echo "body {\n";
echo "  --landing-background: {$pageBackground} !important;\n";
echo "  --landing-text: {$text} !important;\n";
echo "  --landing-text-muted: {$muted} !important;\n";
echo "  --landing-text-light: {$text} !important;\n";
echo "  --landing-text-gold: {$accent} !important;\n";
echo "  --landing-gold: {$accent} !important;\n";
echo "  --landing-gold-end: {$accent} !important;\n";
echo "  --landing-gold-dark: {$onAccent} !important;\n";
echo "  --landing-purple: {$primary} !important;\n";
echo "  --landing-purple-light: {$accent} !important;\n";
echo "  --landing-berry: {$secondary} !important;\n";
echo "  --landing-gold-gradient: linear-gradient(135deg,{$accent},{$accent}) !important;\n";
echo "  --landing-heading-gradient: linear-gradient(90deg,{$text},{$accent},{$primary},{$text}) !important;\n";
echo "  --landing-menu-gradient: linear-gradient(135deg,{$surface},{$surfaceAlt}) !important;\n";
echo "  --panchang-topbar-gradient: linear-gradient(120deg,{$page},{$surface},{$surfaceAlt}) !important;\n";
echo "  --theme-page-background: {$pageBackground} !important;\n";
echo "  --theme-text: {$text} !important;\n";
echo "  --theme-text-muted: {$muted} !important;\n";
echo "  --theme-text-secondary: {$muted} !important;\n";
echo "  --theme-text-heading: {$text} !important;\n";
echo "  --theme-text-accent: {$accent} !important;\n";
echo "  --theme-text-accent-strong: {$accent} !important;\n";
echo "  --theme-text-accent-soft: {$muted} !important;\n";
echo "  --theme-text-on-accent: {$onAccent} !important;\n";
echo "  --theme-text-error: {$accent} !important;\n";
echo "  --theme-text-error-strong: {$accent} !important;\n";
echo "  --theme-text-gold: {$accent} !important;\n";
echo "  --theme-menu-background: {$surface} !important;\n";
echo "  --theme-menu-text: {$text} !important;\n";
echo "  --theme-menu-active-background: {$accentSoft} !important;\n";
echo "  --theme-menu-heading-background: {$accent} !important;\n";
echo "  --theme-menu-heading-color: {$onAccent} !important;\n";
echo "  --theme-button-background: {$primary} !important;\n";
echo "  --theme-button-text: {$buttonText} !important;\n";
echo "  --theme-button-gradient: {$buttonGradient} !important;\n";
echo "  --theme-button-gradient-hover: {$buttonHover} !important;\n";
echo "  --theme-button-gradient-close: {$buttonGradient} !important;\n";
echo "  --theme-banner-gradient: {$buttonGradient} !important;\n";
echo "  --theme-accent-soft: {$accentSoft} !important;\n";
echo "  --theme-accent-medium: {$accentMedium} !important;\n";
echo "  --theme-accent-strong: {$accentStrong} !important;\n";
echo "  --theme-gold-accent: {$accentMedium} !important;\n";
echo "  --theme-gold-soft: {$accentSoft} !important;\n";
echo "  --theme-accent-border: {$accentBorder} !important;\n";
echo "  --theme-border: {$accentSoft} !important;\n";
echo "  --theme-border-subtle: {$accentSoft} !important;\n";
echo "  --theme-border-soft: {$accentBorder} !important;\n";
echo "  --theme-border-strong: {$accentBorderStrong} !important;\n";
echo "  --theme-border-input: {$primaryBorder} !important;\n";
echo "  --theme-border-accent: {$accentBorder} !important;\n";
echo "  --theme-border-focus: {$accent} !important;\n";
echo "  --theme-border-hover: {$accent} !important;\n";
echo "  --theme-focus-ring: {$accentSoft} !important;\n";
echo "  --theme-surface-menu: {$surface} !important;\n";
echo "  --theme-surface-toolbar: {$surface} !important;\n";
echo "  --theme-surface-navbar: {$surface} !important;\n";
echo "  --theme-surface-dropdown: {$surface} !important;\n";
echo "  --theme-surface-panel: {$surface} !important;\n";
echo "  --theme-surface-panel-solid: {$surface} !important;\n";
echo "  --theme-surface-field: {$surfaceAlt} !important;\n";
echo "  --theme-surface-table: {$surface} !important;\n";
echo "  --theme-surface-table-light: {$surfaceAlt} !important;\n";
echo "  --theme-surface-chart: {$surface} !important;\n";
echo "  --theme-surface-chart-center: {$surfaceAlt} !important;\n";
echo "  --theme-surface-cell: {$surface} !important;\n";
echo "  --theme-chart-background: {$chartBox} !important;\n";
echo "  --theme-chart-border: {$accentBorderStrong} !important;\n";
echo "  --theme-chart-text: {$chartText} !important;\n";
echo "  --theme-text-on-chart-cell: {$chartCellText} !important;\n";
echo "  --theme-chart-box-background: {$chartBox} !important;\n";
echo "  --theme-chart-box-border: {$chartBorder} !important;\n";
echo "  --theme-chart-box-text: {$chartText} !important;\n";
echo "  --theme-chart-box-error: {$secondary} !important;\n";
echo "  --theme-highlight-inset: {$accentSoft} !important;\n";
echo "  --theme-shadow-soft: rgba(0,0,0,.18) !important;\n";
echo "  --theme-shadow-medium: rgba(0,0,0,.24) !important;\n";
echo "  --theme-shadow-panel: rgba(0,0,0,.32) !important;\n";
echo "  --theme-shadow-chart: rgba(0,0,0,.24) !important;\n";
echo "  --theme-shadow-accent: {$secondarySoft} !important;\n";
echo "  --theme-shadow-strong: rgba(0,0,0,.45) !important;\n";
echo "  --theme-details-background: {$accentSoft} !important;\n";
echo "  --theme-special-heading: {$accent} !important;\n";
echo "  --theme-text-field: {$text} !important;\n";
echo "  --menu-background: {$primary} !important;\n";
echo "  --menu-text-color: {$text} !important;\n";
echo "  --menu-sel-background: {$accent} !important;\n";
echo "  --menu-heading-background: {$accent} !important;\n";
echo "  --menu-heading-color: {$onAccent} !important;\n";
echo "  --button-background: {$primary} !important;\n";
echo "  --button-text-color: {$buttonText} !important;\n";
echo "  --details-background: {$accentSoft} !important;\n";
echo "  --chart-background: {$chartBox} !important;\n";
echo "  --chart-outer-background: {$surface} !important;\n";
echo "  --details-background: {$surface} !important;\n";
echo "  --anthraHead-color: {$accent} !important;\n";
echo "  --muhurtHead-color: {$accent} !important;\n";
echo "}\n";

echo "html, body { background: {$pageBackground} fixed !important; color: {$text} !important; }\n";
echo "body a:not(.glow-button) { color: {$accent}; }\n";
echo "body .column-body, body .column-menu, body .dropdown1-content, body .menu-container, body .navbar, body .starDivition {\n";
echo "  border-color: {$accentBorder} !important; background-color: {$surface} !important; color: {$text} !important;\n";
echo "}\n";
echo "body .divTable.blueTable:not(#transitChart) { border-color: {$accentBorderStrong} !important; background: {$surface} !important; color: {$text} !important; }\n";
echo "body .divPanchang { border-color: {$accentBorder} !important; background: {$surfaceAlt} !important; color: {$text} !important; }\n";
echo "body .divPanchangHeading { border-color: {$accentBorder} !important; background: {$primary} !important; color: {$text} !important; }\n";
echo "body button, body input[type=button], body input[type=submit], body .actionBtn, body .actionBtnSmall, body .glow-button {\n";
echo "  border-color: {$accentBorder} !important; background-color: {$primary} !important; color: {$buttonText} !important;\n";
echo "}\n";
echo "body button.language-option:not(.is-active), body .app-topbar .language-option:not(.is-active) { border-color: transparent !important; background: transparent !important; color: {$muted} !important; }\n";
echo "body .app-topbar .language-option.is-active { background: {$accent} !important; color: {$onAccent} !important; }\n";
echo "body input:not([type=color]), body select, body textarea {\n";
echo "  border-color: {$accentBorder} !important; background-color: {$surfaceAlt} !important; color: {$text} !important;\n";
echo "}\n";
echo "body .divBirthInput { border-color: {$accentBorder} !important; background-color: {$surfaceAlt} !important; color: {$text} !important; }\n";
echo "body #transitChart .divTableCell {\n";
echo "  border-color: {$chartBorder} !important; background: {$chartBox} !important; color: {$chartText} !important;\n";
echo "}\n";
echo "body #transitChart .divTableCenterCell { background: #fff !important; color: {$chartCellText} !important; }\n";
