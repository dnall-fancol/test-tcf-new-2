<?php

require_once('../ProofReviewCenter/class.CardPanelSide.php');
require_once('../ProofReviewCenter/class.MiscProof.php');

class ImpositionSlot {

    public $subset_id;
    public $topps_card_id;
    public $card_id;
    public $panel_code;
    public $project_code;
    public $project_id;
    public $component_id;
    public $orientation;
    public $rampage_name;
    public $subset_name;
    public $subset_printing_plate_stickers_required;
    public $panel_side;
    public $status;
    public $status_no_space;
    public $proof_group_name;
    public $proof_group_name_no_space;
    public $proof_by_board;
    public $board;
    public $proof_set_id = 0;
    public $card_panel_id;
    public $proof_version = 0;
    public $subject_name;
    public $card_active;
    public $is_dupe_in_impo = false;
    public $times_up_in_impo = 0;
    public $imposition_id;
    public $status_letter;
    public $slot_number;
    public $group_link_to_anno_center = "";
    public $cps;
    public $subset_panel_id = 0;
    public $licensor_version = 1;
    public $shown_on_any_imposition = null;

    public function __construct($row, $get_licensor_version = true) {
        $this->subset_id = $row['subset_id'];
        $this->topps_card_id = $row['topps_card_id'];
        $this->panel_code = $row['panel_code'];
        $this->project_code = $row['project_code'];
        $this->component_id = $row['component_id'];
        $this->project_id = $row['project_id'];
        $this->orientation = $row['orientation'];
        $this->rampage_name = $row['rampage_name'];
        $this->subset_name = $row['subset_name'];
        $this->subset_printing_plate_stickers_required = $row['subset_printing_plate_stickers_required'];
        $this->card_active = $row['card_active'];
        $this->panel_side = $row['panel_side'];
        $this->proof_by_board = $row['proof_by_board'];
        $this->board = $row['board'];
        $this->subject_name = $row['subject_name'];
        $this->card_id = $row['card_id'];
        $this->times_up_in_impo = $row['num_up'];
        $this->imposition_id = $row['imposition_id'];
        $this->slot_number = $row['slot_number'];
        $this->card_panel_id = $row['card_panel_id'];
        $this->subset_panel_id = $row['subset_panel_id'];

        $this->cps = CardPanelSide::get_card_panel_side($this->card_panel_id, $this->panel_side);
        $this->get_cps_status($this->cps->status);

        if($this->cps->composed) {
            $this->proof_version = $this->cps->latest_proof_set_page['version'];
            $this->proof_set_id = $this->cps->latest_proof_set_page['proof_set_id'];
            $this->shown_on_any_imposition = $this->cps->shown_on_imposition();
        }

        $this->get_proof_group_name();

        if($get_licensor_version) {
            $this->licensor_version = MiscProof::get_subset_panel_ink_max_version($this->subset_panel_id, $this->panel_side);
        }
    }

    protected function get_proof_group_name() {
        $this->proof_group_name = $this->cps->proof_group_name;
        $this->proof_group_name_no_space = $this->cps->proof_group_name_no_space;
        $this->group_link_to_anno_center = $this->cps->group_link_to_anno_center;
    }

    protected function get_cps_status($status_letter) {
        $this->status_letter = $status_letter;

        if($status_letter == 'A')
            $this->status = 'Approved';
        else if($status_letter == 'R')
            $this->status = 'Pending Revised Composition';
        else if($status_letter == 'P')
            $this->status = 'Pending Review';
        else
            $this->status = 'Never Proofed';

        $this->status_no_space = self::no_space($this->status);
    }

    public static function no_space($val) {
        return str_replace(Array(' ', "'", '"'), "_", $val);
    }

    public static function get_by_imposition_id($impo_id, $side, $for_proofset = false) {

        $res_num_ups = mysql_query("SELECT
                                        sl.card_panel_id AS card_panel_id,
                                        COUNT(*) AS num_up
                                    FROM imposition impo
                                    INNER JOIN imposlots sl ON impo.id = sl.imposition_id
                                    WHERE impo.id={$impo_id}
                                    GROUP BY sl.card_panel_id");

        $num_ups = array();
        while($up = mysql_fetch_assoc($res_num_ups)) {
            $num_ups[$up['card_panel_id']] = $up['num_up'];
        }

        $res = mysql_query("SELECT
                                impo.id AS imposition_id,
                                ca.topps_card_id,
                                sp.panel_code,
                                sp.id AS subset_panel_id,
                                '{$side}' AS panel_side,
                                pr.code AS project_code,
                                pr.id AS project_id,
                                co.id AS component_id,
                                '' AS orientation,
                                '' AS rampage_name,
                                CONCAT(cs.first_name, ' ', cs.last_name) AS subject_name,
                                su.name AS subset_name,
                                su.printing_plate_stickers_required AS subset_printing_plate_stickers_required,
                                su.id AS subset_id,
                                su.proof_by_board,
                                cp.board,
                                ca.id AS card_id,
                                cp.id AS card_panel_id,
                                ca.active AS card_active,
                                sl.number AS slot_number
                            FROM projects pr
                            INNER JOIN components co ON pr.id = co.project_id
                            INNER JOIN imposition impo ON pr.id = impo.project_id
                            INNER JOIN imposlots sl ON impo.id = sl.imposition_id
                            INNER JOIN card_panels cp ON sl.card_panel_id = cp.id
                            INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
                                                        AND cs.subject_number=1
                                                        AND cs.plate_number=1
                            INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                            INNER JOIN cards ca ON cp.card_id = ca.id
                            INNER JOIN subsets su ON ca.subset_id = su.id
                            WHERE impo.id={$impo_id}
                            GROUP BY cp.id
                            ORDER BY ca.topps_card_id ASC");

        $arr = Array();

        while($row = mysql_fetch_assoc($res)) {
            $row['num_up'] = $num_ups[$row['card_panel_id']];
            $arr[] = new ImpositionSlot($row);
        }

        return $arr;
    }
}

?>
