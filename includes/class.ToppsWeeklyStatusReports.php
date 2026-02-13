<?php

require_once('class.ToppsWeeklyStatusReport.php');

class ToppsWeeklyStatusReports extends TableBaseAbstract
{
    protected $_name = 'topps_weekly_status_reports';
    protected $_rowClass = 'ToppsWeeklyStatusReport';

    /**
     * @param int $id
     * @return ToppsWeeklyStatusReport
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @return ToppsWeeklyStatusReport
     */
    public function fetchNextCron()
    {
        return $this->fetchRow(
            $this->select()
                ->where('started_at IS NULL')
                ->order('created_at ASC')
        );
    }

    /**
     * @param int $num
     * @return ToppsWeeklyStatusReport[]
     */
    public function fetchLatest($num)
    {
        return $this->fetchAll(
            $this->select()
                ->order('created_at DESC')
                ->limit($num)
        );
    }
}
