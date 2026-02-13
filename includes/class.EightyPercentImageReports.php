<?php
require_once('class.EightyPercentImageReport.php');

class EightyPercentImageReports extends TableBaseAbstract {
    protected $_name = 'eighty_percent_image_report';
    protected $_rowClass = 'EightyPercentImageReport';

    /**
     * @param int $id
     * @return EightyPercentImageReport|null
     */
    public function fetchById($id) {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param int $subsetId
     * @param string $side
     * @return EightyPercentImageReport|null
     */
    public function fetchBySubset($subsetId, $side)
    {
        return $this->fetchRow($this->select()->where('subset_id = ?', $subsetId)->where('side = ?', $side));
    }

    /**
     * @param int $projectId
     * @param int $board
     * @param string $side
     * @return EightyPercentImageReport|null
     */
    public function fetchByBoard($projectId, $board, $side)
    {
        return $this->fetchRow($this->select()
            ->where('project_id = ?', $projectId)
            ->where('board = ?', $board)
            ->where('side = ?', $side));
    }
}