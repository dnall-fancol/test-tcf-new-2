<?php

require_once('class.SubsetPanelOptionsList.php');

class SubsetPanelOptionsLists extends TableBaseAbstract{
    protected $_name = 'subset_panel_options_list';
    protected $_rowClass = 'SubsetPanelOptionsList';

    public function fetchById($id){
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    public function fetchBysubsetPanelOptionsId($subsetPanelOptionId){
        return $this->fetchRow($this->select()->where('subset_panel_options_id  = ?', $subsetPanelOptionId));
    }

    public function fetchAllBysubsetPanelOptionsId($subsetPanelOptionId){
        return $this->fetchAll($this->select()->where('subset_panel_options_id  = ?', $subsetPanelOptionId));
    }
}

?>