<?php

/**
 * @property int $id
 * @property string $created_at
 * @property int $pcr_stitch_job_id
 * @property int $pcr_request_id
 */
class PCRStitchJobPart extends Zend_Db_Table_Row_Abstract
{
    private $_pcr_stitch_job = null;

    public function pcr_stitch_job()
    {
        if ($this->_pcr_stitch_job === null) {
            $PCRSJT = new PCRStitchJobs();
            $this->_pcr_stitch_job = $PCRSJT->fetchById($this->pcr_stitch_job_id);
        }

        return $this->_pcr_stitch_job;
    }

    private $_pcr_request = null;

    public function pcr_request()
    {
        if ($this->_pcr_request === null) {
            $PCRReqT = new PCRRequests();
            $this->_pcr_request = $PCRReqT->fetchById($this->pcr_request_id);
        }

        return $this->_pcr_request;
    }
}
