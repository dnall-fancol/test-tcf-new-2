<?php

require_once('class.Users.php');

/**
 * @property int $id
 * @property string $created_at
 * @property int $created_by
 * @property string|null $stitch_start_at
 * @property string|null $stitch_complete_at
 * @property string|null $stitch_file_name
 * @property string|null $stitch_errors
 */
class PCRStitchJob extends Zend_Db_Table_Row_Abstract
{
    private $_created_by_user = null;

    /**
     * @return User|null
     */
    public function created_by_user()
    {
        if ($this->_created_by_user === null) {
            $usersT = new Users();
            $this->_created_by_user = $usersT->fetchById($this->created_by, true);
        }

        return $this->_created_by_user;
    }

    public function pcr_stitch_job_parts()
    {
        $partsT = new PCRStitchJobParts();
        return $partsT->fetchAllByPCRStitchJobId($this->id);
    }

    public function completeAtFormat()
    {
        $d = '';

        if ($this->stitch_complete_at) {
            $d = date("n/j g:i A", strtotime($this->stitch_complete_at));
        }

        return $d;
    }
}
