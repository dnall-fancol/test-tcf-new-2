<?php

$startTime = time();
error_reporting(0);

require_once('../includes/config.inc.php');
require_once('../includes/class.CardImages.php');
require_once('../includes/class.Projects.php');

$projects = new Projects();
$cardImagesTable = new CardImages();
$projectId = null;

if (isset($_REQUEST) && !empty($_REQUEST['projectId'])) {
    $projectId = (int)$_REQUEST['projectId'];
}

if ($projectId) {
    $activeProjects = $projects->fetchSpecificProjectsById(array($projectId));
} else {
    $activeProjects = $projects->fetchActive();
}

foreach ($activeProjects as $project) {
    foreach ($project->getSubsets() as $subset) {
        set_time_limit(500);

        //get subset panels
        $subsetPanels = $subset->getPanels();

        foreach ($subsetPanels as $subsetPanel) {
            //for each subset panel, get card panels for every card in the subset that are spawned from this panel
            $cardPanels = $subsetPanel->getCardPanels();

            foreach ($cardPanels as $cardPanel) {
                $cardImages = array();

                //foreach card panel, get the images that are on the panel
                $selectCardImages = $cardImagesTable->select()->where("card_panel_id = ?", $cardPanel->id);

                //loop through the images, deleting those whose position is greater than the number of images specified by the subset panel.
                //if they are not greater, then add to an array to check (later) what needs to be added
                foreach ($cardImagesTable->fetchAll($selectCardImages) as $cardImage) {
                    //delete extra front images
                    if ($cardImage->card_panel_side == 'F'
                        && $cardImage->image_position > $subsetPanel->num_images_front) {
                        $cardImage->delete();
                    } //delete extra back images
                    else if ($cardImage->card_panel_side == 'B'
                        && $cardImage->image_position > $subsetPanel->num_images_back) {
                        $cardImage->delete();
                    } //else add to array
                    else {
                        $cardImages[$cardImage->card_panel_side][$cardImage->image_position] = $cardImage;
                    }
                }

                //add front images
                for ($i = 1; $i <= $subsetPanel->num_images_front; $i++) {
                    //if the image has not been added to this array, then it does not exist, so we must add it
                    if (!isset($cardImages['F'][$i])) {

                        //build insert data
                        $insertData['card_panel_id'] = $cardPanel->id;
                        $insertData['card_panel_side'] = 'F';
                        $insertData['image_position'] = $i;
                        $insertData['subset_image_id'] = get_subset_image_id_quick($subsetPanel->id, 'F', $i);
                        //do insert
                        $cardImagesTable->insert($insertData);
                    }
                }

                //add back images
                for ($i = 1; $i <= $subsetPanel->num_images_back; $i++) {
                    //if the image has not been added to this array, then it does not exist, so we must add it
                    if (!isset($cardImages['B'][$i])) {
                        //build insert data
                        $insertData['card_panel_id'] = $cardPanel->id;
                        $insertData['card_panel_side'] = 'B';
                        $insertData['image_position'] = $i;
                        $insertData['subset_image_id'] = get_subset_image_id_quick($subsetPanel->id, 'B', $i);
                        //do insert
                        $cardImagesTable->insert($insertData);
                    }
                }

            }
        }
    }
}

function get_subset_image_id_quick($sub_panel_id, $panel_side, $img_pos)
{
    $res = mysql_query("SELECT si.id
                        FROM subset_images si
                        WHERE
                            si.subset_panel_id={$sub_panel_id}
                            AND si.panel_side='{$panel_side}'
                            AND si.image_position={$img_pos}
                            AND si.subject_number={$img_pos}");

    $row = mysql_fetch_assoc($res);
    return $row['id'];

    $sql_t = "
    UPDATE card_images ci
    INNER JOIN card_panels cp ON ci.card_panel_id = cp.id
    INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
    INNER JOIN subset_images si ON  si.subset_panel_id=sp.id
                                    AND si.panel_side=ci.card_panel_side
                                    AND si.image_position=ci.image_position
                                    AND si.subject_number=ci.card_subject_number
    SET ci.subset_image_id = si.id
    WHERE ci.subset_image_id IS NULL
    ";
}

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
        "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Sync Card Images</title>
</head>

<body>
DONE in <?php echo(time() - $startTime); ?> seconds
</body>
</html>