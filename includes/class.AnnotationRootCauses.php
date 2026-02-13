<?php
require_once('class.AnnotationRootCause.php');

class AnnotationRootCauses extends TableBaseAbstract
{
    protected $_name = 'annotation_root_causes';
    protected $_rowClass = 'AnnotationRootCause';

    /**
     * @param int $id
     * @return AnnotationRootCause|null
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param string $name
     * @return AnnotationRootCause|null
     */
    public function fetchByName($name)
    {
        return $this->fetchRow($this->select()->where('name = ?', $name));
    }

    /**
     * @return AnnotationRootCause[]
     */
    public function fetchAll()
    {
        return parent::fetchAll($this->select()->order('name'));
    }

    /**
     * @return AnnotationRootCause[]
     */
    public function fetchAllUserSelectable()
    {
        return parent::fetchAll(
            $this->select()
                ->where('user_selectable = 1')
                ->order('sort')
        );
    }
}
