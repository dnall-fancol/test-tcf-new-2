<?php
require_once('../includes/config.inc.php');
require_once('../includes/class.Users.php');
require_once('../includes/class.PaceJobs.php');
require_once('../includes/class.ToppsDailyScheduleRows.php');
require_once('trackJobBagFuncs.php');

if (TCF_APP_ENV === 'PROD') {
    define('IS_EPACE_STAGING', false);
} else {
    define('IS_EPACE_STAGING', true);
}

require_once('class.EpaceObject.php');

function tjbReturnError($message)
{
    echo json_encode(array(
        'error' => true,
        'message' => $message
    ));

    exit();
}

try {
    $bagInfo = array();

    $props = array(
        'job',
        'jobPart',
        'location',
        'side'
    );

    foreach ($props as $prop) {
        if (empty($_POST[$prop])) {
            throw new Exception('Information not supplied: ' . $prop);
        }

        $bagInfo[$prop] = $_POST[$prop];
    }

    $newNoteId = trackJobBagsCreateNote($bagInfo);

    echo json_encode(array(
        'error' => false,
        'note_id' => $newNoteId
    ));
} catch (Exception $e) {
    error_log($e);
    tjbReturnError($e->getMessage());
}
