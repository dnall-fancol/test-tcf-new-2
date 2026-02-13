<?php
require_once('class.ParallelCardInspectionRejectionReasonNotes.php');

class ParallelCardInspection extends Zend_Db_Table_Row_Abstract
{
    public $user = null;
    public $created_time_display = '';
    public $rejection_reason_notes = array();
    public $num_rejected = 0;
    public $num_missing_user_defined = 0;
    public $num_inspected = 1;
    public $is_approved = false;
    public $displayStatus = '';

    public static $usersClass = null;
    public static $rejectionReasonNotesClass = null;

    public function init()
    {
        if(!self::$usersClass) self::$usersClass = new Users();
        if(!self::$rejectionReasonNotesClass) self::$rejectionReasonNotesClass = new ParallelCardInspectionRejectionReasonNotes();
        $this->user = self::$usersClass->fetchById($this->user_id, true);
        $this->created_time_display = date("m/d/y", strtotime($this->created_time));

        $this->num_rejected = $this->num_inspected - $this->num_approved;
        $this->inspected_by_group_id = (int) $this->inspected_by_group_id;

        if($this->num_approved) $this->is_approved = true;

        if($this->is_approved)
            $this->displayStatus = 'Approved';
        else
            $this->displayStatus = 'Rejected';
    }

    public function build_outline_history_row()
    {
        $this->fetchRejectionReasons();
        $html = "<tr id='inspectionhistoryrow_{$this->id}'>";
        $html .= "<td><input type='checkbox' class='sel_inspection'/></td>";
        $html .= "<td class='serial_num_col'>{$this->parallel_card_number}</td>";
        $html .= "<td class='status_col'>{$this->displayStatus}</td>";
        $html .= "<td>{$this->user->username}</td>";
        $html .= "<td>{$this->created_time_display}</td>";
        $html .= "<td>{$this->note}</td>";
        $html .= "<td>";
            foreach($this->rejection_reason_notes as $rrn)
            {
                $html .= $rrn->getDisplayReason();
            }
        $html .= "</td>";
        $team_disp = ParallelCardInspectionGroup::getDisplayName($this->inspected_by_group_id);
        $html .= "<td>{$team_disp}</td>";
        $html .= "<td>";
            $html .= "
                <span class='action_item_inspection_history'><img class='delete_inspection' src='../images/red_x.png' /></span>
                <!--<span class='action_item_inspection_history'><img class='edit_inspection' src='../ObjectManagementTools/ui/edit.png' /></span>-->";
        $html .= "</td>";
        $html .= "</tr>";
        return $html;
    }

    public function fetchRejectionReasons()
    {
        if (!count($this->rejection_reason_notes)) {
            $this->rejection_reason_notes = self::$rejectionReasonNotesClass->fetchByInspectionId($this->id);
        }
        return $this->rejection_reason_notes;
    }

    public function delete()
    {
        $this->fetchRejectionReasons();
        foreach($this->rejection_reason_notes as $rejection_note)
        {
            $rejection_note->delete();
        }
        parent::delete();
    }

    public function getInspectionTeamName()
    {
        return ParallelCardInspectionGroup::getDisplayName($this->inspected_by_group_id);
    }

    public function toArray()
    {
        $arr = parent::toArray();
        $this->fetchRejectionReasons();
        $arr['user'] = $this->user->toArray();
        $arr['created_time_display'] = $this->created_time_display;
        $arr['num_rejected'] = $this->num_rejected;
        $arr['num_missing_user_defined'] = $this->num_missing_user_defined;
        $arr['num_inspected'] = $this->num_inspected;
        $arr['rejection_reason_notes'] = $this->rejection_reason_notes->toArray();
        return $arr;
    }
}

final class ParallelCardInspectionGroup
{
    const Topps = 2;
    const Rex = 1;

    public static function getDisplayName($team_group_id)
    {
        if($team_group_id === ParallelCardInspectionGroup::Rex)
            return 'Rex';
        else if($team_group_id === ParallelCardInspectionGroup::Topps)
            return 'Topps';
        else
            return '';
    }

    private function __construct() {} // enum
}
