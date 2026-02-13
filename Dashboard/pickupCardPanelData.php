<?php
ini_set("max_execution_time", "160");
set_time_limit(160);

require_once('../includes/config.inc.php');
require_once('../includes/class.CardPanel.php');
require_once('../includes/class.CardSubject.php');
require_once('../dashboard/class.OSLEFuncs.php');

$subsetIds = array(
    28569,
);

updateCardPanels('logo_position', $subsetIds);
// updateCardPanels('logo_position', $subsetIds, true);
updateCardPanels('frame_override', $subsetIds);
// updateCardPanels('frame_override', $subsetIds, true);
updateOrientations($subsetIds);

function updateCardPanels($type, Array $subsetIds, $back = false) {
    if (!($type == 'logo_position' || $type == 'frame_override')) {
       throw new Exception('Error: $type must be "logo_position" or "frame_override".');
    }            
    $fieldName = $type . '_' . ($back ? 'back' : 'front');
    $query = "select (
                select distinct cps." . $fieldName . "  
                from card_panels cps
                inner join cards cs on cs.id = cps.card_id
                inner join subsets subs on subs.id = cs.subset_id
                inner join components comps on comps.id = subs.component_id
                inner join projects ps on ps.id = comps.project_id 
                where ps.code = substr(cid.pickup_image, 1, 6)
                and cs.topps_card_id = substr(cid.pickup_image, 8, 4)) as " . $fieldName . ", 
                cpd.id as card_panel_id
            from card_panels cpd
            inner join card_images cid on cid.card_panel_id = cpd.id
            inner join cards cd on cd.id = cpd.card_id
            where cd.subset_id in (" . implode(",", $subsetIds) . ") ";

    $result = mysql_query($query);

    $cpt = new CardPanels();

    mysql_query('START TRANSACTION');

    while ($row = mysql_fetch_assoc($result)) {
        if (strlen($row[$fieldName]) > 0) {
            $cardPanel = $cpt->fetchById($row['card_panel_id']);
            $cardPanel->$fieldName = $row[$fieldName];
            $cardPanel->save();

            echo 'Set card_panels.' . $fieldName 
                . ' to ' . $row[$fieldName] 
                . ' where ID = ' . $cardPanel->id
                . "\n";
        }
    }

    mysql_query('COMMIT');
}

function updateOrientations(Array $subsetIds) {

    $query = "select (
                select distinct csubs.orientation
                from card_subjects csubs
                inner join card_panels cps on cps.id = csubs.card_panel_id
                inner join cards cs on cs.id = cps.card_id
                inner join subsets subs on subs.id = cs.subset_id
                inner join components comps on comps.id = subs.component_id
                inner join projects ps on ps.id = comps.project_id 
                where ps.code = substr(cid.pickup_image, 1, 6)
                and cs.active and csubs.subject_number = 1
                and cs.topps_card_id = substr(cid.pickup_image, 8, 4)) as orientation, 
                cpd.id as card_panel_id
            from card_subjects csubd
            inner join card_panels cpd on cpd.id = csubd.card_panel_id
            inner join card_images cid on cid.card_panel_id = cpd.id
            inner join cards cd on cd.id = cpd.card_id
            where cid.card_panel_side = 'F'
            and cd.subset_id in (" . implode(",", $subsetIds) . ") ";

    $result = mysql_query($query);

    $cpt = new CardPanels();
    $cst = new CardSubjects();

    mysql_query('START TRANSACTION');

    while ($row = mysql_fetch_assoc($result)) {
        if ($row['orientation'] == 'H') {
            $cardPanel = $cpt->fetchById($row['card_panel_id']);
            $cardPanel->orientation = $row['orientation'];
            $cardPanel->save();

            echo 'Set card_panels.orientation to ' . $row['orientation'] 
                . ' where ID = ' . $cardPanel->id
                . "\n";

            $querySL = "SELECT sl.id
                         FROM card_panels cp
                         INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                         INNER JOIN subsets su ON sp.subset_id = su.id
                         INNER JOIN components co ON su.component_id = co.id
                         INNER JOIN subject_lists sl ON co.project_id = sl.project_id
                         WHERE
                            cp.id={$row['card_panel_id']}
                            AND sl.completed_upload=1
                         ORDER BY sl.id DESC
                         LIMIT 1";

            $resultSL = mysql_query($querySL);

            $rowSL = mysql_fetch_assoc($resultSL);

            $cardSubjects = $cst->fetchByCardPanelId($row['card_panel_id']);
            foreach ($cardSubjects as $cardSubject) {
                $oldOrientation = $cardSubject->orientation;
                $newOrientation = $row['orientation'];
                $cardSubject->orientation = $row['orientation'];
                $cardSubject->save();

                echo 'Set card_subjects.orientation to ' . $row['orientation'] 
                    . ' where ID = ' . $cardSubject->id
                    . "\n";

                OSLEFuncs::set_history('orientation', $newOrientation, $oldOrientation,
                    $cardSubject->id, 1,
                    $rowSL['id'], 'Orientation updated from Pickup Orientation module.');

            }
        }
    }

    mysql_query('COMMIT');
}

echo "\n\nDONE!";

