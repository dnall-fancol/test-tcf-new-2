<?php
/*
// db connect
// get files for specific project
// get history field, asset name field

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

while($record = mysql_fetch_assoc($records)) {
	// get the history for each record from new lines and put into array
	// get the notes from the tabs and put into array

	// iterate through the notes individually and filter them into their arrays depending on their action types
 	
	foreach($notes as $note) {
		if(strpos($note, "no_notes") !== false && $checkout_user !== "cumulus") {
			$files_no_value[$file_name][] = ;
		} else {
			if(strpos($note, "NEW:L") !== false) {
				$files_new[$file_name][] = ;
			} else if(strpos($note, "REP:L") !== false) {
				$files_replacement[$file_name][] = ;
			} else if (strpos($note, "RT:L") !== false) {
				$files_level[$level]['RT'][] = $file_name;
				$files_retouched[$file_name][] = ;
			} else if(strpos($note, "CX:L") !== false) {
				$files_level[$level]['CX'][] = $file_name;
				$files_correction[$file_name][] = ;
			} else if(strpos($note, "SGN:L") !== false) {
				$files_level[$level]['SGN'][] = $file_name;
				$files_signature[$file_name][] = ;
			} else if(strpos($note, "SE:L") !== false) {
				$files_level[$level]['SE'][] = $file_name;
				$files_special[$file_name][] = ;
			} else if(strpos($note, "PIP:L") !== false) {
				$files_pip[$file_name][] = ;
			} else if(strpos($note, "PU:L") !== false) {
				// two types of pickups RM - retouch mater and PIP
				if(strpos($note, "PIP") !== false) {
					$files_pickup_pip[$file_name][] = ;
				} else if(strpos($note, "RM") !== false) {
					$files_pickup_rm[$file_name][] = ;
				}
			} else {
				// nothing useful found in the notes
			}
		}
	}
	
	foreach($files_level as $level) {
		foreach($level as $ ) {
			
		}
	}
}
*/

?>