<?php

require_once('class.SubjectListChangeDetail.php');

class SubjectListChangeDetails extends TableBaseAbstract
{
    protected $_name = 'subject_list_change_details';
	protected $_rowClass = 'SubjectListChangeDetail';

	public function fetchBySubjectListId($sl_id) {
        return $this->fetchRow($this->select()->where('subject_list_id = ?', $sl_id));
    }
}

?>