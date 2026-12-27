<?php
/**
 * Standalone logic tests for how short addresses are made from text (modules/formulize/class/urlAddresses.php).
 * No database and no dependencies:
 *   php tests/url_address_test.php
 */
define('XOOPS_ROOT_PATH', sys_get_temp_dir().'/formulize_url_address_test');
@mkdir(XOOPS_ROOT_PATH.'/modules/formulize/class', 0777, true);
file_put_contents(XOOPS_ROOT_PATH.'/modules/formulize/class/data.php', '<?php'); // not needed to make addresses
require dirname(__DIR__).'/modules/formulize/class/urlAddresses.php';

$cases = array(
	'Delaram (Dela) Farzanfar' => 'delaram-farzanfar',
	'Tora Fougner-Økland' => 'tora-fougner-okland',
	'Aslak Heika Hætta Bjørn' => 'aslak-heika-haetta-bjorn',
	'Xavier Foccroulle Ménard' => 'xavier-foccroulle-menard',
	'L’Ashante Henry' => 'lashante-henry',
	'Richard O&#039;Hagan' => 'richard-ohagan',
	'E. Stefan Kehlenbach' => 'e-stefan-kehlenbach',
	'The Case For Kyoto According To The 5 Cs: Competitiveness, Consultations, Credibility, Commitment And Consistency' => 'the-case-for-kyoto-according-to-the-5-cs-competitiveness',
	'2026-01-27' => '2026-01-27',
	'2001' => 'n-2001',
	'(Untitled)' => 'untitled',
	'  <b>Tom</b> &amp; Jerry  ' => 'tom-jerry',
	'?!' => '',
);

$failed = 0;
foreach($cases as $text => $expected) {
	$got = formulizeUrlAddressesHandler::makeAddress($text);
	if($got !== $expected) {
		$failed++;
		echo "FAIL: '$text' gave '$got', expected '$expected'\n";
	}
}
echo count($cases) - $failed, " of ", count($cases), " passed\n";
exit($failed ? 1 : 0);
