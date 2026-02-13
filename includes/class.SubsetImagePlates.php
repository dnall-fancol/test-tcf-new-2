<?php

require_once('class.SubsetImagePlate.php');
require_once('function.createExternalRequest.php');

class SubsetImagePlates extends TableBaseAbstract
{
    protected $_name = 'subset_image_plates';
	protected $_rowClass = 'SubsetImagePlate';

	public function fetchById($id)
	{
		return $this->fetchRow($this->select()->where('id = ?', $id));
	}

	public function fetchBySubsetPanelId($panel_id)
	{
		return $this->fetchAll($this->select()->where('subset_panel_id = ?', $panel_id));
	}

	public function fetchByImagePlateId($plate_id)
	{
		return $this->fetchAll($this->select()->where('image_plate_id = ?', $plate_id));
	}

	public function fetchBySubsetPanelAndPlate($panel_id, $plate_id, $side = null)
	{
        $sel = $this->select()->where('subset_panel_id = ?', $panel_id)->where("image_plate_id = ?", $plate_id);
        if($side)
        {
            $sel->where("subset_panel_side = ?", $side);
        }
		return $this->fetchRow($sel);
	}

	public function insertIntoDatabase($vals = array())
	{
		$currently_set_plates = array('F'=>array(), 'B'=>array());

		$plates = $this->fetchBySubsetPanelId($vals["panelId"]);
		foreach($plates as $plate)
		{
			$currently_set_plates[$plate->subset_panel_side][$plate->id] = $plate->image_plate_id;
		}
		$this->insert_side_from_vals_arr($vals, 'F', $currently_set_plates['F']);
        $this->insert_side_from_vals_arr($vals, 'B', $currently_set_plates['B']);
		return "<font color=\"#FF0000\"><strong>All required image plates have been set</strong></font>";
	}

    public function insert_side_from_vals_arr($vals, $side, $currently_set_plates)
    {
        $side_disp = ($side == 'F') ? 'front' : 'back';
        $currently_checked_plates = array();
        $data_array = array();
        $hasChanges = false;

        for($i=1; $i<=$vals["rows"]; $i++)
        {
            if(isset($vals["plate_{$side_disp}_".$i]) && $vals["plate_{$side_disp}_".$i]!="")
            {
                unset($data_array);
                array_push($currently_checked_plates, $vals["plate_{$side_disp}_".$i]);
                $is_exists = $this->fetchBySubsetPanelAndPlate($vals["panelId"], $vals["plate_{$side_disp}_".$i], $side);
                if(count($is_exists) == 0)
                {
                    $data_array = array(
                        "subset_panel_id" 	=> $vals["panelId"],
                        "image_plate_id" 	=> $vals["plate_{$side_disp}_".$i],
                        "updated_by" 		=> $vals["userId"],
                        "subset_panel_side" => $side
                    );

                    $insert_id = $this->insert($data_array);

                    if(!$insert_id)
                        return "<font color=\"#FF0000\"><strong>Error while inserting data. Please Close this window and try again</strong></font>";

                    $hasChanges = true;
                }
            }
        }
        foreach($currently_set_plates as $id => $variable_type_id)
        {
            if(!in_array($variable_type_id, $currently_checked_plates)) {
                $this->delete($this->getAdapter()->quoteInto(" id = ? ", $id));
                $hasChanges = true;
            }
        }

        if ($hasChanges) {
            $resProjectDam = mysql_query("select projects.dam_system
                from subset_panels
                inner join subsets on subset_panels.subset_id = subsets.id
                inner join components on subsets.component_id = components.id
                inner join projects on components.project_id = projects.id
                where subset_panels.id = {$vals["panelId"]}");

            $rowProjectDam = mysql_fetch_assoc($resProjectDam);

            if ($rowProjectDam['dam_system'] === '4ALL') {
                createExternalRequest(
                    'FourAllImagePlateSpecialEffects',
                    array(
                        'subset_panel_id' => (int)$vals["panelId"],
                        'side' => $side,
                    ),
                    $vals["userId"],
                    null,
                    null,
                    1
                );
            }
        }
    }

	public function deleteSubsetImagePlate($subset_image_plate_id)
	{
		$this->delete($this->getAdapter()->quoteInto(" id = ? ", $subset_image_plate_id));
	}
}

?>