<?php

require_once('class.PCRStitchJobPart.php');

class PCRStitchJobParts extends TableBaseAbstract
{
    protected $_name = 'pcr_stitch_job_parts';
    protected $_rowClass = 'PCRStitchJobPart';

    /**
     * @param int $id
     * @return PCRStitchJobPart
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param int $PCRStitchJobId
     * @return PCRStitchJobPart[]
     */
    public function fetchAllByPCRStitchJobId($PCRStitchJobId)
    {
        return $this->fetchAll(
            $this->select()
                ->where('pcr_stitch_job_id = ?', $PCRStitchJobId)
                ->order('id')
        );
    }
}
