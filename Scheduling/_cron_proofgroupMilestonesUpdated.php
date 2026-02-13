<?php
exit();
require_once('../includes/config.inc.php');

function retouchingRecordsRefresh($subsetId, $milestoneSystemName)
{
    $resultMessage = "Retouching system send returned: no return";

    $milestoneRetouchMap = array(
        'r1_proofs' => 5,
        'files_print' => 8
    );

    if (isset($milestoneRetouchMap[$milestoneSystemName])) {
        $retouchId = $milestoneRetouchMap[$milestoneSystemName];
        $refreshUrl = "http://192.168.14.234/retouching/rest/records/refresh/subsetid/$subsetId/pgmtypeid/$retouchId";

        if (TCF_APP_ENV === 'PROD') {
            try {
                $resSend = file_get_contents($refreshUrl, false, stream_context_create(array('http' => array('timeout' => 8))));

                if ($resSend === false) {
                    $resultMessage = "$refreshUrl: false";
                    error_log($resultMessage);
                } else {
                    $resultMessage = "$refreshUrl: $resSend";
                }
            } catch (Exception $e) {
                $resultMessage = "$refreshUrl: {$e->getMessage()}";
                error_log($e);
            }
        } else {
            $resultMessage = "Retouching system send returned: no dev env to send to";
        }
    } else {
        $resultMessage = "Retouching system send returned: pgm type not required for retouching";
    }

    return $resultMessage;
}

function tpiaRecordsRefresh($subsetId, $milestoneSystemName)
{
    $resultMessage = "TPIA system send returned: no return";

    if ($milestoneSystemName === 'img_supp') {
        $imgRes = mysql_query("SELECT ci.image_name
            FROM subsets su
            INNER JOIN cards ca ON su.id = ca.subset_id
            INNER JOIN card_panels cap ON ca.id = cap.card_id
            INNER JOIN card_images ci ON cap.id = ci.card_panel_id
            WHERE
                su.id = $subsetId 
                AND ca.active = 1
            LIMIT 1");

        $imgRow = mysql_fetch_assoc($imgRes);

        if ($imgRow) {
            $pgmRes = mysql_query("SELECT pgm.estimated_date
                                    FROM milestones m
                                    INNER JOIN project_milestones pm ON m.id = pm.milestone_id
                                    INNER JOIN proofgroup_milestones pgm ON pm.id = pgm.project_milestone_id
                                    WHERE
                                        m.system_name = '{$milestoneSystemName}'
                                        AND pgm.subset_id = $subsetId
                                        AND pgm.board_number IS NULL
                                        AND pgm.estimated_date IS NOT NULL
                                        AND pgm.applicable = 1");

            $pgmRow = mysql_fetch_assoc($pgmRes);

            if ($pgmRow) {
                $refreshUrl = "https://imagefactory.rex3.com/TPIA/SubsetDueDates/3590e295-ba2b-ba2b-ba2b-cf3590e295/{$imgRow['image_name']}/{$pgmRow['estimated_date']}";

                if (TCF_APP_ENV === 'PROD') {
                    try {
                        $resSend = file_get_contents($refreshUrl, false, stream_context_create(array('http' => array('timeout' => 8))));

                        if ($resSend === false) {
                            $resultMessage = "$refreshUrl: false";
                            error_log($resultMessage);
                        } else {
                            $resultMessage = "$refreshUrl: $resSend";
                        }
                    } catch (Exception $e) {
                        $resultMessage = "$refreshUrl: {$e->getMessage()}";
                        error_log($e);
                    }
                } else {
                    $resultMessage = "TPIA system send returned: no dev env to send to";
                }
            } else {
                $resultMessage = "TPIA system send returned: no pgm found in subset";
            }
        } else {
            $resultMessage = "TPIA system send returned: no image found in subset";
        }
    } else {
        $resultMessage = "TPIA system send returned: pgm type not required for tpia (only img_supp)";
    }

    return $resultMessage;
}

$q = mysql_query("SELECT * FROM proofgroup_milestones_updated_events WHERE processed IS NULL LIMIT 400");

while ($row = mysql_fetch_assoc($q)) {
    if ($row['board_number']) {
        $retouchResMessage = "Board specific milestones not supported";
        $tpiaResMessage = "Board specific milestones not supported";
    } else {
        //$retouchResMessage = retouchingRecordsRefresh($row['subset_id'], $row['milestone_system_name']);
        $retouchResMessage = "Retouching system send no longer active (API endpoint not connecting)";
        $tpiaResMessage = tpiaRecordsRefresh($row['subset_id'], $row['milestone_system_name']);
    }

    mysql_query("UPDATE proofgroup_milestones_updated_events 
                    SET result_notify_retouching = '$retouchResMessage', 
                        result_notify_tpia = '$tpiaResMessage',
                        processed = NOW() 
                    WHERE id = {$row['id']}");
}
