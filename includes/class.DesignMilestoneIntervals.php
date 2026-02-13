<?php

require_once('class.DesignMilestoneInterval.php');

class DesignMilestoneIntervals extends TableBaseAbstract
{
    protected $_name = 'design_milestone_intervals';
    protected $_rowClass = 'DesignMilestoneInterval';

    /**
     * @param int $id
     * @return DesignMilestoneInterval|null
     */
    public function fetchById($id)
    {
        if($id === null) {
            return null;
        }

        return $this->fetchRow($this->select()->where('id = ?', $id));
    }
}
