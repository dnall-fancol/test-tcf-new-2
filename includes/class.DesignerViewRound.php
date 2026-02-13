<?php
require_once('class.Users.php');

class DesignerViewRound extends Zend_Db_Table_Row_Abstract {
    protected $user = null;
    protected $completedByUser = null;
    public $createdDisplay = '';
    public $estimateDisplay = '';
    public $completedDisplay = '';

    protected static $usersClass = null;

    public function init() {
        $this->createdDisplay = date("n-j", strtotime($this->created));
        $this->estimateDisplay = date("n-j", strtotime($this->estimate));
        $this->completedDisplay = date("n-j g:ia", strtotime($this->completed_at));
    }

    public function getUser() {
        if($this->user !== null) return $this->user;
        if(!self::$usersClass) self::$usersClass = new Users();
        $this->user = self::$usersClass->fetchById($this->user_id);
        return $this->user;
    }

    public function getCompletedByUser() {
        if($this->completedByUser !== null) return $this->completedByUser;
        if(!self::$usersClass) self::$usersClass = new Users();
        $this->completedByUser = self::$usersClass->fetchById($this->completed_user_id);
        return $this->completedByUser;
    }

    public function setComplete($user_id) {
        $this->completed_user_id = $user_id;
        $this->completed_at = new Zend_Db_Expr('NOW()');
    }

    public function getStatusColor() {
        return DesignerViewRoundStatus::getStatusColor($this->getStatus());
    }

    public function getStatus() {
        if($this->completed_user_id) {
            return DesignerViewRoundStatus::Complete;
        }
        $estimateTime = strtotime($this->estimate);
        $nowTime = strtotime('now');
        if($nowTime >= $estimateTime) {
            return DesignerViewRoundStatus::PastDue;
        } else if(strtotime('+2 weeks') >= $estimateTime) {
            return DesignerViewRoundStatus::Approaching;
        } else {
            return DesignerViewRoundStatus::Upcoming;
        }
    }

    public function getDescription() {
        $desc = 'Set by ' . $this->getUser()->getFirstInitialLastName() . ' on ' . $this->createdDisplay . '.';
        if($this->getStatus() === DesignerViewRoundStatus::Complete)
            $desc .= ' Completed by ' . $this->getCompletedByUser()->getFirstInitialLastName() . ' on ' . $this->completedDisplay . '.';
        return $desc;
    }

    public function getStatusDisplay() {
        return "<span class='dvr_col_status' style='color: #{$this->getStatusColor()}'>{$this->estimateDisplay}</span>";
    }

    public function toArray() {
        $arr = parent::toArray();
        $arr['createdDisplay'] = $this->createdDisplay;
        $arr['estimateDisplay'] = $this->estimateDisplay;
        $arr['completedDisplay'] = $this->completedDisplay;
        $arr['description'] = $this->getDescription();
        $arr['statusDisplay'] = $this->getStatusDisplay();
        return $arr;
    }

    public static function getColumnTd($round, $latestRound) {
        $tdTitle = ($latestRound) ? $latestRound->getDescription() : '';
        $tdId = ($latestRound) ? "id='dvrid_{$latestRound->id}'" : '';
        $td = '<td '.$tdId.' title="'.$tdTitle.'" class="col_rd col_rd_'.$round.'">';
        if($latestRound) {
            $td .= $latestRound->getStatusDisplay();
        }
        $td .= '</td>';
        return $td;
    }
}

final class DesignerViewRoundStatus {
    const Upcoming = 0;
    const Approaching = 1;
    const PastDue = 2;
    const Complete = 3;

    private function __construct() {}

    public static function getStatusColor($status) {
        if($status === DesignerViewRoundStatus::Approaching) {
            return 'd3c71a';
        } else if($status === DesignerViewRoundStatus::PastDue) {
            return 'c40e18';
        } else if($status === DesignerViewRoundStatus::Complete) {
            return '47ab03';
        } else {
            return '999999';
        }
    }
}
