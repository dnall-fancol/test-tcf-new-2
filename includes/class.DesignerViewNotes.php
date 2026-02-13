<?php
require_once('class.DesignerViewNote.php');

class DesignerViewNotes extends TableBaseAbstract {
    protected $_name = 'designer_view_notes';
    protected $_rowClass = 'DesignerViewNote';

    public function fetchById($id) {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    public function fetchByProjectId($projectId) {
        return $this->fetchAll($this->select()->where('project_id = ?', $projectId));
    }

    public function fetchBySubsetId($subsetId) {
        return $this->fetchAll($this->select()->where('subset_id = ?', $subsetId));
    }
}
