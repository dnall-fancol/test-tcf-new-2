<?php
require_once('class.SubsetLicensorSeparation.php');
require_once('class.LicensorSeparations.php');

class SubsetLicensorSeparations  extends TableBaseAbstract
{
    protected $_name = 'subset_licensor_separations';
    protected $_rowClass = 'SubsetLicensorSeparation';
    protected $_primary = 'id';

    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }
    
    public function fetchBySubsetSide($subsetId, $panelSide)
    {
        return $this->fetchAll($this->select()->where('subset_id = ?', $subsetId)
                                              ->where('panel_side = ?', $panelSide));
    }

    public function getRemovedBySubsetSide($subsetId, $panelSide)
    {
        $keep = array();
        $removed = array();
        $licensorSeparationsT = new LicensorSeparations();

        $keepSeparations = $this->fetchBySubsetSide($subsetId, $panelSide)->toArray();
        foreach ($keepSeparations as $separation) {
            $keep[] = $separation['licensor_separation_id'];
        }

        $select = $licensorSeparationsT->select()->where('active = 1');
        if (count($keep)) $select->where('id NOT IN (?)', $keep);

        $removeSeparations = $licensorSeparationsT->fetchAll($select)->toArray();
        foreach ($removeSeparations as $separation) {
            $removed[] = $separation['separation'];
        }

        return $removed;
    }
}