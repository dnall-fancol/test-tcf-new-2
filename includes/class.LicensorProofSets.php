<?php
require_once('class.LicensorProofSet.php');

class LicensorProofSets extends TableBaseAbstract
{
    protected $_name = 'licensors';
    protected $_rowClass = 'LicensorProofSet';
  
    public function fetchById($id)
    {
      return $this->fetchRow($this->select()->where('id = ?', $id));
    }
  
    public function fetchStitcherQueued()
    {
      $sql = $this->select()->where('queue = ?', 'Stitching')
                  ->where('stitcher_id = ?', '')
                  ->where('stitcher_num_attempts <= ?', STITCHER_MAX_ATTEMPTS)
                  ->where('stitcher_contents IS NOT NULL');

      return $this->fetchAll($sql);
    }

    public function fetchStitching()
    {
      $sql = $this->select()->where('queue = ?', 'Stitching')
                  ->where('stitcher_id != ?', '');

      return $this->fetchAll($sql);
    }

}