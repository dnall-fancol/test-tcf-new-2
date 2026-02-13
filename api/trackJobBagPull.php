<?php
require_once('../includes/config.inc.php');
require_once('../includes/class.Users.php');
require_once('../includes/class.PaceJobs.php');
require_once('../includes/class.ToppsDailyScheduleRows.php');
require_once('trackJobBagFuncs.php');

if (TCF_APP_ENV === 'PROD') {
    define('IS_EPACE_STAGING', false);
    $pullApi = "http://r3.rex3.com/rex3/trackjobbags/notifyTCFPullAPI.php";
    $pullApiResponse = "http://r3.rex3.com/rex3/trackjobbags/notifyTCFPullAPIResponse.php";
} else {
    define('IS_EPACE_STAGING', true);
    $pullApi = "http://dev.rex3.com/Krio/TrackJobBags/notifyTCFPullAPI.php";
    $pullApiResponse = "http://dev.rex3.com/Krio/TrackJobBags/notifyTCFPullAPIResponse.php";
}

require_once('class.EpaceObject.php');

$activitiesRes = file_get_contents($pullApi);

if ($activitiesRes) {
    $activities = json_decode($activitiesRes, true);

    if ($activities && is_array($activities)) {
        $responses = array();

        foreach ($activities['activities'] as $activity) {
            $acResponse = array('id' => $activity['id'], 'error' => false, 'message' => '', 'note_id' => '');

            try {
                $bagInfo = array(
                    'job' => $activity['job'],
                    'jobPart' => $activity['job_part'],
                    'location' => $activity['location'],
                    'side' => $activity['side'],
                    'created_at' => $activity['created_at'],
                );

                $newNoteId = trackJobBagsCreateNote($bagInfo);

                $acResponse['note_id'] = $newNoteId;
            } catch (Exception $e) {
                error_log($e);
                $acResponse['error'] = true;
                $acResponse['message'] = $e->getMessage();
            }

            $responses[] = $acResponse;
        }

        quickPostTrackJobBags($pullApiResponse, array(
            'activities' => $responses
        ));
    } else {
        throw new Exception('Unable to parse track job bags response.');
    }
} else {
    throw new Exception('Unable to connect to track job bags site.');
}
