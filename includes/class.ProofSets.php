<?php
require_once('class.ProofSet.php');
require_once('class.ProofSetPages.php');
require_once('class.ProofSetPageAnnotationComments.php');
require_once('class.ProofSetTypes.php');
require_once('class.Projects.php');
require_once('class.QueuedAnnotation.php');
require_once(PATH_APPLICATION_BASE . 'ProofReviewCenter\\class.ProofGroups.php');
require_once(PATH_APPLICATION_BASE . 'ProofReviewCenter\\class.GlobalAnnotation.php');
require_once(PATH_APPLICATION_BASE . 'ProofReviewCenter\\class.CardPanelSide.php');
require_once('function.NoResponseCurlRequest.php');
require_once('Zend/Mail.php');
require_once('Zend/Mail/Transport/Smtp.php');
require_once('class.ToppsDailyScheduleRows.php');
require_once('class.DashCronAPI.php');
require_once('class.DataRepositorySets.php');
require_once('class.DataRepository.php');
require_once(PATH_APPLICATION_BASE . 'ProofReviewCenter\\class.AnnotationCenter.php');

class ProofSets extends TableBaseAbstract
{
    protected $_name = 'proof_sets';
    protected $_rowClass = 'ProofSet';
    protected static $cumulus_published_column_name = null;

    /**
     * @param int $id
     * @return ProofSet|null
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    public function fetchByFileName($fileName)
    {
        return $this->fetchRow($this->select()->where('file_name = ?', $fileName));
    }

    public function fetchByCumulusRecordId($cumulusRecordId)
    {
        return $this->fetchRow($this->select()->where('cumulus_record_id = ?', $cumulusRecordId));
    }

    /**
     * @param $start
     * @param $end
     * @return ProofSet[]
     */
    public function fetchReturnDateBetween($start, $end)
    {
        $sel = $this->select()
            ->where("date_published != '0000-00-00 00:00:00'")
            ->where("robot_round_letter=''")
            ->where("DATE(date_checked_in) >= ?", date('Y-m-d', strtotime($start)))
            ->where("DATE(date_checked_in) <= ?", date('Y-m-d', strtotime($end)));

        return $this->fetchAll($sel);
    }


    public function fetchReturned()
    {
        return mysql_query("SELECT
                              *
                            FROM
                              proof_sets
                            WHERE
                              proof_sets.date_checked_in !='0000-00-00 00:00:00'");
    }

    public function fetchStitcherQueued()
    {
        $sql = $this->select()->where('queue = ?', 'Stitching')
            ->where('stitcher_id = ?', '')
            ->where('stitcher_num_attempts <= ?', STITCHER_MAX_ATTEMPTS)
            ->where('stitcher_contents IS NOT NULL');

        return $this->fetchAll($sql);
    }

    public function fetchStitching()
    {
        $sql = $this->select()->where('queue = ?', 'Stitching')
            ->where('stitcher_id != ?', '')
            ->where('stitcher_num_attempts <= ?', STITCHER_MAX_ATTEMPTS);

        return $this->fetchAll($sql);
    }

    public function fetchCreateLicensorsQueued()
    {
        $sql = $this->select()
            ->where('date_published >= now() - interval 3 day')
            ->where('queue = ?', 'zPublished')
            ->where('create_licensors != ?', '0')
            ->where('create_licensors_id = ?', '')
            ->where('create_licensors_num_attempts <= ?', LICENSORS_MAX_ATTEMPTS)
            ->where('create_licensors_done = ?', '0')
            ->where('stitcher_contents IS NOT NULL'); // use stitcher contents to get paths for licensor generation

        return $this->fetchAll($sql);
    }

    public function fetchCreateLicensors()
    {
        $sql = $this->select()
            ->where('date_published >= now() - interval 3 day')
            ->where('queue = ?', 'zPublished')
            ->where('create_licensors != ?', '0')
            ->where('create_licensors_id != ?', '')
            ->where('create_licensors_num_attempts <= ?', LICENSORS_MAX_ATTEMPTS)
            ->where('create_licensors_done = ?', '0');

        return $this->fetchAll($sql);
    }

    public function check_if_common($ps_id)
    {
        $res = mysql_query("SELECT id FROM proof_set_pages WHERE proof_set_id={$ps_id} AND common=1");
        if (mysql_num_rows($res) > 0)
            return true;
        else
            return false;
    }

    public function unpublish_proof($proof_set_id, $reason)
    {
        @session_start();
        mysql_query("UPDATE proof_sets SET date_published='0000-00-00 00:00:00', proof_set_log='{$reason}', updated_by='{$_SESSION["Login"]["UserID"]}' WHERE id={$proof_set_id}");
    }

    public function has_board_been_proofed($subset_id, $board_num)
    {
        $res = mysql_query("SELECT
                                ca.topps_card_id,
                                psp.status,
                                ps.id AS proof_set_id
                            FROM projects p
                            INNER JOIN components c ON p.id = c.project_id
                            INNER JOIN subsets s ON c.id = s.component_id
                                                 AND s.proof_by_board='1'
                            INNER JOIN subset_panels sp ON s.id = sp.subset_id
                            INNER JOIN card_panels cp ON cp.subset_panel_id = sp.id
                                                      AND cp.board='{$board_num}'
                            INNER JOIN cards ca ON cp.card_id = ca.id
                            INNER JOIN
                                proof_set_pages psp ON psp.project_code = p.code
                                                    AND psp.topps_card_id = ca.topps_card_id
                                                    AND psp.is_blank='0'
                            INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                                     AND ps.date_published!='0000-00-00 00:00:00'
                                                     AND ps.licensor_num='0'
                            WHERE
                                s.id='{$subset_id}'
                                AND ca.active='1'
                            ORDER BY psp.id DESC");

        if (mysql_num_rows($res) > 0)
            return true;
        else
            return false;
    }

    public function get_latest_cps($page, $proofed_by = null)
    {

        if (empty($proofed_by))
            $proofed_by = $this->get_proofed_by($page);

        if (strtolower($proofed_by['by']) == 'board') {
            $res = mysql_query("SELECT psp.*, ps.imposition_id
                                FROM projects p
                                INNER JOIN components c ON p.id = c.project_id
                                INNER JOIN subsets s ON c.id = s.component_id
                                                     AND s.proof_by_board='1'
                                INNER JOIN subset_panels sp ON s.id = sp.subset_id
                                                            AND sp.panel_code='{$page['card_panel_code']}'
                                INNER JOIN card_panels cp ON cp.subset_panel_id = sp.id
                                                          AND cp.board='{$proofed_by['ident']}'
                                INNER JOIN cards ca ON cp.card_id = ca.id
                                INNER JOIN
                                    proof_set_pages psp ON psp.project_code = p.code
                                                        AND psp.topps_card_id = ca.topps_card_id
                                                        AND psp.card_panel_side='{$page['card_panel_side']}'
                                                        AND psp.is_blank='0'
                                                        AND psp.card_panel_code='{$page['card_panel_code']}'
                                INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                                         AND ps.licensor_num='0'
                                                         AND ps.date_published!='0000-00-00 00:00:00'
                                WHERE
                                    p.code='{$page['project_code']}'
                                    AND psp.project_code='{$page['project_code']}'
                                    AND psp.topps_card_id='{$page['topps_card_id']}'
                                    AND psp.card_panel_code='{$page['card_panel_code']}'
                                    AND psp.card_panel_side='{$page['card_panel_side']}'
                                ORDER BY ca.active DESC, psp.id DESC");

        } else {
            $res = mysql_query("SELECT psp.*, ps.imposition_id
                                FROM cards ca
                                INNER JOIN card_panels cp ON ca.id = cp.card_id
                                INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                                                            AND sp.panel_code='{$page['card_panel_code']}'
                                INNER JOIN subsets s ON ca.subset_id = s.id
                                                     AND s.proof_by_board='0'
                                INNER JOIN components c ON s.component_id = c.id
                                INNER JOIN projects p ON c.project_id = p.id
                                INNER JOIN proof_set_pages psp ON psp.project_code = p.code
                                                              AND psp.topps_card_id = ca.topps_card_id
                                                              AND psp.card_panel_side='{$page['card_panel_side']}'
                                                              AND psp.is_blank='0'
                                                              AND psp.card_panel_code='{$page['card_panel_code']}'
                                INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                                         AND ps.licensor_num='0'
                                                         AND ps.date_published!='0000-00-00 00:00:00'
                                WHERE
                                    s.id='{$proofed_by['ident']}'
                                    AND psp.project_code='{$page['project_code']}'
                                    AND psp.topps_card_id='{$page['topps_card_id']}'
                                    AND psp.card_panel_code='{$page['card_panel_code']}'
                                    AND psp.card_panel_side='{$page['card_panel_side']}'
                                ORDER BY ca.active DESC, psp.id DESC");
        }

        return mysql_fetch_assoc($res);
    }

    public function get_latest_cps_by_card_panel_id_side($card_panel_id, $side)
    {

        $res = mysql_query("SELECT psp.*, ps.imposition_id
                            FROM card_panels cp
                            INNER JOIN cards ca ON cp.card_id = ca.id
                            INNER JOIN proof_set_pages psp ON psp.card_panel_id = cp.id
                                                          AND psp.card_panel_side='{$side}'
                                                          AND psp.is_blank=0
                            INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                                     AND ps.licensor_num=0
                                                     AND ps.date_published!='0000-00-00 00:00:00'
                            WHERE
                                cp.id={$card_panel_id}
                            ORDER BY ca.active DESC, psp.id DESC
                            LIMIT 1");

        return mysql_fetch_assoc($res);
    }

    public function get_latest_cps_version($page, $proofed_by = null)
    {
        $row = $this->get_latest_cps($page, $proofed_by);
        if (empty($row) || empty($row['version']))
            return 0;
        else
            return $row['version'];
    }

    public function get_latest_proof_version_for_group($project_code, $card_panel_code, $card_panel_side, $proofed_by, $proofed_by_ident)
    {
        if (strtolower($proofed_by) == 'board') {
            $res = mysql_query("SELECT COUNT(DISTINCT ps.id) AS total_rounds
                                FROM projects p
                                INNER JOIN components c ON p.id = c.project_id
                                INNER JOIN subsets s ON c.id = s.component_id
                                                     AND s.proof_by_board='1'
                                INNER JOIN subset_panels sp ON s.id = sp.subset_id
                                                            AND sp.panel_code='{$card_panel_code}'
                                INNER JOIN card_panels cp ON cp.subset_panel_id = sp.id
                                                          AND cp.board='{$proofed_by_ident}'
                                INNER JOIN cards ca ON cp.card_id = ca.id
                                INNER JOIN
                                    proof_set_pages psp ON psp.project_code = p.code
                                                        AND psp.topps_card_id = ca.topps_card_id
                                                        AND psp.card_panel_side='{$card_panel_side}'
                                                        AND psp.is_blank='0'
                                                        AND psp.card_panel_code='{$card_panel_code}'
                                INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                                         AND ps.licensor_num='0'
                                                         AND ps.imposition_id='0'
                                                         AND ps.date_published!='0000-00-00 00:00:00'
                                                         AND ps.robot_round_letter=''
                                WHERE
                                    p.code='{$project_code}'
                                    AND ca.active=1");
        } else {
            $res = mysql_query("SELECT COUNT(DISTINCT ps.id) AS total_rounds
                                FROM cards ca
                                INNER JOIN card_panels cp ON ca.id = cp.card_id
                                INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                                                            AND sp.panel_code='{$card_panel_code}'
                                INNER JOIN subsets s ON ca.subset_id = s.id
                                                     AND s.proof_by_board=0
                                INNER JOIN components c ON s.component_id = c.id
                                INNER JOIN projects p ON c.project_id = p.id
                                INNER JOIN proof_set_pages psp ON psp.project_code = p.code
                                                              AND psp.topps_card_id = ca.topps_card_id
                                                              AND psp.card_panel_side='{$card_panel_side}'
                                                              AND psp.is_blank=0
                                                              AND psp.card_panel_code='{$card_panel_code}'
                                INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                                         AND ps.licensor_num=0
                                                         AND ps.imposition_id=0
                                                         AND ps.date_published!='0000-00-00 00:00:00'
                                                         AND ps.robot_round_letter=''
                                WHERE
                                    s.id='{$proofed_by_ident}'
                                    AND ca.active=1");
        }

        $row = mysql_fetch_assoc($res);
        return $row['total_rounds'];
    }

    public function get_latest_proof_for_group($project_code, $card_panel_code, $card_panel_side, $proofed_by, $proofed_by_ident)
    {
        if (strtolower($proofed_by) == 'board') {
            $res = mysql_query("SELECT ps.*
                                FROM projects p
                                INNER JOIN components c ON p.id = c.project_id
                                INNER JOIN subsets s ON c.id = s.component_id
                                                     AND s.proof_by_board=1
                                INNER JOIN subset_panels sp ON s.id = sp.subset_id
                                                            AND sp.panel_code='{$card_panel_code}'
                                INNER JOIN card_panels cp ON cp.subset_panel_id = sp.id
                                                          AND cp.board={$proofed_by_ident}
                                INNER JOIN cards ca ON cp.card_id = ca.id
                                INNER JOIN
                                    proof_set_pages psp ON psp.project_code = p.code
                                                        AND psp.topps_card_id = ca.topps_card_id
                                                        AND psp.card_panel_side='{$card_panel_side}'
                                                        AND psp.is_blank=0
                                                        AND psp.card_panel_code='{$card_panel_code}'
                                INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                                         AND ps.licensor_num=0
                                                         AND ps.imposition_id=0
                                                         AND ps.date_published!='0000-00-00 00:00:00'
                                WHERE
                                    p.code='{$project_code}'
                                    AND ca.active=1
                                ORDER BY ps.id DESC
                                LIMIT 1");
        } else {
            $res = mysql_query("SELECT ps.*
                                FROM cards ca
                                INNER JOIN card_panels cp ON ca.id = cp.card_id
                                INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                                                            AND sp.panel_code='{$card_panel_code}'
                                INNER JOIN subsets s ON ca.subset_id = s.id
                                                     AND s.proof_by_board=0
                                INNER JOIN components c ON s.component_id = c.id
                                INNER JOIN projects p ON c.project_id = p.id
                                INNER JOIN proof_set_pages psp ON psp.project_code = p.code
                                                              AND psp.topps_card_id = ca.topps_card_id
                                                              AND psp.card_panel_side='{$card_panel_side}'
                                                              AND psp.is_blank=0
                                                              AND psp.card_panel_code='{$card_panel_code}'
                                INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                                         AND ps.licensor_num=0
                                                         AND ps.imposition_id=0
                                                         AND ps.date_published!='0000-00-00 00:00:00'
                                WHERE
                                    s.id={$proofed_by_ident}
                                    AND ca.active=1
                                ORDER BY ps.id DESC
                                LIMIT 1");
        }

        return mysql_fetch_assoc($res);
    }

    public function get_latest_robot_letter_for_group($project_code, $card_panel_code, $card_panel_side, $proofed_by, $proofed_by_ident)
    {
        if (strtolower($proofed_by) == 'board') {
            $res = mysql_query("SELECT ps.robot_round_letter
                                FROM projects p
                                INNER JOIN components c ON p.id = c.project_id
                                INNER JOIN subsets s ON c.id = s.component_id
                                                     AND s.proof_by_board='1'
                                INNER JOIN subset_panels sp ON s.id = sp.subset_id
                                                            AND sp.panel_code='{$card_panel_code}'
                                INNER JOIN card_panels cp ON cp.subset_panel_id = sp.id
                                                          AND cp.board='{$proofed_by_ident}'
                                INNER JOIN cards ca ON cp.card_id = ca.id
                                INNER JOIN
                                    proof_set_pages psp ON psp.project_code = p.code
                                                        AND psp.topps_card_id = ca.topps_card_id
                                                        AND psp.card_panel_side='{$card_panel_side}'
                                                        AND psp.is_blank='0'
                                                        AND psp.card_panel_code='{$card_panel_code}'
                                INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                                         AND licensor_num='0'
                                                         AND ps.date_published!='0000-00-00 00:00:00'
                                                         AND ps.robot_round_letter=''
                                WHERE
                                    p.code='{$project_code}'
                                    AND ca.active=1
                                ORDER BY ps.robot_round_letter DESC
                                LIMIT 1");
        } else {
            $res = mysql_query("SELECT ps.robot_round_letter
                                FROM cards ca
                                INNER JOIN card_panels cp ON ca.id = cp.card_id
                                INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                                                            AND sp.panel_code='{$card_panel_code}'
                                INNER JOIN subsets s ON ca.subset_id = s.id
                                                     AND s.proof_by_board='0'
                                INNER JOIN components c ON s.component_id = c.id
                                INNER JOIN projects p ON c.project_id = p.id
                                INNER JOIN proof_set_pages psp ON psp.project_code = p.code
                                                              AND psp.topps_card_id = ca.topps_card_id
                                                              AND psp.card_panel_side='{$card_panel_side}'
                                                              AND psp.is_blank='0'
                                                              AND psp.card_panel_code='{$card_panel_code}'
                                INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                                         AND licensor_num='0'
                                                         AND ps.date_published!='0000-00-00 00:00:00'
                                                         AND ps.robot_round_letter=''
                                WHERE
                                    s.id='{$proofed_by_ident}'
                                    AND ca.active=1
                                ORDER BY ps.robot_round_letter DESC
                                LIMIT 1");
        }

        $row = mysql_fetch_assoc($res);
        if ($row['robot_round_letter'] == '') {
            return 'a';
        } else {
            return $row['robot_round_letter'];
        }
    }

    public function get_robot_main_parent($project_code, $card_panel_code, $card_panel_side, $proofed_by, $proofed_by_ident, $version, $to_select = null)
    {

        if (!$to_select) {
            $to_select = "ps.robot_round_letter, ps.id AS proof_set_id";
        }

        if (strtolower($proofed_by) == 'board') {
            $res = mysql_query("SELECT {$to_select}
                                FROM projects p
                                INNER JOIN components c ON p.id = c.project_id
                                INNER JOIN subsets s ON c.id = s.component_id
                                                     AND s.proof_by_board='1'
                                INNER JOIN subset_panels sp ON s.id = sp.subset_id
                                                            AND sp.panel_code='{$card_panel_code}'
                                INNER JOIN card_panels cp ON cp.subset_panel_id = sp.id
                                                          AND cp.board='{$proofed_by_ident}'
                                INNER JOIN cards ca ON cp.card_id = ca.id
                                INNER JOIN
                                    proof_set_pages psp ON psp.project_code = p.code
                                                        AND psp.topps_card_id = ca.topps_card_id
                                                        AND psp.card_panel_side='{$card_panel_side}'
                                                        AND psp.is_blank='0'
                                                        AND psp.card_panel_code='{$card_panel_code}'
                                INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                                         AND licensor_num='0'
                                                         AND ps.date_published!='0000-00-00 00:00:00'
                                                         AND ps.robot_round_letter=''
                                WHERE
                                    p.code='{$project_code}'
                                    AND ca.active=1
                                    AND ps.version='{$version}'
                                ORDER BY ps.id DESC
                                LIMIT 1");
        } else {
            $res = mysql_query("SELECT {$to_select}
                                FROM cards ca
                                INNER JOIN card_panels cp ON ca.id = cp.card_id
                                INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                                                            AND sp.panel_code='{$card_panel_code}'
                                INNER JOIN subsets s ON ca.subset_id = s.id
                                                     AND s.proof_by_board='0'
                                INNER JOIN components c ON s.component_id = c.id
                                INNER JOIN projects p ON c.project_id = p.id
                                INNER JOIN proof_set_pages psp ON psp.project_code = p.code
                                                              AND psp.topps_card_id = ca.topps_card_id
                                                              AND psp.card_panel_side='{$card_panel_side}'
                                                              AND psp.is_blank='0'
                                                              AND psp.card_panel_code='{$card_panel_code}'
                                INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                                         AND licensor_num='0'
                                                         AND ps.date_published!='0000-00-00 00:00:00'
                                                         AND ps.robot_round_letter=''
                                WHERE
                                    s.id='{$proofed_by_ident}'
                                    AND ca.active=1
                                    AND ps.version='{$version}'
                                ORDER BY ps.id DESC
                                LIMIT 1");
        }

        $row = mysql_fetch_assoc($res);
        if (empty($row['robot_round_letter'])) {
            return $row['proof_set_id'];
        }
    }

    public function combine_proof_set_children($robot_children)
    {
        $robot_children_new = array();
        foreach ($robot_children as $child) {
            $robot_children_new[0]['robot_round_letter'] = $child['robot_round_letter'];
            $robot_children_new[0]['file_name'] = $child['file_name'];
            $robot_children_new[0]['proof_set_id'] = $child['proof_set_id'];

            foreach ($child['pages'] as $cps_str => $page) {
                $robot_children_new[0]['pages'][$cps_str]['proof_set_page_id'] = $page['proof_set_page_id'];
                $robot_children_new[0]['pages'][$cps_str]['status'] = $page['status'];
                $robot_children_new[0]['pages'][$cps_str]['project_code'] = $page['project_code'];
                $robot_children_new[0]['pages'][$cps_str]['tcid'] = $page['tcid'];
                $robot_children_new[0]['pages'][$cps_str]['cpc'] = $page['cpc'];
                $robot_children_new[0]['pages'][$cps_str]['cps'] = $page['cps'];
                $robot_children_new[0]['pages'][$cps_str]['full_cps_str'] = $page['full_cps_str'];
                $robot_children_new[0]['pages'][$cps_str]['page_version'] = $page['page_version'];
                $robot_children_new[0]['pages'][$cps_str]['cps_str_disp'] = $page['cps_str_disp'];

                if (isset($page['card_id'])) {
                    $robot_children_new[0]['pages'][$cps_str]['card_id'] = $page['card_id'];
                }

                $robot_children_new[0]['pages'][$cps_str]['page_number'] = $page['page_number'];
                $robot_children_new[0]['pages'][$cps_str]['robot_round_letter'] = $page['robot_round_letter'];

                if (empty($robot_children_new[0]['robot_round_letter'])) {
                    $robot_children_new[0]['originals'][] = $page['proof_set_page_id'];
                }

                if (!isset($robot_children_new[0]['pages'][$cps_str]['annotations'])) {
                    $robot_children_new[0]['pages'][$cps_str]['annotations'] = array();
                }

                foreach ($page['annotations'] as $anno) {
                    $robot_children_new[0]['pages'][$cps_str]['annotations'][$anno['annotation_id']] = $anno;
                }
            }
        }

        return $robot_children_new;
    }

    public function get_robot_children_query($project_code, $card_panel_code, $card_panel_side, $proofed_by, $proofed_by_ident, $version, $to_sel, $specific_tcid = null)
    {

        if (!empty($specific_tcid)) {
            $specific_tcid = " AND ca.topps_card_id='{$specific_tcid}' ";
        } else {
            $specific_tcid = "";
        }

        if (strtolower($proofed_by) == 'board') {
            $res = mysql_query("SELECT
                                    {$to_sel}
                                FROM projects p
                                INNER JOIN components c ON p.id = c.project_id
                                INNER JOIN subsets s ON c.id = s.component_id
                                                     AND s.proof_by_board='1'
                                INNER JOIN subset_panels sp ON s.id = sp.subset_id
                                                            AND sp.panel_code='{$card_panel_code}'
                                INNER JOIN card_panels cp ON cp.subset_panel_id = sp.id
                                                          AND cp.board='{$proofed_by_ident}'
                                INNER JOIN cards ca ON cp.card_id = ca.id
                                INNER JOIN
                                    proof_set_pages psp ON psp.project_code = p.code
                                                        AND psp.topps_card_id = ca.topps_card_id
                                                        AND psp.card_panel_side='{$card_panel_side}'
                                                        AND psp.is_blank='0'
                                                        AND psp.card_panel_code='{$card_panel_code}'
                                INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                                         AND licensor_num='0'
                                                         AND ps.date_published!='0000-00-00 00:00:00'
                                LEFT JOIN proof_set_page_annotations pspa ON psp.id = pspa.proof_set_page_id
                                LEFT JOIN proof_set_page_annotation_comments pspac ON pspa.id = pspac.annotation_id
                                LEFT JOIN proof_set_page_annotation_notes pspan ON pspa.id = pspan.annotation_id
                                LEFT JOIN proof_set_additional_requests psar ON ps.id = psar.proof_set_id
                                LEFT JOIN users u_req ON psar.updated_by = u_req.id
                                LEFT JOIN users u_anno ON pspa.updated_by = u_anno.id
                                LEFT JOIN users u_comm ON pspac.user_id = u_comm.id
                                LEFT JOIN users u_stet ON pspan.updated_by = u_stet.id
                                WHERE
                                    p.code='{$project_code}'
                                    AND ps.version='{$version}'
                                    AND ca.active=1
                                    {$specific_tcid}
                                ORDER BY ps.id ASC");
        } else {
            $res = mysql_query("SELECT
                                    {$to_sel}
                                FROM cards ca
                                INNER JOIN card_panels cp ON ca.id = cp.card_id
                                INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                                                            AND sp.panel_code='{$card_panel_code}'
                                INNER JOIN subsets s ON ca.subset_id = s.id
                                                     AND s.proof_by_board='0'
                                INNER JOIN components c ON s.component_id = c.id
                                INNER JOIN projects p ON c.project_id = p.id
                                INNER JOIN proof_set_pages psp ON psp.project_code = p.code
                                                              AND psp.topps_card_id = ca.topps_card_id
                                                              AND psp.card_panel_side='{$card_panel_side}'
                                                              AND psp.is_blank='0'
                                                              AND psp.card_panel_code='{$card_panel_code}'
                                INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                                         AND licensor_num='0'
                                                         AND ps.date_published!='0000-00-00 00:00:00'
                                LEFT JOIN proof_set_page_annotations pspa ON psp.id = pspa.proof_set_page_id
                                LEFT JOIN proof_set_page_annotation_comments pspac ON pspa.id = pspac.annotation_id
                                LEFT JOIN proof_set_page_annotation_notes pspan ON pspa.id = pspan.annotation_id
                                LEFT JOIN proof_set_additional_requests psar ON ps.id = psar.proof_set_id
                                LEFT JOIN users u_req ON psar.updated_by = u_req.id
                                LEFT JOIN users u_anno ON pspa.updated_by = u_anno.id
                                LEFT JOIN users u_comm ON pspac.user_id = u_comm.id
                                LEFT JOIN users u_stet ON pspan.updated_by = u_stet.id
                                WHERE
                                    s.id='{$proofed_by_ident}'
                                    AND ps.version='{$version}'
                                    AND ca.active=1
                                    {$specific_tcid}
                                ORDER BY ps.id ASC");
        }

        return $res;
    }

    public function get_robot_children($project_code, $card_panel_code, $card_panel_side, $proofed_by, $proofed_by_ident, $version)
    {

        $to_sel = "ps.robot_round_letter,
                    ps.id AS proof_set_id,
                    ps.file_name,
                    ps.version AS proof_version,
                    ps.proof_priority,
                    ps.robot_round_letter,
                    psar.id AS additional_request_id,
                    psar.request AS additional_request,
                    psar.is_addressed AS additional_request_is_addressed,
                    u_req.username AS additional_request_updated_by,
                    psp.id AS proof_set_page_id,
                    pspa.id AS proof_set_page_annotation_id,
                    pspa.annotation,
                    pspa.is_addressed,
                    psp.status,
                    psp.project_code,
                    psp.topps_card_id AS tcid,
                    psp.card_panel_code AS cpc,
                    psp.card_panel_side AS cps,
                    psp.page_number,
                    psp.version AS page_version,
                    pspan.note,
                    pspan.id AS proof_set_note_id,
                    CONCAT(psp.topps_card_id, '_', psp.card_panel_code, '_', psp.card_panel_side) AS full_cps_str,
                    pspac.id AS proof_set_comment_id,
                    u_stet.username AS stet_updated_by,
                    u_comm.username AS comment_updated_by,
                    u_anno.username AS annotation_updated_by,
                    pspac.comment,
                    pspa.pickup,
                    pspa.retouch,
                    pspa.unlock_cropping,
                    pspa.recrop,
                    pspa.pip,
                    pspa.staged,
                    pspa.data,
                    pspa.xmpie,
                    pspa.is_ok_with_corx,
                    pspa.is_stetted,
                    s.name AS subset_name,
                    ca.id AS card_id";

        $res = $this->get_robot_children_query($project_code, $card_panel_code, $card_panel_side, $proofed_by, $proofed_by_ident, $version, $to_sel);

        $robots = array();
        $cps_in_robots = array();
        while ($row = mysql_fetch_assoc($res)) {
            $cps_str = "{$row['tcid']}-{$row['cpc']}-{$row['cps']}";
            $robots["{$row['robot_round_letter']}"]['proof_set_id'] = $row['proof_set_id'];
            $robots["{$row['robot_round_letter']}"]['file_name'] = $row['file_name'];
            $robots["{$row['robot_round_letter']}"]['robot_round_letter'] = $row['robot_round_letter'];
            $robots["{$row['robot_round_letter']}"]['proof_version'] = $row['proof_version'];
            $robots["{$row['robot_round_letter']}"]['proof_priority'] = $row['proof_priority'];
            $robots["{$row['robot_round_letter']}"]['pages'][$cps_str]['proof_set_page_id'] = $row['proof_set_page_id'];
            $robots["{$row['robot_round_letter']}"]['pages'][$cps_str]['status'] = $row['status'];
            $robots["{$row['robot_round_letter']}"]['pages'][$cps_str]['project_code'] = $row['project_code'];
            $robots["{$row['robot_round_letter']}"]['pages'][$cps_str]['tcid'] = $row['tcid'];
            $robots["{$row['robot_round_letter']}"]['pages'][$cps_str]['cpc'] = $row['cpc'];
            $robots["{$row['robot_round_letter']}"]['pages'][$cps_str]['cps'] = $row['cps'];
            $robots["{$row['robot_round_letter']}"]['pages'][$cps_str]['full_cps_str'] = $row['full_cps_str'];
            $robots["{$row['robot_round_letter']}"]['pages'][$cps_str]['page_version'] = $row['page_version'];
            $side_d = ($row['cps'] == 'F') ? 'Fr' : 'Bk';
            #$robots["{$row['robot_round_letter']}"]['pages'][$cps_str]['cps_str_disp'] = "{$row['tcid']}-{$row['cpc']}-{$side_d}-{$row['page_number']}";
            $robots["{$row['robot_round_letter']}"]['pages'][$cps_str]['cps_str_disp'] = "{$row['tcid']}-{$row['cpc']}-{$side_d}";
            $robots["{$row['robot_round_letter']}"]['pages'][$cps_str]['card_id'] = $row['card_id'];
            $robots["{$row['robot_round_letter']}"]['pages'][$cps_str]['page_number'] = $row['page_number'];
            $robots["{$row['robot_round_letter']}"]['pages'][$cps_str]['robot_round_letter'] = $row['robot_round_letter'];
            $robots["{$row['robot_round_letter']}"]['pages'][$cps_str]['subset_name'] = $row['subset_name'];

            $row['annotation'] = htmlspecialchars($row['annotation'], ENT_QUOTES);
            $row['note'] = htmlspecialchars($row['note'], ENT_QUOTES);
            $row['comment'] = htmlspecialchars($row['comment'], ENT_QUOTES);

            $robots["{$row['robot_round_letter']}"]['pages'][$cps_str]['annotations'][$row['proof_set_page_annotation_id']]['proof_set_page_annotation_id'] = $row['proof_set_page_annotation_id'];
            $robots["{$row['robot_round_letter']}"]['pages'][$cps_str]['annotations'][$row['proof_set_page_annotation_id']]['annotation_id'] = $row['proof_set_page_annotation_id'];
            $robots["{$row['robot_round_letter']}"]['pages'][$cps_str]['annotations'][$row['proof_set_page_annotation_id']]['annotation'] = $row['annotation'];
            $robots["{$row['robot_round_letter']}"]['pages'][$cps_str]['annotations'][$row['proof_set_page_annotation_id']]['is_addressed'] = $row['is_addressed'];
            $robots["{$row['robot_round_letter']}"]['pages'][$cps_str]['annotations'][$row['proof_set_page_annotation_id']]['annotation_updated_by'] = $row['annotation_updated_by'];

            $robots["{$row['robot_round_letter']}"]['pages'][$cps_str]['annotations'][$row['proof_set_page_annotation_id']]['robot_round_letter'] = $row['robot_round_letter'];
            $robots["{$row['robot_round_letter']}"]['pages'][$cps_str]['annotations'][$row['proof_set_page_annotation_id']]['proof_set_id'] = $row['proof_set_id'];

            $robots["{$row['robot_round_letter']}"]['pages'][$cps_str]['annotations'][$row['proof_set_page_annotation_id']]['pickup'] = $row['pickup'];
            $robots["{$row['robot_round_letter']}"]['pages'][$cps_str]['annotations'][$row['proof_set_page_annotation_id']]['retouch'] = $row['retouch'];
            $robots["{$row['robot_round_letter']}"]['pages'][$cps_str]['annotations'][$row['proof_set_page_annotation_id']]['unlock_cropping'] = $row['unlock_cropping'];
            $robots["{$row['robot_round_letter']}"]['pages'][$cps_str]['annotations'][$row['proof_set_page_annotation_id']]['recrop'] = $row['recrop'];
            $robots["{$row['robot_round_letter']}"]['pages'][$cps_str]['annotations'][$row['proof_set_page_annotation_id']]['pip'] = $row['pip'];
            $robots["{$row['robot_round_letter']}"]['pages'][$cps_str]['annotations'][$row['proof_set_page_annotation_id']]['staged'] = $row['staged'];
            $robots["{$row['robot_round_letter']}"]['pages'][$cps_str]['annotations'][$row['proof_set_page_annotation_id']]['data'] = $row['data'];
            $robots["{$row['robot_round_letter']}"]['pages'][$cps_str]['annotations'][$row['proof_set_page_annotation_id']]['xmpie'] = $row['xmpie'];
            $robots["{$row['robot_round_letter']}"]['pages'][$cps_str]['annotations'][$row['proof_set_page_annotation_id']]['is_stetted'] = $row['is_stetted'];
            $robots["{$row['robot_round_letter']}"]['pages'][$cps_str]['annotations'][$row['proof_set_page_annotation_id']]['is_ok_with_corx'] = $row['is_ok_with_corx'];

            $robots["{$row['robot_round_letter']}"]['pages'][$cps_str]['annotations'][$row['proof_set_page_annotation_id']]['comments'][$row['proof_set_comment_id']] = $row;
            $robots["{$row['robot_round_letter']}"]['pages'][$cps_str]['annotations'][$row['proof_set_page_annotation_id']]['notes'][$row['proof_set_note_id']] = $row;

            $cps_in_robots[] = $cps_str;
        }

        return array('robots' => $robots, 'cps_in_robots' => $cps_in_robots);
    }

    public function get_next_robot_letter_for_group($project_code, $card_panel_code, $card_panel_side, $proofed_by, $proofed_by_ident)
    {
        if (strtolower($proofed_by) == 'board') {
            $res = mysql_query("SELECT ps.robot_round_letter
                                FROM projects p
                                INNER JOIN components c ON p.id = c.project_id
                                INNER JOIN subsets s ON c.id = s.component_id
                                                     AND s.proof_by_board='1'
                                INNER JOIN subset_panels sp ON s.id = sp.subset_id
                                                            AND sp.panel_code='{$card_panel_code}'
                                INNER JOIN card_panels cp ON cp.subset_panel_id = sp.id
                                                          AND cp.board='{$proofed_by_ident}'
                                INNER JOIN cards ca ON cp.card_id = ca.id
                                INNER JOIN
                                    proof_set_pages psp ON psp.project_code = p.code
                                                        AND psp.topps_card_id = ca.topps_card_id
                                                        AND psp.card_panel_side='{$card_panel_side}'
                                                        AND psp.is_blank='0'
                                                        AND psp.card_panel_code='{$card_panel_code}'
                                INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                                         AND ps.licensor_num='0'
                                                         AND ps.imposition_id=0
                                                         AND ps.date_published!='0000-00-00 00:00:00'
                                WHERE
                                    p.code='{$project_code}'
                                    AND ca.active=1
                                ORDER BY ps.robot_round_letter DESC
                                LIMIT 1");
        } else {
            $res = mysql_query("SELECT ps.robot_round_letter
                                FROM cards ca
                                INNER JOIN card_panels cp ON ca.id = cp.card_id
                                INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                                                            AND sp.panel_code='{$card_panel_code}'
                                INNER JOIN subsets s ON ca.subset_id = s.id
                                                     AND s.proof_by_board='0'
                                INNER JOIN components c ON s.component_id = c.id
                                INNER JOIN projects p ON c.project_id = p.id
                                INNER JOIN proof_set_pages psp ON psp.project_code = p.code
                                                              AND psp.topps_card_id = ca.topps_card_id
                                                              AND psp.card_panel_side='{$card_panel_side}'
                                                              AND psp.is_blank='0'
                                                              AND psp.card_panel_code='{$card_panel_code}'
                                INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                                         AND ps.licensor_num='0'
                                                         AND ps.imposition_id=0
                                                         AND ps.date_published!='0000-00-00 00:00:00'
                                WHERE
                                    s.id='{$proofed_by_ident}'
                                    AND ca.active=1
                                ORDER BY ps.robot_round_letter DESC
                                LIMIT 1");
        }

        $row = mysql_fetch_assoc($res);
        if ($row['robot_round_letter'] == '') {
            return 'a';
        } else {
            $robot_round_letter = ord($row['robot_round_letter']);
            return chr($robot_round_letter + 1);
        }
    }

    public function imposition_proof_sets($proof_set)
    {
        $proofSetPagesT = new ProofSetPages();

        $ps_id = $this->insert(array(
            'file_name' => $proof_set['file_name'],
            'version' => $proof_set['proof_version'],
            'file_path' => $proof_set['file_path'],
            'assigned_to' => $proof_set['assigned_to'],
            'date_published' => date('Y-m-d H:i:s'),
            'date_checked_out' => date('Y-m-d H:i:s'),
            'proof_set_type' => $proof_set['proof_set_type'],
            'proof_set_log' => $proof_set['proof_set_log'],
            'updated_by' => $proof_set['checked_out_by'],
            'checked_out_by' => $proof_set['checked_out_by'],
            'imposition_id' => $proof_set['imposition_id'],
            'imposition_revision' => $proof_set['imposition_revision'],
            'note' => $proof_set['note']
        ));

        /*mysql_query("INSERT INTO proof_sets
                     SET
                        file_name='{$proof_set['file_name']}',
                        version='{$proof_set['proof_version']}',
                        file_path='{$proof_set['file_path']}',
                        assigned_to='{$proof_set['assigned_to']}',
                        date_published=NOW(),
                        date_checked_out=NOW(),
                        proof_set_type='{$proof_set['proof_set_type']}',
                        proof_set_log='{$proof_set['proof_set_log']}',
                        updated_by='{$proof_set['checked_out_by']}',
                        checked_out_by='{$proof_set['checked_out_by']}',
                        imposition_id='{$proof_set['imposition_id']}',
                        imposition_revision='{$proof_set['imposition_revision']}',
                        note='{$proof_set['note']}'");

        $ps_id = mysql_insert_id();*/

        foreach ($proof_set['pages'] as $page) {
            $proofSetPagesT->insert(array(
                'proof_set_id' => $ps_id,
                'page_number' => $page['page_number'],
                'project_code' => $page['project_code'],
                'topps_card_id' => $page['topps_card_id'],
                'card_panel_code' => $page['card_panel_code'],
                'card_panel_side' => $page['card_panel_side'],
                'version' => $page['version'],
                'status' => $page['status']
            ));

            /*mysql_query("INSERT INTO proof_set_pages
                 SET
                    proof_set_id='{$ps_id}',
                    page_number='{$page['page_number']}',
                    project_code='{$page['project_code']}',
                    topps_card_id='{$page['topps_card_id']}',
                    card_panel_code='{$page['card_panel_code']}',
                    card_panel_side='{$page['card_panel_side']}',
                    version='{$page['version']}',
                    status='{$page['status']}'");*/
        }

        return array('id' => $ps_id);
    }

    public function imposition_proof_sets2($proof_set)
    {
        $ps_id = false;
        try {
            $result = mysql_query('BEGIN');

            if ($result === false) {
                throw new Exception(mysql_error());
            }

            $insertPS = "INSERT INTO proof_sets 
                        (file_name, version, file_path, assigned_to, date_published, date_checked_out, 
                        proof_set_type, proof_set_log, updated_by, checked_out_by, imposition_id, imposition_revision, note)
                      VALUES
                          ('" . mysql_real_escape_string($proof_set['file_name']) . "',
                          '" . mysql_real_escape_string($proof_set['proof_version']) . "',
                          '" . mysql_real_escape_string($proof_set['file_path']) . "',
                          '" . mysql_real_escape_string($proof_set['assigned_to']) . "',
                          NOW(),
                          NOW(),
                          '" . mysql_real_escape_string($proof_set['proof_set_type']) . "',
                          '" . mysql_real_escape_string($proof_set['proof_set_log']) . "',
                          '" . mysql_real_escape_string($proof_set['checked_out_by']) . "',
                          '" . mysql_real_escape_string($proof_set['checked_out_by']) . "',
                          '" . mysql_real_escape_string($proof_set['imposition_id']) . "',
                          '" . mysql_real_escape_string($proof_set['imposition_revision']) . "',
                          '" . mysql_real_escape_string($proof_set['note']) . "'"
                . ")";
            $result = mysql_query($insertPS);

            if ($result === false) {
                mysql_query("ROLLBACK");
                throw new Exception(mysql_error());
            }

            $ps_id = mysql_insert_id();

            if ($ps_id === false) {
                mysql_query("ROLLBACK");
                throw new Exception(mysql_error());
            }

            $insertPSP = "INSERT INTO proof_set_pages 
                      (proof_set_id, page_number, project_code, topps_card_id, 
                      card_panel_code, card_panel_side, version, status) 
                      VALUES ";

            foreach ($proof_set['pages'] as $page) {
                $insertPSP .= "('" . mysql_real_escape_string($ps_id) . "', '"
                    . mysql_real_escape_string($page['page_number']) . "', '"
                    . mysql_real_escape_string($page['project_code']) . "', '"
                    . mysql_real_escape_string($page['topps_card_id']) . "', '"
                    . mysql_real_escape_string($page['card_panel_code']) . "', '"
                    . mysql_real_escape_string($page['card_panel_side']) . "', '"
                    . mysql_real_escape_string($page['version']) . "', '"
                    . mysql_real_escape_string($page['status']) . "'),";
            }

            $insertPSP = substr($insertPSP, 0, -1);
//die($insertPSP);

            $result = mysql_query($insertPSP);

            if ($result === false) {
                mysql_query("ROLLBACK");
                throw new Exception(mysql_error());
            }

            mysql_query("COMMIT");
        } catch (Exception $e) {
            // do nothing
            throw $e;
        }

        return array('id' => $ps_id);
    }

    public function get_in_queue_for_group($project_code, $card_panel_code, $card_panel_side, $proofed_by, $proofed_by_ident)
    {
        if (strtolower($proofed_by) == 'board') {
            $res = mysql_query("SELECT aq.*, u.username
                                FROM projects p
                                INNER JOIN components c ON p.id = c.project_id
                                INNER JOIN subsets s ON c.id = s.component_id
                                                     AND s.proof_by_board='1'
                                INNER JOIN subset_panels sp ON s.id = sp.subset_id
                                                            AND sp.panel_code='{$card_panel_code}'
                                INNER JOIN card_panels cp ON cp.subset_panel_id = sp.id
                                                          AND cp.board='{$proofed_by_ident}'
                                INNER JOIN cards ca ON cp.card_id = ca.id
                                INNER JOIN
                                    annotation_queue aq ON aq.project_code = p.code
                                                        AND aq.topps_card_id = ca.topps_card_id
                                                        AND aq.card_panel_side='{$card_panel_side}'
                                                        AND aq.has_flowed='0'
                                                        AND aq.card_panel_code='{$card_panel_code}'
                                INNER JOIN users u ON aq.user_id = u.id
                                WHERE
                                    p.code='{$project_code}'
                                ORDER BY aq.topps_card_id");
        } else {
            $res = mysql_query("SELECT aq.*, u.username
                                FROM cards ca
                                INNER JOIN card_panels cp ON ca.id = cp.card_id
                                INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                                                            AND sp.panel_code='{$card_panel_code}'
                                INNER JOIN subsets s ON ca.subset_id = s.id
                                                     AND s.proof_by_board='0'
                                INNER JOIN components c ON s.component_id = c.id
                                INNER JOIN projects p ON c.project_id = p.id
                                INNER JOIN
                                    annotation_queue aq ON aq.project_code = p.code
                                                        AND aq.topps_card_id = ca.topps_card_id
                                                        AND aq.card_panel_side='{$card_panel_side}'
                                                        AND aq.has_flowed='0'
                                                        AND aq.card_panel_code='{$card_panel_code}'
                                INNER JOIN users u ON aq.user_id = u.id
                                WHERE
                                    s.id='{$proofed_by_ident}'
                                ORDER BY aq.topps_card_id");
        }

        $aq = array();
        while ($row = mysql_fetch_assoc($res)) {
            $aq[] = $row;
        }

        return $aq;
    }

    public static function is_page_stetted($page, $anno_key)
    {
        if (isset($page['annotations_with_details'])
            && isset($page['annotations_with_details'][$anno_key])
            && isset($page['annotations_with_details'][$anno_key]['is_stetted'])
            && $page['annotations_with_details'][$anno_key]['is_stetted']) {
            return true;
        }

        return false;
    }

    public static function add_stet_to_anno_denied($anno_id, $user_id, $anno_current_where = 'proof_set_page_annotations')
    {
        if ($anno_current_where == 'annotation_queue') {
            mysql_query("UPDATE annotation_queue SET is_stetted=1 WHERE id={$anno_id}");
        } else {
            mysql_query("UPDATE proof_set_page_annotations SET is_stetted=1 WHERE id={$anno_id}");
            mysql_query("INSERT INTO proof_set_page_annotation_notes
                         SET
                            annotation_id={$anno_id},
                            updated_by={$user_id},
                            note='Annotation approval denied'");
        }
    }

    public function robot_proof_sets($qrps, $user_id, $from = '', $evaluate_from_flow = null, $current_user_id = 0, $change_effects_rex = false)
    {
        if (count($qrps) == 0) {
            return array();
        }
        $to_unlock = array();
        $projectsTable = new Projects();
        $is_system = (isset($GLOBALS['from_system_flow']) && $GLOBALS['from_system_flow']) ? 1 : 0;
        $projectCardIdsInProofs = array();

        foreach ($qrps as $file_name => $q_robot) {
            $project_code = null;
            $impo_extra = '';
            $first_page_ = array();
            $bulk_tracker = null;
            $from_impo = false;

            if ($evaluate_from_flow) {
                if ($evaluate_from_flow['change_effects_rex'])
                    $bulk_tracker = array();
            }

            if (isset($q_robot['imposition_id']) && !empty($q_robot['imposition_id'])) {
                $impo_extra = " imposition_id={$q_robot['imposition_id']}, imposition_revision={$q_robot['imposition_revision']}, ";
                $from_impo = true;
            }

            if (!is_numeric($q_robot['proof_set_type'])) {
                $res_get_pst = mysql_query("SELECT * FROM proof_set_types WHERE name='{$q_robot['proof_set_type']}'");
                if (mysql_num_rows($res_get_pst)) {
                    $row_get_pst = mysql_fetch_assoc($res_get_pst);
                    $q_robot['proof_set_type'] = $row_get_pst['id'];
                } else {
                    $q_robot['proof_set_type'] = 1;
                }
            }

            mysql_query("INSERT INTO proof_sets
                         SET
                            file_name='{$file_name}',
                            version='{$q_robot['proof_version']}',
                            file_path='',
                            assigned_to='0',
                            date_published=NOW(),
                            date_checked_out=NOW(),
                            date_checked_in=NOW(),
                            proof_set_type='{$q_robot['proof_set_type']}',
                            proof_set_log='Robot proofset initialized by annotation flow.',
                            updated_by='{$user_id}',
                            checked_out_by='{$user_id}',
                            checked_in_by='{$user_id}',
                            {$impo_extra}
                            robot_round_letter='{$q_robot['robot_round_letter']}'");

            $ps_id = mysql_insert_id();
            $pg_num = 1;
            $all_stet = true;

            foreach ($q_robot['pages'] as $page) {
                if (empty($first_page_))
                    $first_page_ = $page;

                mysql_query("INSERT INTO proof_set_pages
                     SET
                        proof_set_id='{$ps_id}',
                        page_number='{$pg_num}',
                        project_code='{$page['project_code']}',
                        topps_card_id='{$page['topps_card_id']}',
                        card_panel_code='{$page['card_panel_code']}',
                        card_panel_side='{$page['card_panel_side']}',
                        version='{$page['cps_version']}',
                        status='{$page['status_to_change_to']}',
                        updated_by='{$user_id}',
                        status_updated_by='{$user_id}'");

                $pg_num++;
                $project_code = $page['project_code'];
                $psp_id = mysql_insert_id();
                $cps_now_rejected = false;

                if ($page['project_code'] && $page['topps_card_id']) {
                    $projectCardIdsInProofs[$page['project_code']][$page['topps_card_id']] = true;
                }

                if (isset($page['annotations_with_details']) && !empty($page['annotations_with_details'])) {
                    foreach ($page['annotations_with_details'] as $annotation) {
                        if (!is_array($annotation))
                            continue;

                        $annotation['annotation'] = mysql_real_escape_string($annotation['annotation']);

                        $card_subject_id = (!empty($annotation['card_subject_id'])
                            && is_numeric($annotation['card_subject_id'])) ?
                            $annotation['card_subject_id'] : 'NULL';

                        $categoryId = (!empty($annotation['category_id'])
                            && is_numeric($annotation['category_id'])) ?
                            $annotation['category_id'] : 1;

                        $isMaster = (isset($annotation['is_master'])) ?
                            (int)$annotation['is_master'] : 0;

                        $rootCauseId = (!empty($annotation['root_cause_id'])
                            && is_numeric($annotation['root_cause_id'])) ?
                            $annotation['root_cause_id'] : 1;

                        $isLicensor = (isset($annotation['is_licensor'])) ?
                            (int)$annotation['is_licensor'] : 0;

                        $explanation = (isset($annotation['explanation']) && strlen($annotation['explanation'])) ?
                            mysql_real_escape_string($annotation['explanation']) : '';

                        mysql_query("INSERT INTO proof_set_page_annotations
                                     SET
                                        proof_set_page_id='{$psp_id}',
                                        annotation='{$annotation['annotation']}',
                                        updated_by='{$annotation['user_id']}',
                                        dt_added=NOW(),
                                        card_subject_id={$card_subject_id},
                                        category_id={$categoryId},
                                        is_master={$isMaster},
                                        root_cause_id={$rootCauseId},
                                        explanation='{$explanation}',
                                        is_licensor={$isLicensor},
                                        is_system={$is_system}");

                        $anno_id = mysql_insert_id();

                        if (!empty($annotation['is_stetted'])) {
                            mysql_query("UPDATE proof_set_page_annotations SET is_stetted=1 WHERE id={$anno_id}");
                            mysql_query("INSERT INTO proof_set_page_annotation_notes
                                         SET
                                            annotation_id={$anno_id},
                                            updated_by={$annotation['user_id']},
                                            note='Annotation approval denied'");
                        } else {
                            $cps_now_rejected = true;
                            $change_effects_rex = true;
                            $all_stet = false;
                        }

                        if (isset($annotation['comments']) && is_array($annotation['comments'])) {
                            foreach ($annotation['comments'] as $comment) {
                                $com_text = mysql_real_escape_string($comment['comment']);

                                mysql_query("INSERT INTO proof_set_page_annotation_comments
                                             SET
                                                 annotation_id={$anno_id},
                                                 user_id={$comment['user_id']},
                                                 is_system={$comment['is_system']},
                                                 date_added=NOW(),
                                                 comment='{$com_text}'");
                            }
                        }

                        if ($from == 'queue' && !empty($current_user_id)) {
                            mysql_query("INSERT INTO proof_set_page_annotation_comments
                                         SET
                                             annotation_id={$anno_id},
                                             user_id={$current_user_id},
                                             is_system=1,
                                             comment='Released from queue'");
                        }

                        if (is_array($bulk_tracker))
                            $bulk_tracker["{$annotation['annotation']}"][] = $anno_id;
                    }
                } else {
                    foreach ($page['annotations'] as $anno_key => $annotation) {
                        $annotation = mysql_real_escape_string($annotation);
                        mysql_query("INSERT INTO proof_set_page_annotations
                                     SET
                                        proof_set_page_id='{$psp_id}',
                                        annotation='{$annotation}',
                                        updated_by='{$user_id}',
                                        dt_added=NOW(),
                                        is_system={$is_system}");

                        $anno_id = mysql_insert_id();

                        if ($evaluate_from_flow && self::is_page_stetted($page, $anno_key)) {
                            self::add_stet_to_anno_denied($anno_id, $user_id, 'proof_set_page_annotations');
                        } else {
                            $cps_now_rejected = true;
                            $change_effects_rex = true;
                            $all_stet = false;
                        }

                        if (is_array($bulk_tracker))
                            $bulk_tracker["{$annotation}"][] = $anno_id;
                    }
                }

                if ($page['status_to_change_to'] == 'R') {
                    $to_unlock[] = $page;
                }

                if (!$cps_now_rejected) {
                    $psp_row_res = mysql_query("SELECT card_panel_id FROM proof_set_pages WHERE id={$psp_id}");
                    $psp_row = mysql_fetch_assoc($psp_row_res);

                    if ($psp_row) {
                        $cps_ = CardPanelSide::get_card_panel_side($psp_row['card_panel_id'], $page['card_panel_side']);
                        if (!$cps_->has_open_annotations) {
                            mysql_query("UPDATE proof_set_pages SET status='A' WHERE id={$psp_id}");
                        }
                    }
                }
            }

            if (!$from_impo && is_array($bulk_tracker) && count($bulk_tracker)) {
                foreach ($bulk_tracker as $anno_str => $anno_ids) {
                    if (count($anno_ids) > 1) {
                        $global_ = GlobalAnnotation::create_instance($ps_id, $user_id, $anno_str);
                        foreach ($anno_ids as $anno_id) {
                            mysql_query("UPDATE proof_set_page_annotations SET global_annotation_id={$global_->id} WHERE id={$anno_id}");
                        }
                    }
                }
            }

            if ($project_code === null) {
                continue;
            }

            if ($evaluate_from_flow
                && !$evaluate_from_flow['change_effects_rex']
                && (!isset($evaluate_from_flow['from_licensor_return']) ||
                    !$evaluate_from_flow['from_licensor_return'])) {
                $change_effects_rex = false;
            }

            $user_r = mysql_query("SELECT id, username FROM users WHERE id={$user_id}");
            $user_submitting = mysql_fetch_assoc($user_r);

            $message = "<html><head></head><body>";

            $message .= "A robot proofset has been created. <br><br>";
            $message .= "<b>{$file_name}</b> <br><br>";

            $cps_count = count($q_robot['pages']);

            if (isset($GLOBALS['instant_ps_from_ps_return']) && $GLOBALS['instant_ps_from_ps_return']) {
                $group_nm_ = str_replace('.pdf', '', $file_name);
                $group_nm__arr = explode('_', $group_nm_);
                array_pop($group_nm__arr);
                $group_nm_ = implode('_', $group_nm__arr);
                $message .= "This Proofset was created when {$GLOBALS['instant_ps_from_ps_return']['user_returning']} released annotations from the {$group_nm_} queue [by returning Proof: {$GLOBALS['instant_ps_from_ps_return']['proof_returning']}]. <br><br>";
            } else if ($from == 'queue')
                $message .= "This Proofset was created when {$user_submitting['username']} processed annotations from the {$q_robot['ident_display']} queue. <br><br>";
            else if ($from == 'image_change')
                $message .= "This Proofset was created when an image was replaced by {$user_submitting['username']} from {$q_robot['ident_display']}. <br><br>";
            else
                $message .= "This Proofset was created by {$user_submitting['username']}. <br><br>";

            if (!empty($first_page_)) {
                $project_obj = $projectsTable->fetchByCode($project_code);
                $proofed_by_ = $this->get_proofed_by($first_page_);

                $tdsRowsT = new ToppsDailyScheduleRows();

                if ($from_impo) {
                    $tdsRow = $tdsRowsT->fetchByGroup($project_obj->id, null, $q_robot['imposition_id']);
                    if ($tdsRow) {
                        $pace_num = $tdsRow->getJobPartNum();
                    } else {
                        $pace_num = '';
                    }
                    //DashCronAPI::create_refresh_queue_entry_by_project($project_obj->id, 200);
                } else if ($proofed_by_['by'] == 'board') {
                    $pace_num = ProofGroups::get_pace_num($project_obj->id, null, $proofed_by_['ident']);
                    //DashCronAPI::create_refresh_queue_entry_by_board($project_obj->id, $proofed_by_['ident'], 200);
                    $tdsRow = $tdsRowsT->fetchByGroup($project_obj->id, null, null, null, $proofed_by_['ident']);
                } else {
                    $pace_num = ProofGroups::get_pace_num($project_obj->id, $proofed_by_['ident']);
                    $tdsRow = $tdsRowsT->fetchByGroup(null, $proofed_by_['ident']);
                    //DashCronAPI::create_refresh_queue_entry_by_subset($proofed_by_['ident'], false, 200);
                }

                if ($tdsRow && !$all_stet) {
                    $tdsCellPartsUserClass = new ToppsDailyScheduleCellPartsUser();
                    $first_side_in_proof_disp = ($first_page_['card_panel_side'] === 'F') ? 'front' : 'back';
                    $sideApproved = "{$first_side_in_proof_disp}_approved";
                    $tdsRow->forceUnhide($sideApproved);

                    $tdsCellPartsUserClass->insertNoteFor(
                        $tdsRow,
                        $first_side_in_proof_disp,
                        $user_submitting['id'],
                        "Robot PS created ({$first_page_['card_panel_code']}). {$cps_count} REJ",
                        'ba3740',
                        "Robot PS created ({$first_page_['card_panel_code']})"
                    );
                }

                if (!empty($pace_num)) {
                    $message .= "ePace job part: {$pace_num}<br/><br/>";
                }

                try {
                    $anno_center = new AnnotationCenterSubsetBoard($project_obj->id, "{$proofed_by_['by']}_{$proofed_by_['ident']}", $first_page_['card_panel_code'], $first_page_['card_panel_side']);
                    $anno_center->get_all_card_panel_sides();
                    $anno_center->get_statistics();

                    if ($anno_center->num_rejected)
                        $rejectedDisp = "<span style='color: red;'>{$anno_center->num_rejected}</span>";
                    else
                        $rejectedDisp = $anno_center->num_rejected;

                    if ($anno_center->num_never_proofed)
                        $neverProofedDisp = "<span style='color: red;'>{$anno_center->num_never_proofed}</span>";
                    else
                        $neverProofedDisp = $anno_center->num_never_proofed;

                    $message .= "<u>Group Stats</u><br/><br/>";
                    $message .= "<b>Total CPS</b>: {$anno_center->num_panel_sides}<br/>";
                    $message .= "<b>Undecided</b>: {$anno_center->num_pending}<br/>";
                    $message .= "<b>Approved</b>: {$anno_center->num_approved}<br/>";
                    $message .= "<b>Rejected</b>: {$rejectedDisp}<br/>";
                    $message .= "<b>Never Proofed</b>: {$neverProofedDisp}<br/>";
                    $message .= "<b>Inactive</b>: {$anno_center->num_inactive}<br/>";
                    //$message .= "<b>Add'l Req</b>: {$num_additional_requests}<br/>";
                    $message .= "<br/><br/>";
                } catch (Exception $e) {
                    error_log($e);
                }
            }

            $message .= "<br/>View the annotation center by <a href='" . URL_APPLICATION_BASE . "Dashboard/routing.php?goto_anno_center_from_ps_id={$ps_id}'>Clicking here</a>";

            if (!$change_effects_rex)
                $message .= "<br/><br/>DNER";

            $message .= "</body></html>";

            if ($change_effects_rex) {
                $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
                Zend_Mail::setDefaultTransport($transport);
                $mail = new Zend_Mail();

                if (TCF_APP_ENV === 'PROD') {
                    $res = mysql_query("SELECT u.* FROM projects p INNER JOIN users u ON p.production_coordinator = u.id WHERE p.code='{$project_code}'");

                    if (mysql_num_rows($res)) {
                        $obj = mysql_fetch_object($res);

                        if ($obj && $obj->email) {
                            $name = trim($obj->first_name . " " . $obj->last_name);

                            if (empty($name)) {
                                $name = $obj->email;
                            }

                            $mail->addTo($obj->email, $name);
                        }
                    }

                    $mail->addTo('vsita@collectfanatics.com', 'Vince Sita');
                } else {
                    $mail->addTo('krio@collectfanatics.com', 'Kevin Rio');
                }

                $mail->setFrom("noreply@rex3.com", "Proof Review Assignment");
                $mail->setSubject("Robot proofset: {$file_name}");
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

        foreach ($projectCardIdsInProofs as $projectCode => $projectCodeCardIds) {
            $toppsCardIds = array_keys($projectCodeCardIds);
            DashCronAPI::queueRefreshesForProjectCards($projectCode, $toppsCardIds, 200);
        }

        return $to_unlock;
    }

    public function get_first_cps_in_ps($proof_set_id)
    {
        $relSubsFirst = mysql_query("SELECT
                                        ca.subset_id,
                                        psp.card_panel_side,
                                        psp.card_panel_code,
                                        psp.proof_set_id,
                                        psp.topps_card_id,
                                        s.proof_by_board,
                                        cp.board,
                                        p.id AS project_id,
                                        p.code AS project_code,
                                        s.name AS subset_name
                                    FROM proof_set_pages psp
                                    INNER JOIN projects p ON psp.project_code = p.code
                                    INNER JOIN components c ON p.id = c.project_id
                                    INNER JOIN subsets s ON c.id = s.component_id
                                    INNER JOIN cards ca ON s.id = ca.subset_id
                                                        AND ca.topps_card_id = psp.topps_card_id
                                    INNER JOIN card_panels cp ON ca.id = cp.card_id
                                    WHERE
                                        psp.proof_set_id={$proof_set_id}
                                        AND psp.is_blank=0
                                        AND ca.active=1");

        return mysql_fetch_assoc($relSubsFirst);
    }

    public function get_all_cps_group($page, $proofed_by = null, $only_match_queue = false)
    {

        if ($only_match_queue) {
            $anno_queue_join = " INNER JOIN annotation_queue aq ON
                                                                p.code = aq.project_code
                                                                AND ca.topps_card_id = aq.topps_card_id
                                                                AND sp.panel_code = aq.card_panel_code
                                                                AND aq.card_panel_side='{$page['card_panel_side']}'
                                                                AND aq.has_flowed=0";
        } else {
            $anno_queue_join = "";
        }

        if (empty($proofed_by))
            $proofed_by = $this->get_proofed_by($page);

        if (strtolower($proofed_by['by']) == 'board') {
            $res = mysql_query("SELECT
                                    ca.topps_card_id,
                                    sp.panel_code AS card_panel_code,
                                    p.code AS project_code
                                FROM projects p
                                INNER JOIN components c ON p.id = c.project_id
                                INNER JOIN subsets s ON c.id = s.component_id
                                                     AND s.proof_by_board='1'
                                INNER JOIN subset_panels sp ON s.id = sp.subset_id
                                                            AND sp.panel_code='{$page['card_panel_code']}'
                                INNER JOIN card_panels cp ON cp.subset_panel_id = sp.id
                                                          AND cp.board='{$proofed_by['ident']}'
                                INNER JOIN cards ca ON cp.card_id = ca.id
                                {$anno_queue_join}
                                WHERE
                                    p.code='{$page['project_code']}'
                                    AND ca.active=1");

        } else {
            $res = mysql_query("SELECT
                                    ca.topps_card_id,
                                    sp.panel_code AS card_panel_code,
                                    p.code AS project_code
                                FROM cards ca
                                INNER JOIN card_panels cp ON ca.id = cp.card_id
                                INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                                                            AND sp.panel_code='{$page['card_panel_code']}'
                                INNER JOIN subsets s ON ca.subset_id = s.id
                                                     AND s.proof_by_board='0'
                                INNER JOIN components c ON s.component_id = c.id
                                INNER JOIN projects p ON c.project_id = p.id
                                {$anno_queue_join}
                                WHERE
                                    s.id='{$proofed_by['ident']}'
                                    AND ca.active=1");
        }

        return $res;
    }

    public function create_instant_ps_from_cps_arr($cps_to_add, $force_current_user = false, $from = 'queue', $force_given_user = array())
    {
        $queued_robot_proof_sets = array();
        $user_id = 0;
        $change_effects_rex = false;

        @session_start();
        if (!empty($_SESSION["Login"]["UserID"]))
            $current_user_id = $_SESSION["Login"]["UserID"];
        else
            $current_user_id = 0;

        $queued_anno_possibilities = '';

        if (isset($cps_to_add['is_anno_queue_id_arr'])) {
            $new_q_arr = array();
            $queued_anno_possibilities = " AND id IN (";

            foreach ($cps_to_add['anno_queue_id_arr'] as $anno_q_id) {
                $queued_anno = new QueuedAnnotation($anno_q_id);
                $queued_anno_possibilities .= "{$anno_q_id},";
                $new_q_arr["{$queued_anno->project_code}_{$queued_anno->topps_card_id}_{$queued_anno->card_panel_code}_{$queued_anno->card_panel_side}"] =
                    array(
                        'project_code' => $queued_anno->project_code,
                        'topps_card_id' => $queued_anno->topps_card_id,
                        'card_panel_code' => $queued_anno->card_panel_code,
                        'card_panel_side' => $queued_anno->card_panel_side
                    );
            }

            $queued_anno_possibilities = substr($queued_anno_possibilities, 0, -1);
            $queued_anno_possibilities .= ")";

            $cps_to_add = $new_q_arr;
        }

        $projectCardIds = array();

        foreach ($cps_to_add as $row) {

            if (isset($row['proofed_by']) && is_array($row['proofed_by'])) {
                $proofed_by = $row['proofed_by'];
            } else {
                $proofed_by = $this->get_proofed_by(array('project_code' => $row['project_code'], 'topps_card_id' => $row['topps_card_id'],
                    'card_panel_code' => $row['card_panel_code'], 'card_panel_side' => $row['card_panel_side']));
            }

            $proof_ver = $this->get_latest_proof_version_for_group($row['project_code'], $row['card_panel_code'], $row['card_panel_side'],
                $proofed_by['by'], $proofed_by['ident']);

            if ($from === 'anno_center' && $proof_ver == 0)
                $proof_ver = 1;

            $robot_round_letter = $this->get_next_robot_letter_for_group($row['project_code'], $row['card_panel_code'], $row['card_panel_side'],
                $proofed_by['by'], $proofed_by['ident']);

            $proof_set_type = ($proofed_by['by'] === 'board') ? '2' : '1';
            $ident_disp_no_sp = str_replace(' ', '_', $proofed_by['ident_disp']);

            $cps_version = $this->get_latest_cps_version($row, $proofed_by);

            if ($from === 'anno_center' && $cps_version == 0) {
                $cps_version = 1;
            }

            if ($from === 'image_change' && $cps_version == 0) {
                continue; // image changes don't matter if the cps was never looked at..
            }

            $cp_side_display = ($row['card_panel_side'] == 'F' || $row['card_panel_side'] == 'FR') ? 'FR' : 'BK';

            $unq_fn_grp = "{$row['project_code']}_{$ident_disp_no_sp}_{$cp_side_display}_R{$proof_ver}{$robot_round_letter}.pdf";

            $queued_robot_proof_sets[$unq_fn_grp]['proof_version'] = $proof_ver;
            $queued_robot_proof_sets[$unq_fn_grp]['proof_set_type'] = $proof_set_type;
            $queued_robot_proof_sets[$unq_fn_grp]['robot_round_letter'] = $robot_round_letter;
            $queued_robot_proof_sets[$unq_fn_grp]['ident_display'] = $ident_disp_no_sp;
            $unq_cps_str = "{$row['topps_card_id']}_{$row['card_panel_code']}_{$row['card_panel_side']}";
            $queued_robot_proof_sets[$unq_fn_grp]['pages'][$unq_cps_str]['cps_version'] = $cps_version;
            $queued_robot_proof_sets[$unq_fn_grp]['pages'][$unq_cps_str]['project_code'] = $row['project_code'];
            $queued_robot_proof_sets[$unq_fn_grp]['pages'][$unq_cps_str]['topps_card_id'] = $row['topps_card_id'];
            $queued_robot_proof_sets[$unq_fn_grp]['pages'][$unq_cps_str]['card_panel_code'] = $row['card_panel_code'];
            $queued_robot_proof_sets[$unq_fn_grp]['pages'][$unq_cps_str]['card_panel_side'] = $row['card_panel_side'];
            $queued_robot_proof_sets[$unq_fn_grp]['pages'][$unq_cps_str]['status_to_change_to'] = 'R';

            if ($proofed_by['by'] === 'subset' && $from === 'queue') {
                $projectCardIds[$row['project_code']][$row['topps_card_id']] = true;
            }

            if ($from === 'anno_center') {
                $queued_robot_proof_sets[$unq_fn_grp]['pages'][$unq_cps_str]['annotations'][] = $row['annotation_text'];
                $change_effects_rex = true;

                if (!empty($row['category_id'])) {
                    $with_details = array(
                        'annotation' => $row['annotation_text'],
                        'user_id' => (!empty($row['user_id'])) ? $row['user_id'] : 0,
                        'category_id' => (!empty($row['category_id'])) ? $row['category_id'] : 1,
                    );

                    $queued_robot_proof_sets[$unq_fn_grp]['pages'][$unq_cps_str]['annotations_with_details'][] = $with_details;

                    if (!$user_id && !empty($row['user_id'])) {
                        $user_id = $row['user_id'];
                    }
                }
            } else if ($from === 'image_change') {
                $queued_robot_proof_sets[$unq_fn_grp]['pages'][$unq_cps_str]['annotations'][] = "Image replacement by {$force_given_user['username']}. Show card with new image.";
                $change_effects_rex = true;

                if (isset($row['extra_annotation']) && !empty($row['extra_annotation'])) {
                    $queued_robot_proof_sets[$unq_fn_grp]['pages'][$unq_cps_str]['annotations'][] = $row['extra_annotation'];
                }
            } else {
                $res_a = mysql_query("SELECT * FROM annotation_queue
                                  WHERE
                                    project_code='{$row['project_code']}'
                                    AND topps_card_id='{$row['topps_card_id']}'
                                    AND card_panel_code='{$row['card_panel_code']}'
                                    AND card_panel_side='{$row['card_panel_side']}'
                                    AND has_flowed=0
                                    {$queued_anno_possibilities}");

                while ($row_a = mysql_fetch_assoc($res_a)) {
                    $queued_robot_proof_sets[$unq_fn_grp]['pages'][$unq_cps_str]['annotations'][] = $row_a['annotation'];
                    $user_id = $row_a['user_id'];
                    mysql_query("UPDATE annotation_queue SET has_flowed=1, flowed_by_user_id={$current_user_id}, flowed_date=NOW() WHERE id={$row_a['id']}");

                    $with_details = array(
                        'annotation' => $row_a['annotation'],
                        'user_id' => $user_id,
                        'is_stetted' => $row_a['is_stetted'],
                        'category_id' => (!empty($row_a['category_id'])) ? $row_a['category_id'] : 1,
                        'is_master' => (isset($row_a['is_master'])) ? (int)$row_a['is_master'] : 0,
                        'is_licensor' => (isset($row_a['is_licensor'])) ? (int)$row_a['is_licensor'] : 0,
                        'root_cause_id' => (!empty($row_a['root_cause_id'])) ? $row_a['root_cause_id'] : 1,
                        'explanation' => (isset($row_a['explanation'])) ? $row_a['explanation'] : '',
                    );

                    if (!empty($row_a['comments'])) {
                        $with_details['comments'] = json_decode($row_a['comments'], true);
                    } else {
                        $with_details['comments'] = array();
                    }

                    $queued_robot_proof_sets[$unq_fn_grp]['pages'][$unq_cps_str]['annotations_with_details'][] = $with_details;

                    if (!$row_a['is_stetted']) {
                        $change_effects_rex = true;
                    }
                }
            }
        }

        if (empty($user_id) || $force_current_user) {
            $user_id = $current_user_id;
        }

        if (!empty($force_given_user) && isset($force_given_user['id']) && $force_given_user['id'] > 0)
            $user_id = $force_given_user['id'];

        foreach ($projectCardIds as $projectCode => $projectCodeCardIds) {
            $toppsCardIds = array_keys($projectCodeCardIds);
            DashCronAPI::queueRefreshesForProjectCards($projectCode, $toppsCardIds, 240);
        }

        $this->robot_proof_sets($queued_robot_proof_sets, $user_id, $from, null, $current_user_id, $change_effects_rex);
    }

    public function get_proofed_by($page)
    {
        $res = mysql_query("SELECT
                                cp.board
                            FROM
                                projects pr
                            INNER JOIN components co ON pr.id = co.project_id
                            INNER JOIN subsets su ON co.id = su.component_id
                            INNER JOIN cards ca ON su.id = ca.subset_id
                            INNER JOIN card_panels cp ON ca.id = cp.card_id
                            INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                            WHERE
                                pr.code='{$page['project_code']}'
                                AND ca.topps_card_id='{$page['topps_card_id']}'
                                AND sp.panel_code='{$page['card_panel_code']}'
                                AND su.proof_by_board='1'
                                AND cp.board!='0'
                            ORDER BY ca.active DESC
                            LIMIT 1");

        if (mysql_num_rows($res) > 0) {
            $row = mysql_fetch_assoc($res);
            $ident = $row['board'];
            return array('by' => 'board', 'ident' => $ident, 'ident_disp' => "board{$ident}");
        } else {
            $res = mysql_query("SELECT
                                    su.id,
                                    su.name
                                FROM
                                    projects pr
                                INNER JOIN components co ON pr.id = co.project_id
                                INNER JOIN subsets su ON co.id = su.component_id
                                INNER JOIN cards ca ON su.id = ca.subset_id
                                WHERE
                                    pr.code='{$page['project_code']}'
                                    AND ca.topps_card_id='{$page['topps_card_id']}'
                                ORDER BY ca.active DESC
                                LIMIT 1");
            $row = mysql_fetch_assoc($res);
            $ident = $row['id'];
            return array('by' => 'subset', 'ident' => $ident, 'ident_disp' => "{$row['name']}");
        }
    }

    public function get_proofed_by_ps($ps_id)
    {
        $res = mysql_query("SELECT
                                psp.project_code,
                                psp.topps_card_id,
                                psp.card_panel_code
                            FROM proof_sets ps
                            INNER JOIN proof_set_pages psp ON ps.id = psp.proof_set_id
                            WHERE
                                ps.id={$ps_id}
                                AND psp.is_blank=0
                            LIMIT 1");
        $page = mysql_fetch_assoc($res);
        return $this->get_proofed_by($page);
    }

    public function fetchTotalCPSInProof($proofId)
    {
        $resGetFirstProjectCode = mysql_query("SELECT
                                                proof_set_pages.project_code
                                              FROM
                                                proof_set_pages
                                              WHERE
                                                proof_set_pages.proof_set_id='{$proofId}'
                                              LIMIT 1");
        $cardProjectGetRow = mysql_fetch_assoc($resGetFirstProjectCode);
        $projectCodeOfProof = $cardProjectGetRow['project_code'];
        $resCheckIfCodeExists = mysql_query("SELECT id FROM projects WHERE code='{$projectCodeOfProof}'");

        if (mysql_num_rows($resCheckIfCodeExists) > 0)
            $projectExistsInDb = true;
        else
            $projectExistsInDb = false;

        if ($projectExistsInDb) {
            $query = "SELECT
                        COUNT(DISTINCT proof_set_pages.id) AS numCPS
                      FROM
                        proof_set_pages
            INNER JOIN
            projects ON proof_set_pages.project_code = projects.code
            INNER JOIN
            components ON projects.id = components.project_id
            INNER JOIN
            subsets ON components.id = subsets.component_id
            INNER JOIN
            cards ON proof_set_pages.topps_card_id = cards.topps_card_id AND subsets.id = cards.subset_id
                      WHERE
                        proof_set_pages.proof_set_id='{$proofId}'
            AND  cards.active='1'
            AND proof_set_pages.is_blank='0'
                      ORDER BY
                        proof_set_pages.id ASC";
        } else {
            $query = "SELECT
                      COUNT(DISTINCT proof_set_pages.id) AS numCPS
                    FROM
                         proof_set_pages
                    WHERE
                         proof_set_pages.proof_set_id ='{$proofId}'
                         AND proof_set_pages.is_blank='0'";
        }

        $res = mysql_query($query);
        $obj = mysql_fetch_object($res);

        if (is_object($obj)) {
            return $obj->numCPS;
        }
    }

    public function fetchTotalCPSApprovedInProof($proofId)
    {
        $resGetFirstProjectCode = mysql_query("SELECT
                                                proof_set_pages.project_code
                                              FROM
                                                proof_set_pages
                                              WHERE
                                                proof_set_pages.proof_set_id='{$proofId}'
                                              LIMIT 1");
        $cardProjectGetRow = mysql_fetch_assoc($resGetFirstProjectCode);
        $projectCodeOfProof = $cardProjectGetRow['project_code'];
        $resCheckIfCodeExists = mysql_query("SELECT id FROM projects WHERE code='{$projectCodeOfProof}'");

        if (mysql_num_rows($resCheckIfCodeExists) > 0)
            $projectExistsInDb = true;
        else
            $projectExistsInDb = false;

        if ($projectExistsInDb) {
            $query = "SELECT
                        COUNT(DISTINCT proof_set_pages.id) AS numCPSApproved
                      FROM proof_set_pages
                      INNER JOIN proof_sets ON proof_set_pages.proof_set_id = proof_sets.id
            INNER JOIN projects ON proof_set_pages.project_code = projects.code
            INNER JOIN components ON projects.id = components.project_id
            INNER JOIN subsets ON components.id = subsets.component_id
            INNER JOIN cards ON proof_set_pages.topps_card_id = cards.topps_card_id AND subsets.id = cards.subset_id
                      WHERE
                        proof_set_pages.proof_set_id='{$proofId}'
            AND cards.active='1'
            AND proof_set_pages.status ='A'
            AND proof_set_pages.is_blank='0'
            AND proof_sets.licensor_num='0'
                      ORDER BY
                        proof_set_pages.id ASC";
        } else {
            $query = "SELECT
                      COUNT(DISTINCT proof_set_pages.id) AS numCPSApproved
                    FROM
                         proof_set_pages
                    WHERE
                         proof_set_pages.proof_set_id ='{$proofId}' AND proof_set_pages.status ='A' AND proof_set_pages.is_blank='0'";
        }

        $res = mysql_query($query);
        $obj = mysql_fetch_object($res);

        if (is_object($obj)) {
            return $obj->numCPSApproved;
        }
    }

    public function fetchTotalGroupStatuses($proof_by, $ident, $project_code, $card_panel_code, $card_panel_side)
    {
        if ($proof_by == 'Board') {
            $res = mysql_query("SELECT
                                    ca.topps_card_id,
                                    psp.status,
                                    ps.id AS proof_set_id
                                FROM projects p
                                INNER JOIN components c ON p.id = c.project_id
                                INNER JOIN subsets s ON c.id = s.component_id
                                                     AND s.proof_by_board='1'
                                INNER JOIN subset_panels sp ON s.id = sp.subset_id
                                                            AND sp.panel_code='{$card_panel_code}'
                                INNER JOIN card_panels cp ON cp.subset_panel_id = sp.id
                                                          AND cp.board='{$ident}'
                                INNER JOIN cards ca ON cp.card_id = ca.id
                                LEFT JOIN
                                    proof_set_pages psp ON psp.project_code = p.code
                                                        AND psp.topps_card_id = ca.topps_card_id
                                                        AND psp.card_panel_side='{$card_panel_side}'
                                                        AND psp.is_blank='0'
                                                        AND psp.card_panel_code='{$card_panel_code}'
                                LEFT JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                                         AND ps.date_published!='0000-00-00 00:00:00'
                                                         AND ps.licensor_num='0'
                                WHERE
                                    p.code='{$project_code}'
                                    AND ca.active='1'
                                ORDER BY ps.id DESC, psp.id DESC");

        } else {
            $res = mysql_query("SELECT
                                    ca.topps_card_id,
                                    psp.status,
                                    ps.id AS proof_set_id
                                FROM cards ca
                                INNER JOIN card_panels cp ON ca.id = cp.card_id
                                INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                                                            AND sp.panel_code='{$card_panel_code}'
                                INNER JOIN subsets s ON ca.subset_id = s.id
                                                     AND s.proof_by_board='0'
                                INNER JOIN components c ON s.component_id = c.id
                                INNER JOIN projects p ON c.project_id = p.id
                                LEFT JOIN proof_set_pages psp ON psp.project_code = p.code
                                                              AND psp.topps_card_id = ca.topps_card_id
                                                              AND psp.card_panel_side='{$card_panel_side}'
                                                              AND psp.is_blank='0'
                                                              AND psp.card_panel_code='{$card_panel_code}'
                                LEFT JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                                         AND ps.date_published!='0000-00-00 00:00:00'
                                                         AND ps.licensor_num='0'
                                WHERE
                                    p.code='{$project_code}'
                                    AND s.id='{$ident}'
                                    AND ca.active='1'
                                ORDER BY ps.id DESC, psp.id DESC");
        }

        $reviewed_cards = array();
        $approved = array();
        $rejected = array();
        $pending = array();
        $ver_zero = 0;
        $versions_ps_id_arr = array();

        while ($row = mysql_fetch_assoc($res)) {
            if (!in_array($row['topps_card_id'], $reviewed_cards)) {
                $reviewed_cards[] = $row['topps_card_id'];
                if (is_null($row['status'])) {
                    $ver_zero++;
                }
                if ($row['status'] == 'A') {
                    $approved[] = $row['topps_card_id'];
                } else if ($row['status'] == 'R') {
                    $rejected[] = $row['topps_card_id'];
                } else {
                    $pending[] = $row['topps_card_id'];
                }
            }

            if (!in_array($row['proof_set_id'], $versions_ps_id_arr))
                $versions_ps_id_arr[] = $row['proof_set_id'];
        }

        return array('total' => count($reviewed_cards),
            'num_rejected' => count($rejected),
            'num_approved' => count($approved),
            'num_pending' => count($pending),
            'ver_0' => $ver_zero,
            'versions_ps_id_arr' => $versions_ps_id_arr);
    }

    public function fetchTotalCPSRejectedInProof($proofId)
    {
        $resGetFirstProjectCode = mysql_query("SELECT
                                                proof_set_pages.project_code
                                              FROM
                                                proof_set_pages
                                              WHERE
                                                proof_set_pages.proof_set_id='{$proofId}'
                                              LIMIT 1");
        $cardProjectGetRow = mysql_fetch_assoc($resGetFirstProjectCode);
        $projectCodeOfProof = $cardProjectGetRow['project_code'];
        $resCheckIfCodeExists = mysql_query("SELECT id FROM projects WHERE code='{$projectCodeOfProof}'");

        if (mysql_num_rows($resCheckIfCodeExists) > 0)
            $projectExistsInDb = true;
        else
            $projectExistsInDb = false;

        if ($projectExistsInDb) {
            $query = "SELECT
                        COUNT(DISTINCT proof_set_pages.id) AS numCPSRejected
                      FROM proof_set_pages
                      INNER JOIN proof_sets ON proof_set_pages.proof_set_id = proof_sets.id
            INNER JOIN projects ON proof_set_pages.project_code = projects.code
            INNER JOIN components ON projects.id = components.project_id
            INNER JOIN subsets ON components.id = subsets.component_id
            INNER JOIN cards ON proof_set_pages.topps_card_id = cards.topps_card_id AND subsets.id = cards.subset_id
                      WHERE
                        proof_set_pages.proof_set_id='{$proofId}'
            AND cards.active='1'
            AND proof_set_pages.status ='R'
            AND proof_set_pages.is_blank='0'
            AND proof_sets.licensor_num='0'
                      ORDER BY
                        proof_set_pages.id ASC";
        } else {
            $query = "SELECT
                      COUNT(DISTINCT proof_set_pages.id) AS numCPSRejected
                    FROM
                         proof_set_pages
                    WHERE
                         proof_set_pages.proof_set_id ='{$proofId}' AND proof_set_pages.status ='R' AND proof_set_pages.is_blank='0'";
        }

        $res = mysql_query($query);
        $obj = mysql_fetch_object($res);

        if (is_object($obj)) {
            return $obj->numCPSRejected;
        }
    }

    public function fetchTotalCPSPendingInProof($proofId)
    {
        $resGetFirstProjectCode = mysql_query("SELECT
                                                proof_set_pages.project_code
                                              FROM
                                                proof_set_pages
                                              WHERE
                                                proof_set_pages.proof_set_id='{$proofId}'
                                              LIMIT 1");
        $cardProjectGetRow = mysql_fetch_assoc($resGetFirstProjectCode);
        $projectCodeOfProof = $cardProjectGetRow['project_code'];
        $resCheckIfCodeExists = mysql_query("SELECT id FROM projects WHERE code='{$projectCodeOfProof}'");

        if (mysql_num_rows($resCheckIfCodeExists) > 0)
            $projectExistsInDb = true;
        else
            $projectExistsInDb = false;

        if ($projectExistsInDb) {
            $query = "SELECT
                        COUNT(DISTINCT proof_set_pages.id) AS numCPSRejected
                      FROM
                        proof_set_pages
                      INNER JOIN proof_sets ON proof_set_pages.proof_set_id = proof_sets.id
            INNER JOIN
            projects ON proof_set_pages.project_code = projects.code
            INNER JOIN
            components ON projects.id = components.project_id
            INNER JOIN
            subsets ON components.id = subsets.component_id
            INNER JOIN
            cards ON proof_set_pages.topps_card_id = cards.topps_card_id AND subsets.id = cards.subset_id
                      WHERE
                        proof_set_pages.proof_set_id='{$proofId}'
            AND
            cards.active='1'
            AND
            proof_set_pages.status ='P'
            AND proof_set_pages.is_blank='0'
            AND proof_sets.licensor_num='0'
                      ORDER BY
                        proof_set_pages.id ASC";
        } else {
            $query = "SELECT
                      COUNT(DISTINCT proof_set_pages.id) AS numCPSRejected
                    FROM
                         proof_set_pages
                    WHERE
                         proof_set_pages.proof_set_id ='{$proofId}' AND proof_set_pages.status ='P' AND proof_set_pages.is_blank='0'";
        }

        $res = mysql_query($query);
        $obj = mysql_fetch_object($res);

        if (is_object($obj)) {
            return $obj->numCPSRejected;
        }
    }

}

?>