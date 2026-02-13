<?php
require_once('class.ProofSetPageAnnotationCategory.php');

class ProofSetPageAnnotationCategories extends TableBaseAbstract
{
    protected $_name = 'proof_set_page_annotation_categories';
    protected $_rowClass = 'ProofSetPageAnnotationCategory';

    protected static $_fetchByIdCache = array();

    /**
     * @param int $id
     * @return ProofSetPageAnnotationCategory
     */
    public function fetchById($id, $useCache = false)
    {
        if ($useCache & array_key_exists($id, self::$_fetchByIdCache)) {
            return self::$_fetchByIdCache[$id];
        }

        $row = $this->fetchRow($this->select()->where('id = ?', $id));

        if ($useCache) {
            self::$_fetchByIdCache[$id] = $row;
        }

        return $row;
    }

    /**
     * @param string $name
     * @return ProofSetPageAnnotationCategory
     */
    public function fetchByName($name)
    {
        return $this->fetchRow($this->select()->where('name = ?', $name));
    }
}
