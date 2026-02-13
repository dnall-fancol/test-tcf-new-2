<?php

require_once('class.CardPanelSide.php');
require_once('../includes/class.Users.php');
require_once('../Scheduling/ScheduleQuickDateFuncs.php');

class Proof {
    public $id;
    public $dt_updated;
    public $file_name;
    public $file_path;
    public $assigned_to;
    public $date_published;
    public $date_published_str;
    public $date_checked_out;
    public $date_checked_in;
    public $date_checked_in_str;
    public $date_time_checked_in_str = '';
    public $updated_by;
    public $created_by;
    public $unpublished_by;
    public $checked_out_by;
    public $checked_in_by;
    public $checked_in_by_str;
    public $proof_priority;
    public $closed;
    public $version;
    public $cumulus_record_id;
    public $proof_set_type;
    public $proof_set_type_name;
    public $licensor_num;
    public $has_flowed;
    public $proof_set_log;
    public $robot_round_letter;
    public $flow_log;
    public $imposition_id;
    public $imposition_revision;
    public $imposition_shipped;
    public $note;
    public $queue;

    public $is_returned = false;

    public $num_cps = 0;
    public $num_rejected = 0;
    public $num_approved = 0;

    /**
     * @var CardPanelSide[]
     */
    public $card_panel_sides = array();
    public $pages = array();

    public $proof_by = '';
    public $proof_by_ident = '';
    public $card_panel_code = '';
    public $card_panel_side = '';
    public $project_id = null;

    public function __construct($arr) {
        foreach($arr as $k=>$v) {
            $this->{$k} = $v;
        }

        $this->date_checked_in_str = date("m-d-Y", strtotime($this->date_checked_in));
        $this->date_published_str = date("m-d-Y", strtotime($this->date_published));

        if(empty($this->checked_in_by_str))
            $this->checked_in_by_str = '';

        if($this->date_checked_in_str == '12-31-1969'){
            $this->date_checked_in_str = '';
        } else {
            $this->date_time_checked_in_str = date("n/j/y g:iA", strtotime($this->date_checked_in));
        }

        if($this->date_published_str == '12-31-1969')
            $this->date_published_str = '';

        if($this->date_checked_in != '0000-00-00 00:00:00')
            $this->is_returned = true;

        $this->proof_set_type_name = $this->proof_set_type;
    }

    public static function load($id) {
        $res = mysql_query("SELECT ps.*, u_check_in.username AS checked_in_by_str, pst.name AS proof_set_type
                            FROM proof_sets ps
                            INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                            LEFT JOIN users u_check_in ON u_check_in.id = ps.checked_in_by
                            WHERE ps.id={$id}");

        $ps_info = mysql_fetch_assoc($res);

        if(!$ps_info)
            return null;

        return new Proof($ps_info);
    }

    public function get_user_from_attribute($attribute = 'checked_in_by') {
        $usersClass = new Users();
        $user = $usersClass->fetchById($this->$attribute);
        return $user;
    }

    public function is_common_proof() {
        $res = mysql_query("SELECT psp.id
                            FROM proof_set_pages psp
                            WHERE
                                psp.proof_set_id={$this->id}
                                AND psp.is_blank=0
                                AND psp.common = 1
                            LIMIT 1");

        return mysql_num_rows($res) > 0;
    }

    public function get_proofed_by($force_check_common = false, $num_to_get = null)
    {
        if (empty($this->card_panel_sides)) {
            $this->get_card_panel_sides($num_to_get);
        }

        $to_examine = null;

        foreach ($this->card_panel_sides as $cps) {
            if ($cps->card_active) {
                $to_examine = $cps;
                break;
            }
        }

        if (!$to_examine) {
            if (empty($this->card_panel_sides)) {
                if ($force_check_common === true) {
                    $resCommonPsp = mysql_query("SELECT rdm.subset_id, psp.card_panel_code, psp.card_panel_side, rdm.project_id
                                FROM proof_set_pages psp
                                INNER JOIN rdm_file_status rdm ON
                                                       rdm.project_code = psp.project_code
                                                       AND rdm.topps_card_id=psp.topps_card_id
                                                       AND rdm.card_panel_code=psp.card_panel_code
                                                       AND rdm.card_panel_side=psp.card_panel_side
                                INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                WHERE
                                    psp.proof_set_id = {$this->id}
                                    AND rdm.common=1
                                    AND psp.common=1
                                    AND psp.is_blank=0
                                    AND ps.date_published!='0000-00-00 00:00:00'");

                    $rowCommonPsp = mysql_fetch_assoc($resCommonPsp);
                    if ($rowCommonPsp) {
                        $allCps = CardPanelSide::get_all_card_panel_sides_group('subset', $rowCommonPsp['subset_id'],
                            $rowCommonPsp['card_panel_code'], $rowCommonPsp['card_panel_side'],
                            $rowCommonPsp['project_id'], true);

                        if ($allCps && count($allCps)) {
                            $to_examine = array_shift($allCps);
                        }
                    }
                }
            } else {
                $to_examine = $this->card_panel_sides[0];
            }
        }

        if ($to_examine) {
            if ($to_examine->proof_by_board) {
                $this->proof_by = 'board';
                $this->proof_by_ident = $to_examine->board;
            } else {
                $this->proof_by = 'subset';
                $this->proof_by_ident = $to_examine->subset_id;
            }

            $this->card_panel_code = $to_examine->card_panel_code;
            $this->card_panel_side = $to_examine->card_panel_side;
            $this->project_id = $to_examine->project_id;
        }
    }

    public function get_files_to_printer_date()
    {
        if ($this->imposition_id
            || $this->licensor_num
            || !in_array($this->proof_set_type_name, array('subset', 'board'))
            || $this->is_common_proof()) {
            return '';
        }

        $this->get_proofed_by(false, 1);
        $date = '';

        if ($this->proof_by === 'board') {
            if ($schedf2p = ScheduleQuickDateFuncs::dateForMilestoneAndBoard('files_print', $this->project_id, $this->proof_by_ident, null,
                ScheduleQuickDateFuncs::DATE_TYPE_ESTIMATED, true, true)) {
                $date = date('m/d/y', strtotime($schedf2p));
            }
        } else if ($this->proof_by === 'subset') {
            if ($schedf2p = ScheduleQuickDateFuncs::dateForMilestoneAndSubset('files_print', $this->proof_by_ident,
                ScheduleQuickDateFuncs::DATE_TYPE_ESTIMATED, true, true)) {
                $date = date('m/d/y', strtotime($schedf2p));
            }
        }

        return $date;
    }

    public function impo_groups_in_proof() {
        $res = array('boards' => array(), 'subsets' => array());
        foreach($this->card_panel_sides as $cps) {
            if($cps->group_type === 'subset') {
                if(!in_array($cps->group_type_unique, $res['subsets'])) {
                    $res['subsets'][] = $cps->group_type_unique;
                }
            } else if($cps->group_type === 'board') {
                if(!in_array($cps->group_type_unique, $res['boards'])) {
                    $res['boards'][] = $cps->group_type_unique;
                }
            }
        }
        return $res;
    }

    public function get_date_prop_display($prop, $format = 'm/d') {
        return date($format, strtotime($this->$prop));
    }

    public function get_card_panel_sides($num_to_get = null) {
        $limit = "";

        if(!empty($num_to_get) && is_numeric($num_to_get))
            $limit = " LIMIT {$num_to_get} ";

        $res = mysql_query("SELECT psp.card_panel_id, psp.card_panel_side
                            FROM proof_set_pages psp
                            WHERE
                                psp.proof_set_id={$this->id}
                                AND psp.is_blank=0
                                AND psp.common=0
                            {$limit}");

        while($row = mysql_fetch_assoc($res)) {
            $this->card_panel_sides[] = CardPanelSide::get_card_panel_side($row['card_panel_id'], $row['card_panel_side']);
        }
    }

    public function get_pages() {
        $res = mysql_query("SELECT psp.*
                            FROM proof_set_pages psp
                            WHERE
                                psp.proof_set_id={$this->id}
                                AND psp.is_blank=0");

        while($row = mysql_fetch_assoc($res)) {
            $this->pages[] = $row;
        }
    }

    public function get_project_code_from_file_name() {
        return substr($this->file_name, 0, 6);
    }

    /**
     * @param int $imposition_id
     * @param string $side
     * @return Proof[]
     */
    public static function get_proofs_by_impo($imposition_id, $side, $ignoreRobots = false) {
        if ($ignoreRobots) {
            $robotSql = " AND ps.robot_round_letter = '' ";
        } else {
            $robotSql = " ";
        }

        $res = mysql_query("SELECT
                                ps.*,
                                u_check_in.username AS checked_in_by_str,
                                COUNT(*) AS num_cps,
                                SUM(IF(psp.status='R', 1,0)) AS num_rejected,
                                SUM(IF(psp.status='A', 1,0)) AS num_approved,
                                pst.name AS proof_set_type
                            FROM proof_sets ps
                            INNER JOIN
                                proof_set_pages psp ON psp.proof_set_id = ps.id
                                                        AND psp.card_panel_side='{$side}'
                                                        AND psp.is_blank=0
                                LEFT JOIN card_panels cap ON psp.card_panel_id = cap.id
                                LEFT JOIN cards ca ON cap.card_id = ca.id
                            INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                            LEFT JOIN users u_check_in ON u_check_in.id = ps.checked_in_by
                            WHERE
                                ps.imposition_id={$imposition_id}
                                AND ps.date_published!='0000-00-00 00:00:00'
                                AND ps.licensor_num=0
                                AND pst.name='imposed'
                                {$robotSql}
                                AND (ca.active IS NULL OR ca.active = 1)
                            GROUP BY ps.id
                            ORDER BY ps.file_name");

        $ps_ = array();
        while($row = mysql_fetch_assoc($res)) {
            $ps_[] = new Proof($row);
        }

        return $ps_;
    }

    public static function get_proofs_by_scatter($id, $side) {

        $res = mysql_query("SELECT
                                ps.*,
                                u_check_in.username AS checked_in_by_str,
                                COUNT(*) AS num_cps,
                                SUM(IF(psp.status='R', 1,0)) AS num_rejected,
                                SUM(IF(psp.status='A', 1,0)) AS num_approved,
                                pst.name AS proof_set_type
                            FROM proof_sets ps
                            INNER JOIN
                                proof_set_pages psp ON psp.proof_set_id = ps.id
                                                        AND psp.card_panel_side='{$side}'
                                                        AND psp.is_blank=0
                            INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                            LEFT JOIN users u_check_in ON u_check_in.id = ps.checked_in_by
                            WHERE
                                ps.id={$id}
                                AND ps.date_published!='0000-00-00 00:00:00'
                                AND ps.licensor_num=0
                                AND pst.name='scatter'
                            GROUP BY ps.id
                            ORDER BY ps.file_name");

        $ps_ = array();
        while($row = mysql_fetch_assoc($res)) {
            $ps_[] = new Proof($row);
        }

        return $ps_;
    }

    public static function get_proofs_by_group_no_project($card_panel_code, $card_panel_side, $proofed_by, $proofed_by_ident, $include_robots) {
        $res = mysql_query("SELECT pr.code
                            FROM subsets su
                            INNER JOIN components co ON su.component_id = co.id
                            INNER JOIN projects pr ON co.project_id = pr.id
                            WHERE su.id={$proofed_by_ident}");

        $row = mysql_fetch_assoc($res);

        return self::get_proofs_by_group($row['code'], $card_panel_code, $card_panel_side, $proofed_by, $proofed_by_ident, $include_robots);
    }

    public static function is_imposed_for_subset_out_for_proof($subset_id, $side)
    {
        $proofs = self::get_imposed_proofs_by_subset($subset_id, $side);

        foreach ($proofs as $proof) {
            if(!$proof->is_returned) {
                return true;
            }
        }

        /*if(count($proofs) > 0 && $latest = array_pop($proofs)) {
            if(!$latest->is_returned) {
                return true;
            }
        }*/

        return false;
    }

    private static $getImpostedProofsBySubsetCache = array();

    /**
     * @param int $subset_id
     * @param string $side
     * @return Proof[]
     */
    public static function get_imposed_proofs_by_subset($subset_id, $side)
    {
        $unq = $subset_id.'_'.$side;
        if(isset(self::$getImpostedProofsBySubsetCache[$unq])) return self::$getImpostedProofsBySubsetCache[$unq];
        $res = mysql_query("SELECT
                                    ps.*,
                                    u_check_in.username AS checked_in_by_str,
                                    COUNT(*) AS num_cps,
                                    SUM(IF(psp.status='R', 1,0)) AS num_rejected,
                                    SUM(IF(psp.status='A', 1,0)) AS num_approved,
                                    pst.name AS proof_set_type
                                FROM cards ca
                                INNER JOIN card_panels cp ON ca.id = cp.card_id
                                INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                                INNER JOIN subsets s ON ca.subset_id = s.id
                                                     AND s.proof_by_board=0
                                INNER JOIN components c ON s.component_id = c.id
                                INNER JOIN projects p ON c.project_id = p.id
                                INNER JOIN proof_set_pages psp ON psp.card_panel_id = cp.id
                                                              AND psp.is_blank=0
                                                              ANd psp.card_panel_code = sp.panel_code
                                                              AND psp.card_panel_side='{$side}'
                                INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                                         AND ps.licensor_num=0
                                                         AND ps.imposition_id<>0
                                                         AND ps.date_published!='0000-00-00 00:00:00'
                                INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                                LEFT JOIN users u_check_in ON u_check_in.id = ps.checked_in_by
                                WHERE
                                    s.id={$subset_id}
                                    AND ca.active=1
                                    AND ca.do_not_compose=''
                                    AND pst.name='imposed'
                                GROUP BY ps.id
                                ORDER BY ps.version, ps.file_name");
        $ps_ = array();
        while($row = mysql_fetch_assoc($res)) {
            $ps_[] = new Proof($row);
        }
        self::$getImpostedProofsBySubsetCache[$unq] = $ps_;
        return $ps_;
    }

    public static function get_proofs_by_subset($subset_id, $side, $returned_only = false, $organize_by_panel = false, $panel_filter = null)
    {
        if($returned_only) {
            $returned_only = "AND ps.date_checked_in!='0000-00-00 00:00:00'";
        } else {
            $returned_only = '';
        }

        if($panel_filter) {
            $panel_only = "AND psp.card_panel_code='{$panel_filter}'";
        } else {
            $panel_only = '';
        }

        $res = mysql_query("SELECT
                                    ps.*,
                                    u_check_in.username AS checked_in_by_str,
                                    COUNT(*) AS num_cps,
                                    SUM(IF(psp.status='R', 1,0)) AS num_rejected,
                                    SUM(IF(psp.status='A', 1,0)) AS num_approved,
                                    pst.name AS proof_set_type
                                FROM cards ca
                                INNER JOIN card_panels cp ON ca.id = cp.card_id
                                INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                                INNER JOIN subsets s ON ca.subset_id = s.id
                                                     AND s.proof_by_board=0
                                INNER JOIN components c ON s.component_id = c.id
                                INNER JOIN projects p ON c.project_id = p.id
                                INNER JOIN proof_set_pages psp ON psp.card_panel_id = cp.id
                                                              AND psp.is_blank=0
                                                              ANd psp.card_panel_code = sp.panel_code
                                                              AND psp.card_panel_side='{$side}'
                                INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                                         AND ps.licensor_num=0
                                                         AND ps.imposition_id=0
                                                         AND ps.date_published!='0000-00-00 00:00:00'
                                INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                                LEFT JOIN users u_check_in ON u_check_in.id = ps.checked_in_by
                                WHERE
                                    s.id={$subset_id}
                                    AND ca.active=1
                                    AND ca.do_not_compose=''
                                    AND pst.name='subset'
                                    {$returned_only}
                                    {$panel_only}
                                GROUP BY ps.id
                                ORDER BY ps.version, ps.file_name");
        $ps_ = array();
        while($row = mysql_fetch_assoc($res)) {
            $proof = new Proof($row);
            if($organize_by_panel === true) {
                $proof->get_proofed_by();
                $ps_[$proof->card_panel_code][] = $proof;
            } else {
                $ps_[] = $proof;
            }
        }
        return $ps_;
    }

    public static function get_proofs_by_board($project_id, $board, $side, $returned_only = false, $organize_by_panel = false, $panel_filter = null)
    {
        if($returned_only) {
            $returned_only = "AND ps.date_checked_in!='0000-00-00 00:00:00'";
        } else {
            $returned_only = '';
        }

        if($panel_filter) {
            $panel_only = "AND psp.card_panel_code='{$panel_filter}'";
        } else {
            $panel_only = '';
        }

        $res = mysql_query("SELECT
                                    ps.*,
                                    u_check_in.username AS checked_in_by_str,
                                    COUNT(*) AS num_cps,
                                    SUM(IF(psp.status='R', 1,0)) AS num_rejected,
                                    SUM(IF(psp.status='A', 1,0)) AS num_approved,
                                    pst.name AS proof_set_type
                                FROM cards ca
                                INNER JOIN card_panels cp ON ca.id = cp.card_id
                                INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                                INNER JOIN subsets s ON ca.subset_id = s.id
                                INNER JOIN components c ON s.component_id = c.id
                                INNER JOIN projects p ON c.project_id = p.id
                                INNER JOIN proof_set_pages psp ON psp.card_panel_id = cp.id
                                                              AND psp.is_blank=0
                                                              ANd psp.card_panel_code = sp.panel_code
                                                              AND psp.card_panel_side='{$side}'
                                INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                                         AND ps.licensor_num=0
                                                         AND ps.imposition_id=0
                                                         AND ps.date_published!='0000-00-00 00:00:00'
                                INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                                LEFT JOIN users u_check_in ON u_check_in.id = ps.checked_in_by
                                WHERE
                                    p.id={$project_id}
                                    AND s.proof_by_board=1
                                    AND cp.board={$board}
                                    AND ca.active=1
                                    AND ca.do_not_compose=''
                                    AND pst.name='board'
                                    {$returned_only}
                                    {$panel_only}
                                GROUP BY ps.id
                                ORDER BY ps.version, ps.file_name");

        $ps_ = array();
        while($row = mysql_fetch_assoc($res)) {
            $proof = new Proof($row);
            if($organize_by_panel === true) {
                $proof->get_proofed_by();
                $ps_[$proof->card_panel_code][] = $proof;
            } else {
                $ps_[] = $proof;
            }
        }
        return $ps_;
    }

    public static function is_subset_out_for_proof($subset_id, $side, $checkCommon = false)
    {
        if($checkCommon === true) {
            $subset_proofs = MiscProof::get_common_proof_sets($subset_id, $side);
        } else {
            $subset_proofs = self::get_proofs_by_subset($subset_id, $side);
        }

        $is_out = null;

        foreach($subset_proofs as $proof)
        {
            if($checkCommon === true) {
                $proof = json_decode(json_encode($proof), false);
            }
            if(!$proof->is_returned)
            {
                $is_out = $proof;
                break;
            }
        }

        return $is_out;
    }

    public static function is_board_out_for_proof($project_id, $board, $side)
    {
        foreach(self::get_proofs_by_board($project_id, $board, $side) as $proof)
        {
            if(!$proof->is_returned)
            {
                return true;
            }
        }

        return false;
    }

    public static function get_proofs_by_group($project_code, $card_panel_code, $card_panel_side, $proofed_by, $proofed_by_ident, $include_robots = true, $latest_only = false, $orderBy = null) {

        $where = "";

        if(!$include_robots)
            $where .= " AND ps.robot_round_letter='' ";

        if($latest_only) {
            $order = "ps.version DESC, ps.file_name DESC";
            $limit = "LIMIT 1";
        } else {
            $order = "ps.version, ps.file_name";
            $limit = "";
        }

        if($card_panel_code) {
            $cpc = "AND sp.panel_code='{$card_panel_code}'";
        } else {
            $cpc = '';
        }

        if($card_panel_side) {
            $cps = "AND psp.card_panel_side='{$card_panel_side}'";
        } else {
            $cps = '';
        }

        if($orderBy && !$latest_only) {
            $order = $orderBy;
        }

        if(strtolower($proofed_by) == 'board') {
            if(is_numeric($project_code)) {
                $pc = "p.id={$project_code}";
            } else {
                $pc = "p.code='{$project_code}'";
            }

            $res = mysql_query("SELECT
                                    ps.*,
                                    u_check_in.username AS checked_in_by_str,
                                    COUNT(*) AS num_cps,
                                    SUM(IF(psp.status='R', 1,0)) AS num_rejected,
                                    SUM(IF(psp.status='A', 1,0)) AS num_approved,
                                    pst.name AS proof_set_type
                                FROM projects p
                                INNER JOIN components c ON p.id = c.project_id
                                INNER JOIN subsets s ON c.id = s.component_id
                                                     AND s.proof_by_board=1
                                INNER JOIN subset_panels sp ON s.id = sp.subset_id
                                                            {$cpc}
                                INNER JOIN card_panels cp ON cp.subset_panel_id = sp.id
                                                          AND cp.board={$proofed_by_ident}
                                INNER JOIN cards ca ON cp.card_id = ca.id
                                INNER JOIN
                                    proof_set_pages psp ON psp.card_panel_id = cp.id
                                                        {$cps}
                                                        AND psp.is_blank=0
                                INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                                         AND ps.licensor_num=0
                                                         AND ps.imposition_id=0
                                                         AND ps.date_published!='0000-00-00 00:00:00'
                                INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                                LEFT JOIN users u_check_in ON u_check_in.id = ps.checked_in_by
                                WHERE
                                    {$pc}
                                    AND ca.active=1
                                    AND ca.do_not_compose=''
                                    AND pst.name='board'
                                    {$where}
                                GROUP BY ps.id
                                ORDER BY {$order}
                                {$limit}");
        } else {
            $res = mysql_query("SELECT
                                    ps.*,
                                    u_check_in.username AS checked_in_by_str,
                                    COUNT(*) AS num_cps,
                                    SUM(IF(psp.status='R', 1,0)) AS num_rejected,
                                    SUM(IF(psp.status='A', 1,0)) AS num_approved,
                                    pst.name AS proof_set_type
                                FROM cards ca
                                INNER JOIN card_panels cp ON ca.id = cp.card_id
                                INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                                                            {$cpc}
                                INNER JOIN subsets s ON ca.subset_id = s.id
                                                     AND s.proof_by_board=0
                                INNER JOIN components c ON s.component_id = c.id
                                INNER JOIN projects p ON c.project_id = p.id
                                INNER JOIN proof_set_pages psp ON psp.card_panel_id = cp.id
                                                              {$cps}
                                                              AND psp.is_blank=0
                                INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                                         AND ps.licensor_num=0
                                                         AND ps.imposition_id=0
                                                         AND ps.date_published!='0000-00-00 00:00:00'
                                INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                                LEFT JOIN users u_check_in ON u_check_in.id = ps.checked_in_by
                                WHERE
                                    s.id={$proofed_by_ident}
                                    AND ca.active=1
                                    AND ca.do_not_compose=''
                                    AND pst.name='subset'
                                    {$where}
                                GROUP BY ps.id
                                ORDER BY {$order}
                                {$limit}");
        }

        $ps_ = array();
        while($row = mysql_fetch_assoc($res)) {
            $ps_[] = new Proof($row);
        }

        return $ps_;
    }

    public static function load_by_day($project = null, $date_column_to_check = 'date_published', $time_str = 'now') {
        $where = '';
        $date_stamp = date("m-d", strtotime($time_str));

        if(!$project) {
            $where = "DATE_FORMAT(ps.{$date_column_to_check},'%m-%d') = '{$date_stamp}'";
        } else {

            $where = "p.id={$project['id']}
                      AND DATE_FORMAT(ps.{$date_column_to_check},'%m-%d') = '{$date_stamp}'";
        }

        $res = mysql_query("SELECT
                                ps.*,
                                u_check_in.username AS checked_in_by_str,
                                pst.name AS proof_set_type
                            FROM cards ca
                            INNER JOIN card_panels cp ON ca.id = cp.card_id
                            INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                            INNER JOIN subsets s ON ca.subset_id = s.id
                            INNER JOIN components c ON s.component_id = c.id
                            INNER JOIN projects p ON c.project_id = p.id
                            INNER JOIN proof_set_pages psp ON psp.card_panel_id = cp.id
                                                          AND psp.is_blank=0
                            INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                                     AND ps.licensor_num=0
                                                     AND ps.robot_round_letter=''
                                                     AND ps.date_published!='0000-00-00 00:00:00'
                            INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                            LEFT JOIN users u_check_in ON u_check_in.id = ps.checked_in_by
                            WHERE
                                {$where}
                            GROUP BY ps.id");

        $ps_ = array();
        while($row = mysql_fetch_assoc($res)) {
            $ps_[] = new Proof($row);
        }
        return $ps_;
    }

    public function toArray() {
        return (array) $this;
    }

    public static function file_path_to_http_source($file_path) {
        // \\desktopserver\main\t\topps\CARDS\12TBB1\12TBB1_PDF_Proofs\12TBB1_FORM1_01_Front\1\12TBB1_FORM1_01_Front_R1.pdf
        // http://12.12.182.16/12TBB1/12TBB1_PDF_Proofs/12TBB1_FORM1_01_Front/1/12TBB1_FORM1_01_Front_R1.pdf
        $CARDS_pos = strpos($file_path,"CARDS\\");
        $source = substr($file_path, $CARDS_pos+6, strlen($file_path)-1);
        return "http://170.55.134.215/".str_ireplace("\\", "/", $source);
    }

    public static function get_subsets_in_proof($proof_set_id) {
        $res = mysql_query("SELECT DISTINCT ca.subset_id
                            FROM proof_set_pages psp
                            INNER JOIN card_panels cp ON psp.card_panel_id = cp.id
                            INNER JOIN cards ca ON cp.card_id = ca.id
                            WHERE
                                psp.proof_set_id = {$proof_set_id}
                                AND psp.is_blank = 0");

        $subsetsClass = new Subsets();
        $subsets = array();

        while($row = mysql_fetch_assoc($res)) {
            $subset = $subsetsClass->fetchById($row['subset_id']);
            if($subset) $subsets[] = $subset;
        }

        return $subsets;
    }

    public static function get_sides_in_proof($proof_set_id) {
        $res = mysql_query("SELECT DISTINCT psp.card_panel_side
                            FROM proof_set_pages psp
                            WHERE
                                psp.proof_set_id = {$proof_set_id}
                                AND psp.is_blank = 0");

        $sides = array();

        while($row = mysql_fetch_assoc($res)) {
            $sides[] = $row['card_panel_side'];
        }

        return $sides;
    }

    public static function getImpositionShippedData($impositionId, $side)
    {
        $res = mysql_query("SELECT ps.imposition_shipped_date, ps.version, ps.robot_round_letter
                            FROM proof_sets ps
                            INNER JOIN proof_set_pages psp ON ps.id = psp.proof_set_id
                            WHERE
                                ps.imposition_id = {$impositionId}
                                AND ps.date_published!='0000-00-00 00:00:00'
                                AND psp.card_panel_side='{$side}'
                                AND psp.is_blank = 0
                                AND ps.imposition_shipped_date IS NOT NULL
                            GROUP BY ps.id
                            ORDER BY ps.id DESC
                            LIMIT 1");

        return mysql_fetch_assoc($res);
    }

    public static function getImpositionShippedDataLastOnly($impositionId, $side)
    {
        $res = mysql_query("SELECT ps.imposition_shipped_date, ps.version, ps.robot_round_letter
                            FROM proof_sets ps
                            INNER JOIN proof_set_pages psp ON ps.id = psp.proof_set_id
                            WHERE
                                ps.imposition_id = {$impositionId}
                                AND ps.date_published!='0000-00-00 00:00:00'
                                AND psp.card_panel_side='{$side}'
                                AND psp.is_blank = 0
                            GROUP BY ps.id
                            ORDER BY ps.id DESC
                            LIMIT 1");

        return mysql_fetch_assoc($res);
    }
}
