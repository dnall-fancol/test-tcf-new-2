<?php

require_once('class.Subsets.php');

class RDMFileStatus extends Zend_Db_Table_Row_Abstract
{
    protected $subset = null;

    public function getSubset()
    {
        if ($this->subset === null) {
            $subsetsT = new Subsets();
            $this->subset = $subsetsT->fetchById($this->subset_id);
        }

        return $this->subset;
    }
}

