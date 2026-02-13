<?php
require_once('class.ProjectSubscription.php');
require_once('class.Users.php');
require_once('class.Projects.php');

class ProjectSubscriptions extends TableBaseAbstract {
    protected $_name = 'project_subscriptions';
    protected $_rowClass = 'ProjectSubscription';

    /**
     * @param int $id
     * @return ProjectSubscription
     */
    public function fetchById($id) {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param int $userId
     * @return ProjectSubscription[]
     */
    public function fetchByUser($userId) {
        return $this->fetchAll($this->select()->where('user_id = ?', $userId));
    }

    /**
     * @param int $userId
     * @param int $projectId
     * @return ProjectSubscription
     */
    public function fetchByUserAndProject($userId, $projectId) {
        return $this->fetchRow($this->select()->where('user_id = ?', $userId)->where('project_id = ?', $projectId));
    }

    public function createSubscription($userId, $projectId) {
        $existing = $this->fetchByUserAndProject($userId, $projectId);
        if(!$existing) {
            $this->insert(array('user_id' => $userId, 'project_id' => $projectId));
        }
    }
}
