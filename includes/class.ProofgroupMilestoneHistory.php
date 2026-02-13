<?php

class ProofGroupMilestoneHistory extends Zend_Db_Table_Row_Abstract
{
    protected static $_usersT = null;
    protected $_userHistoryCreatedBy = null;

    public function historyCreatedBy()
    {
        if ($this->_userHistoryCreatedBy) {
            return $this->_userHistoryCreatedBy;
        }

        if (!self::$_usersT) {
            self::$_usersT = new Users();
        }

        $this->_userHistoryCreatedBy = self::$_usersT->fetchById($this->history_created_by, true);
        return $this->_userHistoryCreatedBy;
    }

    public function historyCreatedAtFormatted()
    {
        return date('m/d/Y g:i A', strtotime($this->created_at));
    }

    public function changeTypeFormatted()
    {
        return ucwords(str_replace('_', ' ', $this->change_type));
    }

    public function changeValueFormatted()
    {
        $val = $this->change_value;

        if ($this->change_type === 'estimated_date') {
            $val = date('m/d/Y', strtotime($this->change_value));
        }

        return $val;
    }

    public function toArray()
    {
        $arr = parent::toArray();
        $arr['historyCreatedBy'] = $this->historyCreatedBy()->username;
        $arr['historyCreatedAtFormatted'] = $this->historyCreatedAtFormatted();
        $arr['changeTypeFormatted'] = $this->changeTypeFormatted();
        $arr['changeValueFormatted'] = $this->changeValueFormatted();
        return $arr;
    }
}
