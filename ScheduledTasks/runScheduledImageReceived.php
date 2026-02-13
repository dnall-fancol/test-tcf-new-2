<?php

/*$image_received_status_file = 'image_received_status_file.txt';
if(!file_exists($image_received_status_file)) {
    fopen($image_received_status_file, "w");
    include("../DataTools/updateCardImageReceivedStatus.php");
    unlink($image_received_status_file);
}*/

include_once("../DataTools/updateCardImageReceivedStatus.php");

?>