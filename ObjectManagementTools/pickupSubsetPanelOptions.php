<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.SubsetPanelOptions.php');
require_once('../includes/class.SubsetPanelOptionsLists.php');

if(!isset($_REQUEST['pickup_panel_options'])) exit();

$pickup_map = json_decode($_REQUEST['pickup_panel_options'], true);

if(!$pickup_map) exit();

$subsetPanelOptionsClass = new SubsetPanelOptions();
$subsetPanelOptionsListsClass = new SubsetPanelOptionsLists();

foreach($pickup_map as $to_pickup)
{
	// delete the targets previously existing subset panel options
	$targets_previous_options = $subsetPanelOptionsClass->fetchBySubsetPanelId($to_pickup['target']);
	if($targets_previous_options)
	{
		foreach($targets_previous_options as $tpo)
		{
			// delete any lists associated with this option
			$target_previous_option_lists = $subsetPanelOptionsListsClass->fetchAllBysubsetPanelOptionsId($tpo['id']);
			if($target_previous_option_lists)
			{
				foreach($target_previous_option_lists as $target_prev_opt_list)
				{
					$target_prev_opt_list->delete();
				}
			}

			$tpo->delete();
		}
	}

	// get the sources current options and create new target options
	$sources_options = $subsetPanelOptionsClass->fetchBySubsetPanelId($to_pickup['source']);
	if($sources_options)
	{
		foreach($sources_options as $source_option)
		{
			$new_target_option = $source_option->toArray();
			unset($new_target_option['id']);
			$new_target_option['subset_panel_id'] = $to_pickup['target'];
			$new_target_option_id = $subsetPanelOptionsClass->insert($new_target_option);

			$source_option_lists = $subsetPanelOptionsListsClass->fetchAllBysubsetPanelOptionsId($source_option['id']);
			if($source_option_lists)
			{
				foreach($source_option_lists as $source_opt_list)
				{
					$new_target_option_list = $source_opt_list->toArray();
					unset($new_target_option_list['id']);
					$new_target_option_list['subset_panel_options_id'] = $new_target_option_id;
					$subsetPanelOptionsListsClass->insert($new_target_option_list);
				}
			}
		}
	}
}

?>