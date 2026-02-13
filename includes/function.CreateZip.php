<?php

function CreateZip($files = array(), $destination = '', $overwrite = false,
	$distill_subdirectories = true) {
	if(file_exists($destination) && !$overwrite) { return false; }
	$valid_files = array();
	if(is_array($files)) {
		foreach($files as $file) {
			if(file_exists($file)) {
				$valid_files[] = $file;
			}
		}
	}

	if(count($valid_files)) {
		$zip = new ZipArchive();
		if($zip->open($destination, $overwrite ? ZIPARCHIVE::OVERWRITE : ZIPARCHIVE::CREATE) !== true) {
			return false;
		}

		foreach($valid_files as $file) {
			if ($distill_subdirectories) {
				$zip->addFile($file, basename($file) );
			} else {
				$zip->addFile($file, $file);
			}
		}

		$zip->close();
		return file_exists($destination);
	} else {
		return false;
	}
}

?>