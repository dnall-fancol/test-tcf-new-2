<?php

require_once('class.SubsetImage.php');

class SubsetImages extends TableBaseAbstract
{
    protected $_name = 'subset_images';
	protected $_rowClass = 'SubsetImage';
	
	public function fetchById($id)
	{
		return $this->fetchRow($this->select()->where('id = ?', $id));
	}

    /**
     * @param $subset_panel_id
     * @return SubsetImage[]
     */
	public function fetchBySubsetPanelId($subset_panel_id)
	{
		return $this->fetchAll($this->select()->where('subset_panel_id = ?', $subset_panel_id));
	}
	
}

?>