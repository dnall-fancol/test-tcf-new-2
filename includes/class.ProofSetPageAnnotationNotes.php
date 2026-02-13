<?php

require_once('class.ProofSetPageAnnotationNote.php');

class ProofSetPageAnnotationNotes extends TableBaseAbstract
{
    protected $_name = 'proof_set_page_annotation_notes';
	protected $_rowClass = 'ProofSetPageAnnotationNote';
	
	public function fetchById($id)
	{
		return $this->fetchRow($this->select()->where('id = ?', $id));
	}

    public function fetchByAnnotationId($id)
	{
		return $this->fetchAll($this->select()->where('annotation_id = ?', $id));
	}
}
?>