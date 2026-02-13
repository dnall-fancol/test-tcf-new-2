<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.ProofgroupMilestones.php');

function retError($msg)
{
    die(json_encode(array('error' => $msg)));
}

if (empty($_POST['pgm_id']) || empty($_POST['estimated_date'])) {
    retError('A proofgroup milestone id and estimated date must be provided.');
}

$pgmId = (int)$_POST['pgm_id'];
$estimatedDate = trim($_POST['estimated_date']);

$pgmT = new ProofgroupMilestones();
$pgm = $pgmT->fetchById($pgmId);

if (!$pgm) {
    retError('Proofgroup milestone not found.');
}

if ($pgm->actual_date) {
    retError('Proofgroup milestone already completed.');
}

if (!$pgm->applicable) {
    retError('Proofgroup milestone not applicable.');
}

if ($estimatedDate) {
    $estDt = strtotime($estimatedDate);

    if ($estDt) {
        $estimatedDate = date('Y-m-d', $estDt);
    }
} else {
    $estimatedDate = null;
}

if ($estimatedDate === $pgm->estimated_date) {
    retError('Estimated date is already set to this value.');
}

if ($pgm->estimated_date) {
    $pgm->estimated_date_previous = $pgm->estimated_date;
}

if (!$pgm->estimated_date_original) {
    if ($pgm->estimated_date) {
        $pgm->estimated_date_original = $pgm->estimated_date;
    } else if ($estimatedDate) {
        $pgm->estimated_date_original = $estimatedDate;
    }
}

$pgm->estimated_date = ($estimatedDate === null) ? new Zend_Db_Expr('NULL') : $estimatedDate;
$pgm->estimated_date_set_at = date('Y-m-d H:i:s');
$pgm->estimated_date_override_dt = date('Y-m-d H:i:s');
$pgm->estimated_date_override_user_id = $User->id;

$pgm->save();

$historyQ = new ProofgroupMilestoneHistoryQueue();

$historyQ->add(array(
    'created_at' => date('Y-m-d H:i:s'),
    'history_created_by' => $User->id,
    'subset_id' => $pgm->subset_id,
    'board' => ($pgm->board_number) ? $pgm->board_number : 0,
    'milestone_system_name' => $pgm->getProjectMilestone()->getMilestone()->system_name,
    'change_type' => 'estimated_date',
    'change_value' => $estimatedDate,
));

$historyQ->save();

echo json_encode(array(
    'success' => true,
));