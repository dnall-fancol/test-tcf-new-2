<?php
require_once('class.ProofSetPageAnnotationComment.php');
require_once('class.ProofSetPageAnnotations.php');

class ProofSetPageAnnotationComments extends TableBaseAbstract
{
    protected $_name = 'proof_set_page_annotation_comments';
    protected $_rowClass = 'ProofSetPageAnnotationComment';

    /**
     * @param int $id
     * @return ProofSetPageAnnotationComment
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param int $annoId
     * @return ProofSetPageAnnotationComment[]
     */
    public function fetchByAnnotationId($annoId) {
        return $this->fetchAll($this->select()->where('annotation_id = ?', $annoId));
    }
}
