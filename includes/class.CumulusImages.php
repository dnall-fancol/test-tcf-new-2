<?php

set_time_limit(0);
ini_set("memory_limit", "1G");
ini_set("max_execution_time", "0");

require_once('config.inc.php');

$projects = mysql_query("SELECT id, code FROM projects WHERE active='1'");

$cumulus_columns = Array();
$get_cumulus_columns_res = mysql_query("SELECT
											DATA_TABLE_COL, NAME
										FROM
											cumulus_mirror_topps_production.cudbm_lay_assetrecords
										WHERE
											NAME IN ('AssetName', 'Topps Project Name', 'Version History')");
						
while($row = mysql_fetch_assoc($get_cumulus_columns_res)) {
	$cumulus_columns[$row['NAME']] = $row['DATA_TABLE_COL'];
}

while($project = mysql_fetch_assoc($projects)) {
	$get_cumulus_records_res = mysql_query("SELECT
												{$cumulus_columns['AssetName']},
												{$cumulus_columns['Version History']}
											FROM
												cumulus_mirror_topps_production.cudbm_assetrecords
											WHERE
												{$cumulus_columns['Topps Project Name']}='{$project['code']}'");
	$files_new = Array();
	$files_replacement = Array();
	$files_retouched = Array();
	$files_pickup_pip = Array();
	$files_pickup_rm = Array();
	$files_correction = Array();
	$files_signature = Array();
	$files_special = Array();
	$files_pip = Array();
	$files_no_value = Array();
	$files_level = Array();

	while($record = mysql_fetch_assoc($get_cumulus_records_res)) {
		$history_rows = explode("\n", $record[$cumulus_columns['Version History']]);
        $file_name = $record[$cumulus_columns['AssetName']];
 	
		foreach($history_rows as $history_row) {
            $notes = explode("\t", $history_row);
            if(empty($notes[3])) { continue; } // entry is not well formed
            $note = trim($notes[3]);
            $user = trim($notes[2]);
            preg_match("/:L(.*):/", $note, $matches);
            $level = empty($matches[1]) ? 1 : $matches[1];
			if($user === "cumulus" && strpos($note, "no_notes") !== false) {
				$files_no_value[$file_name][] = $file_name;
			} else {
				if(strpos($note, "NEW:L") !== false) {
					$files_new[$file_name][] = $file_name;
				} else if(strpos($note, "REP:L") !== false) {
					$files_replacement[$file_name][] = $file_name;
				} else if (strpos($note, "RT:L") !== false) {
					$files_level[$level]['RT'][] = $file_name;
					$files_retouched[$file_name][] = $file_name;
				} else if(strpos($note, "CX:L") !== false) {
					$files_level[$level]['CX'][] = $file_name;
					$files_correction[$file_name][] = $file_name;
				} else if(strpos($note, "SGN:L") !== false) {
					$files_level[$level]['SGN'][] = $file_name;
					$files_signature[$file_name][] = $file_name;
				} else if(strpos($note, "SE:L") !== false) {
					$files_level[$level]['SE'][] = $file_name;
					$files_special[$file_name][] = $file_name;
				} else if(strpos($note, "PIP:L") !== false) {
					$files_pip[$file_name][] = $file_name;
				} else if(strpos($note, "PU:L") !== false) {
					// two types of pickups RM - retouch mater and PIP
					if(strpos($note, "PIP") !== false) {
						$files_pickup_pip[$file_name][] = $file_name;
					} else if(strpos($note, "RM") !== false) {
						$files_pickup_rm[$file_name][] = $file_name;
					}
				} else {
					// nothing useful found in the notes
				}
			}
		}
	
		/*foreach($files_level as $level) {
			foreach($level as $type_name => $type) {
			    foreach($type as $f_name) {
                    echo "{$type_name} :: {$f_name} <br/>";
                }
			}
		}*/
	}
    echo "Project: {$project['code']} <br/>";
    echo "Total records: " . mysql_num_rows($get_cumulus_records_res) . " <br/>";
    echo "No value: " . count($files_no_value) . " <br/>";
    echo "New: " . count($files_new) . " <br/>";
    echo "Replacements: " . count($files_replacement) . " <br/>";
    echo "Retouched: " . count($files_retouched) . " <br/>";
    echo "Corrections: " . count($files_correction) . " <br/>";
    echo "Signatures: " . count($files_signature) . " <br/>";
    echo "Specials: " . count($files_special) . " <br/>";
    echo "PIPs: " . count($files_pip) . " <br/>";
    echo "PU PIP: " . count($files_pickup_pip) . " <br/>";
    echo "PU RM: " . count($files_pickup_rm) . " <br/><br/>";
    echo "<br/><br/>";
}

?>