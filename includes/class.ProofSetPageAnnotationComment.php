<?php
require_once('class.Users.php');

class ProofSetPageAnnotationComment extends Zend_Db_Table_Row_Abstract
{
    /**
     * @return User
     */
    public function getUser() {
        $usersT = new Users();
        return $usersT->fetchById($this->user_id);
    }

    public function getDate($format = 'm/d/Y') {
        return date($format, strtotime($this->date_added));
    }

    /**
     * @return ProofSetPageAnnotation
     */
    public function getAnnotation() {
        $annotationsT = new ProofSetPageAnnotations();
        return $annotationsT->fetchById($this->annotation_id);
    }
}
