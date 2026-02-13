<?php

exit(); // no longer using this script
set_time_limit(3000);
ini_set("memory_limit","200M");
$test = false;

if(!$test)
{
	// get all the active projects and put them into an array
	$conn = mysql_connect('10.224.160.21', 'rexuser', 'rex3dogs');
	$db = mysql_select_db('topps_card_factory', $conn);
	$res = mysql_query("SELECT id, code FROM projects");
	$projects = Array();
	$i = 0;
	while($row = mysql_fetch_assoc($res))
	{
		$projects[$i]['id'] = $row['id'];
		$projects[$i]['code'] = $row['code'];
		$i++;
	}

	mysql_close($conn);
}
// connect to the cumulus mirror
$conn = mysql_connect('10.224.160.21', 'rexuser', 'rex3dogs');
$db = mysql_select_db('cumulus_mirror_topps_production', $conn);

class CumulusImageInfo
{
	public $columnMap = Array();
	public $project;
	public $level1 = 0; 
	public $level2 = 0; 
	public $level3 = 0; 
	public $level4 = 0;
	public $pickups = 0;
	public $totalImagesWithReplacements = 0;
	public $filteredLevelArr = Array();
	public $allRecordsArr = Array();
	public $totalImages = 0;
	public $incomingFiles = 0;
							
	public function __construct($project)
	{
		$this->project = $project;
		$this->getRequiredColumnNames();
		$this->getProjectRecords();
		$this->parseTheFilteredSet();
		$this->parseTheAllSet();
		$this->incomingFiles = $this->totalImages - $this->pickups;
	}
	
	public function getRequiredColumnNames()
	{
		// get the temporary names of the columns we will need
		$res = mysql_query("SELECT
								DATA_TABLE_COL, NAME
							FROM
								cudbm_lay_assetrecords
							WHERE
								NAME IN ('AssetName', 'Component Name', 
										'NameNoExt', 'DetailsCollector', 
										'Subset Name', 'Topps Project Name', 
										'Version History')");
								
		while($row = mysql_fetch_assoc($res))
		{
			$this->columnMap[$row['NAME']] = $row['DATA_TABLE_COL'];
		}
		
		mysql_free_result($res);
		
		$res = mysql_query("SELECT
								MTAB_NAME
							FROM
								cudbm_name_map
							WHERE
								CTAB_NAME='AssetRecords/{ad41f957-5541-4555-9848-260c2803728c}'
							LIMIT 1");
							
		$row = mysql_fetch_assoc($res);
		$this->columnMap['MTAB_NAME'] = $row['MTAB_NAME'];
		
		mysql_free_result($res);
		
		$res = mysql_query("SELECT
								DATA_TABLE_COL, NAME
							FROM
								cudbm_lay_tab_{$this->columnMap['MTAB_NAME']}
							WHERE
								NAME IN ('Level', 'Username', 'Host Item ID', 'Notes')");
							
		while($row = mysql_fetch_assoc($res))
		{
			$this->columnMap[$row['NAME']] = $row['DATA_TABLE_COL'];
		}
		
		mysql_free_result($res);
	}
	
	public function getProjectRecords()
	{
		// get all the records from the project
		$res = mysql_query("SELECT
								asset.RECORD_ID AS id,
								tab.{$this->columnMap['Level']} AS level,
								asset.{$this->columnMap['Version History']} AS version_history,
								tab.{$this->columnMap['Notes']} AS notes
							FROM
								cudbm_assetrecords AS asset
							INNER JOIN
								cudbm_tab_{$this->columnMap['MTAB_NAME']} AS tab
								   ON asset.RECORD_ID = tab.{$this->columnMap['Host Item ID']} 
							WHERE
								asset.{$this->columnMap['Topps Project Name']}='{$this->project['code']}'
							ORDER BY 
								asset.RECORD_ID ASC");
		
		while($row = mysql_fetch_assoc($res))
		{   
			// Get count of images in the different levels
			// when calculating levels & replacements we only want the records not piped and the highest level per record
			// the 'filtered' array.. record only the highest level
			if(strpos(strtolower($row['notes']), 'pip') === false)
			{
				if(!array_key_exists($row['id'], $this->filteredLevelArr))
				{
					$this->filteredLevelArr[$row['id']]['level'] = $row['level'];
					$this->filteredLevelArr[$row['id']]['version_history'] = $row['version_history'];
				}
				else if($row['level'] > $this->filteredLevelArr[$row['id']]['level'])
				{
					$this->filteredLevelArr[$row['id']]['level'] = $row['level'];
					$this->filteredLevelArr[$row['id']]['version_history'] = $row['version_history'];
				}
			}
			
			$this->totalImages++;
		}
		
		mysql_free_result($res);
		
		$res = mysql_query("SELECT
								asset.RECORD_ID AS id,
								asset.{$this->columnMap['Version History']} AS version_history
							FROM
								cudbm_assetrecords AS asset
							WHERE
								asset.{$this->columnMap['Topps Project Name']}='{$this->project['code']}'
							ORDER BY 
								asset.RECORD_ID ASC");
		
		while($row = mysql_fetch_assoc($res))
		{   
			// when calculating pickups we need all the records regardless of pip and levels?
			$this->allRecordsArr[$row['id']]['version_history'] = $row['version_history'];
		}
		
		mysql_free_result($res);
	}
	
	public function parseTheFilteredSet()
	{
		foreach($this->filteredLevelArr as $record_id => $val)
		{
			$this->incrementLevel($record_id);
			$this->filteredLevelArr[$record_id]['version_history_arr'] = $this->getVersionDetails($this->filteredLevelArr[$record_id]);
			$this->getNumEventsInVersionHistory($this->filteredLevelArr[$record_id]['version_history_arr'], 'replace');
		}
	}
	
	public function parseTheAllSet()
	{
		foreach($this->allRecordsArr as $record_id => $val)
		{
			$this->allRecordsArr[$record_id]['version_history_arr'] = $this->getVersionDetails($this->allRecordsArr[$record_id]);
			$this->getNumEventsInVersionHistory($this->allRecordsArr[$record_id]['version_history_arr'], 'pickup');
		}
	}
	// search each version history event for a specific string
	public function getNumEventsInVersionHistory($versionHistoryArr, $eventType)
	{
		$eventsFound = 0;
		foreach($versionHistoryArr as $key => $val)
		{
			foreach($versionHistoryArr[$key] as $versionKey => $versionVal)
			{
				if(strpos(strtolower($versionVal), strtolower($eventType)) !== false)
				{
					if($eventType == 'pickup') { $this->pickups++; return; }
					$eventsFound++;
				}
			}
		}
		
		if($eventType == 'pickup')
			$this->pickups += $eventsFound;
		else if($eventType == 'replace' || $eventType == 'replacement')
			$this->totalImagesWithReplacements += $eventsFound;
	}
	// each record id can only have one level
	// only the highest level is recorded
	public function incrementLevel($record_id)
	{
		if($this->filteredLevelArr[$record_id]['level'] == 0)
		{
			$this->level1++;
		}
		else if($this->filteredLevelArr[$record_id]['level'] == 1)
		{
			$this->level2++;
		}
		else if($this->filteredLevelArr[$record_id]['level'] == 2)
		{
			$this->level3++;
		}
		else if($this->filteredLevelArr[$record_id]['level'] == 3)
		{
			$this->level4++;
		}
	}
	// take the version history column and break each line into an array
	// each line is an event
	public function getVersionDetails($recordArr)
	{
		$versionHistoriesArr = explode("\n", $recordArr['version_history']);
		
		foreach($versionHistoriesArr as $key => $val)
		{
			if(!empty($val))
				$versionHistoriesArrAllSplit[] = explode("\t", $versionHistoriesArr[$key]);
		}
		
		return $versionHistoriesArrAllSplit;
	}
}

if($test)
{
	/*
		USE THIS TO SEE NUMBERS FOR A SPECIFIC SUBSET.. NO NEW DATA IS GENERATED.
		ONLY FOR TESTING IN BROWSER
	*/
	$projectCodeToSearch = '10GRFB';
	$cumulusImageInfo = new CumulusImageInfo(Array('code' => $projectCodeToSearch));
	echo "Project: " . $projectCodeToSearch . "<br/>";
	echo "Level1: " . $cumulusImageInfo->level1 . "<br/>";
	echo "Level2: " . $cumulusImageInfo->level2 . "<br/>";
	echo "Level3: " . $cumulusImageInfo->level3 . "<br/>";
	echo "Level4: " . $cumulusImageInfo->level4 . "<br/>";
	echo "Pickups: " . $cumulusImageInfo->pickups . "<br/>";
	echo "Replacements: " . $cumulusImageInfo->totalImagesWithReplacements . "<br/>";
	echo "Total Images: " . $cumulusImageInfo->totalImages . "<br/>";
	echo "Incoming Files: " . $cumulusImageInfo->incomingFiles . "<br/>";

	echo "<pre>";
	print_r($cumulusImageInfo->columnMap);
	echo "</pre>";
}
else 
{
	/* NEW DATA IS GENERATED */
	
	// upload the data for all projects to the database cache
	$cumulusImageInfoArr = Array();

	foreach($projects as $project)
	{
		$cumulusImageInfoArr[] = new CumulusImageInfo($project);
	}
	
	mysql_close($conn);
	$conn = mysql_connect('10.224.160.21', 'rexuser', 'rex3dogs');
	$db = mysql_select_db('topps_card_factory', $conn);

	foreach($cumulusImageInfoArr as $key => $var)
	{
		$res = mysql_query("SELECT * FROM project_status WHERE project_code='{$cumulusImageInfoArr[$key]->project['code']}' LIMIT 1");
		if(mysql_num_rows($res) > 0)
		{	// if the new level has dropped and is a 1 or 0 we can assume that the project has been archived
			$currentProjectStatus = mysql_fetch_assoc($res);
			if($currentProjectStatus['level1'] > $cumulusImageInfoArr[$key]->level1 
				&& $currentProjectStatus['replacements'] > $cumulusImageInfoArr[$key]->totalImagesWithReplacements
				&& $cumulusImageInfoArr[$key]->level1 < 2
				&& $cumulusImageInfoArr[$key]->totalImagesWithReplacements < 2)
			{
				continue;
			}
		}
		
		mysql_query("UPDATE project_status 
		 SET level1='{$cumulusImageInfoArr[$key]->level1}', level2='{$cumulusImageInfoArr[$key]->level2}',
		 	 level3='{$cumulusImageInfoArr[$key]->level3}', level4='{$cumulusImageInfoArr[$key]->level4}',
			 replacements='{$cumulusImageInfoArr[$key]->totalImagesWithReplacements}',
			 pickups='{$cumulusImageInfoArr[$key]->pickups}', incoming_files='{$cumulusImageInfoArr[$key]->incomingFiles}'
		 WHERE project_code='{$cumulusImageInfoArr[$key]->project['code']}'");
	}
}

?>