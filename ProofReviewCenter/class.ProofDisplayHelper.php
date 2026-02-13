<?php

require_once('class.Proof.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.ProofSets.php');

class ProofDisplayHelper
{

    public function __construct()
    {

    }

    public static function unpublish_proof_set($unpublishProofSet)
    {
        $proofSetTable = new ProofSets();

        @session_start();
        if (isset($_SESSION['Login']['UserID']))
            $user_id = $_SESSION['Login']['UserID'];
        else
            $user_id = 0;

        if (!is_array($unpublishProofSet)) {
            $unpublishProofSet = array($unpublishProofSet => 'unpublish');
        }

        foreach ($unpublishProofSet as $proofSetId => $action) {
            $proofSet = $proofSetTable->fetchById($proofSetId);

            if ($proofSet) {
                if ($proofSet->date_checked_out != '0000-00-00 00:00:00') {
                    return 'Proof Set has been checked out and cannot be modified: ' . $proofSet->file_name;
                }

                if ($proofSet->date_checked_in != '0000-00-00 00:00:00') {
                    return 'Proof Set has been reviewed and cannot be modified: ' . $proofSet->file_name;
                }

                $proofSet->date_published = '0000-00-00 00:00:00';
                $proofSet->unpublished_by = $user_id;
                $proofSet->save();
            }
        }
    }

    public function get_for_center($assignedToUserId = null)
    {
        if ($assignedToUserId) {
            $assignedToUserIdSql = " AND ps.assigned_to = {$assignedToUserId} ";
        } else {
            $assignedToUserIdSql = '';
        }

        return mysql_query("SELECT
                                ps.id AS id,
                                ps.file_name AS file_name,
                                ps.file_path AS file_path,
                                ps.assigned_to AS assigned_to,
                                ps.date_published AS date_published,
                                ps.date_checked_out AS date_checked_out,
                                ps.date_checked_in AS date_checked_in,
                                ps.updated_by AS updated_by,
                                ps.cumulus_record_id AS cumulus_record_id,
                                u.username AS check_out_user,
                                uu.username AS username,
                                uuu.username AS assigned_to_username,
                                ps.licensor_num,
                                ps.imposition_id,
                                pst.id AS proof_set_type_id,
                                pst.name AS proof_set_type_name
                            FROM proof_sets ps
                            LEFT JOIN users u ON u.id = ps.checked_out_by
                            LEFT JOIN users uu ON ps.created_by = uu.id
                            LEFT JOIN users uuu ON ps.assigned_to = uuu.id
                            LEFT JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                            WHERE
                                ps.date_published !='0000-00-00 00:00:00'
                                AND ps.date_checked_in='0000-00-00 00:00:00'
                                {$assignedToUserIdSql}
                            ORDER BY
                                ps.file_name ASC");
    }

    /**
     * @param int|null $projectId
     * @param $groupName
     * @param $proof_set_type_id
     * @param $side
     * @param int $pcUserId
     * @param string $rejectionStatus
     * @param int $startRow
     * @param int $endRow
     * @return bool|resource
     */
    public function get_for_archive($projectId, $groupName, $proof_set_type_id,
                                    $side, $pcUserId, $rejectionStatus,
                                    $startRow = 0, $endRow = 200)
    {
        if ($groupName) {
            $groupNameSplit = explode("_", $groupName);
            $groupType = array_shift($groupNameSplit);
            $groupId = (int)array_pop($groupNameSplit);
        } else {
            $groupType = null;
            $groupId = null;
        }

        if ($projectId) {
            $prSql = " AND co.project_id = {$projectId} ";
            $limitDaysBack = "  ";
        } else {
            $prSql = "  ";
            $limitDaysBack = " ps.date_published >= now() - interval 15 day AND ";
        }

        if ($groupType && $groupId) {
            if ($groupType === 'subsets') {
                $psts = new ProofSetTypes();
                $pst = $psts->fetchByName('subset');
                $suSql = " AND su.id = {$groupId} AND ps.proof_set_type = {$pst->id} ";
            } else if ($groupType === 'boards') {
                $psts = new ProofSetTypes();
                $pst = $psts->fetchByName('board');
                $suSql = " AND cp.board = {$groupId} AND ps.proof_set_type = {$pst->id} ";
            } else if ($groupType === 'impositions') {
                $suSql = " AND ps.imposition_id = {$groupId} ";
            } else {
                $suSql = '';
            }
        } else $suSql = '';

        if ($proof_set_type_id) {
            $pstIdSql = " AND ps.proof_set_type = {$proof_set_type_id} ";
        } else {
            $pstIdSql = '';
        }

        if ($side) {
            $sideSql = " AND psp.card_panel_side = '" . mysql_real_escape_string($side) . "' ";
        } else {
            $sideSql = '';
        }

        if ($pcUserId) {
            $pcUserIdSql = " AND pr.production_coordinator = {$pcUserId} ";
        } else {
            $pcUserIdSql = '';
        }

        if ($rejectionStatus === 'with_rejections') {
            $rejectionStatusSql = " HAVING numCPSRejected > 0 ";
        } else if ($rejectionStatus === 'without_rejections') {
            $rejectionStatusSql = " HAVING numCPSRejected = 0 ";
        } else {
            $rejectionStatusSql = '';
        }

        $limit = $endRow - $startRow;

        $query = "SELECT
					ps.id AS id,
					ps.file_name AS file_name,
					DATE_FORMAT(ps.date_checked_in, '%m/%d/%y %h:%i %p') AS date_checked_in,
					(SELECT username FROM users WHERE id = ps.checked_in_by) AS checked_in_by_username,
                    COUNT(psp.id)                                            AS numCPS,
                    SUM(CASE WHEN psp.status = 'A' THEN 1 ELSE 0 END)        AS numCPSApproved,
                    SUM(CASE WHEN psp.status = 'R' THEN 1 ELSE 0 END)        AS numCPSRejected,
                    u_pc.username                                            AS production_coordinator,
                    (SELECT psar.id FROM proof_set_additional_requests psar WHERE psar.proof_set_id = ps.id LIMIT 1) AS has_additional_requests
				FROM proof_sets ps
				INNER JOIN proof_set_pages psp ON ps.id = psp.proof_set_id
				                                    AND psp.is_blank = 0
				                                    {$sideSql}
				INNER JOIN card_panels cp ON psp.card_panel_id = cp.id
				INNER JOIN cards ca ON cp.card_id = ca.id AND ca.active = 1
				INNER JOIN subsets su ON ca.subset_id = su.id
				INNER JOIN components co ON su.component_id = co.id 
				INNER JOIN projects pr ON co.project_id = pr.id
                LEFT JOIN users u_pc ON pr.production_coordinator = u_pc.id
				WHERE {$limitDaysBack} ps.date_checked_in != '0000-00-00 00:00:00'
				    {$pstIdSql}
				    {$prSql}
				    {$suSql}
				    {$pcUserIdSql}
				GROUP BY ps.id
				{$rejectionStatusSql}
				ORDER BY ps.date_checked_in DESC
				LIMIT {$limit} OFFSET {$startRow}";

        return mysql_query($query);
    }

    public function format_for_prc(&$projectCodeOptions, $filter_options, &$subsetsBeingShown, &$projectsInProofSet)
    {
        $res_center = $this->get_for_center($filter_options['assignmentUser']);
        $proof_sets = array();
        $i = 0;
        $proofSetsT = new ProofSets();

        while ($proofSet = mysql_fetch_assoc($res_center)) {
            $proofP = Proof::load($proofSet['id']);

            $is_checked_out = ($proofSet['date_checked_out'] === '0000-00-00 00:00:00') ? false : true;
            $proofSetProjectCodeArr1 = explode('_', $proofSet['file_name']);
            $is_licensor = (!empty($proofSet['licensor_num'])) ? true : false;
            $is_imposition = (!empty($proofSet['imposition_id'])) ? true : false;

            if (!in_array($proofSetProjectCodeArr1[0], $projectCodeOptions)) {
                if ($proofSetProjectCodeArr1[0] == $filter_options['projectToShow'])
                    array_unshift($projectCodeOptions, $proofSetProjectCodeArr1[0]);
                else
                    $projectCodeOptions[] = $proofSetProjectCodeArr1[0];
            }

            if ($filter_options['projectToShow'] != null) {
                $proofSetProjectCodeArr = explode('_', $proofSet['file_name']);
                if ($proofSetProjectCodeArr[0] != $filter_options['projectToShow'])
                    continue;
            }

            $query = "SELECT
                          topps_card_id,
                          project_code,
                          common
                      FROM proof_set_pages
                      WHERE
                          proof_set_id={$proofSet['id']}
                          AND is_blank=0
                      ORDER BY id DESC
                      LIMIT 1";

            $res = mysql_query($query);
            $project_category_id = null;
            $project_division_id = null;
            $cleanProofing = false;
            $tier = null;
            $proof_is_common = false;

            if (mysql_num_rows($res)) {
                $obj = mysql_fetch_object($res);
                if ($obj) $proof_is_common = ($obj->common);

                $getSubsetRes = mysql_query("SELECT
                                               su.id,
                                               su.name,
                                               pr.project_category_id,
                                               pr.project_division_id,
                                               pr.clean_proofing,
                                               pr.tier
                                            FROM cards ca
                                            INNER JOIN subsets su ON ca.subset_id = su.id
                                            INNER JOIN components co ON su.component_id = co.id
                                            INNER JOIN projects pr ON co.project_id = pr.id
                                            WHERE
                                               ca.topps_card_id='{$obj->topps_card_id}'
                                               AND pr.code='{$obj->project_code}'");

                if (mysql_num_rows($getSubsetRes)) {
                    $objGetSub = mysql_fetch_object($getSubsetRes);
                    $proofSetSubsetId = $objGetSub->id;
                    $proofSetSubsetName = "{$objGetSub->name}";
                    $proofSetSubsetNamePrefixed = "{$obj->project_code} {$objGetSub->name}";
                    $project_category_id = $objGetSub->project_category_id;
                    $project_division_id = $objGetSub->project_division_id;
                    $cleanProofing = (bool)$objGetSub->clean_proofing;
                    $tier = $objGetSub->tier;

                    $projectsInProofSet["ps{$proofSetSubsetId}~{$obj->project_code}"] = "{$proofSetSubsetId}~{$proofSetSubsetName}";

                    if (!array_key_exists($proofSetSubsetId, $subsetsBeingShown) && !in_array($proofSetSubsetNamePrefixed, $subsetsBeingShown))
                        $subsetsBeingShown[$proofSetSubsetId] = $proofSetSubsetNamePrefixed;
                }
            }

            if ($filter_options['subsetToShow'] != null) {
                if ($proof_is_common) {
                    $res_com_sub = mysql_query("SELECT
                                                    subset_id
                                                FROM rdm_file_status
                                                WHERE
                                                    project_code = '{$obj->project_code}'
                                                    AND topps_card_id = '{$obj->topps_card_id}'
                                                LIMIT 1");

                    $row_com_sub = mysql_fetch_assoc($res_com_sub);
                    if ($row_com_sub) {
                        $subsetsClass = new Subsets();
                        $proofSetSubsetId = $row_com_sub['subset_id'];
                        $subset_com_o = $subsetsClass->fetchById($proofSetSubsetId);
                        if ($subset_com_o) {
                            $subsetNameDisp = "{$obj->project_code} {$subset_com_o['name']}";

                            if (!array_key_exists($proofSetSubsetId, $subsetsBeingShown) && !in_array($subsetNameDisp, $subsetsBeingShown)) {
                                $subsetsBeingShown[$proofSetSubsetId] = $subsetNameDisp;
                            }

                            $projectsInProofSet["ps{$proofSetSubsetId}~{$obj->project_code}"] = "{$proofSetSubsetId}~{$subset_com_o['name']}";
                            $projectsClass = new Projects();
                            $project_com_o = $projectsClass->fetchByCode($obj->project_code);

                            if ($project_com_o) {
                                $project_category_id = $project_com_o->project_category_id;
                                $project_division_id = $project_com_o->project_division_id;
                            }
                        }
                    } else {
                        continue;
                    }
                } else if (empty($proofSetSubsetId) || !isset($objGetSub) || !is_object($objGetSub)) {
                    continue;
                }

                if ($proofSetSubsetId != $filter_options['subsetToShow'])
                    continue;
            }

            if ($filter_options['sportToShow'] != null && $project_category_id != null) {
                if ($project_category_id != $filter_options['sportToShow'])
                    continue;
            }

            if ($filter_options['divisionToShow'] != null && $project_division_id != null) {
                if ($project_division_id != $filter_options['divisionToShow'])
                    continue;
            }

            if ($filter_options['typeToShow'] != null && $proofSet['proof_set_type_id'] != null) {
                if ($proofSet['proof_set_type_id'] != $filter_options['typeToShow'])
                    continue;
            }

            if ($filter_options['sideToShow'] != null) {
                $proofSetSideArr = explode('_', $proofSet['file_name']);

                foreach ($proofSetSideArr as $val1) {
                    if (strpos($val1, 'FR') !== false)
                        $proofSetSide = 'FR';
                    else if (strpos($val1, 'BK') !== false)
                        $proofSetSide = 'BK';
                }

                if (isset($proofSetSide) && $proofSetSide != $filter_options['sideToShow'])
                    continue;
            }

            if ($filter_options['statusToShow'] != null) {
                if ($is_checked_out)
                    $proofSetStatus = 'Checked out';
                else
                    $proofSetStatus = 'Not checked out';

                if ($proofSetStatus != $filter_options['statusToShow'])
                    continue;
            }

            $proof_sets[$i]['id'] = $proofSet['id'];
            $proof_sets[$i]['file_name_url'] = urlencode($proofSet['file_name']);
            if ($is_checked_out) {
                $proof_sets[$i]['link'] = '<a class="viewAnnotations" href="proofReviewCenter.php?id='
                    . htmlentities($proofSet['id'])
                    . '">View</a>';
            } else {
                if (isset($proofSet['proof_set_type_name']) && $proofSet['proof_set_type_name'] === 'scatter') {
                    $proof_sets[$i]['link'] = "<a href='javascript:;' class=\"checkOut set_checked_out\" id=\"psid_{$proofSet['id']}\">Check Out</a>";
                } else {
                    $proofSetO = $proofSetsT->fetchById($proofSet['id']);

                    if ($proofSetO->isFilePathERQ()) {
                        $proof_sets[$i]['link'] = "<a href='downloadProofSetERQ.php?proofSetId={$proofSet['id']}' class=\"checkOut download_proof_set_confirm\" target=\"_blank\" id=\"psid_{$proofSet['id']}\">Check Out</a>";
                    } else {
                        $file_url = "downloadProofSet.php?proofSetId=" . $proofSet['id'];
                        $proof_sets[$i]['link'] = "<a href='{$file_url}' class=\"checkOut download_proof_set_confirm\" target=\"_blank\" id=\"psid_{$proofSet['id']}\">Check Out</a>";
                    }
                }
            }

            $proof_sets[$i]['file_name'] = "";

            if ($is_licensor) {
                $proof_sets[$i]['file_name'] .= "<img title='Licensor Proof' alt='Licensor Proof' style='width: 12px;' src=\"../images/star.png\"/>";
            } else if ($is_imposition) {
                $proof_sets[$i]['file_name'] .= "<b>Imposition</b> ";
            }

            $proof_sets[$i]['file_name'] .= substr(htmlentities($proofSet['file_name']), 0, -4);

            if ($is_licensor && !empty($proofSet['username']))
                $proof_sets[$i]['file_name'] .= " by {$proofSet['username']} ";

            $proof_sets[$i]['assigned_to'] = $proofSet['assigned_to'];
            $proof_sets[$i]['assigned_to_full_name'] = Login::getSpecificUserInfo($proofSet['assigned_to'], 'Full Name');

            $proofSet['date_published'] = date("m/d/Y g:i A", strtotime($proofSet['date_published']));
            $proof_sets[$i]['date_published'] = (strpos($proofSet['date_published'], "12/31/1969") !== false) ? '' : $proofSet['date_published'];

            $assignedRes = mysql_query("select time_assigned, assigned_to from proof_assignment_log where proof_set_id = {$proofSet['id']} ORDER BY id DESC LIMIT 1");
            $assignedRow = mysql_fetch_assoc($assignedRes);
            $proof_sets[$i]['date_assigned'] = ($assignedRow && $assignedRow['time_assigned'] && $assignedRow['assigned_to'] && $assignedRow['assigned_to'] == $proofSet['assigned_to']) ? date("m/d/Y g:i A", strtotime($assignedRow['time_assigned'])) : '';

            $resGetCountCardPanels = mysql_query("SELECT
                                                    proof_set_pages.topps_card_id
                                                  FROM proof_set_pages
                                                  INNER JOIN card_panels ON proof_set_pages.card_panel_id = card_panels.id
                                                  INNER JOIN cards ON card_panels.card_id = cards.id
                                                  WHERE
                                                    proof_set_pages.proof_set_id={$proofSet['id']}
                                                    AND proof_set_pages.is_blank=0
                                                    AND cards.active = 1
                                                  ORDER BY proof_set_pages.id");

            if (mysql_num_rows($resGetCountCardPanels) === 0) {
                $resGetCountCardPanels = mysql_query("SELECT
                                                    proof_set_pages.topps_card_id
                                                  FROM proof_set_pages
                                                  WHERE
                                                    proof_set_pages.proof_set_id={$proofSet['id']}
                                                    AND proof_set_pages.is_blank=0
                                                  ORDER BY proof_set_pages.id");
            }

            $proof_sets[$i]['card_panel_sides_num'] = mysql_num_rows($resGetCountCardPanels);
            $firstCardObj = mysql_fetch_object($resGetCountCardPanels);
            $firstCardInProof = ($firstCardObj) ? $firstCardObj->topps_card_id : '';
            $proof_sets[$i]['first_card_in_proof_link'] = "<a href='#' class='viewCardList' title='View Card List' id='{$proofSet['id']}'>{$firstCardInProof}</a>";
            $proof_sets[$i]['first_card_in_proof'] = $firstCardInProof;
            $proof_sets[$i]['clean_proofing'] = $cleanProofing;
            $proof_sets[$i]['tier'] = $tier;

            if ($proofP) {
                $proof_sets[$i]['files_to_printer_date'] = $proofP->get_files_to_printer_date();
            }

            $i++;
        }

        return $proof_sets;
    }
}
