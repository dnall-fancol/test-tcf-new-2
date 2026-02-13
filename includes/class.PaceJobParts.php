<?php

require_once("class.PaceJobPart.php");
require_once("class.PaceJobs.php");

class PaceJobParts extends TableBaseAbstract
{
    protected $_name = 'pace_job_parts';
    protected $_rowClass = 'PaceJobPart';

    /**
     * @param $id
     * @return PaceJobPart
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    public function fetchByPaceJobId($pace_job_id)
    {
        return $this->fetchAll($this->select()->where('pace_job_id = ?', $pace_job_id));
    }

    public function fetchBySubsetId($subset_id)
    {
        return $this->fetchAll($this->select()->where('subset_id = ?', $subset_id));
    }

    public function fetchByJobPart($job_part)
    {
        return $this->fetchAll($this->select()->where('job_part = ?', $job_part));
    }

    public function fetchByPaceJobAndJobPart($pace_job_id, $job_part)
    {
        return $this->fetchRow($this->select()->where('pace_job_id = ?', $pace_job_id)->where('job_part = ?', $job_part));
    }

    public function fetchByPaceJobAndSubsetID($pace_job_id, $subset_id)
    {
        return $this->fetchRow($this->select()->where('pace_job_id = ?', $pace_job_id)->where("subset_id = ?", $subset_id));
    }

    public function fetchByPaceJobAndBoardNo($pace_job_id, $board_no)
    {
        return $this->fetchRow($this->select()->where('pace_job_id = ?', $pace_job_id)->where("board_number = ?", $board_no));
    }

    public function fetchByPaceJobAndImpositionId($pace_job_id, $imposition_id)
    {
        return $this->fetchRow($this->select()->where('pace_job_id = ?', $pace_job_id)->where("imposition_id = ?", $imposition_id));
    }
}
