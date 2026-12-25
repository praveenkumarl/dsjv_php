<?php
include 'lib.php';
require_once __DIR__ . '/includes/business_page.php';

$store = biz_db();
$message = '';
$failed = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && biz_ready($store)) {
	admin_require_csrf();
	if (($_POST['action'] ?? '') === 'followup') {
		$failed = !biz_save_followup($store, (int)($_POST['rowid'] ?? 0), (string)($_POST['due'] ?? ''), (string)($_POST['status'] ?? ''), (string)($_POST['note'] ?? ''), biz_actor_phone());
		$message = $failed ? 'The follow-up could not be saved.' : 'Follow-up saved.';
	} elseif (($_POST['action'] ?? '') === 'cancel') {
		$failed = !biz_cancel_payment($store, (int)($_POST['id'] ?? 0), biz_actor_role());
		if (!$failed) upi_payment_cancelled($store, (int)($_POST['id'] ?? 0));
		$message = $failed ? 'That payment could not be cancelled.' : 'Payment cancelled and left out of totals. If it was their latest, the package and expiry date are back as they were.';
		if (!$failed) logActivity($store, biz_actor_phone(), 'Payment Cancel|' . (int)$_POST['id']);
	}
}

biz_page_start('Dashboard', 'dashboard');
biz_notice($message, $failed);
$d = biz_dashboard($store, date('Y-m-d'));

echo '<div class="biz-kpis">';
foreach (array(array('Registered users', number_format($d['users']['total']), ''), array('Active subscribers', number_format($d['users']['active']), ''),
	array('Due in 30 days', number_format($d['users']['due']), ''), array('Expired', number_format($d['users']['expired']), ''),
	array('Free', number_format($d['users']['free']), ''), array('Collected this month', rupees($d['money']['month_amount']), ''),
	array('Collected this year', rupees($d['money']['year_amount']), 'SOW ' . rupees($d['money']['sow']) . ' · Mani Sir ' . rupees($d['money']['mani']) . ' · Praveen Sir ' . rupees($d['money']['praveen']))) as $kpi) {
	echo '<div class="biz-kpi"><span>' . h($kpi[0]) . '</span><strong>' . h($kpi[1]) . '</strong>' . ($kpi[2] ? '<small>' . h($kpi[2]) . '</small>' : '') . '</div>';
}
echo '</div>';

// one measure per chart, one colour, the value written beside each bar
function bars($title, array $values, $format = 'number_format')
{
	echo '<section class="biz-card biz-chart"><h2>' . h($title) . '</h2>';
	$max = $values ? max($values) : 0;
	if (!$max) echo '<p class="biz-hint">Nothing to show yet.</p>';
	else foreach ($values as $label => $value) {
		echo '<div class="biz-bar" title="' . h($label . ': ' . $format($value)) . '"><span>' . h($label) . '</span><i><b style="width:' . round($value * 100 / $max, 1) . '%"></b></i><em>' . h($format($value)) . '</em></div>';
	}
	echo '</section>';
}
$monthly = function (array $series) {
	$out = array();
	foreach ($series as $month => $value) $out[date('M y', strtotime("$month-01"))] = $value;
	return $out;
};

echo '<div class="biz-grid">';
bars('New users per month', $monthly($d['registered']));
bars('Money collected per month', $monthly($d['revenue']), 'rupees');
bars('Users by package', array_column($d['packages'], 'n', 'name'));
bars('Most used, last 30 days', array_column($d['usage'], 'n', 'name'));
echo '<section class="biz-card biz-chart biz-wide"><h2>People using the app each day, last 30 days</h2>';
$peak = max($d['daily']) ?: 1;
echo '<div class="biz-columns">';
foreach ($d['daily'] as $day => $n) echo '<i title="' . h(date('d M', strtotime($day)) . ': ' . $n) . '"><b style="height:' . round($n * 100 / $peak, 1) . '%"></b></i>';
$first = array_key_first($d['daily']);
echo '</div><p class="biz-axis"><span>' . h(date('d M', strtotime($first))) . '</span><span>Peak ' . (int)max($d['daily']) . ' people</span><span>Today ' . (int)end($d['daily']) . '</span></p></section></div>';

$packageNames = biz_packages($store);
echo '<h2>Renewals due in the next 30 days</h2><div class="biz-scroll"><table class="biz-table"><tr><th>Due</th><th>Name</th><th>Renew</th><th>Mobile</th><th>Package</th><th>Follow-up</th></tr>';
foreach ($d['due'] as $row) {
	echo '<tr><td>' . h(date('d-M', strtotime($row['expiry_date']))) . '</td><td>' . h($row['name']) . '</td><td>' . biz_renew_button($store, $row['rowid']) . biz_remind_button($store, $row['rowid']) . '</td><td><a href="tel:' . h($row['phone']) . '">' . h($row['phone']) . '</a></td><td>' . h($packageNames[$row['user_type']]['name_en'] ?? $row['user_type']) . '</td><td>';
	echo '<form method="post" class="biz-inline">' . admin_csrf_field() . '<input type="hidden" name="action" value="followup"><input type="hidden" name="rowid" value="' . (int)$row['rowid'] . '"><input type="hidden" name="due" value="' . h($row['expiry_date']) . '"><select name="status" aria-label="Follow-up status">';
	foreach (BIZ_FOLLOWUP_STATUSES as $status) echo '<option' . ($status === $row['status'] ? ' selected' : '') . '>' . h($status) . '</option>';
	echo '</select><input name="note" value="' . h($row['note']) . '" placeholder="note" maxlength="200" aria-label="Note"><button>Save</button></form>';
	echo '</td></tr>';
}
if (!$d['due']) echo '<tr><td colspan="6">Nobody is due.</td></tr>';
echo '</table></div>';

echo '<h2>Recent payments</h2><div class="biz-scroll"><table class="biz-table"><tr><th>Date</th><th>Name</th><th>Package</th><th>Type</th><th>Amount</th><th>Valid until</th><th></th></tr>';
foreach ($d['recent'] as $row) {
	echo '<tr' . ($row['cancelled'] ? ' class="is-cancelled"' : '') . '><td>' . h(date('d-M-y', strtotime($row['paid_on']))) . '</td><td>' . h($row['name']) . '</td><td>' . h($row['package_name']) . '</td><td>' . h(ucfirst($row['pay_type'])) . '</td><td>' . rupees($row['amount']) . '</td><td>' . h(date('d-M-y', strtotime($row['valid_until']))) . '</td><td>';
	if ($row['cancelled']) echo 'Cancelled';
	else echo '<form method="post" onsubmit="return confirm(\'Cancel this payment entry?\')">' . admin_csrf_field() . '<input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="' . (int)$row['id'] . '"><button class="biz-danger">Cancel</button></form>';
	echo '</td></tr>';
}
if (!$d['recent']) echo '<tr><td colspan="7">No payments recorded yet.</td></tr>';
echo '</table></div>';
biz_page_end();
