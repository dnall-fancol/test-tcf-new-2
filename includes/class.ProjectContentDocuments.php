<?php
require_once('class.ProjectContentDocument.php');
require_once('class.Projects.php');
require_once('class.Users.php');

class ProjectContentDocuments extends Zend_Db_Table_Abstract {
    protected $_name = 'project_content_documents';
    protected $_rowClass = 'ProjectContentDocument';

    protected $_referenceMap    = array(
        'Project' => array(
            'columns'           => 'project_id',
            'refTableClass'     => 'Projects',
            'refColumns'        => 'id'
        ),
        'CreatedUser' => array(
            'columns'           => 'created_by_user_id',
            'refTableClass'     => 'Users',
            'refColumns'        => 'id'
        )
    );

    public function fetchById($id) {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }
}
