<?php
require_once('class.ParallelCardInspectionRejectionReasonNote.php');
require_once('class.ParallelCardInspectionRejectionReasons.php');
require_once('class.Users.php');

class ParallelCardInspectionRejectionReasonNotes extends TableBaseAbstract
{
    protected $_name = 'parallel_card_inspection_rejection_reason_notes';
    protected $_rowClass = 'ParallelCardInspectionRejectionReasonNote';

    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    public function fetchByInspectionId($inspection_id)
    {
        return $this->fetchAll($this->select()->where('inspection_id = ?', $inspection_id));
    }

    public function reasonSwitcherByContains($reason_name, $new_reason_name, $note_contains, $clear_rejection_note = true)
    {
        $sel = $this->select()
            ->from(array('rrn' => 'parallel_card_inspection_rejection_reason_notes'))
            ->join(array('rr' => 'parallel_card_inspection_rejection_reasons'), 'rrn.reason_id = rr.id', array())
            ->where('rr.name = ?', $reason_name);

        $notes = $this->fetchAll($sel);

        $rejectionReasonsClass = new ParallelCardInspectionRejectionReasons();
        $new_reason_o = $rejectionReasonsClass->fetchByName($new_reason_name);

        if(!is_array($note_contains))
            $note_contains = array($note_contains);

        foreach($notes as $rrn)
        {
            $note_contains_result = false;

            foreach($note_contains as $note_contain)
            {
                if(stripos($rrn->note, $note_contain) !== false)
                {
                    $note_contains_result = true;
                    break;
                }
            }

            if($note_contains_result)
            {
                if($clear_rejection_note === true)
                {
                    $rrn->note = '';
                }
                $rrn->reason_id = $new_reason_o->id;
                $rrn->save();
            }
        }
    }
}
