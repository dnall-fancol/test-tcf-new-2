<?php

require_once('../ProofReviewCenter/class.Proof.php');

class RampageToppsJob extends Zend_Db_Table_Row_Abstract {
    public $card_panel_sides = array(
        'F' => array(),
        'B' => array()
    );

    public $num_approved = Array('F' => 0, 'B' => 0);
    public $num_pending_first_composition = Array('F' => 0, 'B' => 0);
    public $num_pending_revised_composition = Array('F' => 0, 'B' => 0);
    public $num_pending_decision = Array('F' => 0, 'B' => 0);
    public $num_inactive = Array('F' => 0, 'B' => 0);

    public $proof_groups_in_scatter = Array('F' => Array(), 'B' => Array());
    public $proof_groups_in_scatter_no_sp = Array('F' => Array(), 'B' => Array());
    public $cps_statuses_in_scatter = Array('F' => Array(), 'B' => Array());

    public function get_card_panel_sides($side = 'F') {
        $proofs = Proof::get_proofs_by_scatter($this->id, $side);
        $card_panel_sides_found_cache = array();

        foreach($proofs as $proof) {
            $proof->get_pages();
            foreach($proof->pages as $page) {
                if(!empty($page['card_panel_id']) && !isset($card_panel_sides_found_cache[$page['card_panel_id']])) {
                    $this->card_panel_sides[$side][] = CardPanelSide::get_card_panel_side($page['card_panel_id'], $side);
                    $card_panel_sides_found_cache[$page['card_panel_id']] = true;
                }
            }
        }

        $this->get_num_stats($side);
    }

    public function has_proofset($side, $force_return_row = false) {

        $res = mysql_query("SELECT ps.*
                            FROM proof_sets ps
                            INNER JOIN proof_set_pages psp ON ps.id = psp.proof_set_id
                                                           AND psp.card_panel_side='{$side}'
                            INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                            WHERE
                                ps.imposition_id={$this->id}
                                AND ps.date_published!='0000-00-00 00:00:00'
                                AND pst.name='scatter'
                            ORDER BY ps.id DESC
                            LIMIT 1");

        if(mysql_num_rows($res) > 0) {
            $row = mysql_fetch_assoc($res);
            if($force_return_row)
                return $row;
            else
                return $row['id'];
        } else {
            return false;
        }
    }

    protected function get_num_stats($side) {
        $unq_cps_array = array();

        foreach($this->card_panel_sides[$side] as $slot) {
            $no_matching_status = false;

            if($slot->status == "A") {
                $this->num_approved[$side]++;
            } else if($slot->status == "P") {
                $this->num_pending_decision[$side]++;
            } else if($slot->status == "NP") {
                $this->num_pending_first_composition[$side]++;
            } else if($slot->status == "R") {
                $this->num_pending_revised_composition[$side]++;
            }

            if(empty($slot->card_active)) {
                $this->num_inactive++;
                $this->cps_statuses_in_scatter[$side]['Inactive'][] = 'Inactive';
            }

            if(!$no_matching_status) { $this->cps_statuses_in_scatter[$side][$slot->status][] = $slot->status; }
            $this->proof_groups_in_scatter[$side][$slot->proof_group_name][] = $slot->proof_group_name;
            $this->proof_groups_in_scatter_no_sp[$side][$slot->proof_group_name_no_space][] = $slot->proof_group_name_no_space;
        }
    }

    public function get_proof_sets($side, $force_return_row = false) {

        $res = mysql_query("SELECT ps.*
                            FROM proof_sets ps
                            INNER JOIN proof_set_pages psp ON ps.id = psp.proof_set_id
                                                           AND psp.card_panel_side='{$side}'
                            INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                            WHERE
                                ps.imposition_id={$this->id}
                                AND ps.date_published!='0000-00-00 00:00:00'
                                AND pst.name='scatter'
                            ORDER BY ps.id DESC
                            LIMIT 1");

        if(mysql_num_rows($res) > 0) {
            $row = mysql_fetch_assoc($res);
            if($force_return_row)
                return $row;
            else
                return $row['id'];
        } else {
            return false;
        }
    }

    public function get_current_round($side, $return_ps_array = false, $return_all_ps_for_impo = false) {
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
                                ps.imposition_id={$this->id}
                                AND ps.date_published!='0000-00-00 00:00:00'
                                AND psp.card_panel_side='{$side}'
                                AND pst.name='scatter'
                            ORDER BY ps.id DESC");

        $num_rows = mysql_num_rows($res);

        if($return_all_ps_for_impo) {
            $rows = array();
            while($row = mysql_fetch_assoc($res)) {
                $row['round_num'] = $num_rows;
                $rows[] = $row;
            }

            return $rows;
        } else if($return_ps_array) {
            $row = mysql_fetch_assoc($res);
            $row['round_num'] = $num_rows;
            return $row;
        } else {
            return $num_rows;
        }
    }
}

?>