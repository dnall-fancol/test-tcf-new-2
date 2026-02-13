<?php

require_once('../includes/config.inc.php');

if(isset($_REQUEST['user']) && !empty($_REQUEST['user']))
    $u = trim($_REQUEST['user']);
else
    $u = '';

if(isset($_REQUEST['image_name']) && !empty($_REQUEST['image_name']))
    $i = trim($_REQUEST['image_name']);
else
    exit('No image name provided.');

if(empty($i)) exit('No image name provided.');

$images_in_req = explode('|', $i);
$user_req = mysql_real_escape_string($u);

foreach($images_in_req as $ii) {
    $image_req = mysql_real_escape_string(trim($ii));

    $res_chk = mysql_query("SELECT * FROM replacement_image_create_robot_api_hits
                            WHERE
                                has_flowed = 0
                                AND image_name = '{$image_req}'");

    if(mysql_num_rows($res_chk)) {
        $row_chk = mysql_fetch_assoc($res_chk);

        mysql_query("UPDATE replacement_image_create_robot_api_hits
                     SET
                         `user` = '{$user_req}',
                         dt_insert = NOW()
                     WHERE id = {$row_chk['id']}");
    } else {
        mysql_query("INSERT INTO replacement_image_create_robot_api_hits
                     SET
                        image_name = '{$image_req}',
                        `user` = '{$user_req}'");
    }
}

?>