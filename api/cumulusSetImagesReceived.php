<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.DashCronAPI.php');

if (!isset($_REQUEST['image_name']) || empty($_REQUEST['image_name'])) {
    throw new Exception('Please provide an image_name in your request.');
}

$images = explode("|", $_REQUEST['image_name']);

$projectCards = array();

foreach ($images as $image) {
    $image = trim($image);
    $project_code = substr($image, 0, 6);
    $topps_card_id = substr($image, 7, 4);
    $panel_code = substr($image, 11, 1);
    $panel_side = substr($image, 12, 1);
    $image_position = substr($image, 13, 1);

    if (strlen($project_code) != 6 || strlen($topps_card_id) != 4 || strlen($panel_code) != 1 || strlen($panel_side) != 1) {
        continue;
    }

    $resUpdate = mysql_query("UPDATE card_images
                 SET image_received=NOW()
                 WHERE
                    (image_name='{$image}' OR pickup_image='{$image}')
                    AND (image_received IS NULL OR image_received='')");

    if ($resUpdate && mysql_affected_rows($resUpdate) > 0) {
        $projectCards[$project_code][$topps_card_id] = true;

        // we should update the dashboard for all cards that pickup from this image as well
        $resPickup = mysql_query("SELECT distinct pr.code AS project_code, ca.topps_card_id
                                    FROM card_images ci
                                    INNER JOIN card_panels cp ON ci.card_panel_id = cp.id
                                    INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                                    INNER JOIN cards ca ON cp.card_id = ca.id
                                    INNER JOIN subsets su ON ca.subset_id = su.id
                                    INNER JOIN components co ON su.component_id = co.id
                                    INNER JOIN projects pr ON co.project_id = pr.id
                                    WHERE 
                                          ci.pickup_image='{$image}'
                                          AND ca.active
                                          AND pr.active
                                          AND NOT pr.shipped_product");

        while ($rowPickup = mysql_fetch_assoc($resPickup)) {
            $projectCards[$rowPickup['project_code']][$rowPickup['topps_card_id']] = true;
        }
    }
}

foreach ($projectCards as $projectCode => $projCards) {
    DashCronAPI::queueRefreshesForProjectCards($projectCode, array_keys($projCards), 56);
}
