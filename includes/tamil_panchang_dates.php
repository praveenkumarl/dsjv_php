<?php

function tpp_is_thaniya_naal($tamilMonth, $tamilDay)
{
	$thaniyaDates = array(
		'சித்திரை' => array(3, 20),
		'வைகாசி' => array(9, 22),
		'ஆனி' => array(8, 22),
		'ஆடி' => array(7, 20),
		'ஆவணி' => array(7, 18),
		'புரட்டாசி' => array(9, 26),
		'ஐப்பசி' => array(8, 19),
		'கார்த்திகை' => array(8, 14),
		'மார்கழி' => array(8, 26),
		'தை' => array(8, 15),
		'மாசி' => array(15, 24),
		'பங்குனி' => array(18, 24)
	);

	return isset($thaniyaDates[$tamilMonth])
		&& in_array((int)$tamilDay, $thaniyaDates[$tamilMonth], true);
}

function tpp_is_kari_naal($tamilMonth, $tamilDay)
{
	$kariDates = array(
		'சித்திரை' => array(6, 15),
		'வைகாசி' => array(7, 16, 17),
		'ஆனி' => array(1, 6),
		'ஆடி' => array(2, 10, 20),
		'ஆவணி' => array(2, 9, 28),
		'புரட்டாசி' => array(16, 29),
		'ஐப்பசி' => array(6, 20),
		'கார்த்திகை' => array(1, 10, 17),
		'மார்கழி' => array(6, 9, 11),
		'தை' => array(1, 2, 3, 11, 17),
		'மாசி' => array(15, 16, 17),
		'பங்குனி' => array(6, 15, 19)
	);

	return isset($kariDates[$tamilMonth])
		&& in_array((int)$tamilDay, $kariDates[$tamilMonth], true);
}
