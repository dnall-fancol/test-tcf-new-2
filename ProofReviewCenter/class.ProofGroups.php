<?php
set_time_limit(500);
ini_set("memory_limit", "3G");
ini_set("max_execution_time", "500");

if (!defined('CLI') || !CLI) {
    require_once('../includes/config.inc.php');
}

require_once('class.CardPanelSide.php');
require_once('class.Proof.php');

class ProofGroups
{
    public $project_id;
    public $subsets = array();
    public $boards = array();
    public $mode = 'single_proof';
    public $project = null;
    public $highest_round = 0;

    public static $subsetsClass = null;

    public function __construct($project_id, $mode = 'single_proof', $show_all_rounds = false)
    {
        $this->project_id = $project_id;
        $this->mode = $mode;

        $res_proj = mysql_query("SELECT * FROM projects WHERE id={$project_id}");
        $this->project = mysql_fetch_assoc($res_proj);

        if (!self::$subsetsClass) self::$subsetsClass = new Subsets();

        if ($this->mode == 'grouped') {
            $this->get_grouped('subset', $show_all_rounds);
            $this->get_grouped('board', $show_all_rounds);
        } else {
            $this->get_subsets_not_proofed_by_board('F');
            $this->get_subsets_not_proofed_by_board('B');

            $this->get_boards('F');
            $this->get_boards('B');
        }

        ksort($this->subsets);
        ksort($this->boards);
    }

    public function get_subsets_not_proofed_by_board($side)
    {
        $res = mysql_query("SELECT
                                s.id AS subset_id,
                                s.name AS subset_name,
                                ps.version AS last_round_published,
                                ps.date_published,
                                ps.date_checked_in,
                                psp.card_panel_code,
                                ps.id AS proof_set_id,
                                psp.status,
                                ca.topps_card_id
                            FROM cards ca
                            INNER JOIN
                                subsets s ON ca.subset_id = s.id
                                          AND s.proof_by_board='0'
                            INNER JOIN
                                components c ON s.component_id = c.id
                            INNER JOIN
                                projects p ON c.project_id = p.id
                                           AND p.id='{$this->project_id}'
                            LEFT JOIN
                                proof_set_pages psp ON psp.project_code = p.code
                                                    AND psp.topps_card_id = ca.topps_card_id
                                                    AND psp.card_panel_side='{$side}'
                                                    AND psp.is_blank='0'
                            LEFT JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                                     AND ps.date_published!='0000-00-00 00:00:00'
                            LEFT JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                            WHERE
                                ca.active=1
                                AND ca.do_not_compose=''
                                AND (pst.name = 'subset' OR pst.name IS NULL)
                            ORDER BY s.id DESC, ps.version DESC, ps.id DESC");

        $examined_cp = array();

        while ($sub = mysql_fetch_assoc($res)) {
            if (is_null($sub['card_panel_code'])) {
                $sub['card_panel_code'] = 'A';
            }
            $unique_str = "{$sub['subset_id']}-{$sub['card_panel_code']}-{$side}";
            $cp_str = "{$sub['topps_card_id']}-{$sub['card_panel_code']}";

            if ($this->mode === 'single_proof') {
                if (array_key_exists($unique_str, $this->subsets)) {
                    continue;
                }

                $sub['date_published'] = $this->gdate($sub['date_published']);
                $sub['date_checked_in'] = $this->gdate($sub['date_checked_in']);
                $sub['last_round_published'] = $this->glast($sub['last_round_published'], $sub['date_checked_in'], $sub['proof_set_id']);
                $sub['epace_part'] = $this->pace_num($sub['subset_id']);
            } else if ($this->mode === 'per_cp') {
                if (isset($examined_cp[$cp_str])) {
                    continue;
                }
            }

            $side_display = ($side === 'F') ? "FR" : "BK";

            if ($this->mode === 'single_proof') {
                $this->subsets[$unique_str] = $sub;
            } else if ($this->mode === 'per_cp' && !isset($this->subsets[$unique_str])) {
                $this->subsets[$unique_str] = $sub;
            }

            $sub['card_panel_code'] = (!empty($sub['card_panel_code']) && $sub['card_panel_code'] !== 'A') ? "{$sub['card_panel_code']}" : "";
            $this->subsets[$unique_str]['name'] = "{$sub['subset_name']} <span class=\"code_side_disp\">{$sub['card_panel_code']} {$side_display}</span>";
            $this->subsets[$unique_str]['cps'][$cp_str] = $sub;

            if (!isset($this->subsets[$unique_str]['all_approved']))
                $this->subsets[$unique_str]['all_approved'] = true;

            if ($sub['status'] !== 'A')
                $this->subsets[$unique_str]['all_approved'] = false;

            $examined_cp[$cp_str] = true;
        }
    }

    public function get_grouped($type = 'subset', $show_all_rounds = false)
    {
        $from = "FROM projects p
                INNER JOIN components c ON p.id = c.project_id
                INNER JOIN subsets s ON c.id = s.component_id
                INNER JOIN subset_panels sp ON s.id = sp.subset_id";

        if ($type == 'subset') {
            $res = mysql_query("SELECT
                                    s.id AS unique_ident,
                                    s.name AS subset_name,
                                    sp.panel_code AS panel_code
                                {$from}
                                WHERE
                                    p.id={$this->project_id}
                                    AND s.proof_by_board=0");
        } else {
            $res = mysql_query("SELECT
                                    cp.board AS unique_ident,
                                    s.name AS subset_name,
                                    sp.panel_code AS panel_code,
                                    GROUP_CONCAT(DISTINCT s.name ORDER BY s.name SEPARATOR ',') AS subsets_in_board
                                {$from}
                                INNER JOIN card_panels cp ON sp.id = cp.subset_panel_id
                                WHERE
                                    p.id={$this->project_id}
                                    AND s.proof_by_board=1
                                    AND cp.board != 0
                                GROUP BY cp.board, sp.panel_code");
        }

        while ($sub = mysql_fetch_assoc($res)) {

            if ($type == 'subset') {
                $group_arr = 'subsets';
                $subset_o = self::$subsetsClass->fetchById($sub['unique_ident']);
                $subset_is_DNC = $subset_o->all_dnc();
                $subset_is_DNC_str = $subset_o->get_dnc_status_str();
            } else {
                $group_arr = 'boards';
                $subset_o = null;
                $subset_is_DNC = false;
                $subset_is_DNC_str = '';
            }

            foreach (array('F', 'B') as $side) {
                $unique_str = "{$sub['unique_ident']}-{$sub['panel_code']}-{$side}";
                $card_panel_sides = CardPanelSide::get_all_card_panel_sides_group($type, $sub['unique_ident'], $sub['panel_code'], $side, $this->project_id, true);
                $total_cps = count($card_panel_sides);

                if ($show_all_rounds) {
                    $latest_proofs = Proof::get_proofs_by_group($this->project['code'], $sub['panel_code'], $side, $type, $sub['unique_ident'], false);
                    $proof_i = 0;
                    $sub['rounds'] = array();
                    $proof_highest_round = 0;
                    if (count($latest_proofs)) {
                        foreach ($latest_proofs as $latest_proof) {
                            if ($latest_proof && is_object($latest_proof)) {
                                $sub['rounds'][$proof_i]['last_round_published'] = $this->glast($latest_proof->version, $latest_proof->date_checked_in, $latest_proof->id);
                                $sub['rounds'][$proof_i]['date_published'] = $this->gdate($latest_proof->date_published);
                                $sub['rounds'][$proof_i]['date_checked_in'] = $this->gdate($latest_proof->date_checked_in);
                                $sub['rounds'][$proof_i]['round'] = $latest_proof->version;
                                $sub['rounds'][$proof_i]['id'] = $latest_proof->id;

                                if ($sub['rounds'][$proof_i]['date_published'] == '12-31-69')
                                    $sub['rounds'][$proof_i]['date_published'] = '';

                                if ($sub['rounds'][$proof_i]['date_checked_in'] == '12-31-69')
                                    $sub['rounds'][$proof_i]['date_checked_in'] = '';

                                if ($latest_proof->version > $this->highest_round) {
                                    $this->highest_round = $latest_proof->version;
                                }

                                if ($latest_proof->version > $proof_highest_round) {
                                    $sub['last_round_published'] = $this->glast($latest_proof->version, $latest_proof->date_checked_in, $latest_proof->id);
                                    $sub['date_published'] = $this->gdate($latest_proof->date_published);
                                    $sub['date_checked_in'] = $this->gdate($latest_proof->date_checked_in);
                                    $proof_highest_round = $latest_proof->version;

                                    if ($sub['date_published'] == '12-31-69')
                                        $sub['date_published'] = '';

                                    if ($sub['date_checked_in'] == '12-31-69')
                                        $sub['date_checked_in'] = '';
                                }
                            } else {
                                $sub['rounds'][$proof_i]['date_published'] = '';
                                $sub['rounds'][$proof_i]['date_checked_in'] = '';
                                $sub['rounds'][$proof_i]['last_round_published'] = '';
                                $sub['rounds'][$proof_i]['round'] = '';
                                $sub['rounds'][$proof_i]['id'] = '';
                            }
                            $proof_i++;
                        }
                    } else {
                        $sub['date_published'] = '';
                        $sub['date_checked_in'] = '';
                        $sub['last_round_published'] = '';
                    }
                } else {
                    $latest_proof = array_shift(Proof::get_proofs_by_group($this->project['code'], $sub['panel_code'], $side, $type, $sub['unique_ident'], false, true));

                    if ($latest_proof && is_object($latest_proof)) {
                        $sub['last_round_published'] = $this->glast($latest_proof->version, $latest_proof->date_checked_in, $latest_proof->id);
                        $sub['date_published'] = $this->gdate($latest_proof->date_published);
                        $sub['date_checked_in'] = $this->gdate($latest_proof->date_checked_in);

                        if ($sub['date_published'] == '12-31-69')
                            $sub['date_published'] = '';

                        if ($sub['date_checked_in'] == '12-31-69')
                            $sub['date_checked_in'] = '';

                        if ($latest_proof->version > $this->highest_round)
                            $this->highest_round = $latest_proof->version;
                    } else {
                        $sub['date_published'] = '';
                        $sub['date_checked_in'] = '';
                        $sub['last_round_published'] = '';
                    }
                }

                if ($type == 'subset') {
                    $sub['epace_part'] = $this->pace_num($sub['unique_ident']);
                    $disp_name = $sub['subset_name'];
                } else {
                    $sub['epace_part'] = $this->pace_num(null, $sub['unique_ident']);

                    $res_alias = mysql_query("SELECT alias FROM board_status WHERE project_id={$this->project_id} AND board={$sub['unique_ident']}");
                    $al_row = mysql_fetch_assoc($res_alias);

                    if (!empty($al_row['alias'])) {
                        $disp_name = "{$al_row['alias']} (Board {$sub['unique_ident']})";
                    } else {
                        $disp_name = "Board {$sub['unique_ident']}";
                    }
                }


                $side_display = ($side == 'F') ? "FR" : "BK";
                $this->{$group_arr}[$unique_str] = $sub;

                $sub['card_panel_code'] = (!empty($sub['panel_code']) && $sub['panel_code'] != 'A') ? "{$sub['panel_code']}" : "";
                $name_disp_ = "{$disp_name} <span class=\"code_side_disp\">{$sub['panel_code']} {$side_display}</span>";

                if ($subset_is_DNC) {
                    $name_disp_ .= "<span class=\"subset_is_dnc\">{$subset_is_DNC_str}</span>";
                    $this->{$group_arr}[$unique_str]['row_is_dnc'] = true;
                } else {
                    $this->{$group_arr}[$unique_str]['row_is_dnc'] = false;
                }

                $this->{$group_arr}[$unique_str]['name'] = $name_disp_;

                $this->{$group_arr}[$unique_str]['all_approved'] = ($total_cps) ? true : false;
                $this->{$group_arr}[$unique_str]['total_cps'] = $total_cps;
                $this->{$group_arr}[$unique_str]['approved'] = 0;
                $this->{$group_arr}[$unique_str]['rejected'] = 0;
                $this->{$group_arr}[$unique_str]['pending'] = 0;
                $this->{$group_arr}[$unique_str]['never_composed'] = 0;

                $this->{$group_arr}[$unique_str]['project_id'] = $this->project_id;
                $this->{$group_arr}[$unique_str]['side'] = $side;
                $this->{$group_arr}[$unique_str]['type'] = $type;
                $this->{$group_arr}[$unique_str]['unique_ident'] = $sub['unique_ident'];
                $this->{$group_arr}[$unique_str]['panel_code'] = $sub['panel_code'];

                if ($type == 'board')
                    $this->{$group_arr}[$unique_str]['subsets'] = explode(",", $sub['subsets_in_board']);

                $this->{$group_arr}[$unique_str]['has_open_annotations'] = false;

                foreach ($card_panel_sides as $cps) {
                    if ($cps->status != 'A')
                        $this->{$group_arr}[$unique_str]['all_approved'] = false;

                    if ($cps->status == 'A')
                        $this->{$group_arr}[$unique_str]['approved']++;
                    if ($cps->status == 'R')
                        $this->{$group_arr}[$unique_str]['rejected']++;
                    if ($cps->status == 'P')
                        $this->{$group_arr}[$unique_str]['pending']++;
                    if ($cps->status == 'NP')
                        $this->{$group_arr}[$unique_str]['never_composed']++;

                    if ($cps->has_open_annotations)
                        $this->{$group_arr}[$unique_str]['has_open_annotations'] = true;
                }
            }
        }

        if ($show_all_rounds)
            $this->normalize_for_show_all_rounds($this->highest_round);
    }

    public function normalize_for_show_all_rounds($highest_round)
    {
        foreach ($this->boards as $k => $board) {
            $rounds_in_board = array();
            foreach ($board['rounds'] as $round) {
                $rounds_in_board[$round['round']] = true;
            }
            for ($i = 1; $i <= $highest_round; $i++) {
                if (!isset($rounds_in_board[$i])) {
                    $this->boards[$k]['rounds'][] = array(
                        'date_published' => '',
                        'date_checked_in' => '',
                        'last_round_published' => '',
                        'round' => $i,
                        'id' => '',
                        'no_rounder' => true
                    );
                }
            }
        }

        foreach ($this->subsets as $k => $subset) {
            $rounds_in_subset = array();
            foreach ($subset['rounds'] as $round) {
                $rounds_in_subset[$round['round']] = true;
            }
            for ($i = 1; $i <= $highest_round; $i++) {
                if (!isset($rounds_in_subset[$i])) {
                    $this->subsets[$k]['rounds'][] = array(
                        'date_published' => '',
                        'date_checked_in' => '',
                        'last_round_published' => '',
                        'round' => $i,
                        'id' => '',
                        'no_rounder' => true
                    );
                }
            }
        }
    }

    public function get_specific_present_index($tcid, $pan)
    {
        $groups = array();

        foreach (array('s' => $this->subsets, 'b' => $this->boards) as $group_type => $proof_group_) {
            foreach ($proof_group_ as $group_str => $proof_group) {
                if (isset($proof_group['cps']["{$tcid}-{$pan}"])) {
                    $groups[] = array('group_type' => $group_type, 'group_str' => $group_str);
                }
            }
        }

        return $groups;
    }

    public function search_specific_group_approved($groups_arr)
    {

        foreach ($groups_arr as $group_arr) {
            if ($group_arr['group_type'] == 's' && isset($this->subsets[$group_arr['group_str']]) && $this->subsets[$group_arr['group_str']]['all_approved']) {
                return "Subset: {$group_arr['group_str']}";
            } else if ($group_arr['group_type'] == 'b' && isset($this->boards[$group_arr['group_str']]) && $this->boards[$group_arr['group_str']]['all_approved']) {
                return "Board: {$group_arr['group_str']}";
            }
        }

        return false;
    }

    public static function get_pace_num($project_id, $subset_id = null, $board_num = null)
    {

        if ($subset_id) {
            $where = " AND pjp.subset_id='{$subset_id}' AND pjp.board_number='0' ";
        } else if ($board_num) {
            $where = " AND pjp.board_number='{$board_num}' AND pjp.subset_id='0' ";
        } else {
            return '';
        }

        $res = mysql_query("SELECT pjp.job_part
                            FROM pace_jobs pj
                            INNER JOIN pace_job_parts pjp ON pj.id = pjp.pace_job_id
                            WHERE
                                pj.project_id='{$project_id}'
                                {$where}
                            ORDER BY pjp.id DESC
                            LIMIT 1");

        $row = mysql_fetch_assoc($res);
        if (is_null($row['job_part']) || empty($row['job_part'])) {
            return '';
        }
        return $row['job_part'];
    }

    public function pace_num($subset_id = null, $board_num = null)
    {
        return self::get_pace_num($this->project_id, $subset_id, $board_num);
    }

    public function glast($last_rnd_pub, $date_in, $ps_id)
    {
        if (is_null($last_rnd_pub)) {
            return '';
        } else {
            if (empty($date_in)) {
                return "<a target=\"_blank\" href=\"proofReviewCenter.php?id={$ps_id}\">{$last_rnd_pub}</a>";
            } else {
                return "<a target=\"_blank\" href=\"../Dashboard/routing.php?goto_anno_center_from_ps_id={$ps_id}\">{$last_rnd_pub}</a>";
            }
        }
    }

    public function gdate($stamp)
    {
        if (is_null($stamp) || $stamp == '0000-00-00 00:00:00') {
            return '';
        }
        return date("m-d-y", strtotime($stamp));
    }

    public function get_boards($side)
    {
        $res = mysql_query("SELECT
                                cp.board AS board,
                                s.name AS subset_name,
                                ps.version AS last_round_published,
                                ps.date_published,
                                ps.date_checked_in,
                                psp.card_panel_code,
                                ps.id AS proof_set_id,
                                psp.status,
                                ca.topps_card_id
                            FROM projects p
                            INNER JOIN
                                components c ON p.id = c.project_id
                            INNER JOIN
                                subsets s ON c.id = s.component_id
                                          AND s.proof_by_board='1'
                            INNER JOIN
                                subset_panels sp ON s.id = sp.subset_id
                            INNER JOIN
                                card_panels cp ON cp.subset_panel_id = sp.id
                                               AND cp.board!='0'
                            INNER JOIN
                                cards ca ON cp.card_id = ca.id
                                         AND ca.active=1
                                         AND ca.do_not_compose=''
                            LEFT JOIN
                                proof_set_pages psp ON psp.project_code = p.code
                                                    AND psp.topps_card_id = ca.topps_card_id
                                                    AND psp.card_panel_side='{$side}'
                                                    AND psp.is_blank='0'
                            LEFT JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                                     AND ps.date_published!='0000-00-00 00:00:00'
                            LEFT JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                            WHERE
                                p.id='{$this->project_id}'
                                AND (pst.name = 'board' OR pst.name IS NULL)
                            ORDER BY cp.board DESC, ps.version DESC, ps.id DESC");

        $examined_cp = array();

        while ($brd = mysql_fetch_assoc($res)) {
            if (is_null($brd['card_panel_code'])) {
                $brd['card_panel_code'] = 'A';
            }
            $unique_str = "{$brd['board']}-{$brd['card_panel_code']}-{$side}";
            $cp_str = "{$brd['topps_card_id']}-{$brd['card_panel_code']}";
            $side_display = ($side == 'F') ? "FR" : "BK";

            if ($this->mode == 'single_proof') {
                if (array_key_exists($unique_str, $this->boards)) {
                    if (!in_array($brd['subset_name'], $this->boards[$unique_str]['subsets'])) {
                        $this->boards[$unique_str]['subsets'][] = $brd['subset_name'];
                    }
                    continue;
                }

                $brd['date_published'] = $this->gdate($brd['date_published']);
                $brd['date_checked_in'] = $this->gdate($brd['date_checked_in']);
                $brd['last_round_published'] = $this->glast($brd['last_round_published'], $brd['date_checked_in'], $brd['proof_set_id']);
                $brd['epace_part'] = $this->pace_num(null, $brd['board']);
            } else if ($this->mode === 'per_cp') {
                if (isset($examined_cp[$cp_str])) {
                    continue;
                }
            }

            $brd['side'] = $side;
            $res_alias = mysql_query("SELECT alias FROM board_status WHERE project_id={$this->project_id} AND board={$brd['board']}");
            $al_row = mysql_fetch_assoc($res_alias);

            if (!empty($al_row['alias'])) {
                $brd_disp_name = "{$al_row['alias']} (Board {$brd['board']})";
            } else {
                $brd_disp_name = "Board {$brd['board']}";
            }

            if ($this->mode === 'single_proof') {
                $this->boards[$unique_str] = $brd;
            } else if ($this->mode === 'per_cp' && !isset($this->boards[$unique_str])) {
                $this->boards[$unique_str] = $brd;
            }

            $this->boards[$unique_str][] = $brd['board'];
            $brd['card_panel_code'] = (!empty($brd['card_panel_code']) && $brd['card_panel_code'] != 'A') ? "{$brd['card_panel_code']}" : "";
            $this->boards[$unique_str]['name'] = "{$brd_disp_name} <span class=\"code_side_disp\">{$brd['card_panel_code']} {$side_display}</span>";
            $this->boards[$unique_str]['subsets'][] = $brd['subset_name'];
            $this->boards[$unique_str]['cps'][$cp_str] = $brd;

            if (!isset($this->boards[$unique_str]['all_approved']))
                $this->boards[$unique_str]['all_approved'] = true;

            if ($brd['status'] !== 'A')
                $this->boards[$unique_str]['all_approved'] = false;

            $examined_cp[$cp_str] = true;
        }
    }

    public static function update_board_alias($project_id, $board_num, $alias)
    {
        $alias = trim($alias);
        $alias = (!empty($alias)) ? "'{$alias}'" : "NULL";
        mysql_query("UPDATE board_status SET alias={$alias} WHERE project_id={$project_id} AND board={$board_num}");
    }
}

if (isset($_REQUEST)) {
    if (isset($_REQUEST['display_group_info'])) {
        $project_groups = new ProofGroups($_REQUEST['project_id']);
        echo json_encode(array('boards' => $project_groups->boards, 'subsets' => $project_groups->subsets));
    } else if (isset($_REQUEST['display_group_info_grouped'])) {
        if (isset($_REQUEST['show_all_rounds']) && !empty($_REQUEST['show_all_rounds']))
            $show_all_rounds = true;
        else
            $show_all_rounds = false;
        $project_groups = new ProofGroups($_REQUEST['project_id'], 'grouped', $show_all_rounds);
        echo json_encode(array('boards' => $project_groups->boards, 'subsets' => $project_groups->subsets, 'highest_round' => $project_groups->highest_round));
    } else if (isset($_REQUEST['update_board_alias'])) {
        $project_groups = ProofGroups::update_board_alias($_REQUEST['project_id'], $_REQUEST['board_num'], $_REQUEST['alias']);
    } else if (isset($_REQUEST['display_group_info_grouped_test'])) {
        $project_groups = new ProofGroups($_REQUEST['project_id'], 'grouped');
    }
}
