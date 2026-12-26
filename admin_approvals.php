<?php
include 'lib.php';
require_once __DIR__ . '/includes/business_page.php';
require_once __DIR__ . '/includes/signup.php';

$store = biz_db();
$message = '';
$failed = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && upi_ready($store)) {
	admin_require_csrf();
	$action = (string)($_POST['action'] ?? '');
	$id = (int)($_POST['id'] ?? 0);
	if ($action === 'approve') {
		$result = upi_approve($store, $id, biz_actor_phone(), biz_actor_role());
		if (isset($result['error'])) {
			$message = $result['error'];
			$failed = true;
		} else {
			logActivity($store, biz_actor_phone(), 'Payment|' . $result['id']);
			header('Location: admin_approvals.php?approved=' . (int)$result['id'], true, 303);
			exit;
		}
	} elseif ($action === 'reject') {
		if (upi_reject($store, $id, $_POST['reason'] ?? '', biz_actor_phone())) logActivity($store, biz_actor_phone(), 'Payment Reject|' . $id);
		header('Location: admin_approvals.php', true, 303);
		exit;
	} elseif ($action === 'approve_new' && signup_ready($store)) {
		$result = signup_approve($store, $id, biz_actor_phone(), biz_actor_role());
		if (isset($result['error'])) {
			$message = $result['error'];
			$failed = true;
		} else {
			logActivity($store, biz_actor_phone(), 'Payment|' . $result['id']);
			header('Location: admin_approvals.php?approved=' . (int)$result['id'], true, 303);
			exit;
		}
	} elseif ($action === 'reject_new' && signup_ready($store)) {
		if (signup_reject($store, $id, $_POST['reason'] ?? '', biz_actor_phone())) logActivity($store, biz_actor_phone(), 'Signup Reject|' . $id);
		header('Location: admin_approvals.php', true, 303);
		exit;
	} elseif ($action === 'account' && biz_actor_role() === 'ADMIN') {
		$message = upi_save_account($store, $_POST['upi_id'] ?? '', $_POST['upi_name'] ?? '');
		$failed = $message !== '';
		if (!$failed) {
			logActivity($store, biz_actor_phone(), 'UPI ID changed|' . trim($_POST['upi_id']));
			$message = 'Saved. Check the name shown when you make a small test payment.';
		}
	}
}

biz_page_start('Payments to approve', 'approvals');
if (!upi_ready($store)) {
	biz_notice('Import migrations/20261225_upi_requests.sql to use UPI renewals.', true);
	biz_page_end();
	return;
}
if (!empty($_GET['approved'])) {
	$saved = biz_q($store, 'SELECT * FROM pkg_payment WHERE id=?', array((int)$_GET['approved']));
	if ($saved) biz_notice('Approved: ' . $saved[0]['name'] . ', ' . rupees($saved[0]['amount']) . ', valid until ' . date('d-M-Y', strtotime($saved[0]['valid_until'])) . '.');
}
biz_notice($message, $failed);

$upiId = upi_setting($store, 'upi_id');
if ($upiId === '') biz_notice('No UPI ID yet, so members cannot pay. ' . (biz_actor_role() === 'ADMIN' ? 'Add it below.' : 'Ask an admin to add it.'), true);

$pending = upi_pending($store);
echo '<p class="biz-hint">Open GPay, find the payment with the same transaction ID and amount, then approve. Do not approve from a screenshot alone.</p>';
$signups = signup_pending($store);
if (!signup_ready($store)) biz_notice('New members cannot sign up until migrations/20261226_signup_requests.sql is imported.', true);
if (!$pending && !$signups) echo '<div class="biz-card">Nothing is waiting.</div>';
foreach ($signups as $row) {
	echo '<div class="biz-card"><strong>New member: ' . h($row['name']) . '</strong> <span class="biz-price">' . h($row['phone']) . ($row['place'] !== '' ? ' · ' . h($row['place']) : '') . '</span>';
	echo '<div class="biz-request"><b>' . rupees($row['amount']) . '</b><code>' . h($row['utr']) . '</code></div>';
	echo '<p class="biz-hint">' . h($row['package_name']) . ' · ' . h($row['category_code'] === 'STUDENT' ? 'says DSJV Student' : 'Outsider') . ' · sent ' . h(date('d-M H:i', strtotime($row['created_at']))) . '</p>';
	echo '<form method="post" onsubmit="this.querySelector(\'button\').disabled=true">' . admin_csrf_field() . '<input type="hidden" name="action" value="approve_new"><input type="hidden" name="id" value="' . (int)$row['id'] . '"><button class="biz-primary">Register and approve ' . rupees($row['amount']) . '</button></form>';
	echo '<form method="post" class="biz-inline">' . admin_csrf_field() . '<input type="hidden" name="action" value="reject_new"><input type="hidden" name="id" value="' . (int)$row['id'] . '"><input name="reason" placeholder="Reason the person will see" maxlength="200"><button class="biz-danger">Reject</button></form></div>';
}
foreach ($pending as $row) {
	echo '<div class="biz-card"><strong>' . h($row['name']) . '</strong> <span class="biz-price">' . h($row['phone']) . ' · Row ' . (int)$row['user_rowid'] . '</span>';
	echo '<div class="biz-request"><b>' . rupees($row['amount']) . '</b><code>' . h($row['utr']) . '</code></div>';
	echo '<p class="biz-hint">' . h($row['package_name']) . ' · sent ' . h(date('d-M H:i', strtotime($row['created_at']))) . ($row['expiry_date'] ? ' · now valid until ' . h(date('d-M-Y', strtotime($row['expiry_date']))) : '') . '</p>';
	if ($row['recent']) biz_notice('A payment is already recorded for this member in the last few days. Approving adds another year.', true);
	echo '<form method="post" onsubmit="this.querySelector(\'button\').disabled=true">' . admin_csrf_field() . '<input type="hidden" name="action" value="approve"><input type="hidden" name="id" value="' . (int)$row['id'] . '"><button class="biz-primary">Approve ' . rupees($row['amount']) . '</button></form>';
	echo '<form method="post" class="biz-inline">' . admin_csrf_field() . '<input type="hidden" name="action" value="reject"><input type="hidden" name="id" value="' . (int)$row['id'] . '"><input name="reason" placeholder="Reason the member will see" maxlength="200"><button class="biz-danger">Reject</button></form></div>';
}

if (biz_actor_role() === 'ADMIN') {
	echo '<details class="biz-card"' . ($upiId === '' ? ' open' : '') . '><summary><strong>UPI account that receives the money</strong><small>' . h($upiId ?: 'not set') . '</small></summary>';
	echo '<form method="post" class="biz-form">' . admin_csrf_field() . '<input type="hidden" name="action" value="account">';
	echo '<label>UPI ID<input name="upi_id" value="' . h($upiId) . '" placeholder="name@okbank" required></label>';
	echo '<label>Name shown to the payer<input name="upi_name" value="' . h(upi_setting($store, 'upi_name')) . '" maxlength="50" required></label>';
	echo '<button class="biz-primary">Save</button></form></details>';
}
biz_page_end();
