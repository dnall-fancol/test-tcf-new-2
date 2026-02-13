<?php
require_once('class.Projects.php');
require_once('class.Subsets.php');

class Component extends Zend_Db_Table_Row_Abstract
{
	/**
	 * @param $orderBy
	 * @return Subset[]
	 */
	public function getSubsets($orderBy = null)
	{
		$subsets = new Subsets();
		return $subsets->fetchByComponent($this, $orderBy);
	}

	private $_project = null;

	public function getProject()
	{
        if($this->_project === null) {
	        $projects = new Projects();
	        $this->_project = $projects->fetchById($this->project_id);
        }
		return $this->_project;
	}

    public function isAutoOrRelicType()
    {
        $autoAndRelicTypes = array('autos', 'autographs', 'autograph', 'auto relics', 'autograph relics', 'autographed relics', 'relics');
        foreach($autoAndRelicTypes as $autoAndRelicType) {
            if(stripos($this->name, $autoAndRelicType) !== false) {
                return true;
            }
        }
        return false;
    }
}
