<?php

require_once('class.ImagePlate.php');

class ImagePlates extends TableBaseAbstract
{
    protected $_name = 'image_plates';
	protected $_rowClass = 'ImagePlate';

	public function fetchById($id)
	{
		return $this->fetchRow($this->select()->where('id = ?', $id));
	}
	
	public function fetchByCode($code)
	{
		return $this->fetchRow($this->select()->where('code = ?', $code));
	}
	
	public function fetchByName($name)
	{
		return $this->fetchRow($this->select()->where('name = ?', $name));
	}

    public function fetchByActionLabel($actionLabel)
    {
        return $this->fetchRow($this->select()->where('action_label = ?', $actionLabel));
    }
	
	public function fetchAllImagePlates()
	{
		return $this->fetchAll($this->select()->order(array('sort_order')));
	}
}

?>