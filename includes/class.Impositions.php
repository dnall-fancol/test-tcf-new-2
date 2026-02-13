<?php

require_once('class.ImpositionSlots.php');
require_once('class.ProofSets.php');
require_once('class.ProofSetAdditionalRequests.php');
require_once('class.Forms.php');

class Imposition
{

    public $imposition_id;
    public $numslots;
    public $cardswide;
    public $name;
    public $sides;
    public $revision;
    public $project_id;
    public $orientation;
    public $description = '';
    public $description_short = '';
    public $description_first_line = '';

    public $imposition_annotations = array('F' => null, 'B' => null);
    public $total_cards = Array('F' => 0, 'B' => 0);
    public $total_empty_slots = Array('F' => 0, 'B' => 0);
    public $slots = Array('F' => Array(), 'B' => Array());
    public $num_approved = Array('F' => 0, 'B' => 0);
    public $num_pending_content = Array('F' => 0, 'B' => 0);
    public $num_pending_first_composition = Array('F' => 0, 'B' => 0);
    public $num_pending_revised_composition = Array('F' => 0, 'B' => 0);
    public $num_pending_decision = Array('F' => 0, 'B' => 0);
    public $num_never_imposed = Array('F' => 0, 'B' => 0);
    public $num_inactive = Array('F' => 0, 'B' => 0);
    public $total_unique_cps = Array('F' => 0, 'B' => 0);
    public $subset_names_in_impo = Array();
    public $subsets_in_impo = Array();

    public $imposition_status = Array('F' => '', 'B' => '');
    public $has_proofset_ = Array('F' => null, 'B' => null);
    public $has_proofset__ = Array('F' => null, 'B' => null);

    public $previous_approved = Array('F' => null, 'B' => null);

    public $proof_groups_in_imposition = Array('F' => Array(), 'B' => Array());
    public $proof_groups_in_imposition_no_sp = Array('F' => Array(), 'B' => Array());
    public $cps_statuses_in_imposition = Array('F' => Array(), 'B' => Array());

    public $is_scatter = false;
    public static $scatter_str = "scat";
    public static $proofSetAdditionalRequestsTable = null;

    public function __construct($impo_row, $show_totals = true, $for_proofset = false, $specific_side = false)
    {
        $this->imposition_id = $impo_row['imposition_id'];
        $this->numslots = $impo_row['numslots'];
        $this->cardswide = $impo_row['cardswide'];
        $this->name = $impo_row['name'];
        $this->sides = $impo_row['sides'];
        $this->project_id = $impo_row['project_id'];
        $this->description = $impo_row['description'];
        $this->revision = $impo_row['revision'];
        $this->show_totals = $show_totals;

        if (self::$proofSetAdditionalRequestsTable === null)
            self::$proofSetAdditionalRequestsTable = new ProofSetAdditionalRequests();

        if ((stripos($this->name, self::$scatter_str) !== false
                || stripos($this->description, self::$scatter_str) !== false) && ($this->imposition_id < 13660)) {
            $this->is_scatter = true;
        }

        if ($this->show_totals) {
            if ($specific_side) {
                $this->slots[$specific_side] = ImpositionSlot::get_by_imposition_id($this->imposition_id, $specific_side, $for_proofset);
                $this->get_num_stats($specific_side);
            } else {
                foreach (array('F', 'B') as $side_) {
                    $this->slots[$side_] = ImpositionSlot::get_by_imposition_id($this->imposition_id, $side_, $for_proofset);
                    $this->get_num_stats($side_);
                }
            }
        }

        $this->get_short_description();
        $this->get_first_line_description();
    }

    protected function get_first_line_description()
    {
        if ($this->isFromCFForm()) {
            $form = $this->getForm();

            if ($form && !empty($form->description_alt)) {
                $this->description_first_line = $form->description_alt;
            }
        } else {
            $desc_arr = explode("\n", $this->description);
            $this->description_first_line = $desc_arr[0];
        }
    }

    protected function get_short_description()
    {
        $max = 50;
        $desc = '';

        if ($this->isFromCFForm()) {
            $form = $this->getForm();

            if ($form && !empty($form->description_alt)) {
                $desc = $form->description_alt;
            }
        } else {
            $desc = $this->description;
        }

        if (strlen($desc) > $max) {
            $this->description_short = "<a class='impo_desc' href='javascript:;' title='{$desc}' alt='{$desc}'>" . substr($desc, 0, $max) . '...' . "</a>";
        } else {
            $this->description_short = $desc;
        }
    }

    protected function isFromCFForm()
    {
        return (strpos($this->description, Form::$externalRequestModuleKeyPrefix) === 0);
    }

    protected $_form = null;

    protected function getForm()
    {
        if ($this->_form !== null) {
            return $this->_form;
        }

        $formsT = new Forms();
        $this->_form = $formsT->fetchByImpositionDescription($this->description);
        return $this->_form;
    }

    public static function get_current_status_of_impo_by_project($project_id, $json = false)
    {
        $res = mysql_query("SELECT
                                impo.id AS imposition_id,
                                ca.active,
                                cp.id AS card_panel_id,
                                fs.card_panel_side,
                                fs.current_proof_set_page_status
                            FROM projects pr
                            INNER JOIN imposition impo ON pr.id = impo.project_id
                            INNER JOIN imposlots sl ON impo.id = sl.imposition_id
                            INNER JOIN card_panels cp ON sl.card_panel_id = cp.id
                            INNER JOIN cards ca ON cp.card_id = ca.id
                            LEFT JOIN rdm_file_status fs ON cp.subset_panel_id = fs.subset_panel_id
                                                            AND ca.topps_card_id = fs.topps_card_id
                            WHERE
                                pr.id={$project_id}
                            GROUP BY cp.id, fs.card_panel_side");

        $impositions = array();

        while ($row = mysql_fetch_assoc($res)) {

            $unique_cps = "{$row['card_panel_id']}-{$row['card_panel_side']}";

            if (!isset($impositions[$row['imposition_id']]))
                $impositions[$row['imposition_id']] = array();

            if (!isset($impositions[$row['imposition_id']][$row['card_panel_side']]))
                $impositions[$row['imposition_id']][$row['card_panel_side']] = array();

            if (!isset($impositions[$row['imposition_id']][$row['card_panel_side']]['approved']))
                $impositions[$row['imposition_id']][$row['card_panel_side']]['approved'] = 0;

            if (!isset($impositions[$row['imposition_id']][$row['card_panel_side']]['rejected']))
                $impositions[$row['imposition_id']][$row['card_panel_side']]['rejected'] = 0;

            if (!isset($impositions[$row['imposition_id']][$row['card_panel_side']]['pending']))
                $impositions[$row['imposition_id']][$row['card_panel_side']]['pending'] = 0;

            if (!isset($impositions[$row['imposition_id']][$row['card_panel_side']]['not_proofed']))
                $impositions[$row['imposition_id']][$row['card_panel_side']]['not_proofed'] = 0;

            if (!isset($impositions[$row['imposition_id']][$row['card_panel_side']]['inactive']))
                $impositions[$row['imposition_id']][$row['card_panel_side']]['inactive'] = 0;

            if (!isset($impositions[$row['imposition_id']][$row['card_panel_side']]['total_unique_cps_arr']))
                $impositions[$row['imposition_id']][$row['card_panel_side']]['total_unique_cps_arr'] = array();

            if (!isset($impositions[$row['imposition_id']][$row['card_panel_side']]['total_unique_cps']))
                $impositions[$row['imposition_id']][$row['card_panel_side']]['total_unique_cps'] = 0;

            if (!isset($impositions[$row['imposition_id']][$row['card_panel_side']]['num_never_imposed']))
                $impositions[$row['imposition_id']][$row['card_panel_side']]['num_never_imposed'] = 0;

            if (!isset($impositions[$row['imposition_id']][$row['card_panel_side']]['total_unique_cps_arr'][$unique_cps])) {
                $impositions[$row['imposition_id']][$row['card_panel_side']]['total_unique_cps_arr'][$unique_cps] = true;
                $impositions[$row['imposition_id']][$row['card_panel_side']]['total_unique_cps']++;
            } else {
                continue; // stats are for unique cps
            }

            if ($row['current_proof_set_page_status'] == 'A') {
                $impositions[$row['imposition_id']][$row['card_panel_side']]['approved']++;
            } else if ($row['current_proof_set_page_status'] == 'P') {
                $impositions[$row['imposition_id']][$row['card_panel_side']]['pending']++;
            } else if ($row['current_proof_set_page_status'] == 'R') {
                $impositions[$row['imposition_id']][$row['card_panel_side']]['rejected']++;
            } else if (empty($row['current_proof_set_page_status'])) {
                $impositions[$row['imposition_id']][$row['card_panel_side']]['not_proofed']++;
            }

            if ($row['active'] == 0) {
                $impositions[$row['imposition_id']][$row['card_panel_side']]['inactive']++;
            }

            $res_impo_cp = mysql_query("SELECT psp.id
                                        FROM proof_set_pages psp
                                        INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                        INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                                        WHERE
                                            psp.card_panel_id = {$row['card_panel_id']}
                                            AND psp.card_panel_side = '{$row['card_panel_side']}'
                                            AND pst.name='imposed'");

            if (mysql_num_rows($res_impo_cp) == 0) {
                $impositions[$row['imposition_id']][$row['card_panel_side']]['num_never_imposed']++;
            }
        }

        if ($json)
            echo json_encode($impositions);
        else
            return $impositions;
    }

    public function check_previous_revision_has_proof_set($side, $force_return_row = false)
    {
        $previous_rev = $this->revision - 1;
        if ($previous_rev > 0)
            return $this->has_proofset($side, $previous_rev, $force_return_row);
        else
            return false;
    }

    public function has_proofset($side, $specific_revision = null, $force_return_row = false)
    {

        if ($this->has_proofset_[$side] !== null && !$specific_revision) {
            if ($force_return_row)
                return $this->has_proofset__[$side];
            else
                return $this->has_proofset_[$side];
        }

        if ($specific_revision)
            $rev = $specific_revision;
        else
            $rev = $this->revision;

        $res = mysql_query("SELECT ps.*
                            FROM proof_sets ps
                            INNER JOIN proof_set_pages psp ON ps.id = psp.proof_set_id
                                                           AND psp.card_panel_side='{$side}'
                                                           AND psp.is_blank=0
                            INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                            WHERE
                                ps.imposition_id={$this->imposition_id}
                                AND ps.imposition_revision={$rev}
                                AND ps.date_published!='0000-00-00 00:00:00'
                                AND pst.name='imposed'
                            ORDER BY ps.id DESC
                            LIMIT 1");

        if (mysql_num_rows($res) > 0) {
            $row = mysql_fetch_assoc($res);
            if (!$specific_revision) {
                $this->has_proofset_[$side] = $row['id'];
                $this->has_proofset__[$side] = $row;
                if ($force_return_row)
                    return $this->has_proofset__[$side];
                else
                    return $this->has_proofset_[$side];
            } else {
                return $row;
            }
        } else {
            if (!$specific_revision)
                $this->has_proofset_[$side] = false;

            return false;
        }
    }

    public function get_num_proofsets_published_for_impo()
    {
        $res = mysql_query("SELECT
                                COUNT(*) AS num_proofs
                            FROM proof_sets ps
                            INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                            WHERE
                                ps.imposition_id={$this->imposition_id}
                                AND ps.date_published !='0000-00-00 00:00:00'
                                AND pst.name='imposed'
                            GROUP BY ps.imposition_id");
        $row = mysql_fetch_assoc($res);
        return $row['num_proofs'];
    }

    public function get_status_class($side)
    {
        if ($this->imposition_status[$side] == 'Approved' || $this->previous_approved[$side])
            $stat = "green";
        else if ($this->imposition_status[$side] == 'Rejected')
            $stat = "red";
        else if ($this->imposition_status[$side] == 'Pending Decision')
            $stat = "yellow";
        else
            $stat = "";

        return "class='{$stat}'";
    }

    public function get_status($side, $specific_revision = null)
    {

        if ($this->imposition_status[$side] !== '' && !$specific_revision) {
            return $this->imposition_status[$side];
        }

        $has_ps = $this->has_proofset($side, $specific_revision);
        $status = '';

        if (!$specific_revision) {
            $dt_checked_in = $this->has_proofset__[$side]['date_checked_in'];
        } else {
            if (!empty($has_ps)) {
                $dt_checked_in = $has_ps['date_checked_in'];
                $has_ps = $has_ps['id'];
            }
        }

        if (!empty($has_ps) && $dt_checked_in != '0000-00-00 00:00:00') {
            $res = mysql_query("SELECT psp.id
                                FROM proof_set_pages psp
                                WHERE
                                    psp.proof_set_id={$has_ps}
                                    AND psp.is_blank=0
                                    AND psp.card_panel_side='{$side}'
                                    AND psp.status='R'");

            if (mysql_num_rows($res) == 0)
                $status = "Approved";
            else
                $status = "Rejected";
        } else if (empty($has_ps)) {
            $status = "New";
        } else if (!empty($has_ps)) {
            $status = "Pending Decision";
        }

        if (!$specific_revision)
            $this->imposition_status[$side] = $status;

        return $status;
    }

    public function check_if_no_ps_and_previous_rev_approved($side)
    {
        if ($this->imposition_status[$side] != "New")
            return false; // a ps exists for this revision

        $rev_to_test = $this->revision - 1;
        if ($rev_to_test > 0 && $this->get_status($side, $rev_to_test) == 'Approved') {
            $this->previous_approved[$side] = true;
            return true;
        } else {
            return false;
        }
    }

    public static function has_been_on_impo($card_panel_id, $side)
    {
        $q = "SELECT ps.*
                FROM proof_set_pages psp
                INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                WHERE
                    psp.card_panel_id = {$card_panel_id}
                    AND psp.card_panel_side = '{$side}'
                    AND psp.is_blank = 0
                    AND pst.name='imposed'
                    AND ps.date_published !='0000-00-00 00:00:00'";

        $res = mysql_query($q);
        if (mysql_num_rows($res)) {
            $row = mysql_fetch_assoc($res);
            if ($row)
                return $row;
            else
                return false;
        } else {
            return false;
        }
    }

    public function get_current_round($side, $return_ps_array = false, $return_all_ps_for_impo = false)
    {
        $res = mysql_query("SELECT ps.*
                            FROM proof_sets ps
                            INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                            INNER JOIN proof_set_pages psp ON psp.id = (SELECT psp_in.id
                                                                        FROM proof_set_pages psp_in
                                                                        WHERE
                                                                            psp_in.proof_set_id = ps.id
                                                                            AND psp_in.card_panel_side='{$side}'
                                                                        LIMIT 1)
                            WHERE
                                ps.imposition_id={$this->imposition_id}
                                AND ps.date_published!='0000-00-00 00:00:00'
                                AND ps.robot_round_letter=''
                                AND psp.card_panel_side='{$side}'
                                AND pst.name='imposed'
                            ORDER BY ps.id DESC");

        $num_rows = mysql_num_rows($res);

        if ($return_all_ps_for_impo) {

            $rows = array();
            while ($row = mysql_fetch_assoc($res)) {
                if ($row)
                    $row['round_num'] = $num_rows;

                $rows[] = $row;
            }

            return $rows;
        } else if ($return_ps_array) {

            $row = mysql_fetch_assoc($res);

            if ($row)
                $row['round_num'] = $num_rows;

            return $row;
        } else {
            return $num_rows;
        }
    }

    public function get_imposition_annotations($side, $addressed_status = null)
    {
        return self::$proofSetAdditionalRequestsTable->fetchByImpositionIdAndSide($this->imposition_id, $side, $addressed_status);
    }

    public function get_next_round($side)
    {
        return $this->get_current_round($side) + 1;
    }

    protected function get_num_stats($side)
    {
        $unq_cps_array = array();

        foreach ($this->slots[$side] as $slot) {
            if (!is_null($slot->topps_card_id)) {
                $this->total_cards[$side]++;
                $no_matching_status = false;
                $unique_cps = "{$slot->topps_card_id}-{$slot->panel_code}";

                if (isset($unq_cps_array[$unique_cps]))
                    continue; // rest of the stats should be for unique cps within the imposition

                $unq_cps_array[$unique_cps] = true;

                if ($slot->status == "Approved") {
                    $this->num_approved[$side]++;
                } else if ($slot->status == "Pending Review") {
                    $this->num_pending_decision[$side]++;
                } else if ($slot->status == "Pending Composition") {
                    $this->num_pending_first_composition[$side]++;
                } else if ($slot->status == "Pending Revised Composition") {
                    $this->num_pending_revised_composition[$side]++;
                } else if ($slot->status == "Pending Content") {
                    $this->num_pending_content[$side]++;
                } else {
                    $no_matching_status = true;
                }

                if (!$slot->shown_on_any_imposition)
                    $this->num_never_imposed[$side]++;

                if (empty($slot->card_active)) {
                    $this->num_inactive++;
                    $this->cps_statuses_in_imposition[$side]['Inactive'][] = 'Inactive';
                }

                if (!$no_matching_status) {
                    $this->cps_statuses_in_imposition[$side][$slot->status][] = $slot->status;
                }
                $this->proof_groups_in_imposition[$side][$slot->proof_group_name][] = $slot->proof_group_name;
                $this->proof_groups_in_imposition_no_sp[$side][$slot->proof_group_name_no_space][] = $slot->proof_group_name_no_space;

                $this->subset_names_in_impo[] = $slot->subset_name;

                if (!isset($this->subsets_in_impo[$slot->subset_id])) {
                    $this->subsets_in_impo[$slot->subset_id] = array(
                        'id' => $slot->subset_id,
                        'name' => $slot->subset_name,
                        'printing_plate_stickers_required' => $slot->subset_printing_plate_stickers_required,
                        'cards' => array()
                    );
                }

                $this->subsets_in_impo[$slot->subset_id]['card_panels'][] = $slot->card_panel_id;
            } else {
                $this->total_empty_slots[$side]++;
            }
        }

        $this->subset_names_in_impo = array_unique($this->subset_names_in_impo);
        $this->total_unique_cps[$side] = count($unq_cps_array);
    }

    public static function get_status_extended($status)
    {
        if ($status == 'NP')
            return 'Never Proofed';
        else if ($status == 'R')
            return 'Rejected';
        else if ($status == 'A')
            return 'Approved';
        else if ($status == 'P')
            return 'Pending Review';
        else
            return '';
    }

    public static function get_status_image_src($status)
    {
        if ($status == 'NP')
            return 'excla.png';
        else if ($status == 'R')
            return 'red_x.png';
        else if ($status == 'A')
            return 'green_check.gif';
        else if ($status == 'P')
            return 'yellow_ex.png';
        else
            return '';
    }

    public static function calculate_impo_status_side($total_approved_cps, $total_unique_cps,
                                                      $num_unaddressed_impo_annotations, $is_out_for_proof,
                                                      $return_status_info_array = false)
    {
        if ($is_out_for_proof)
            $status = 'P';
        else if ($num_unaddressed_impo_annotations > 0)
            $status = 'R';
        else if ($total_unique_cps && $total_approved_cps == $total_unique_cps)
            $status = 'A';
        else if ($total_unique_cps && $total_approved_cps < $total_unique_cps)
            $status = 'R';
        else
            $status = 'NP';

        if ($return_status_info_array) {
            $stat_arr = array();
            $stat_arr['status'] = $status;
            $stat_arr['status_extended'] = self::get_status_extended($status);
            $status_image_src = self::get_status_image_src($status);
            $stat_arr['img'] = "<img src='../images/{$status_image_src}' class='impo_status_image' title='{$stat_arr['status_extended']}'/>";
            return $stat_arr;
        } else {
            return $status;
        }
    }

    public static function get_by_project($project_id, $include_scatter = false, $show_totals = false)
    {
        if ($include_scatter) {
            $include_scatter = "";
        } else {
            $include_scatter = " AND ((i.name NOT LIKE '%" . self::$scatter_str . "%' AND i.description NOT LIKE '%" . self::$scatter_str . "%') OR (i.id > 13659)) ";
        }

        $res = mysql_query("SELECT
                                i.numslots,
                                it.cardswide,
                                i.name,
                                i.sides,
                                i.project_id,
                                i.id AS imposition_id,
                                i.description,
                                i.revision
                            FROM (SELECT i_in.* FROM imposition i_in ORDER BY i_in.revision DESC) AS i
                            INNER JOIN impotemplate it ON i.impotemplate_id = it.id
                            WHERE
                                i.project_id={$project_id}
                                {$include_scatter}
                            GROUP BY i.name");

        return self::res_to_objects($res, $show_totals);
    }

    /**
     * @param $impo_id
     * @param $for_proofset
     * @param $specific_side
     * @return Imposition[]
     */
    public static function get_by_id($impo_id, $for_proofset = false, $specific_side = false)
    {
        $res = mysql_query("SELECT
                                it.numslots,
                                it.cardswide,
                                i.name,
                                i.sides,
                                i.project_id,
                                i.id AS imposition_id,
                                i.description,
                                i.revision
                            FROM imposition i
                            INNER JOIN impotemplate it ON i.impotemplate_id = it.id
                            WHERE
                                i.id='{$impo_id}'");
        //echo mysql_error(); exit();
        return self::res_to_objects($res, true, $for_proofset, $specific_side);
    }

    /**
     * @param $res
     * @param bool $show_totals
     * @param bool $for_proofset
     * @param bool $specific_side
     * @return Imposition[]
     */
    protected static function res_to_objects($res, $show_totals = true, $for_proofset = false, $specific_side = false)
    {
        $arr = Array();
        while ($row = mysql_fetch_assoc($res)) {
            $arr[] = new Imposition($row, $show_totals, $for_proofset, $specific_side);
        }
        return $arr;
    }

    public static function imposition_has_pending_proof($imposition_id, $side)
    {
        $res = mysql_query("SELECT ps.*
                            FROM proof_sets ps
                            INNER JOIN proof_set_pages psp ON ps.id = psp.proof_set_id
                                                           AND psp.card_panel_side='{$side}'
                            WHERE
                                ps.imposition_id={$imposition_id}
                                AND ps.date_published!='0000-00-00 00:00:00'
                                AND ps.date_checked_in='0000-00-00 00:00:00'
                            GROUP BY ps.id
                            ORDER BY ps.id DESC");

        if (mysql_num_rows($res)) {
            $row = mysql_fetch_assoc($res);
            return $row['id'];
        } else {
            return false;
        }
    }
}

?>