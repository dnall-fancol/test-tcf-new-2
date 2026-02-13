<?php


if (isset($_FILTERS) && is_array($_FILTERS) && count($_FILTERS))
{
	
	foreach ($_FILTERS as $type => $attributes)
	{
		switch ($type)
		{
			case 'ProjectCategorySelect':
				displayProjectCategorySelect($attributes);
				break;
			default:
				//todo: maybe not exceptions
				throw new Exception('Undefined Filter: ' . $type);
				break;
		}
	}
}


class Filters
{
	protected $selectedProjectCategory = null;
	protected $selectedProjectCategories = null;
	protected $selectedProject = null;
	protected $selectedProjects = null;
	protected $selectedComponent = null;
	protected $selectedComponents = null;
	protected $selectedSubset = null;
	protected $selectedSubsets = null;
	
	public function getProjectCategories()
	{
		require_once('class.ProjectCategories.php');
		$table = new ProjectCategories();	
		
		//$rows = 
	}
	
	public function getProjectCategorySelectHTML(Array $attributes)
	{
		$return = '<select name="filter[projectCategoryId]" ';
		
		foreach ($attributes as $name => $value)
		{
			$return .= $name . '="' . $value . '" ';
		}
		
		$return .= ">\n";
		
		foreach ($this->getProjectCategories() as $projectCategory)
		{
			$return .= '<option ';
			if ($projectCategory['id'] == $this->selectedProjectCategory)
			{
				$return .= ' selected="selected" ';
			}
			$return .= ' value="' . htmlentities($projectCategory['id']) . '">';
			$return .= htmlentities($projectCategory['name']);
			$return .= '</option>';
		}
		
		$return .= "</select>\n";
	} 


	public function getProjectSelectHTML(Array $attributes)
	{
		$return = '<select name="filter[projectId]" ';
		
		foreach ($attributes as $name => $value)
		{
			$return .= $name . '="' . $value . '" ';
		}
		
		$return .= ">\n";
		
		foreach ($this->getProjects() as $project)
		{
			$return .= '<option ';
			if ($project['id'] == $this->selectedProject)
			{
				$return .= ' selected="selected" ';
			}
			$return .= ' value="' . htmlentities($project['id']) . '">';
			$return .= htmlentities($project['name']);
			$return .= '</option>';
		}
		
		$return .= "</select>\n";
	} 


	public function getComponentSelectHTML(Array $attributes)
	{
		$return = '<select name="filter[componentId]" ';
		
		foreach ($attributes as $name => $value)
		{
			$return .= $name . '="' . $value . '" ';
		}
		
		$return .= ">\n";
		
		foreach ($this->getComponents() as $component)
		{
			$return .= '<option ';
			if ($component['id'] == $this->selectedComponent)
			{
				$return .= ' selected="selected" ';
			}
			$return .= ' value="' . htmlentities($component['id']) . '">';
			$return .= htmlentities($component['name']);
			$return .= '</option>';
		}
		
		$return .= "</select>\n";
	} 


	public function getSubsetSelectHTML(Array $attributes)
	{
		$return = '<select name="filter[subsetId]" ';
		
		foreach ($attributes as $name => $value)
		{
			$return .= $name . '="' . $value . '" ';
		}
		
		$return .= ">\n";
		
		foreach ($this->getSubsets() as $subset)
		{
			$return .= '<option ';
			if ($subset['id'] == $this->selectedSubset)
			{
				$return .= ' selected="selected" ';
			}
			$return .= ' value="' . htmlentities($subset['id']) . '">';
			$return .= htmlentities($subset['name']);
			$return .= '</option>';
		}
		
		$return .= "</select>\n";
	} 

}




?>