<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Milestones.php');
require_once('../includes/class.KPIReports.php');
require_once('../includes/class.DesignTask.php');

function newRepError($msg)
{
    die($msg);
}

/*echo "<pre>";
print_r($_POST);*/

if (isset($_POST['request_new_report'])) {
    $repT = new KPIReports();
    $prT = new Projects();
    $miT = new Milestones();

    if (empty($_POST['projectsList'])) {
        newRepError('No projects provided.');
    }

    $options = array(
        'projectIds' => array(),
        'prepressMilestoneIds' => array(),
        'designTaskKeys' => array(),
        'start' => null,
        'end' => null,
    );

    $projectsTxt = trim($_POST['projectsList']);
    $projectsList = explode("\n", $projectsTxt);
    $projectsList = array_unique($projectsList);

    foreach ($projectsList as $projectCode) {
        $projectCode = trim($projectCode);

        if ($projectCode) {
            $proj = $prT->fetchByCode($projectCode);

            if ($proj) {
                $options['projectIds'][] = $proj->id;
            }
        }
    }

    if (!count($options['projectIds'])) {
        newRepError('Please select at least one project.');
    }

    if (isset($_POST['prepress']) && is_array($_POST['prepress'])) {
        foreach ($_POST['prepress'] as $prepressMilestoneId) {
            $milestone = $miT->fetchById($prepressMilestoneId);

            if ($milestone) {
                $options['prepressMilestoneIds'][] = $milestone->id;
            }
        }
    }

    if (isset($_POST['design']) && is_array($_POST['design'])) {
        $designTasks = DesignTask::$design_milestones;

        foreach ($_POST['design'] as $designTaskK) {
            if (isset($designTasks[$designTaskK])) {
                $options['designTaskKeys'][] = $designTaskK;
            }
        }
    }

    if (!empty($_POST['start'])) {
        $startTime = strtotime($_POST['start']);

        if ($startTime) {
            $options['start'] = date('Y-m-d', $startTime);
        }
    }

    if (!empty($_POST['end'])) {
        $endTime = strtotime($_POST['end']);

        if ($endTime) {
            $options['end'] = date('Y-m-d', $endTime);
        }
    }

    /*if (!$options['start'] || !$options['end']) {
        newRepError("Please provide a start and end date.");
    }*/

    if (!count($options['prepressMilestoneIds']) && !count($options['designTaskKeys'])) {
        newRepError("Please select at least one prepress milestone or one design task.");
    }

    /*print_r($options);
    exit();*/

    $repT->insert(array(
        'user_id' => $User->id,
        'created_at' => date("Y-m-d H:i:s"),
        'options' => json_encode($options),
    ));
}

header("Location: index.php?newReportCreated=1");
exit();