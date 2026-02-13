<?php

require_once('../includes/config.inc.php');

$record_id = (isset($_REQUEST['record_id']) && !empty($_REQUEST['record_id'])) ? mysql_real_escape_string($_REQUEST['record_id']) : exit('Need record_id');
$version = (isset($_REQUEST['version']) && !empty($_REQUEST['version'])) ? mysql_real_escape_string($_REQUEST['version']) : exit('Need version');

$res = mysql_query("SELECT image_file FROM cumulus_image_version_thumbnails
                    WHERE RECORD_ID={$record_id} AND version_number={$version}");

header('Pragma: no-cache');
header('Content-type: image/jpeg');

if(mysql_num_rows($res) > 0) {
    $row = mysql_fetch_assoc($res);
    echo $row['image_file'];
} else {
    echo file_get_contents('../images/imageNotFound.jpg');
}

?>