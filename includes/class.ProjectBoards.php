<?php
require_once('class.ProjectBoard.php');
require_once('class.Subsets.php');
require_once('../ProofReviewCenter/class.Proof.php');

class ProjectBoards extends TableBaseAbstract
{
    protected $_name = 'project_boards';
    protected $_rowClass = 'ProjectBoard';

    /**
     * @param $id
     * @return ProjectBoard
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param int $projectId
     * @param int $boardNum
     * @param bool $createIfNotExists
     * @return ProjectBoard
     */
    public function fetchByProjectIdAndBoard($projectId, $boardNum,
                                             $createIfNotExists = false)
    {
        $row = $this->fetchRow(
            $this->select()
                ->where('project_id = ?', $projectId)
                ->where('board_num = ?', $boardNum)
        );

        if (!$row && $createIfNotExists) {
            $row = $this->create($projectId, $boardNum);
        }

        return $row;
    }

    /**
     * @param int $projectId
     * @return ProjectBoard[]
     */
    public function fetchAllByProject($projectId)
    {
        return $this->fetchAll($this->select()->where('project_id = ?', $projectId));
    }

    /**
     * @param int $projectId
     * @param int $boardNum
     * @return ProjectBoard
     */
    public function create($projectId, $boardNum)
    {
        $id = $this->insert(array(
            'project_id' => $projectId,
            'board_num' => $boardNum
        ));

        return $this->fetchById($id);
    }
}
