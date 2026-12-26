<?php
/*
 * Packages, payments and reports, against a throwaway database made from the local
 * user tables. Run: php tests/business.test.php
 */
if (PHP_SAPI !== 'cli') exit;
chdir(dirname(__DIR__));
require 'db_config.php';
require 'includes/business.php';
require 'includes/upi.php';
require 'includes/xlsx_writer.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

const TEST_DB = 'dsjv_pkg_test';
try {
	$db = new mysqli($servername, $username, $password);
	$db->query('DROP DATABASE IF EXISTS ' . TEST_DB);
	$db->query('CREATE DATABASE ' . TEST_DB . ' CHARACTER SET utf8mb4');
} catch (mysqli_sql_exception $error) {
	echo "business.test.php skipped: cannot create a test database\n";
	exit(0);
}
// db_config.php names the real database in $db, which holds the connection here
$sourceName = (function () { require 'db_config.php'; return $db; })();
$db->select_db(TEST_DB);
$db->set_charset('utf8mb4');
foreach (array('user', 'user_trial', 'activity_log') as $table) {
	$db->query("CREATE TABLE $table LIKE `$sourceName`.`$table`");
}
// the same shape as the live add_expiry trigger: every new user gets a one day trial
$db->query("CREATE TRIGGER add_expiry AFTER INSERT ON user FOR EACH ROW
	INSERT INTO user_trial (phone, imei, expiry_date) VALUES (NEW.phone, NEW.imei, DATE_ADD(CURDATE(), INTERVAL 1 DAY))");

function migrate($db)
{
	$db->multi_query(file_get_contents('migrations/20261224_packages_payments.sql'));
	do { if ($result = $db->store_result()) $result->free(); } while ($db->more_results() && $db->next_result());
}

$failures = 0;
function check($name, $ok)
{
	global $failures;
	if (!$ok) { $failures++; echo "FAIL $name\n"; }
}

try {
	check('not ready before the migration', !biz_ready($db) && biz_modules_for($db, 'PAID') === null);
	migrate($db);
	check('ready after the migration', biz_ready($db));
	$db->query("UPDATE pkg_package SET name_en='Edited' WHERE code='BIRTH'");
	migrate($db);
	check('running it again keeps edits', biz_packages($db)['BIRTH']['name_en'] === 'Edited');

	check('premium has every module', count(biz_modules_for($db, 'PAID')) === 12);
	check('muhurtham is the guide only', biz_modules_for($db, 'MUHURTHAM') === array('guide'));
	check('unknown package falls back', biz_modules_for($db, 'NOPE') === null);

	$prices = biz_prices($db);
	check('quote by category', biz_quote($prices, 'PAID', array(), 'OUTSIDER', 'new')['total'] == 4200);
	check('quote with add-on', biz_quote($prices, 'BIRTH', array('guide'), 'STUDENT', 'new')['total'] == 1800);
	check('unset price is reported', biz_quote($prices, 'PANCHANG', array(), 'STUDENT', 'new')['missing'] === array('PANCHANG'));
	check('shares as on the sheet', biz_shares(4200, 100) === array('sow' => 100.0, 'mani' => 2050.0, 'praveen' => 2050.0));
	check('odd paise still add up', abs(array_sum(biz_shares(100.01, 0)) - 100.01) < 0.001);
	check('early renewal keeps the days', biz_valid_until('2026-01-10', '2026-02-01', 'renewal', 365) === '2027-02-01');
	check('late renewal starts at payment', biz_valid_until('2026-03-10', '2026-02-01', 'renewal', 365) === '2027-03-10');

	$pay = array('package' => 'BIRTH', 'pay_type' => 'new', 'category' => 'STUDENT', 'amount' => '1800', 'sow' => '', 'paid_on' => date('Y-m-d'),
		'name' => '=Test அ', 'phone' => '9000000001', 'device_key' => 'test-key-1', 'addons' => array('guide', 'birth'), 'gender' => 'Male', 'w_group' => 'Group-I');
	$result = biz_record_payment($db, $pay, '900', 'SUPER');
	check('new user registered and paid', isset($result['id']));
	$rowid = (int)$db->query('SELECT rowid FROM user')->fetch_row()[0];
	$user = biz_user($db, $rowid);
	check('two ticks are stored as multiple packages', $user['user_type'] === 'CUSTOM' && $user['expiry_date'] === date('Y-m-d', strtotime('+365 days')));
	check('one trial row only', $db->query('SELECT COUNT(*) FROM user_trial')->fetch_row()[0] == 1);
	sort($user['addons']);
	check('their modules are listed', $user['addons'] === array('birth', 'guide'));
	check('user sees both', biz_modules_for($db, 'CUSTOM', '9000000001') === array('guide', 'birth'));
	check('modules are only for that phone', biz_modules_for($db, 'CUSTOM', '9000000002') === array());
	check('their ticks come back', biz_selection($db, $user) === array('packages' => array('BIRTH'), 'addons' => array('guide'))
		|| biz_selection($db, $user) === array('packages' => array('MUHURTHAM', 'BIRTH'), 'addons' => array()));

	check('same mobile is refused', isset(biz_record_payment($db, $pay, '900', 'SUPER')['error']));
	check('super cannot grant admin', isset(biz_record_payment($db, array('rowid' => $rowid, 'package' => 'ADMIN') + $pay, '900', 'SUPER')['error']));
	check('sow above amount refused', isset(biz_record_payment($db, array('rowid' => $rowid, 'sow' => '5000') + $pay, '900', 'ADMIN')['error']));
	check('bad date refused', isset(biz_record_payment($db, array('rowid' => $rowid, 'paid_on' => '2026-13-40') + $pay, '900', 'ADMIN')['error']));
	$renew = biz_record_payment($db, array('rowid' => $rowid, 'pay_type' => 'renewal', 'amount' => '1000', 'addons' => array()) + $pay, '900', 'ADMIN');
	check('renewal extends', ($renew['valid_until'] ?? '') === date('Y-m-d', strtotime('+730 days')));
	check('one package alone keeps its code', biz_user($db, $rowid)['addons'] === array() && biz_user($db, $rowid)['user_type'] === 'BIRTH');
	// every old combined package opens with the matching single packages ticked
	$expect = array('BIRTHMATCH' => array(array('BIRTH', 'MATCH'), array('pancha_pakshi')), 'BIRTHPANCH' => array(array('BIRTH', 'PANCHANG'), array()),
		'BIRTHPANCHMATCH' => array(array('BIRTH', 'MATCH', 'PANCHANG'), array()), 'BIRTHTHARA' => array(array('BIRTH'), array('pancha_pakshi', 'tara', 'planet')),
		'JAMAMATCH' => array(array('MATCH', 'JAMAKOL'), array()), 'JAMABIRTH' => array(array('BIRTH', 'JAMAKOL'), array('pancha_pakshi')));
	foreach ($expect as $combo => $want) {
		$got = biz_selection($db, array('rowid' => $rowid, 'phone' => '1', 'user_type' => $combo));
		sort($got['packages']); sort($got['addons']); sort($want[0]); sort($want[1]);
		check("ticks for $combo", $got === array('packages' => $want[0], 'addons' => $want[1]));
		check("nothing lost for $combo", !array_diff(biz_modules_for($db, $combo), array_merge($got['addons'],
			...array_map(function ($c) use ($db) { return biz_packages($db)[$c]['modules']; }, $got['packages']))));
	}
	check('premium ticks premium', biz_selection($db, array('rowid' => $rowid, 'phone' => '1', 'user_type' => 'PAID'))['packages'] === array('PAID'));
	check('combined packages are not offered', !array_intersect(BIZ_COMBO_CODES, array_keys(biz_choices(biz_packages($db)))));

	$year = (int)date('Y');
	$report = biz_report($db, 'new', $year);
	check('subscription totals', array_sum(array_column($report[0]['rows'], 2)) == 1800 && count($report[2]['rows']) === 1);
	$renewals = biz_report($db, 'renewal', $year);
	check('renewal summary', array_sum(array_column($renewals[0]['rows'], 1)) === 1 && array_sum(array_column($renewals[0]['rows'], 3)) == 1000);
	check('cancel removes from totals', biz_cancel_payment($db, $renew['id']) && !biz_cancel_payment($db, $renew['id'])
		&& array_sum(array_column(biz_report($db, 'renewal', $year)[0]['rows'], 3)) == 0);

	$soon = date('Y-m-d', strtotime('+10 days'));
	$db->query("UPDATE user_trial SET expiry_date='$soon'");
	check('someone paid well past the date is not due', biz_due($db, date('Y-m-d'), $soon) === array());
	$db->query("UPDATE pkg_payment SET valid_until='$soon'");
	check('due list', count(biz_due($db, date('Y-m-d'), $soon)) === 1);
	check('follow-up saved', biz_save_followup($db, $rowid, $soon, 'No Reply', 'x', '900') && biz_due($db, $soon, $soon)[0]['status'] === 'No Reply');
	check('unknown status refused', !biz_save_followup($db, $rowid, $soon, 'Nope', '', '900'));
	$dash = biz_dashboard($db, date('Y-m-d'));
	check('dashboard figures', $dash['users']['total'] == 1 && $dash['users']['active'] == 1 && $dash['users']['due'] == 1 && $dash['money']['year_amount'] == 1800);

	// one-tap renewal, for a member who has never had a payment or category here
	$db->query("INSERT INTO user (name, phone, pass, imei, place, tz, user_type) VALUES ('Old', '9000000009', 'x', 'old-key', '', '', 'PAID')");
	$db->query("UPDATE user_trial SET expiry_date='$soon' WHERE imei='old-key'");
	$old = (int)$db->query("SELECT rowid FROM user WHERE imei='old-key'")->fetch_row()[0];
	check('same price for all categories is offered', (biz_renewal_offer($db, $old)['amount'] ?? 0) == 1000);
	$quick = biz_renew($db, $old, '900', 'SUPER');
	check('one tap renews from the old expiry', ($quick['valid_until'] ?? '') === date('Y-m-d', strtotime("$soon +365 days")));
	check('second tap is refused', isset(biz_renew($db, $old, '900', 'SUPER')['error']));
	check('undo restores the expiry', biz_cancel_payment($db, $quick['id']) && biz_user($db, $old)['expiry_date'] === $soon && biz_user($db, $old)['user_type'] === 'PAID');
	$db->query("UPDATE user SET user_type='JAMAKOL' WHERE rowid=$old");
	check('no renewal price, no one tap', biz_renewal_offer($db, $old) === null && isset(biz_renew($db, $old, '900', 'ADMIN')['error']));
	check('groups seeded', count(biz_groups($db)) === 7);
	biz_record_payment($db, array('rowid' => $old, 'package' => 'PAID', 'w_group' => 'Group-VIII') + $pay, '900', 'ADMIN');
	check('new group is kept', in_array('Group-VIII', biz_groups($db), true));

	$new = array('code' => 'combo', 'name_en' => 'Combo', 'active' => 1, 'modules' => array('hora', 'guide', 'fake'),
		'price' => array('STUDENT' => array('new' => '900', 'renewal' => '')));
	check('package created', biz_save_package($db, $new, true) === '' && biz_modules_for($db, 'COMBO') === array('guide', 'hora'));
	check('blank price stays unset', biz_prices($db)['package']['COMBO']['STUDENT'] === array('new' => 900.0, 'renewal' => null));
	check('duplicate code refused', biz_save_package($db, $new, true) !== '');
	check('bad price refused and rolled back', biz_save_package($db, array('price' => array('STUDENT' => array('new' => '-1')), 'modules' => array('tara')) + $new, false) !== ''
		&& biz_modules_for($db, 'COMBO') === array('guide', 'hora'));
	check('used package kept', biz_delete_package($db, 'BIRTH') !== '');
	check('custom package deleted', biz_delete_package($db, 'COMBO') === '');

	// the workbook: valid XML in every part, text never treated as a formula
	$file = xlsx_build($report);
	$parts = array();
	for ($at = 0; substr($file, $at, 4) === "PK\x03\x04";) {
		$head = unpack('Vsignature/vversion/vflags/vmethod/Vtime/Vcrc/Vpacked/Vsize/vname/vextra', substr($file, $at, 30));
		$name = substr($file, $at + 30, $head['name']);
		$parts[$name] = gzinflate(substr($file, $at + 30 + $head['name'], $head['packed']));
		check("checksum of $name", crc32($parts[$name]) === $head['crc']);
		$at += 30 + $head['name'] + $head['packed'];
	}
	check('parts present', isset($parts['xl/workbook.xml'], $parts['xl/styles.xml'], $parts['xl/worksheets/sheet3.xml']));
	foreach ($parts as $name => $xml) check("xml of $name", simplexml_load_string($xml) !== false);
	check('totals are formulas', strpos($parts['xl/worksheets/sheet3.xml'], '<f>SUM(K2:K2)</f>') !== false);
	check('name stays text', strpos($parts['xl/worksheets/sheet3.xml'], '<t xml:space="preserve">=Test அ</t>') !== false);
	if ($out = getenv('BIZ_XLSX_OUT')) file_put_contents($out, $file);

	// renewal by UPI
	check('UPI is off until its tables exist', !upi_ready($db));
	$db->multi_query(file_get_contents('migrations/20261225_upi_requests.sql'));
	do { if ($result = $db->store_result()) $result->free(); } while ($db->more_results() && $db->next_result());
	check('UPI tables created', upi_ready($db));
	$made = biz_record_payment($db, array('packages' => array('PAID'), 'pay_type' => 'new', 'category' => 'OUTSIDER', 'amount' => '4200', 'sow' => '',
		'paid_on' => date('Y-m-d'), 'name' => 'Upi Member', 'phone' => '9000000009', 'device_key' => 'upi-key'), '900', 'ADMIN');
	$id = (int)biz_q($db, "SELECT rowid FROM user WHERE phone='9000000009'")[0]['rowid'];
	$member = biz_user($db, $id);
	check('bad UPI ID refused', upi_save_account($db, 'not an id', 'X') !== '' && upi_setting($db, 'upi_id') === '');
	check('UPI ID saved', upi_save_account($db, 'demo.shop@okbank', 'Demo Shop') === '');
	check('pay link carries payee and amount', upi_pay_url($db, 1000, $id) === "upi://pay?pa=demo.shop@okbank&pn=Demo%20Shop&am=1000.00&cu=INR&tn=DSJV%20renewal%20$id");
	parse_str(upi_link_query($db, $member), $q);
	check('link opens for its member', upi_link_user($db, $q['r'], $q['e'], $q['s'])['rowid'] == $id);
	check('link cannot be moved to another member', upi_link_user($db, $q['r'] + 1, $q['e'], $q['s']) === null && upi_link_user($db, $id - 1, $q['e'], $q['s']) === null);
	check('link date cannot be stretched', upi_link_user($db, $id, '20991231', $q['s']) === null);
	parse_str(upi_link_query($db, $member, '20200101'), $old);
	check('old link expires', upi_link_user($db, $id, $old['e'], $old['s']) === null);
	check('reminder opens WhatsApp with the link', strpos(upi_remind_url($db, $id, 'https://x.test/pay.php'), 'https://wa.me/919000000009?text=') === 0);
	check('reference must be 12 digits', upi_submit($db, $id, '1234')['error'] === 'utr');
	$sent = upi_submit($db, $id, '1234 5678 9012');
	check('request taken', isset($sent['id']) && upi_last_request($db, $id)['amount'] == 1000);
	check('nothing changes before approval', biz_user($db, $id)['expiry_date'] === $member['expiry_date']);
	check('one request at a time', upi_submit($db, $id, '222222222222')['error'] === 'waiting');
	check('it is listed for approval', count(upi_pending($db)) === 1);
	check('rejected request can be sent again', upi_reject($db, $sent['id'], 'not found', '900') && isset(($sent = upi_submit($db, $id, '123456789012'))['id']));
	$done = upi_approve($db, $sent['id'], '900', 'SUPER');
	check('approval records the payment and adds a year', isset($done['id']) && biz_user($db, $id)['expiry_date'] === date('Y-m-d', strtotime($member['expiry_date'] . ' +365 days'))
		&& biz_q($db, 'SELECT note FROM pkg_payment WHERE id=?', array($done['id']))[0]['note'] === 'UPI ref 123456789012');
	check('second tap records nothing', isset(upi_approve($db, $sent['id'], '900', 'SUPER')['error']));
	check('a used reference is refused', upi_submit($db, $id, '123456789012')['error'] === 'used');
	biz_cancel_payment($db, $done['id'], 'ADMIN');
	upi_payment_cancelled($db, $done['id']);
	check('cancelling frees the reference', upi_last_request($db, $id)['status'] === 'rejected' && isset(upi_submit($db, $id, '123456789012')['id']));
	// new member sign-up
	require_once 'includes/signup.php';
	check('sign-up is off until its table exists', !signup_open($db));
	$db->multi_query(file_get_contents('migrations/20261226_signup_requests.sql'));
	do { if ($result = $db->store_result()) $result->free(); } while ($db->more_results() && $db->next_result());
	check('sign-up opens with a table and a UPI ID', signup_open($db));
	check('committee and staff are not on offer', !isset(signup_offers($db)['ADMIN']) && !isset(signup_offers($db)['SUPER']['price']['SEVAI']));
	$form = array('name' => 'New Person', 'phone' => '9000000055', 'place' => 'Chennai', 'category' => 'OUTSIDER', 'packages' => array('PAID'), 'utr' => '555555555555', 'amount' => '1');
	check('bad device key refused', signup_submit($db, 'x', $form)['error'] === 'device');
	check('committee category refused', signup_submit($db, 'newdevice0001', array('category' => 'SEVAI') + $form)['error'] === 'category');
	check('admin package refused', signup_submit($db, 'newdevice0001', array('packages' => array('ADMIN')) + $form)['error'] === 'package');
	check('registered number refused', signup_submit($db, 'newdevice0001', array('phone' => '9000000009') + $form)['error'] === 'registered');
	check('used payment refused', signup_submit($db, 'newdevice0001', array('utr' => '123456789012') + $form)['error'] === 'used');
	$new = signup_submit($db, 'newdevice0001', $form);
	check('price comes from the server', isset($new['id']) && signup_last($db, 'newdevice0001')['amount'] == 4200);
	check('no user before approval', !signup_registered($db, 'newdevice0001'));
	check('one request per phone', signup_submit($db, 'newdevice0002', array('utr' => '666666666666') + $form)['error'] === 'waiting');
	check('a renewal cannot reuse the reference', upi_submit($db, $id, '555555555555')['error'] !== null);
	check('rejected sign-up can be sent again', signup_reject($db, $new['id'], 'not found', '900') && isset(($new = signup_submit($db, 'newdevice0001', $form))['id']));
	$ok = signup_approve($db, $new['id'], '900', 'SUPER');
	$joined = biz_q($db, "SELECT u.user_type, t.expiry_date FROM user u JOIN user_trial t ON t.imei=u.imei WHERE u.imei='newdevice0001'");
	check('approval creates the member for a year', isset($ok['id']) && $joined[0]['user_type'] === 'PAID' && $joined[0]['expiry_date'] === date('Y-m-d', strtotime('+365 days')));
	check('second tap creates nothing', isset(signup_approve($db, $new['id'], '900', 'SUPER')['error']));
	// birth details typed into the guide
	require_once 'includes/personal_guide.php';
	foreach (array('birth_chart', 'world_cities') as $table) $db->query("CREATE TABLE $table LIKE `$sourceName`.`$table`");
	$db->query("INSERT INTO world_cities SELECT * FROM `$sourceName`.world_cities WHERE Place='Chennai' AND TZ='Asia/Kolkata' LIMIT 1");
	$typed = array('sex' => 'Female', 'date' => '1990-04-15', 'time' => '06:30', 'place' => 'Chennai|Asia/Kolkata|India');
	check('unlisted place refused', pg_typed_birth($db, array('place' => 'Nowhere|Asia/Kolkata') + $typed)['error'] === 'place');
	check('future date refused', pg_typed_birth($db, array('date' => '2999-01-01') + $typed)['error'] === 'date');
	check('typed details read like a chart', pg_typed_birth($db, $typed)['chart']['time'] === '06:30:00');
	check('typed details are not saved', biz_q($db, 'SELECT COUNT(*) n FROM birth_chart')[0]['n'] == 0);
	if (getenv('BIZ_KEEP_DB')) echo "test database kept\n";
} finally {
	if (!getenv('BIZ_KEEP_DB')) $db->query('DROP DATABASE ' . TEST_DB);
}
echo $failures ? "business.test.php: $failures FAILED\n" : "business.test.php: all passed\n";
exit($failures ? 1 : 0);
