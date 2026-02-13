<?php

require_once('class.Users.php');
require_once('class.SubsetPanels.php');
require_once('class.SubsetPanelDesigner.php');

class SubsetPanelDesigners extends TableBaseAbstract
{
    protected $_name = 'subset_panel_designers';
    protected $_rowClass = 'SubsetPanelDesigner';

    /**
     * @param int $id
     * @return SubsetPanelDesigner
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param int $subset_panel_id
     * @return SubsetPanelDesigner[]
     */
    public function fetchBySubsetPanelId($subset_panel_id)
    {
        return $this->fetchAll($this->select()->where('subset_panel_id = ?', $subset_panel_id));
    }

    /**
     * @param int $subset_panel_id
     * @param int $role_designer
     * @return SubsetPanelDesigner
     */
    public function fetchBySubsetPanelIdAndRoleDesigner($subset_panel_id, $role_designer)
    {
        return $this->fetchRow(
            $this->select()->where('subset_panel_id = ?', $subset_panel_id)->where('role_designer = ?', $role_designer)
        );
    }
}
