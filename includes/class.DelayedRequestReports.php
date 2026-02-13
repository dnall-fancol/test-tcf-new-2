<?php

require_once("class.DelayedRequestReport.php");

class DelayedRequestReports extends TableBaseAbstract
{
    protected $_name = 'delayed_request_reports';
    protected $_rowClass = 'DelayedRequestReport';

    /**
     * @param int $id
     * @return DelayedRequestReport
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }
}
