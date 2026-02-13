<?php

require_once('../includes/config.inc.php');

$sql = "update card_images set locked_for_retouching = 0 where id in 
		(815842,815843,815844,815845,815846,815847,815848,815849,815850,815851,815852,815853,815854,815855,815856,815857,815858,815859,815860,815861,815862,815863,815864,815865,815866,815867,815868,815869,815870,815871,819461,819462,819463)";
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Unlock Test Images</title>
</head>
<body>
<?php
try {
	$stmt = $dbCardFactory->query($sql);
	// var_dump($stmt);
	echo "Done!";
} catch (Exception $e) {
	echo $e->getMessage();
}
?>	
</body>
</html>
