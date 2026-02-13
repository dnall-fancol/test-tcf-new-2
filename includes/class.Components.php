<?php

require_once('class.Projects.php');
require_once('class.Component.php');
require_once('class.Subsets.php');

class Components extends TableBaseAbstract
{
    protected $_name = 'components';
	protected $_rowClass = 'Component';

    public static $idCache = array();

	/**
	 * @param $id
	 * @param bool $use_cache
	 *
	 * @return Component
	 */
    public function fetchById($id, $use_cache = false)
    {
        if($use_cache === true)
        {
            if(isset(self::$idCache[$id]))
            {
                return self::$idCache[$id];
            }
            self::$idCache[$id] = $this->fetchRow($this->select()->where('id = ?', $id));
            return self::$idCache[$id];
        }
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    public static $_fetchByNameAndProjectCache = array();

    public function fetchByNameAndProject($name, $projectId, $use_cache = false)
	{
        $cacheKey = $projectId.'_'.$name;

        if ($use_cache === true && array_key_exists($cacheKey, self::$_fetchByNameAndProjectCache)) {
            return self::$_fetchByNameAndProjectCache[$cacheKey];
        }

		$row = $this->fetchRow($this->select()->where('name = ?', $name)
                                              ->where('project_id = ?', $projectId));

        if ($use_cache === true) {
            self::$_fetchByNameAndProjectCache[$cacheKey] = $row;
        }

        return $row;
	}

	public function fetchByProject($project, $orderBy = null)
	{
		$projectId = NULL;

		//validate input
		if ($project instanceof Project)
		{
			$projectId = $project->id;
		}
		else if (is_scalar($project))
		{
			$projectId = $project;
		}
		else
		{
			throw new Exception("$project must be Project object or Project ID");
		}

        if($orderBy == null)
            $orderBy = '';

        $components = $this->fetchAll($this->select()->where('project_id = ?', $projectId)
                                                     ->order($orderBy));

		return $components;
	}

	public function fetchNameBySubset($subset_id)
	{
		$res = mysql_query("SELECT components.name FROM components INNER JOIN subsets ON subsets.component_id = components.id WHERE subsets.id='{$subset_id}'");
		$row = mysql_fetch_assoc($res);
		return $row['name'];
	}

	public function fetchNamesByProject($project_id)
	{
		$names = array();

		$rows = $this->fetchByProject($project_id)->toArray();

		if ($rows)
		{
			foreach ($rows as $row)
			{
				$names[$row['id']] = $row['name'];
			}
		}

		return $names;
	}

    public function fetchNameById($id)
	{
		$component = $this->fetchRow($this->select()->where('id = ?', $id));
        return $component['name'];
	}

	public function getComponentStatus($component_id)
	{
		$subsetClass = new Subsets();
		$all_subsets = $subsetClass->fetchByComponent($component_id);
		if(count($all_subsets)==0)
		{
			return 100;
		}
		$subset_status_array = array();
		foreach($all_subsets as $subset)
		{
			$subset_status = $subsetClass->getSubsetStatus($subset->id);
			array_push($subset_status_array, $subset_status);
		}
		$component_status = round(array_sum($subset_status_array)/count($subset_status_array));
		return $component_status;
	}

	public function getComponentStatusDetails($component_id)
	{
		$subsetClass = new Subsets();
		$all_subsets = $subsetClass->fetchByComponent($component_id);
		if(count($all_subsets)==0)
		{
			return "This component has no subset defined";
		}
		$response_string  = "<table border=\"1\" align=\"center\">";
		$response_string .= "<tr><td align=\"center\"><b>Subset Name</b></td><td><b>Completion</b></td><td></td><td>&nbsp</td></tr>";
		foreach($all_subsets as $subset)
		{
			$subset_details = $subsetClass->fetchById($subset->id);
			$subset_status = $subsetClass->getSubsetStatus($subset->id);
			$response_string .= "<tr>";
			$response_string .= "<td>".$subset_details->name."</td>";
			$response_string .= "<td align=\"center\">".$subset_status."%</td>";
			if($subset_status==100)
			{
				$response_string .= "<td><img src=\"../images/right.png\" border=\"0\" height=\"15%\" width=\"15%\"></td>";
			}
			else
			{
				$response_string .= "<td><img src=\"../images/wrong.png\" border=\"0\" height=\"15%\" width=\"15%\"></td>";
			}
			$response_string .= "<td><a href=\"#\" onclick=\"getStatusDetails('subsetStatus','".$subset->id."')\">Details</a></td>";
			$response_string .= "</tr>";
		}
		$response_string .= "</table>";
		return $response_string;
	}
}

?>