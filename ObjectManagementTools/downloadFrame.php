<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.FrameHelper.php');
require_once('../includes/function.CreateZip.php');

ini_set('zlib.output_compression', 'Off');

$frame_name = $_REQUEST['frame_name'];
$frame_name_remove_ext = str_replace(array('.png', '.PNG'), '', $frame_name);
$project_code = $_REQUEST['project_code'];

$frame_to_zip_location = "../CropsterFrames/{$project_code}/{$frame_name}";

if(!file_exists($frame_to_zip_location))
	die('Requested frame cannot be found.');

$frames_to_also_zip = FrameHelper::get_files_to_be_picked_up_along_with_frame
(
	str_replace('_FRAME', '', $frame_name_remove_ext), $project_code
);

$files_to_zip = array();
$files_to_zip[] = $frame_to_zip_location;

foreach($frames_to_also_zip as $frame_to_zip)
{
	$files_to_zip[] = "../CropsterFrames/{$project_code}/{$frame_to_zip['old']}";
}

$files_to_zip = array_unique($files_to_zip);
$frame_name_for_location = preg_replace("/[^a-zA-Z0-9\s_]/", "", $frame_name_remove_ext);
$zip_download_location = "frameDownloadTemporaryStorage/{$frame_name_for_location}_".strtotime('now').rand(0, 10).".zip";
$zip_result = CreateZip($files_to_zip, $zip_download_location, true);

if($zip_result)
{
	header("Pragma: public");
	header("Expires: 0");
	header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
	header("Cache-Control: public");
	header("Content-Description: File Transfer");
	header("Content-type: application/zip");
	header("Content-Disposition: attachment; filename=\"".$frame_name_for_location.".zip"."\"");
	header("Content-Transfer-Encoding: binary");
	header("Content-Length: ".filesize($zip_download_location));

	@readfile($zip_download_location);
	unlink($zip_download_location);
}
else
{
	die('Zip file could not be generated. Please try again or contact dev.');
}

?>