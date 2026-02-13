<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.SubsetPanelDesigners.php');

if (isset($_POST['tasks_to_complete'])) {
    $subsetsT = new Subsets();
    foreach ($_POST['tasks_to_complete'] as $group) {
        $subset = $subsetsT->fetchById($group['subset_id']);
        $task = new DesignTask($subset, $group['satisfy_col']);
        $task->satisfy(true);
    }
} else if (isset($_POST['assign_subset_panel_designer'])) {
    $subPanDesignersT = new SubsetPanelDesigners();
    $subsetPanelDesigner = $subPanDesignersT->fetchBySubsetPanelIdAndRoleDesigner($_POST['subset_panel_id'], $_POST['role_designer']);
    if (!$subsetPanelDesigner) {
        $id = $subPanDesignersT->insert(array(
            'subset_panel_id' => $_POST['subset_panel_id'],
            'role_designer' => $_POST['role_designer'],
            'updated_by' => $_POST['updated_by']
        ));
        $subsetPanelDesigner = $subPanDesignersT->fetchById($id);
    }
    echo json_encode(get_load_out($subsetPanelDesigner->getSubsetPanel()->subset_id));
} else if (isset($_POST['delete_subset_panel_designer'])) {
    $subPanDesignersT = new SubsetPanelDesigners();
    if ($spd = $subPanDesignersT->fetchById($_POST['delete_subset_panel_designer'])) {
        $subset_id = $spd->getSubsetPanel()->subset_id;
        $deleteResponse = $spd->delete($_POST['updated_by']);
        $messages = array();
        if ($deleteResponse === null) {
            $messages[] = 'Unable to remove the designer until new designers are added.';
        }
        echo json_encode(get_load_out($subset_id, $messages));
    } else {
        echo json_encode(null);
    }
} else if (isset($_GET['get_subset_designers_load_out'])) {
    echo json_encode(get_load_out($_GET['subset_id']));
}

function get_load_out($subset_id, $messages = array())
{
    $load_out = array('subset_panels' => array(), 'messages' => $messages);
    $subsetsT = new Subsets();
    $subPanDesignersT = new SubsetPanelDesigners();
    $usersT = new Users();

    $subset = $subsetsT->fetchById($subset_id);
    $component = $subset->getComponent();
    $project = $component->getProject();

    foreach ($subset->getPanels() as $subset_panel) {
        $subsetPanelDesigners = $subPanDesignersT->fetchBySubsetPanelId($subset_panel->id);
        $load_out['subset_panels'][$subset_panel->id] = array(
            'panel_code' => $subset_panel->panel_code,
            'id' => $subset_panel->id,
            'role_designers' => array()
        );
        foreach ($subsetPanelDesigners as $subsetPanelDesigner) {
            $load_out['subset_panels'][$subset_panel->id]['role_designers'][$subsetPanelDesigner->getRoleDesigner()->id] = $subsetPanelDesigner->toArray();
        }
    }

    $load_out['designers'] = array();
    foreach ($usersT->getUsersByRoleName('Designer') as $designer_user) {
        $load_out['designers'][] = array(
            'name' => $designer_user->getFullName(),
            'id' => $designer_user->id
        );
    }

    $load_out['component'] = array(
        'name' => $component->name
    );

    $load_out['subset'] = array(
        'id' => $subset->id,
        'name' => $subset->name,
        'designers_panel_initials' => $subset->get_assigned_subset_panel_designers_panel_initials_display()
    );

    $load_out['project'] = array(
        'code' => $project->code,
        'name' => $project->name
    );

    return $load_out;
}
