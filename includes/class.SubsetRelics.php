<?php
require_once('class.SubsetRelic.php');
require_once('class.SubsetRelicTypes.php');
require_once('class.SubsetRelicSizes.php');

class SubsetRelics extends TableBaseAbstract {
    protected $_name = 'subset_relics';
    protected $_rowClass = 'SubsetRelic';

    /**
     * @param int $id
     * @return SubsetRelic
     */
    public function fetchById($id) {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param int $subsetId
     * @param int|null $active
     * @return SubsetRelic[]
     */
    public function fetchBySubsetId($subsetId, $active = null) {
        $sel = $this->select()->where('subset_id = ?', $subsetId)->order(array('id ASC'));
        if($active !== null) {
            $sel->where('active = ?', $active);
        }
        return $this->fetchAll($sel);
    }
}
