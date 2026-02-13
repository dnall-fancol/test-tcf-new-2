<?php

die('This script is not yet ready for production.');

require_once('../includes/config.inc.php');
require_once('../includes/class.CumulusAssetRecords.php');

//build cumulus_mirror_topps_production indexes
buildCumulusMirrorIndex('cumulus_mirror_topps_production', 'NameNoExt', 'idx_namenoext', 20);
buildCumulusMirrorIndex('cumulus_mirror_topps_production', 'FileFormat', 'idx_fileformat', 20);
buildCumulusMirrorIndex('cumulus_mirror_topps_production', 'originals', 'idx_originals');
buildCumulusMirrorIndex('cumulus_mirror_topps_production', 'DetailsCollector', 'idx_detailscollector', 50);

function buildCumulusMirrorIndex($dbname, $columnName, $indexName, $indexLength = null)
{
	$doBuild = false;

	$table = new CumulusAssetRecords($dbname);
	//check for idx_namenoext
	$stmt = $table->getAdapter()->query("SHOW INDEX FROM `" . $dbname . "`.`cudbm_assetrecords` 
										FROM " . $dbname . "  
										WHERE Key_name = '" . $indexName . "'");
	
	$rows = $stmt->fetchAll();

	if (count($rows))
	{
		$row = $rows[0];
		
		if ($row['Column_name'] != $table->getColumnName($columnName))
		{
			$table->getAdapter()->query("ALTER TABLE `" . $dbname . "`.`cudbm_assetrecords` DROP INDEX " . $indexName);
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
		
		$query = "ALTER TABLE `" . $dbname . "`.`cudbm_assetrecords`
										ADD INDEX  `" . $indexName . "` (  `" 
										. $table->getColumnName($columnName) 
										. "`"; //to be continued below...
		if (!is_null($indexLength))
		{
			$query .= "( " . $indexLength . " )";
		}				
						
		$query .= ")";

		$stmt = $table->getAdapter()->query($query);
	}
}



?>