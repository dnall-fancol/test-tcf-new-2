<?php

require_once('../includes/config.inc.php');

try {
	$db = Zend_Db::factory('Pdo_Mysql', $dbCardFactoryParams);
	$db->query("SET NAMES 'utf8'");
	$db->query("SET CHARACTER SET 'utf8'");
	Zend_Db_Table_Abstract::setDefaultAdapter($db);

	$queryFind = "SHOW FULL PROCESSLIST";

	$result = $db->query($queryFind)->fetchAll();

	// print_r($result);

	foreach ($result as $row) {
		if (trim($row['Info']) == "SELECT * FROM composition_data_records") {
			$queryKill = "KILL " . $row['Id'];

			echo $queryKill . "\n";

			$db->query($queryKill);
		}
	}


} catch (Exception $e) {
	error_log($e);
	throw($e);	
}
