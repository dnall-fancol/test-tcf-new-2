<?php

require_once '../login/loginChecker.php';
require_once '../includes/class.JobJackets.php';
require_once '../ProofReviewCenter/class.CardPanelSide.php';

function returnError($message)
{
    echo json_encode(array(
        'error' => true,
        'message' => $message,
    ));

    exit();
}

if (empty($_GET['jobJacketId'])) {
    returnError("No Job Jacket ID provided.");
}

$jobJacketId = (int)$_GET['jobJacketId'];

if (!$jobJacketId) {
    returnError("Bad Job Jacket ID provided.");
}

$jobJacketsT = new JobJackets();
$jobJacket = $jobJacketsT->fetchById($jobJacketId);

if (!$jobJacket) {
    returnError("Job Jacket not found.");
}

function getJobJacketCardPanelSides(JobJacket $jobJacket)
{
    $cardPanelSides = array();
    $jjTypeName = $jobJacket->getJobJacketTypeName();
    $paceJobPart = $jobJacket->paceJobPart();

    if ($jjTypeName === 'Subset') {
        $res = mysql_query(CardPanelSide::$get_cps_query_short . "
                                WHERE
                                    su.id={$paceJobPart->subset_id}
                                    AND ca.active=1
                                    AND ca.do_not_compose=''");
    } else if ($jjTypeName === 'Board') {
        $paceJob = $jobJacket->paceJob();

        $res = mysql_query(CardPanelSide::$get_cps_query_short . "
                                WHERE
                                    pr.id={$paceJob->project_id}
                                    AND cp.board={$paceJobPart->board_number}
                                    AND ca.active=1
                                    AND ca.do_not_compose=''");
    } else if ($jjTypeName === 'Imposition') {
        $paceJob = $jobJacket->paceJob();

        $res = mysql_query(CardPanelSide::$get_cps_query_short . "
                                INNER JOIN imposlots ims ON cp.id = ims.card_panel_id
                                WHERE
                                    pr.id={$paceJob->project_id}
                                    AND ims.imposition_id={$paceJobPart->imposition_id}
                                    AND ca.active=1
                                    AND ca.do_not_compose=''");
    } else {
        return $cardPanelSides;
    }

    while ($panel = mysql_fetch_assoc($res)) {
        $panel['card_panel_side'] = $jobJacket->card_panel_side;
        $cps = new CardPanelSide($panel, true, false, false);
        $cardPanelSides[] = $cps;
    }

    return $cardPanelSides;
}

function getAnnotationCategoryStats($cardPanelSides)
{
    $categories = array();

    foreach ($cardPanelSides as $cps) {
        if ($cps->status === 'R' && $cps->has_open_annotations) {
            foreach ($cps->annotations as $anno) {
                if ($anno->status === 'open' && $anno->category->name !== 'Normal') {
                    if (!isset($categories[$anno->category->full_path_name])) {
                        $categories[$anno->category->full_path_name] = 0;
                    }

                    $categories[$anno->category->full_path_name]++;
                }
            }
        }
    }

    ksort($categories);

    $cats = array();

    foreach ($categories as $cat => $count) {
        $cats[] = array('name' => $cat, 'annotation_count' => $count);
    }

    return $cats;
}

$cardPanelSides = getJobJacketCardPanelSides($jobJacket);

echo json_encode(array(
    'error' => false,
    'message' => '',
    'categories' => getAnnotationCategoryStats($cardPanelSides),
));
