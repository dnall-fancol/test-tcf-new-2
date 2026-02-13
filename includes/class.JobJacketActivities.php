<?php

require_once("class.JobJackets.php");
require_once("class.JobJacketActivity.php");

class JobJacketActivities extends TableBaseAbstract
{
    protected $_name = 'job_jacket_activities';
    protected $_rowClass = 'JobJacketActivity';

    /**
     * @param int $id
     * @return JobJacketActivity
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    public function fetchAllByJobJacketId($jobJacketId)
    {
        return $this->fetchAll(
            $this->select()
                ->where('job_jacket_id = ?', $jobJacketId)
                ->order('created_at DESC')
        );
    }

    protected static $_jobJacketsT = null;

    public function insert(array $data)
    {
        if (!array_key_exists('highest_proof_set_page_version', $data)) {
            if (!self::$_jobJacketsT) {
                self::$_jobJacketsT = new JobJackets();
            }

            $jobJacket = self::$_jobJacketsT->fetchById($data['job_jacket_id'], true);
            $data['highest_proof_set_page_version'] = $jobJacket->getHighestVersionProofPage();
        }

        return parent::insert($data);
    }
}
