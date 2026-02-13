<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.ProofSets.php');
require_once('../includes/class.Projects.php');
require_once('../ProofReviewCenter/class.CardPanelSide.php');
require_once('../ProofReviewCenter/class.AnnotationEntries.php');
require_once('../Dashboard/class.CardImagesNoZ.php');
require_once('Zend/Mail.php');
require_once('Zend/Mail/Transport/Smtp.php');

$psT = new ProofSets();
$projectsClass = new Projects();

$res_last_activity = mysql_query("SELECT id
                                  FROM replacement_image_create_robot_api_hits
                                  WHERE
                                      has_flowed = 0
                                      AND dt_insert BETWEEN DATE_SUB(NOW() , INTERVAL 5 MINUTE) AND NOW()
                                  LIMIT 1");

if(mysql_num_rows($res_last_activity) > 0)
    die('Only execute if 5 minutes have gone by with no activity.');

$res_get_hits = mysql_query("SELECT * FROM replacement_image_create_robot_api_hits
                             WHERE has_flowed = 0");

$project_images = array();
$default_cumulus_user = array(
    'id'=>0,
    'username'=>'Cumulus',
    'first_name'=>'Cumulus',
    'last_name'=>'System',
    'email'=>'assets@rex3.com',
    'company'=>'Rex'
);

while($hit_row = mysql_fetch_assoc($res_get_hits)) {
    mysql_query("UPDATE replacement_image_create_robot_api_hits SET has_flowed = 1 WHERE id = {$hit_row['id']}");
    if(empty($hit_row['image_name'])) continue;

    $hit_row['project'] = substr($hit_row['image_name'], 0, 6);

    if(!empty($hit_row['user'])) {
        $user_r = mysql_query("SELECT * FROM users WHERE username='{$hit_row['user']}'");
        $hit_row['user_submitting'] = mysql_fetch_assoc($user_r);

        if(!$hit_row['user_submitting'])
            $hit_row['user_submitting'] = $default_cumulus_user;
    } else {
        $hit_row['user_submitting'] = $default_cumulus_user;
    }

    $project_images["{$hit_row['project']}_{$hit_row['user_submitting']['username']}"]['user'] = $hit_row['user_submitting'];
    $project_images["{$hit_row['project']}_{$hit_row['user_submitting']['username']}"]['hits'][] = $hit_row;
}

foreach($project_images as $pi) {
    $card_panel_sides = array();
    $projects_in_request = array();
    $images_that_pu_replaced_image = array();
    $projects_cache = array();
    $project_id_last = null;

    $GLOBALS["user_submitting"] = $pi['user'];
    $user_submitting = $pi['user'];
    $images = $pi['hits'];

    foreach($images as $hit_row) {
        $image = $hit_row['image_name'];
        $image = trim($image);
        $project_code = substr($image, 0, 6);
        $topps_card_id = substr($image, 7, 4);
        $panel_code = substr($image, 11, 1);
        $panel_side = substr($image, 12, 1);
        $image_position = substr($image, 13, 1);

        if(strlen($project_code) != 6 || strlen($topps_card_id) != 4 || strlen($panel_code) != 1 || strlen($panel_side) != 1) {
            echo "{$image} does not appear to be properly formatted.";
            continue;
        }

        $res_image_check = mysql_query("SELECT id FROM card_images WHERE image_name='{$image}'");
        if(mysql_num_rows($res_image_check) == 0) {
            echo "Cannot find {$image} in TCF.";
            continue;
        }

        $image_row_ = mysql_fetch_assoc($res_image_check);

        $cps = array('project_code'=>$project_code,
                     'topps_card_id'=>$topps_card_id,
                     'panel'=>$panel_code,
                     'side'=>$panel_side,
                     'unique_row_str'=>"{$topps_card_id}_{$panel_code}_{$panel_side}",
                     'status'=>'R',
                     'target_image_str'=>$image);

        $cps_version = $psT->get_latest_cps_version(array('project_code'=>$cps['project_code'],'topps_card_id'=>$cps['topps_card_id'],
                                                          'card_panel_code'=>$cps['panel'],'card_panel_side'=>$cps['side']));

        $project = $projectsClass->fetchByCode($project_code);
        $projects_cache[$project['id']] = $project;
        $project_id_last = $project['id'];

        // check and see if anything picks up from the changed image..
        $res_pu_check = mysql_query("SELECT * FROM card_images WHERE pickup_image LIKE '{$image}%'");
        while($ci = mysql_fetch_assoc($res_pu_check)) {
            $image_o = CardImagesNoZ::fetchByImageName($ci['image_name']);
            $image_o = CardImagesNoZ::load_res_full_info($image_o, $project);

            if(count($image_o)) {
                $image_o = array_shift($image_o);

                if($image_o && $image_o->rex_status == "Received")
                    $images_that_pu_replaced_image[$image][] = $ci;
            }
        }

        $cps['annotation_text'][] = "Image replacement by {$user_submitting['username']}. Show card with new image.";

        $res_get_cpid = mysql_query("SELECT cp.id
                                     FROM projects pr
                                     INNER JOIN components co ON pr.id = co.project_id
                                     INNER JOIN subsets su ON co.id = su.component_id
                                     INNER JOIN cards ca ON su.id = ca.subset_id
                                     INNER JOIN card_panels cp ON ca.id = cp.card_id
                                     INNER JOIN subset_panels sp ON su.id = sp.subset_id
                                     WHERE
                                         pr.code='{$project_code}'
                                         AND ca.topps_card_id='{$topps_card_id}'
                                         AND sp.panel_code='{$panel_code}'");

        $row_panel_id = mysql_fetch_assoc($res_get_cpid);

        if($row_panel_id)
            $cps_object = CardPanelSide::get_card_panel_side($row_panel_id['id'], $panel_side);
        else
            $cps_object = null;

        if($cps_version == 0 || !$cps_object || $cps_object->status != 'A') {
            // we don't want to publish annotations for v0 cps's.. instead, just send an email notifier
            // email notifier cancelled.
        } else {
            // it has been proofed and is approved, so publish an annotation through annotation flow module
            $card_panel_sides[$project['id']][] = $cps;
        }
    }

    $GLOBALS['from_system_flow'] = true;

    foreach($card_panel_sides as $project_id => $cpss_) {
        $ie = new InstantEntries($project_id, $cpss_, "Flowed from replacement image");
    }

    $num_images_that_pu_replaced = count($images_that_pu_replaced_image);

    if($num_images_that_pu_replaced) {
        $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
        Zend_Mail::setDefaultTransport($transport);
        $mail = new Zend_Mail();
        $mail->addTo('krio@collectfanatics.com', 'Kevin Rio');
        $message = "<html><head></head><body>";

        if($GLOBALS["user_submitting"]) {
            $message .= "Pickup source images were replaced by {$GLOBALS["user_submitting"]['first_name']} {$GLOBALS["user_submitting"]['last_name']}. <br/><br/>";
        }

        foreach($images_that_pu_replaced_image as $source_image_name => $ii) {
            $num_images_that_pu__ = count($ii);
            $message .= "An image has been uploaded that could affect {$num_images_that_pu__} RECEIVED pickup images that use {$source_image_name} as a source. <br>";
            foreach($ii as $target_image_row) {
                $message .= "{$target_image_row['image_name']} <br/>";
            }
            $message .= "<br/><br/>";
        }

        $message .= "</body></html>";

        if(TCF_APP_ENV == 'PROD') {
            $mail->addTo('vsita@collectfanatics.com', 'Vince Sita');
        }

        $mail->setFrom("noreply@rex3.com", "TCF");
        $mail->setSubject("{$projects_cache[$project_id_last]['code']}: Source image replacements.");

        $mail->setBodyHtml($message);

        try {
            $mail->send();
        } catch (Exception $e) {
            error_log($e);
            $notT = new Notifications();
            $notT->createFromZendMail($mail);
        }
    }
}

?>