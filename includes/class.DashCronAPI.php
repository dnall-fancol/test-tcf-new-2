<?php

require_once('function.NoResponseCurlRequest.php');
require_once('class.Projects.php');
require_once('class.Subsets.php');
require_once('class.Board.php');
require_once('class.SubsetPanels.php');
require_once('function.refreshProject.php');
require_once('function.refreshSubset.php');
require_once('function.refreshSubsetCPS.php');
require_once('function.refreshBoard.php');
require_once('class.SubsetPanels.php');
require_once('../ProofReviewCenter/class.Proof.php');

class DashCronAPI
{
    public static function refresh_multiple_queue_projects($projects)
    {
        foreach (array_unique($projects) as $project_id) {
            refreshProject($project_id);
        }
    }

    public static function refresh_multiple_queue_subset_cps($subsetIds, $refresh_images_received = false)
    {
        foreach ($subsetIds as $subsetId) {
            refreshSubsetCPS($subsetId, $refresh_images_received);
        }
    }

    public static function refresh_multiple_queue_subset($subsetIds)
    {
        foreach ($subsetIds as $subsetId) {
            refreshSubset($subsetId);
        }
    }

    public static function refresh_multiple_queue_boards($projectBoards)
    {
        foreach ($projectBoards as $boardInfo) {
            refreshBoard($boardInfo['project_id'], $boardInfo['board']);
        }
    }

    public static function verify_ok_id($id)
    {
        $id = trim($id);

        if (empty($id)) {
            return false;
        }

        if (!is_numeric($id)) {
            return false;
        }

        return (int)$id;
    }

    public static function record_api_hit($requestMap, $requester, $method, $method_main_value)
    {
        $full_api_req = json_encode($requestMap);
        $requester = mysql_real_escape_string($requester);
        $method = mysql_real_escape_string($method);
        $method_main_value = mysql_real_escape_string($method_main_value);

        mysql_query("INSERT INTO dashboard_api_hits
                     SET
                         requester='{$requester}',
                         method='{$method}',
                         method_main_value='{$method_main_value}',
                         dt_request=NOW(),
                         full_api_req='{$full_api_req}'");
    }

    public static function add_card_panel_id_for_refresh($card_panel_id)
    {
        $card_panel_id = self::verify_ok_id($card_panel_id);

        if (!$card_panel_id) {
            throw new Exception('Card panel id is incorrectly formatted.');
        }

        $res_subset = mysql_query("SELECT distinct pr.code AS project_code, ca.topps_card_id
                                    FROM card_panels cp
                                    INNER JOIN cards ca ON cp.card_id = ca.id
                                    INNER JOIN subsets su ON ca.subset_id = su.id
                                    INNER JOIN components co ON su.component_id = co.id
                                    INNER JOIN projects pr ON co.project_id = pr.id
                                    WHERE 
                                        cp.id={$card_panel_id}
                                        AND ca.active
                                        AND pr.active
                                        AND NOT pr.shipped_product
                                    LIMIT 1");

        $ca = mysql_fetch_assoc($res_subset);

        if ($ca) {
            self::queueRefreshesForProjectCards($ca['project_code'], array($ca['topps_card_id']));
        }
    }

    public static function create_refresh_queue_entry_by_proof($proof_set_id, $priority = 0)
    {
        $cardsInProofRes = mysql_query("SELECT DISTINCT project_code, topps_card_id FROM proof_set_pages WHERE proof_set_id={$proof_set_id} AND is_blank=0");
        $projectCode = null;
        $toppsCardIds = array();

        while ($cardsInProofRow = mysql_fetch_assoc($cardsInProofRes)) {
            if ($projectCode === null) {
                $projectCode = $cardsInProofRow['project_code'];
            }

            $toppsCardIds[] = $cardsInProofRow['topps_card_id'];
        }

        if ($projectCode && count($toppsCardIds)) {
            DashCronAPI::queueRefreshesForProjectCards($projectCode, $toppsCardIds, $priority);
        }
    }

    public static function create_refresh_queue_entry_by_subset($subset_id, $update_images_received_first = false,
                                                                $priority = 0, $addBoards = true, $addProject = true)
    {
        $subsetsT = new Subsets();
        $subset = $subsetsT->fetchById($subset_id);

        if (!$subset) {
            return;
        }

        $project = $subset->getComponent()->getProject();

        if (!$project->active || $project->shipped_product) {
            return;
        }

        $checkRes = mysql_query("SELECT * FROM dashboard_api_refresh_queue_subsets WHERE subset_id={$subset_id}");

        if (mysql_num_rows($checkRes) > 0) {
            $existingRow = mysql_fetch_assoc($checkRes);

            if ($update_images_received_first && !$existingRow['update_images_received_first']) {
                mysql_query("UPDATE dashboard_api_refresh_queue_subsets SET update_images_received_first=1 WHERE subset_id={$subset_id}");
            }

            if ($priority > $existingRow['priority']) {
                if ($priority > 5 && $existingRow['priority'] <= 5) {
                    mysql_query("UPDATE dashboard_api_refresh_queue_subsets SET priority={$priority}, dt_added=NOW() WHERE subset_id={$subset_id}");
                } else {
                    mysql_query("UPDATE dashboard_api_refresh_queue_subsets SET priority={$priority} WHERE subset_id={$subset_id}");
                }
            }

            return;
        }

        if ($update_images_received_first === true) {
            $updateIRF = ", update_images_received_first=1";
        } else {
            $updateIRF = '';
        }

        try {
            mysql_query("INSERT INTO dashboard_api_refresh_queue_subsets
                SET subset_id={$subset_id}, priority={$priority}, dt_added=NOW(){$updateIRF}");
        } catch (Exception $e) {
        }

        if ($addBoards) {
            $boardsInSubset = $subset->getBoardNumbers(false);

            foreach ($boardsInSubset as $boardInSubset) {
                DashCronAPI::create_refresh_queue_entry_by_board($project->id, $boardInSubset, $priority, false);
            }
        }

        if ($addProject) {
            DashCronAPI::create_refresh_queue_entry_by_project($project->id, $priority);
        }
    }

    public static function create_refresh_queue_entry_by_project($project_id, $priority = 0, $createNewBoardEntries = true)
    {
        $projectsT = new Projects();
        $project = $projectsT->fetchById($project_id);

        if (!$project || !$project->active || $project->shipped_product) {
            return;
        }

        $checkRes = mysql_query("SELECT * FROM dashboard_api_refresh_queue_projects 
                WHERE project_id={$project_id}");

        if (mysql_num_rows($checkRes) > 0) {
            $existingRow = mysql_fetch_assoc($checkRes);

            if ($priority > $existingRow['priority']) {
                mysql_query("UPDATE dashboard_api_refresh_queue_projects SET priority={$priority} 
                WHERE project_id={$project_id}");
            }

            return;
        }

        try {
            mysql_query("INSERT INTO dashboard_api_refresh_queue_projects
                     SET project_id={$project_id}, dt_added=NOW(), priority={$priority}");
        } catch (Exception $e) {
        }

        if ($createNewBoardEntries && $project) {
            foreach ($project->getBoardNumbers() as $boardNumber) {
                $resBoard = mysql_query("SELECT board FROM board_status 
                    WHERE project_id = {$project->id} AND board = {$boardNumber}");

                if (mysql_num_rows($resBoard) === 0) {
                    DashCronAPI::create_refresh_queue_entry_by_board($project->id, $boardNumber, $priority, false);
                }
            }
        }
    }

    public static function create_refresh_queue_entry_by_board($project_id, $board, $priority = 0, $addSubsets = true)
    {
        $projectsT = new Projects();
        $project = $projectsT->fetchById($project_id);

        if (!$project || !$project->active || $project->shipped_product) {
            return;
        }

        $checkRes = mysql_query("SELECT * FROM dashboard_api_refresh_queue_boards WHERE project_id={$project_id} AND board={$board}");

        if (mysql_num_rows($checkRes) > 0) {
            $existingRow = mysql_fetch_assoc($checkRes);

            if ($priority > $existingRow['priority']) {
                mysql_query("UPDATE dashboard_api_refresh_queue_boards SET priority={$priority} 
                    WHERE project_id={$project_id} AND board={$board}");
            }

            return;
        }

        if ($addSubsets) {
            $board_o = new Board($project_id, $board);
            $board_o->get_subsets();

            if ($board_o->subsets && count($board_o->subsets)) {
                foreach ($board_o->subsets as $subset_o) {
                    self::create_refresh_queue_entry_by_subset(
                        $subset_o->id, false, $priority, false
                    );
                }
            }
        }

        try {
            mysql_query("INSERT INTO dashboard_api_refresh_queue_boards
                     SET project_id={$project_id}, board={$board}, dt_added=NOW(), priority={$priority}");
        } catch (Exception $e) {
        }
    }

    public static function remove_refresh_queue_entry_by_subset($subset_id)
    {
        mysql_query("DELETE FROM dashboard_api_refresh_queue_subsets WHERE subset_id={$subset_id}");
    }

    public static function remove_refresh_queue_entry_by_project($project_id)
    {
        mysql_query("DELETE FROM dashboard_api_refresh_queue_projects 
            WHERE project_id={$project_id}");
    }

    public static function does_panel_summary_exist_for_card_panel_id($card_panel_id)
    {
        $res = mysql_query("SELECT card_panel_id FROM subset_status_summary_panel_side WHERE card_panel_id={$card_panel_id}");
        return (mysql_num_rows($res));
    }

    public static function remove_refresh_queue_entry_by_board($project_id, $board)
    {
        mysql_query("DELETE FROM dashboard_api_refresh_queue_boards WHERE project_id={$project_id} AND board={$board}");
    }

    public static function queue_array_for_group($arr, $group_type = 'subset',
                                                 $update_images_received_first = false, $priority = 0)
    {
        if ($group_type == 'subset') {
            foreach ($arr as $subset_id => $a) {
                self::create_refresh_queue_entry_by_subset($subset_id, $update_images_received_first, $priority);
            }
        } else if ($group_type == 'board') {
            foreach ($arr as $project_id => $b) {
                foreach ($b as $board_id => $c) {
                    self::create_refresh_queue_entry_by_board($project_id, $board_id, $priority);
                }
            }
        }
    }

    public static function queueRefreshesForProjectSubsets($projectId, $priority = 2)
    {
        $resSubsets = mysql_query("SELECT DISTINCT su.id 
                                                    FROM projects pr
                                                    INNER JOIN components co ON pr.id = co.project_id
                                                    INNER JOIN subsets su ON co.id = su.component_id
                                                    WHERE pr.id = {$projectId}
                                                    ");

        while ($rowSubset = mysql_fetch_assoc($resSubsets)) {
            DashCronAPI::create_refresh_queue_entry_by_subset($rowSubset['id'], false, $priority, false, false);
        }
    }

    public static function queueRefreshesForProjectCards($projectCode, $toppsCardIds, $priority = 0, $updateImagesReceivedFirst = false)
    {
        $projectColName = 'code';

        if (is_numeric($projectCode)) {
            $projectColName = 'id';
        }

        try {
            $projectIdRef = null;

            if (count($toppsCardIds)) {
                $resSubsets = mysql_query("SELECT DISTINCT pr.id AS project_id, su.id 
                                                    FROM projects pr
                                                    INNER JOIN components co ON pr.id = co.project_id
                                                    INNER JOIN subsets su ON co.id = su.component_id
                                                    INNER JOIN cards ca on su.id = ca.subset_id
                                                    WHERE pr.{$projectColName} = '{$projectCode}'
                                                          AND ca.topps_card_id IN (" . implode(',', $toppsCardIds) . ")");

                while ($rowSubset = mysql_fetch_assoc($resSubsets)) {
                    DashCronAPI::create_refresh_queue_entry_by_subset($rowSubset['id'], $updateImagesReceivedFirst, $priority, false, false);

                    if ($projectIdRef === null) {
                        $projectIdRef = $rowSubset['project_id'];
                    }
                }

                $resBoards = mysql_query("SELECT DISTINCT pr.id AS project_id, cp.board
                                                    FROM projects pr
                                                    INNER JOIN components co ON pr.id = co.project_id
                                                    INNER JOIN subsets su ON co.id = su.component_id
                                                    INNER JOIN cards ca on su.id = ca.subset_id
                                                    INNER JOIN card_panels cp ON ca.id = cp.card_id
                                                    WHERE pr.{$projectColName} = '{$projectCode}'
                                                          AND co.default_proof_by_board = 1
                                                          AND su.proof_by_board = 1
                                                          AND cp.board != 0
                                                          AND ca.topps_card_id IN (" . implode(',', $toppsCardIds) . ")");

                while ($rowBoard = mysql_fetch_assoc($resBoards)) {
                    DashCronAPI::create_refresh_queue_entry_by_board($rowBoard['project_id'], $rowBoard['board'], $priority, false);

                    if ($projectIdRef === null) {
                        $projectIdRef = $rowBoard['project_id'];
                    }
                }

                if ($projectIdRef !== null) {
                    DashCronAPI::create_refresh_queue_entry_by_project($projectIdRef, $priority, false);
                }
            }
        } catch (Exception $e) {
            error_log($e);
        }
    }

    public static function queueRefreshesForCumulusDataUpdates($cardImageNames)
    {
        try {
            $projectCardIds = array();

            foreach ($cardImageNames as $cardImageName) {
                if (strlen($cardImageName) >= 10) {
                    $ciProjectCode = substr($cardImageName, 0, 6);
                    $ciToppsCardId = substr($cardImageName, 7, 4);
                    $projectCardIds[$ciProjectCode][$ciToppsCardId] = true;
                }
            }

            foreach ($projectCardIds as $projectCode => $projectCodeCardIds) {
                $toppsCardIds = array_keys($projectCodeCardIds);
                DashCronAPI::queueRefreshesForProjectCards($projectCode, $toppsCardIds, 4, true);
            }
        } catch (Exception $e) {
            error_log($e);
        }
    }
}
