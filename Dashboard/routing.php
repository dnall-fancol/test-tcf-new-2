<?php

require_once('../login/loginChecker.php');
require_once('../ProofReviewCenter/class.Proof.php');
require_once('../includes/class.Cards.php');
require_once('../includes/class.Common.php');
require_once('../includes/class.JobJackets.php');

if (isset($_REQUEST['proj_tcid_to_sub_details_focus'])) {
    $res = mysql_query("SELECT su.id AS subset_id, ca.id AS card_id
                        FROM projects pr
                        INNER JOIN components co ON pr.id = co.project_id
                        INNER JOIN subsets su ON co.id = su.component_id
                        INNER JOIN cards ca ON su.id = ca.subset_id
                        WHERE
                            pr.id={$_REQUEST['project_id']}
                            AND ca.topps_card_id='{$_REQUEST['topps_card_id']}'
                        ORDER BY ca.active DESC
                        LIMIT 1");
    $row = mysql_fetch_assoc($res);
    header("Location: DashSubsetDetails.php?subsetId={$row['subset_id']}&cardId={$row['card_id']}");
    exit();
} else if (isset($_REQUEST['goto_queue_from_card'])) {
    $res = mysql_query("SELECT su.id AS subset_id
                        FROM projects pr
                        INNER JOIN components co ON pr.id = co.project_id
                        INNER JOIN subsets su ON co.id = su.component_id
                        INNER JOIN cards ca ON su.id = ca.subset_id
                        WHERE
                            pr.code='{$_REQUEST['project_code']}'
                            AND ca.topps_card_id='{$_REQUEST['topps_card_id']}'
                        ORDER BY ca.active DESC
                        LIMIT 1");
    $row = mysql_fetch_assoc($res);
    header("Location: ../includes/panel_annotation_queue.php?subset_id={$row['subset_id']}");
    exit();
} else if (isset($_REQUEST['goto_queue_from_subset_id'])) {
    header("Location: ../includes/panel_annotation_queue.php?subset_id={$_REQUEST['goto_queue_from_subset_id']}");
    exit();
} else if (isset($_REQUEST['goto_ps_from_name'])) {
    $res = mysql_query("SELECT ps.id, ps.date_checked_in
                        FROM proof_sets ps
                        WHERE ps.file_name='{$_REQUEST['proof_set_name']}'
                        ORDER BY id DESC
                        LIMIT 1");
    $row = mysql_fetch_assoc($res);
    $page = ($row['date_checked_in'] == '0000-00-00 00:00:00') ? 'ProofReviewCenter' : 'getProofSetAnnotations';
    header("Location: ../ProofReviewCenter/{$page}.php?id={$row['id']}");
    exit();
} else if (isset($_REQUEST['goto_anno_center_from_ps_id'])) {
    $autoSelCPS = false;

    if (!empty($_REQUEST['auto_select_cps'])) {
        $autoSelCPS = true;
    }

    $proof = Proof::load($_REQUEST['goto_anno_center_from_ps_id']);
    $proof->get_card_panel_sides(($autoSelCPS) ? null : 1);
    $autoSelQ = '';

    if (!count($proof->card_panel_sides)) {
        // ps made up of only common cards.. need special case as we cannot load by card_panel_id
        // ** HACK FOR IS COMMON **
        $res = mysql_query("SELECT
                                rdm.project_id,
                                psp.card_panel_code,
                                psp.card_panel_side,
                                rdm.component_id,
                                'subset' AS group_type,
                                rdm.subset_id AS group_type_unique,
                                pst.name AS proof_set_type_name
                            FROM proof_set_pages psp
                            INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                            INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                            LEFT JOIN rdm_file_status rdm ON psp.project_code=rdm.project_code
                                                          AND psp.topps_card_id=rdm.topps_card_id
                                                          AND psp.card_panel_code=rdm.card_panel_code
                                                          AND psp.card_panel_side=rdm.card_panel_side
                            WHERE
                                psp.proof_set_id={$proof->id}
                                AND psp.is_blank=0");

        $first_cps = mysql_fetch_object($res);
    } else {
        if ($autoSelCPS) {
            $autoSelectCPS = array();

            foreach ($proof->card_panel_sides as $proofCPS) {
                $autoSelectCPS[] = array(
                    'card_panel_id' => $proofCPS->card_panel_id,
                    'card_panel_side' => $proofCPS->card_panel_side,
                );
            }

            $autoSelQ = "&auto_select_cps=" . urlencode(json_encode($autoSelectCPS));
        }

        $first_cps = array_shift($proof->card_panel_sides);
    }

    if ($proof->proof_set_type_name == 'scatter')
        $link = "preload=1&project_id={$first_cps->project_id}&display_by=scatter&scatter_id={$proof->id}&panel_side={$first_cps->card_panel_side}{$autoSelQ}";
    else if (!empty($proof->imposition_id))
        $link = "preload=1&project_id={$first_cps->project_id}&display_by=imposition&imposition_id={$proof->imposition_id}&panel_side={$first_cps->card_panel_side}{$autoSelQ}";
    else
        $link = "preload=1&project_id={$first_cps->project_id}&component_id={$first_cps->component_id}&panel_code={$first_cps->card_panel_code}&panel_side={$first_cps->card_panel_side}&group_type={$first_cps->group_type}&group_type_unique={$first_cps->group_type_unique}{$autoSelQ}";

    header("Location: ../ProofReviewCenter/AnnotationCenter.php?{$link}");
    exit();
} else if (isset($_REQUEST['goto_dash_source_from_do_not_compose'])) {
    $cardsTable = new Cards();
    $card = $cardsTable->fetchById($_REQUEST['goto_dash_source_from_do_not_compose']);
    $source = $card->get_dnc_source();

    if (!$source) {
        die('Cannot find source card based on DNC value from the Subject List. Please ensure that the DNC value is a valid project and card id / image name combination. Example: 11GQBB_1001, 1001, 11GQBB_1001AF1 are all valid as long as they are active cards.');
    }

    if (isset($source['common']) && !empty($source['common']))
        header("Location: ../Dashboard/DashPageHistoryCommon.php?project_id={$source['project_id']}&topps_card_id={$source['topps_card_id']}&card_panel_code={$source['card_panel_code']}&card_panel_side={$source['card_panel_side']}");
    else
        header("Location: ../Dashboard/DashSubsetDetails.php?subsetId={$source['subset_id']}&cardId={$source['id']}");

    exit();
} else if (isset($_REQUEST['goto_project_schedule_from_subset_id'])) {
    $subsetsTable = new Subsets();
    $subset = $subsetsTable->fetchById($_REQUEST['goto_project_schedule_from_subset_id']);
    $component = $subset->getComponent();
    $project = $component->getProject();
    header("Location: ../Scheduling/projectScheduleStatus.php?projectID={$project->id}&btnSubmit=Show+Status&rows=");
    exit();
} else if (isset($_REQUEST['goto_anno_center_from_job_jacket'])) {
    $jobJacketsT = new JobJackets();
    $jobJacket = $jobJacketsT->fetchById($_REQUEST['goto_anno_center_from_job_jacket']);

    if ($jobJacket) {
        $annoLink = $jobJacket->annotationCenterUrl();

        if (!empty($annoLink)) {
            header("Location: {$annoLink}");
            exit();
        } else {
            echo "Error finding annotation center group.";
        }
    }
}

exit();
