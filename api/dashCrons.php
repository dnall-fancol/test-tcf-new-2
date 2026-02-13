<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.DashCronAPI.php');

function should_refresh_images()
{
    if (isset($_REQUEST['refresh_images_received']) && !empty($_REQUEST['refresh_images_received']))
        return true;
    else
        return false;
}

if (isset($_REQUEST) && isset($_REQUEST['api_req'])) {
    $requester = $_REQUEST['api_req'];

    if (isset($_REQUEST['refresh_subset'])) {
        $refresh_subset = $_REQUEST['refresh_subset'];
        $method_ = 'refresh_subset';

        if (isset($_REQUEST['refresh_from_subset_panel_id'])) {
            $subset_panel_id = DashCronAPI::verify_ok_id($_REQUEST['refresh_from_subset_panel_id']);

            if ($subset_panel_id) {
                $subsetPanelsTable = new SubsetPanels();
                $subsetPanel = $subsetPanelsTable->fetchById($subset_panel_id);

                if ($subsetPanel) {
                    $refresh_subset = $subsetPanel->subset_id;
                }
            }

            $method_ .= '.refresh_from_subset_panel_id';
        }

        DashCronAPI::record_api_hit($_REQUEST, $requester, $method_, $refresh_subset);

        $subset_id = DashCronAPI::verify_ok_id($refresh_subset);
        $refresh_images_received = should_refresh_images();

        if (!$subset_id) {
            throw new Exception('Subset id is incorrectly formatted.');
        }

        DashCronAPI::create_refresh_queue_entry_by_subset($subset_id, $refresh_images_received, 220);
    } else if (isset($_REQUEST['refresh_multiple_queue'])) {
        DashCronAPI::record_api_hit($_REQUEST, $requester, 'refresh_multiple_queue', $_REQUEST['refresh_multiple_queue']);

        $refresh_images_received = should_refresh_images();
        $subset_ids = explode(",", $_REQUEST['refresh_multiple_queue']);

        foreach ($subset_ids as $subset_id) {
            $subset_id_ = DashCronAPI::verify_ok_id($subset_id);
            DashCronAPI::create_refresh_queue_entry_by_subset($subset_id, $refresh_images_received, 225);
        }
    } else if (isset($_REQUEST['add_card_panel_id_for_refresh'])) {
        DashCronAPI::record_api_hit($_REQUEST, $requester, 'add_card_panel_id_for_refresh',
            $_REQUEST['add_card_panel_id_for_refresh']);

        DashCronAPI::add_card_panel_id_for_refresh($_REQUEST['add_card_panel_id_for_refresh']);
    }
}
