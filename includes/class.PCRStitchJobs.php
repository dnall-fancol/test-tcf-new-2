<?php

require_once('class.PCRRequests.php');
require_once('class.PCRStitchJob.php');
require_once('class.PCRStitchJobParts.php');

class PCRStitchJobs extends TableBaseAbstract
{
    protected $_name = 'pcr_stitch_jobs';
    protected $_rowClass = 'PCRStitchJob';

    /**
     * @param $id
     * @return PCRStitchJob|null
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @return PCRStitchJob|null
     */
    public function fetchNextQueueJob()
    {
        return $this->fetchRow(
            $this->select()
                ->where("stitch_start_at IS NULL")
                ->order('id')
        );
    }
}
