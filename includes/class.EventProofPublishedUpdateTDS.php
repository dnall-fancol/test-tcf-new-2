<?php

require_once('../includes/class.ToppsDailyScheduleRows.php');
require_once('../includes/class.DashCronAPI.php');

class EventProofPublishedUpdateTDS extends EventProofPublished
{
    protected function start()
    {
        $tdsRowsClass = new ToppsDailyScheduleRows();
        $tdsColumnsClass = new ToppsDailyScheduleColumns();
        $tdsCellPartsUserClass = new ToppsDailyScheduleCellPartsUser();

        $this->proofReviewProof->get_proofed_by();

        if (!count($this->proofReviewProof->card_panel_sides) && $this->proofReviewProof->is_common_proof()) {
            $this->proofReviewProof->get_proofed_by(true);
        }

        if (!$this->proofReviewProof->proof_by_ident) {
            $errorL = get_class() . " Could not find the proof identifier " . $this->proofReviewProof->file_name;
            error_log($errorL);
            echo $errorL;
            return;
        }

        $tds_row = null;

        if ($this->proofReviewProof->proof_set_type_name == 'subset' || $this->proofReviewProof->proof_set_type_name == 'board') {
            if ($this->proofReviewProof->proof_set_type_name == 'subset') {
                $tds_row = $tdsRowsClass->fetchByGroup($this->proofReviewProof->project_id, $this->proofReviewProof->proof_by_ident);
            } else {
                $tds_row = $tdsRowsClass->fetchByGroup($this->proofReviewProof->project_id, null, null, null, $this->proofReviewProof->proof_by_ident);
            }

            if ($tds_row) {
                $opposite_side = null;
                if ($this->proofReviewProof->card_panel_side == 'F') {
                    $opposite_side = 'B';
                } else if ($this->proofReviewProof->card_panel_side == 'B') {
                    $opposite_side = 'F';
                }

                if ($opposite_side && $tds_row->priority !== ToppsDailyScheduleRowPriority::White) {
                    $oppositeProofs = Proof::get_proofs_by_group_no_project($this->proofReviewProof->card_panel_code, $opposite_side, $this->proofReviewProof->proof_set_type_name, $this->proofReviewProof->proof_by_ident, false);
                    if (count($oppositeProofs)) {
                        $oppositeLastReturnedTime = 0;
                        foreach ($oppositeProofs as $oppositeProof) {
                            $oppositeProofReturnedTime = strtotime($oppositeProof->date_checked_in);
                            if ($oppositeProofReturnedTime > $oppositeLastReturnedTime) {
                                $oppositeLastReturnedTime = $oppositeProofReturnedTime;
                            }
                        }
                        if ($oppositeLastReturnedTime) {
                            $rowLastPriorityUpdate = strtotime($tds_row->priority_updated);
                            if (!$rowLastPriorityUpdate) $rowLastPriorityUpdate = 0;
                            if ($oppositeLastReturnedTime > $rowLastPriorityUpdate && strtotime('now') > $rowLastPriorityUpdate) {
                                $tds_row->priority = ToppsDailyScheduleRowPriority::White;
                                $tds_row->priority_updated = new Zend_Db_Expr('NOW()');
                                $tds_row->save();
                            }
                        }
                    }
                }
            }
            echo get_class() . " Updated {$this->proofReviewProof->proof_set_type_name} proof " . $this->proofReviewProof->file_name . " <br/>\n";
        } else if ($this->proofReviewProof->proof_set_type_name == 'imposed') {
            $tds_row = $tdsRowsClass->fetchByGroup($this->proofReviewProof->project_id, null, $this->proofReviewProof->imposition_id);
            echo get_class() . " Updated imposed proof " . $this->proofReviewProof->file_name . " <br/>\n";
        }

        if ($tds_row) {
            $columnDue = null;
            $first_side_in_proof_disp = ($this->proofReviewProof->card_panel_side === 'F') ? 'front' : 'back';
            $columnSide = $tdsColumnsClass->fetchByName($first_side_in_proof_disp);

            if ($this->proofReviewProof->card_panel_side == 'F') {
                $columnDue = $tdsColumnsClass->fetchByName('date_due');
            } else if ($this->proofReviewProof->card_panel_side == 'B') {
                $columnDue = $tdsColumnsClass->fetchByName('date_due_back');
            }

            if ($columnDue) $tds_row->enterBlankUserNoteForColumn($columnDue);

            if ($tds_row->group_type === ToppsDailyScheduleRowGroupType::Imposition) {
                $groupsInImpoProof = $this->proofReviewProof->impo_groups_in_proof();

                foreach ($groupsInImpoProof['subsets'] as $subsetId) {
                    $impSubTdsRow = $tdsRowsClass->fetchByGroup(null, $subsetId);

                    if ($impSubTdsRow) {
                        $this->addImpoProofedNoteToTDSRow(
                            $impSubTdsRow,
                            $tdsCellPartsUserClass,
                            $first_side_in_proof_disp,
                            $this->proofReviewProof->file_name
                        );
                    }
                }

                foreach ($groupsInImpoProof['boards'] as $boardNum) {
                    $impBrdTdsRow = $tdsRowsClass->fetchByGroup($tds_row->project_id, null, null, null, $boardNum);

                    if ($impBrdTdsRow) {
                        $this->addImpoProofedNoteToTDSRow(
                            $impBrdTdsRow,
                            $tdsCellPartsUserClass,
                            $first_side_in_proof_disp,
                            $this->proofReviewProof->file_name
                        );
                    }
                }
            }
        }

        DashCronAPI::create_refresh_queue_entry_by_proof($this->proofReviewProof->id, 197);
    }

    protected function addImpoProofedNoteToTDSRow(ToppsDailyScheduleRow           $tdsRow,
                                                  ToppsDailyScheduleCellPartsUser $tdsCellPartsUserClass,
                                                                                  $first_side_in_proof_disp,
                                                                                  $proofFileName)
    {
        $tdsCellPartsUserClass->insertNoteFor(
            $tdsRow,
            $first_side_in_proof_disp,
            68,
            $proofFileName . " was created " . date('m/d'),
            'ba3740',
            $proofFileName . " was created "
        );
    }
}
