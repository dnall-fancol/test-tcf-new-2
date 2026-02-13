<?php
require_once('../includes/config.inc.php');
require_once('../includes/class.ToppsDailyScheduleProjectNotes.php');

if(isset($_POST['create_note'])) {
    $projNotesT = new ToppsDailyScheduleProjectNotes();
    $project_note_id = $projNotesT->insert(array(
        'project_id' => $_POST['project_id'],
        'created_by' => $_POST['created_by'],
        'note' => $_POST['note'],
        'custom_text_color' => $_POST['custom_text_color'],
        'custom_background_color' => $_POST['custom_background_color']
    ));
    $project_note = $projNotesT->fetchById($project_note_id);
    echo json_encode($project_note->toArray());
    exit();
} else if(isset($_POST['hide_note'])) {
    $projNotesT = new ToppsDailyScheduleProjectNotes();
    if($project_note = $projNotesT->fetchById($_POST['id'])) {
        $project_note->hide_note($_POST['hidden_by']);
        $project_note->save();
        echo json_encode($project_note->toArray());
        exit();
    }
    echo json_encode(null);
    exit();
} else if(isset($_POST['unhide_note'])) {
    $projNotesT = new ToppsDailyScheduleProjectNotes();
    if($project_note = $projNotesT->fetchById($_POST['id'])) {
        $project_note->unhide_note();
        $project_note->save();
        echo json_encode($project_note->toArray());
        exit();
    }
    echo json_encode(null);
    exit();
} else if(isset($_GET['find'])) {
    $projNotesT = new ToppsDailyScheduleProjectNotes();

    $project_id = null;
    $hidden = null;

    if(!empty($_GET['project_id'])) {
        $project_id = $_GET['project_id'];
    }

    if(isset($_GET['hidden'])) {
        $hidden = $_GET['hidden'];
    }

    $results = $projNotesT->find($project_id, $hidden);
    $response = array('data' => array());
    foreach($results as $result) {
        $response['data'][] = $result->toArray();
    }

    echo json_encode($response);
    exit();
}
