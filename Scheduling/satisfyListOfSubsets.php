<?php

require_once('../includes/config.inc.php');

ini_set('display_startup_errors', 1);
ini_set('display_errors', 1);
error_reporting(-1);

$reportData = array();

if (($open = fopen("../RequestReports/misc-files/milestonestosat.csv", "r")) !== FALSE) {
    while (($data = fgetcsv($open, 1000, ",")) !== FALSE) {
        $reportData[] = $data;
    }

    fclose($open);
}

$curDate = date("Y-m-d");

foreach ($reportData as $reportRow) {
    $projectCode = trim($reportRow[0]);
    $subsetName = trim($reportRow[1]);
    $milestoneName = trim($reportRow[2]);

    if ($projectCode && $subsetName) {
        $updateQ = "update proofgroup_milestones
        inner join subsets on proofgroup_milestones.subset_id = subsets.id
        inner join components on subsets.component_id = components.id
        inner join projects on components.project_id = projects.id
        inner join project_milestones on proofgroup_milestones.project_milestone_id = project_milestones.id 
                                             and projects.id = project_milestones.project_id
        inner join milestones on project_milestones.milestone_id = milestones.id
        set notes              = 'KR mass satisfy {$curDate}',
            actual_date        = proofgroup_milestones.estimated_date,
            actual_date_set_at        = now(),
            manual_set         = 1,
            manual_set_by      = 24,
            actual_date_set_dt = now(),
            applicable         = 0
        where proofgroup_milestones.applicable = 1
          and proofgroup_milestones.estimated_date is not null
          and proofgroup_milestones.actual_date is null
          and projects.code = '{$projectCode}'
          and subsets.name = '{$subsetName}'
          and milestones.name = '{$milestoneName}'";

        mysql_query($updateQ);

        if (mysql_error()) {
            echo mysql_error();
        }

        echo "{$projectCode} - {$subsetName} {$updateQ} " . mysql_affected_rows() . "<br/><br/>" . PHP_EOL . PHP_EOL;
    } else {
        echo "No proj and subset <br/>" . PHP_EOL;
    }
}
