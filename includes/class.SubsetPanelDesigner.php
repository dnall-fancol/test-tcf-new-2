<?php

/**
 * @property int $id
 * @property int $subset_panel_id
 * @property int $role_designer
 * @property int $updated_by
 */
class SubsetPanelDesigner extends Zend_Db_Table_Row_Abstract
{
    private $_roleDesigner = null;

    public function getRoleDesigner()
    {
        if ($this->_roleDesigner === null) {
            $usersT = new Users();
            $this->_roleDesigner = $usersT->fetchById($this->role_designer);
        }
        return $this->_roleDesigner;
    }

    private $_subsetPanel = null;

    public function getSubsetPanel()
    {
        if ($this->_subsetPanel === null) {
            $spT = new SubsetPanels();
            $this->_subsetPanel = $spT->fetchById($this->subset_panel_id);
        }
        return $this->_subsetPanel;
    }

    public function toArray()
    {
        $arr = parent::toArray();
        $rd = $this->getRoleDesigner();
        if ($rd) {
            $arr['_roleDesigner'] = $rd->toArray();
        }
        return $arr;
    }

    public function delete($updated_by = 64)
    {
        $subPanDesignersT = new SubsetPanelDesigners();
        $subsetPanelDesigners = $subPanDesignersT->fetchBySubsetPanelId($this->subset_panel_id);

        if (count($subsetPanelDesigners) === 1) {
            $project = $this->getSubsetPanel()->getSubset()->getComponent()->getProject();

            if ($project && $leadDesigner = $project->get_manager('lead_designer')) {
                if ($this->role_designer == $leadDesigner->id) {
                    return null; // if the only assigned user assigned to a subset panel is the lead designer they cannot be removed
                }

                // if they are not the lead design then the lead designer must be added as a panel must always have at least one designer
                $subPanDesignersT->insert(array(
                    'subset_panel_id' => $this->subset_panel_id,
                    'role_designer' => $leadDesigner->id,
                    'updated_by' => $updated_by
                ));
            }
        }

        return parent::delete();
    }
}
