<?php

require_once('../ProofReviewCenter/class.MiscProof.php');
require_once('../ProofReviewCenter/class.Proof.php');
require_once('../includes/class.DashCronAPI.php');
require_once('../includes/class.ToppsDailyScheduleRows.php');

class EventImpositionShippedGeneral
{
    /**
     * @var ProofSet
     */
    protected $proof;

    /**
     * @param ProofSet $proof
     */
    public function __construct($proof)
    {
        $this->proof = $proof;

        $this->start();
        $this->end();
    }

    protected function start()
    {
        $proof_ = Proof::load($this->proof->id);
        $proof_->get_proofed_by();

        MiscProof::send_printing_plate_sticker_notifier($this->proof->imposition_id);

        $subsets_updated = array();
        $subsets_num_cards_map = array();
        $boards_num_cards_map = array();
        $subsetsInImpo = array();
        $boardsInImpo = array();

        foreach ($proof_->card_panel_sides as $cps_) {
            $subsets_updated[$cps_->subset_id] = true;

            if ($cps_->group_type === 'board') {
                $boardsInImpo[$cps_->group_type_unique] = true;

                if (isset($boards_num_cards_map[$cps_->group_type_unique])) {
                    $boards_num_cards_map[$cps_->group_type_unique]++;
                } else {
                    $boards_num_cards_map[$cps_->group_type_unique] = 1;
                }
            } else {
                $subsetsInImpo[$cps_->group_type_unique] = true;

                if (isset($subsets_num_cards_map[$cps_->subset_id])) {
                    $subsets_num_cards_map[$cps_->subset_id]++;
                } else {
                    $subsets_num_cards_map[$cps_->subset_id] = 1;
                }
            }
        }

        $tdsRowsClass = new ToppsDailyScheduleRows();
        $tdsCellPartsUserClass = new ToppsDailyScheduleCellPartsUser();

        $first_side_in_proof_disp = ($proof_->card_panel_side === 'F') ? 'front' : 'back';

        $usersT = new Users();
        $shipper = $usersT->fetchByUserName('rcannata');

        if (!$shipper) {
            $shipper = $usersT->fetchByUserName('not_assigned');
        }

        foreach ($subsetsInImpo as $subset_id_updated => $nope) {
            $tds_row = $tdsRowsClass->fetchByGroup(null, $subset_id_updated);
            if ($tds_row) {
                $tdsCellPartsUserClass->insertNoteFor(
                    $tds_row,
                    $first_side_in_proof_disp,
                    $shipper->id,
                    $proof_->file_name . " was marked shipped " . date('m/d') . " ({$subsets_num_cards_map[$subset_id_updated]} cards)",
                    'ba3740',
                    array(
                        $proof_->file_name . " was marked shipped ",
                        $proof_->file_name . " was created ",
                    )
                );
            }
        }

        foreach ($boardsInImpo as $boardNum => $nope) {
            $tds_row = $tdsRowsClass->fetchByGroup($proof_->project_id, null, null, null, $boardNum);
            if ($tds_row) {
                $tdsCellPartsUserClass->insertNoteFor(
                    $tds_row,
                    $first_side_in_proof_disp,
                    $shipper->id,
                    $proof_->file_name . " was marked shipped " . date('m/d') . " ({$boards_num_cards_map[$boardNum]} cards)",
                    'ba3740',
                    array(
                        $proof_->file_name . " was marked shipped ",
                        $proof_->file_name . " was created ",
                    )
                );
            }
        }

        DashCronAPI::create_refresh_queue_entry_by_proof($this->proof->id, 80);

        echo get_class() . " Update Imposition Shipped " . $this->proof->file_name . " <br/>\n";
    }

    protected function end()
    {
        $this->proof->event_imposition_shipped = 1;
        $this->proof->save();
    }
}
