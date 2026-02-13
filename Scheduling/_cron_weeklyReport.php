<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.WeeklyTDSReport.php');

$nowTs = strtotime('now');
$startTs = (date('w', $nowTs) == 0) ? $nowTs : strtotime('last week monday', $nowTs);
$startDate = date('Y-m-d', $startTs);
$endTs = strtotime('next sunday', $startTs);
$endDate = date('Y-m-d', $endTs);
$startDisplay = date('m-d-Y', $startTs);
$endDisplay = date('m-d-Y', $endTs);
$generatedDisplay = date('m-d-Y g:i A', $nowTs);

$weeklyReport = new WeeklyTDSReport($startDate, $endDate, $startDisplay, $endDisplay,
    $generatedDisplay, array(array('name' => 'Brad Ross', 'email' => 'BRoss@collectfanatics.com')));
$weeklyReport->addSingleMilestoneEntry('files_print');
$weeklyReport->addMultipleMilestoneEntry(array(), array('prepro_meet', 'lic_proofs'));
$weeklyReport->addCPSStatusEntry();
$weeklyReport->handle('Prepress');

if (TCF_APP_ENV === 'PROD') {
    $reportFocusUsers = array(
        'mbleiberg',
        'jberger',
        'slulgjuraj',
        'rkubacki',
        'mgordon',
    );
} else {
    $reportFocusUsers = array(
        'krio',
    );
}

foreach ($reportFocusUsers as $focusUser) {
    $weeklyReport = new WeeklyTDSReport($startDate, $endDate, $startDisplay, $endDisplay,
        $generatedDisplay, array(array('name' => 'Brad Ross', 'email' => 'BRoss@collectfanatics.com')), $focusUser);
    $weeklyReport->addSingleMilestoneEntry('files_print');
    $weeklyReport->addMultipleMilestoneEntry(array('img_supp', 'text_supp'), array());
    $weeklyReport->addCPSStatusEntry(null, array('subject_list_editor'));
    $weeklyReport->handle('Prepress');
}

$weeklyReport = new WeeklyTDSReport($startDate, $endDate, $startDisplay, $endDisplay, $generatedDisplay,
    array(array('name' => 'Jeff Zachowski', 'email' => 'jzachowski@collectfanatics.com')));
$weeklyReport->addSingleDesignMilestoneEntry('design_final_approval_due_at');
$weeklyReport->addSingleDesignMilestoneEntry('design_licensor_due_at');
$weeklyReport->addSingleDesignMilestoneEntry('design_dropped_for_mastering_due_at');
$weeklyReport->addSingleMilestoneEntry('dm_up');
$weeklyReport->addCPSStatusEntry('F');
$weeklyReport->handle('Design');

if (TCF_APP_ENV === 'PROD') {
    $reportFocusUsers = array(
        'jazachowski',
        'jdoldan',
        'sroberts',
        'jsprance',
        'acatriz',
        'rlee',
        'deng',
        'rgrabe',
        'aschwartz',
        'bmaly',
    );
} else {
    $reportFocusUsers = array(
        'krio',
    );
}

foreach ($reportFocusUsers as $focusUser) {
    $weeklyReport = new WeeklyTDSReport($startDate, $endDate, $startDisplay, $endDisplay,
        $generatedDisplay, array(array('name' => 'Jeff Zachowski', 'email' => 'jzachowski@collectfanatics.com')), $focusUser);
    $weeklyReport->addSingleDesignMilestoneEntry('design_final_approval_due_at');
    $weeklyReport->addSingleDesignMilestoneEntry('design_licensor_due_at');
    $weeklyReport->addSingleDesignMilestoneEntry('design_dropped_for_mastering_due_at');
    $weeklyReport->addSingleMilestoneEntry('dm_up');
    $weeklyReport->addCPSStatusEntry('F', array('art_director', 'lead_designer', 'designer'));
    $weeklyReport->handle('Design');
}

$weeklyReport = new WeeklyTDSReport($startDate, $endDate, $startDisplay, $endDisplay, $generatedDisplay,
    array(
        array('name' => 'Michelle Smith', 'email' => 'msmith@collectfanatics.com'),
        array('name' => 'Brian Chen', 'email' => 'bchen@fanatics.com'),
        array('name' => 'Sonny Song', 'email' => 'ssong@fanatics.com'),
    )
);
$weeklyReport->addSingleMilestoneEntry('files_print');
$weeklyReport->addMultipleMilestoneEntry(array(), array('prepro_meet', 'lic_proofs'));
$weeklyReport->addCPSStatusEntry();
$weeklyReport->handle('File Delivery And Prepress');
