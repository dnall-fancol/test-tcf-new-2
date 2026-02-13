<?php
require_once('class.ParallelCardInspectionRejectionReasons.php');

class ParallelCardInspectionRejectionReasonNote extends Zend_Db_Table_Row_Abstract
{
    public $created_time_display = '';
    public $reason_type = null;
    public $user = null;
    public $num_rejections_applied_to = 1;

    public static $reasonsClass = null;
    public static $usersClass = null;

    public function init()
    {
        if(!self::$reasonsClass) self::$reasonsClass = new ParallelCardInspectionRejectionReasons();
        if(!self::$usersClass) self::$usersClass = new Users();

        $this->user = self::$usersClass->fetchById($this->user_id, true);
        $this->reason_type = self::$reasonsClass->fetchById($this->reason_id);
        $this->created_time_display = date("m/d/y", strtotime($this->created_time));
    }

    public function getDisplayReason($num_applied_to_override = null)
    {
        if($num_applied_to_override)
        {
            $applied_to = $num_applied_to_override;
        }
        else
        {
            $applied_to = $this->num_rejections_applied_to;
        }
        return "<div class='rrn_history_outline_display'><span class='rrn_reason_type_name'>{$this->reason_type->name} ({$applied_to})</span> {$this->note}</div>";
    }

    public function toArray()
    {
        $arr = parent::toArray();
        $arr['created_time_display'] = $this->created_time_display;
        $arr['reason_type'] = $this->reason_type->toArray();
        $arr['user'] = $this->user->toArray();
        $arr['display_reason'] = $this->getDisplayReason();
        $arr['num_rejections_applied_to'] = $this->num_rejections_applied_to;
        return $arr;
    }
}
