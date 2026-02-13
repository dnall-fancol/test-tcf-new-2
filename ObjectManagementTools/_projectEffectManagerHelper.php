<?php
require_once('../includes/config.inc.php');
require_once('../includes/class.ProjectEffects.php');

$projectEffectsT = new ProjectEffects();

if (isset($_REQUEST['load_effects'])) {
    $effects = $projectEffectsT->fetchByProjectId($_REQUEST['load_effects']);
    $res = array();
    foreach ($effects as $effect) {
        $res[] = $effect->toArray();
    }
    echo json_encode($res);
    exit();
}
else if (isset($_REQUEST['add_effect'])) {
    $new_effect = array(
        'project_id' => $_REQUEST['project_id'],
        'user_id' => $_REQUEST['user_id'],
        'name' => $_REQUEST['add_effect']
    );
    $new_id = $projectEffectsT->insert($new_effect);
    echo json_encode($projectEffectsT->fetchById($new_id)->toArray());
    exit();
}
else if (isset($_REQUEST['delete_effect'])) {
    $effect = $projectEffectsT->fetchById($_REQUEST['delete_effect']);
    $effect->delete();
    exit();
}
