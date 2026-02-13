<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Components.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.SubsetPanels.php');
require_once('../includes/class.SubsetVariables.php');
require_once('../includes/class.VariableTypes.php');

class GetDbData {

     public static function getProjectInfo($projectId) {

        $projectsTable = new Projects();
		$projectInfo = $projectsTable->fetchById($projectId);

        return $projectInfo;
    }

    public static function getComponents($projectId, $orderBy) {

        $componentsTable = new Components();
		$components = $componentsTable->fetchByProject($projectId, $orderBy);

        return $components;
    }

	public static function getProjectCategoryName($cat_id) {

        $res = mysql_query("SELECT name FROM project_categories WHERE id='{$cat_id}'");
        $row = mysql_fetch_assoc($res);
		return $row['name'];
    }

    public static function getProjectDivisionName($cat_id) {

        $res = mysql_query("SELECT name FROM project_divisions WHERE id='{$cat_id}'");
        $row = mysql_fetch_assoc($res);

        if($row) {
            return $row['name'];
        } else {
            return '';
        }
    }

    /**
     * @param int $componentId
     * @param null $orderBy
     * @return Subset[]
     */
    public static function getSubsets($componentId, $orderBy = null) {

        $subsetsTable = new Subsets();

        if($orderBy != null)
		  $subsets = $subsetsTable->fetchByComponent($componentId, $orderBy);
        else
		  $subsets = $subsetsTable->fetchByComponent($componentId);

        return $subsets;
    }

    protected static $getCompositionMethodCache = array();

    public static function getCompositionMethod($compositionMethodId, $useCache = true)
    {
        if (!$compositionMethodId) {
            return null;
        }

        if ($useCache && array_key_exists($compositionMethodId, self::$getCompositionMethodCache)) {
            return self::$getCompositionMethodCache[$compositionMethodId];
        }

        $res = mysql_query("SELECT method FROM composition_methods WHERE id='{$compositionMethodId}'");
        $obj = mysql_fetch_assoc($res);
        self::$getCompositionMethodCache[$compositionMethodId] = $obj['method'];
        return self::$getCompositionMethodCache[$compositionMethodId];
    }

	public static function getPrintMethod($printMethodId) {

        $res = mysql_query("SELECT * FROM print_methods WHERE id='$printMethodId'");
        $obj = mysql_fetch_object($res);
        return $obj->name;
    }

    public static function getCardType($cardTypeId) {

        $res = mysql_query("SELECT * FROM basic_card_types WHERE id='$cardTypeId'");
        $obj = mysql_fetch_object($res);

        if(is_object($obj))
            return $obj->name;
        else
            return 'Normal';
    }

    public static function getVendorName($vendorId) {
        if(empty($vendorId) || !is_numeric($vendorId))
            return '';

        $res = mysql_query("SELECT * FROM vendors WHERE id={$vendorId}");
        $obj = mysql_fetch_object($res);

        if(is_object($obj))
            return $obj->company;
        else
            return '';
    }

    public static function getSubsetPanels($subsetId, $orderBy = null) {

       $subsetPanelsTable = new SubsetPanels();

       if($orderBy != null)
            $subsetPanels = $subsetPanelsTable->fetchPanelsBySubsetId($subsetId, $orderBy);
       else
            $subsetPanels = $subsetPanelsTable->fetchPanelsBySubsetId($subsetId);

       return $subsetPanels;
    }

    public static function getSubsetVariables($subsetPanelId) {

       $subsetVariablesTable = new SubsetVariables();

       $subsetVariables = $subsetVariablesTable->fetchBySubsetPanelIdAndSourceNull($subsetPanelId);

       return $subsetVariables;
    }

    public static function getSubsetImages($subsetPanelId) {
        return mysql_query("SELECT * FROM subset_images WHERE subset_panel_id={$subsetPanelId}");
    }

    public static function getCropsterFrames($projectCode) {

        $dirname = "../../CropsterFrames/{$projectCode}/";
        $images = scandir($dirname);
        $dh = opendir($dirname);
        $options = '';

        while ($file = readdir($dh)) {

            $options .= "$file~~";
        }

        closedir($dh);

        echo $options;
        return $options;
    }

    public function getProjectCategories() {
      return mysql_query("SELECT * FROM project_categories");
    }

    public function getSpecificProjectCategory($type) {

      $res = mysql_query("SELECT project_categories.name AS ProjName, project_categories.id AS ProjID FROM projects INNER JOIN project_categories ON projects.project_category_id = project_categories.id WHERE projects.id='$this->id'");
      $obj = mysql_fetch_object($res);
      if($type == 'name') return $obj->ProjName;
      else return $obj->ProjID;
    }

    public function getCardsList($panelID = '') {

      $where = '';
      if($panelID != '') $where .= " AND subset_panels.id = $panelID";

     $query = "SELECT DISTINCT cards.topps_card_id, subset_panels.panel_code, card_subjects.subject_number
               FROM subset_panels
               INNER JOIN cards ON cards.subset_id = subset_panels.subset_id
               INNER JOIN card_panels ON card_panels.subset_panel_id = subset_panels.id
               INNER JOIN card_subjects ON card_subjects.card_panel_id = card_panels.id
               WHERE cards.subset_id='$this->id' $where";

     return mysql_query($query);
    }

    public function getPanelsList() {

      $query = "SELECT * FROM subset_panels WHERE subset_id='$this->id' ORDER BY panel_code";
      $result = mysql_query($query);
      return $result;
    }

	public function getLatestSubjectList($projectID){
		$query = "SELECT file_name FROM subject_lists WHERE project_id={$projectID} AND completed_upload=1 ORDER BY id DESC LIMIT 1";
		$result = mysql_query($query);
		$obj = mysql_fetch_object($result);
		if(is_object($obj))
		{
			return $obj->file_name;
		}
		else
		{
			return "No SL File";
		}
	}

}

?>