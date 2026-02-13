<?php

require_once('class.KPIReport.php');

class KPIReports extends TableBaseAbstract
{
    protected $_name = 'kpi_reports';
    protected $_rowClass = 'KPIReport';

    /**
     * @param int $id
     * @return KPIReport
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @return KPIReport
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
     * @return KPIReport[]
     */
    public function fetchLatest($num)
    {
        return $this->fetchAll(
            $this->select()
                ->order(array(
                    'created_at DESC',
                    'id DESC',
                ))
                ->limit($num)
        );
    }
}
