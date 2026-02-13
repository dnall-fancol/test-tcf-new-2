<?php
require_once('class.ProofSetPageAnnotationComments.php');

class ProofSetPageAnnotation extends Zend_Db_Table_Row_Abstract
{
    /**
     * @return ProofSetPageAnnotationComment[]
     */
    public function getComments() {
        $commentsT = new ProofSetPageAnnotationComments();
        return $commentsT->fetchByAnnotationId($this->id);
    }

    /**
     * @return ProofSetPage
     */
    public function getPage() {
        $pagesT = new ProofSetPages();
        return $pagesT->fetchById($this->proof_set_page_id);
    }

    private $_category = null;

    public function getCategory() {
        if($this->_category === null && !empty($this->category_id)) {
            $categoriesT = new ProofSetPageAnnotationCategories();
            $this->_category = $categoriesT->fetchById($this->category_id);
        }

        return $this->_category;
    }

    private $_retouch_vendor = null;

    public function getRetouchVendor() {
        if($this->_retouch_vendor === null && !empty($this->retouch_vendor)) {
            $vendorsT = new Vendors();
            $this->_retouch_vendor = $vendorsT->fetchById($this->retouch_vendor);
        }

        return $this->_retouch_vendor;
    }
}
