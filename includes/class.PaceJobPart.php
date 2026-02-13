<?php

class PaceJobPart extends Zend_Db_Table_Row_Abstract
{
    public function getGroupName()
    {
        $name = '';

        if ($this->imposition_id) {
            $impos = Imposition::get_by_id($this->imposition_id);

            if (count($impos) && isset($impos[0])) {
                $impo = $impos[0];

                $name = $impo->name;
            }
        } else if ($this->board_number) {
            $name = $this->board_number;
        } else if ($this->subset_id) {
            $subsetsT = new Subsets();
            $subset = $subsetsT->fetchById($this->subset_id);

            if ($subset) {
                $name = $subset->name;
            }
        }

        return $name;
    }

    /**
     * @return PaceJob
     */
    public function paceJob()
    {
        $paceJobsT = new PaceJobs();
        return $paceJobsT->fetchById($this->pace_job_id);
    }

    public function isBackedByPace()
    {
        if (strlen($this->job_part) && !ctype_digit($this->job_part)) {
            return false;
        }

        return true;
    }
}
