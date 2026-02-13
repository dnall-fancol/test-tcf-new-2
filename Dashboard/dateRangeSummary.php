<?php
require_once('../includes/config.inc.php');

if(!empty($_GET['from_date']) && !empty($_GET['to_date'])) {
    $from_date = $_GET['from_date'];
    $to_date = $_GET['to_date'];
} else {
    $from_date = '2012-01-01';
    $to_date = '2012-06-30';
}

$from_stamp = strtotime($from_date);
$to_stamp = strtotime($to_date);
$from_date = date('Y-m-d', $from_stamp);
$to_date = date('Y-m-d', $to_stamp);

echo "
    <form method='get' action=''>
    <label>From</label><input type='text' name='from_date' value='{$from_date}'/>
    <label>To</label><input type='text' name='to_date' value='{$to_date}'/>
    <input type='submit' value='Submit'/>
    </form>
";

echo "Data between {$from_date} & {$to_date}";
echo "<br/><br/>";

$res_num_impos_published = mysql_query("
	SELECT ps.id
	FROM proof_sets ps
	INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
	WHERE
		pst.name = 'imposed'
		AND ps.date_published >= STR_TO_DATE('{$from_date}', '%Y-%m-%d')
		AND ps.date_published <= STR_TO_DATE('{$to_date}', '%Y-%m-%d')
");

echo "Number of imposed proofsets published: ".number_format(mysql_num_rows($res_num_impos_published));
echo "<br/><br/>";

$res_num_annotations_entered = mysql_query("
	SELECT pspa.id
	FROM proof_set_page_annotations pspa
	WHERE
		pspa.is_system = 0
		AND pspa.dt_added >= STR_TO_DATE('{$from_date}', '%Y-%m-%d')
		AND pspa.dt_added <= STR_TO_DATE('{$to_date}', '%Y-%m-%d')
");

echo "Number of annotations entered (non-system generated): ".number_format(mysql_num_rows($res_num_annotations_entered));
echo "<br/><br/>";

$res_num_cps_published = mysql_query("
	SELECT psp.id
	FROM proof_set_pages psp
	INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
	WHERE
		psp.is_blank = 0
		AND ps.licensor_num = 0
		AND ps.robot_round_letter = ''
		AND ps.date_published >= STR_TO_DATE('{$from_date}', '%Y-%m-%d')
		AND ps.date_published <= STR_TO_DATE('{$to_date}', '%Y-%m-%d')
");

echo "Number of CPS published (total number of CPS shown in a proof set [non-robot and non-licensor generated]): ".number_format(mysql_num_rows($res_num_cps_published));
echo "<br/><br/>";
