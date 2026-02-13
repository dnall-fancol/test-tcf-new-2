<?php


//check for necessary indexes and rebuild if needed
function buildIndex($dbName, $tableName, $columnName, $indexName, $indexLength = null)
{
	$doBuild = false;

	$stmt = Zend_Registry::get('dbCardFactory')->query("SHOW INDEX FROM `" . $dbName . "`.`" . $tableName . "` 
														FROM " . $dbName . "  
														WHERE Key_name = '" . $indexName . "'");
	
	$rows = $stmt->fetchAll();

	if (count($rows))
	{
		$row = $rows[0];
		
		if ($row['Column_name'] != $columnName)
		{
			Zend_Registry::get('dbCardFactory')->query("ALTER TABLE `" . $dbName . "`.`" 
													   . $tableName . "` DROP INDEX " . $indexName);
			$doBuild = true;
		}
	}
	else
	{
		$doBuild = true;
	}
	
	//create idx_namenoext if it doesn't exist
	if ($doBuild)
	{
		set_time_limit(600);
		
		$query = "ALTER TABLE `" . $dbName . "`.`" . $tableName . "`
										ADD INDEX  `" . $indexName . "` (  `" 
										. $columnName 
										. "`"; //to be continued below...
		if (!is_null($indexLength))
		{
			$query .= "( " . $indexLength . " )";
		}				
						
		$query .= ")";
	
		$stmt = Zend_Registry::get('dbCardFactory')->query($query);
	}
}



?>