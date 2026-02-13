<?php

require_once '../login/loginChecker.php';
require_once '../includes/class.JobJackets.php';
require_once 'events/movedOutOfProduction.php';
require_once 'events/movedIntoCTP.php';
require_once 'QCCompleteCheck.php';
require_once('Zend/Mail.php');
require_once('Zend/Mail/Transport/Smtp.php');

/**
 * @var User $User
 */

$jobJacketsT = new JobJackets();
$jobJacketActivitiesT = new JobJacketActivities();
$departmentsT = new Departments();
$locationsT = new Locations();
$allDepartments = $departmentsT->fetchAll();
$allLocations = $locationsT->fetchAll();
$subset_id = '';
$inlineJJDateCols = array('rt_due', 'image_librarian_due', 'data_due', 'vds_due',);

$allAssignees = Users::fetchActive(array('SUBSTRING(first_name, 1, 1), last_name'),
    true, true);

if (!empty($_GET['id']) && $id = (int)$_GET['id']) {
    $jobJacket = $jobJacketsT->fetchById($id);

    if (!$jobJacket) {
        die('There was an error locating this job jacket.');
    }
} else {
    die('There was an error formatting this job jacket request.');
}

$project = $jobJacket->paceJob()->project();
$projectCoordinator = $project->get_coordinator();
$allowedToUpdateProofDue = JobJacket::allowedToUpdateJJInlineDates($User);
$allowedToChangeLocation = JobJacket::allowedToChangeLocation($User);
$assignee = $jobJacket->assignee();
$userAssign = new Users();

if (!empty($_POST['EditSubmit'])) {
    $adapter = $jobJacketsT->getAdapter();
    $adapter->beginTransaction();

    try {
        $newDepartmentId = (int)$_POST['jobJacket']['department_id'];
        $newLocationId = (int)$_POST['jobJacket']['location_id'];

        if (SecondaryDepartmentHelper::secondaryExists($_POST['jobJacket']['assigned_user_id'])) {
            $newAssignedUserId = null;
            $UserAssignees = null;
            $newSecondaryDepartment = $_POST['jobJacket']['assigned_user_id'];
        } else {
            if ($_POST['jobJacket']['assigned_user_id'] === 'none') {
                $newAssignedUserId = null;
                $UserAssignees = null;
            } else {
                $newAssignedUserId = (int)$_POST['jobJacket']['assigned_user_id'];
                $UserAssignees = $userAssign->fetchById($newAssignedUserId);
            }

            $newSecondaryDepartment = null;
        }

        $newOnHold = 0;
        $newCustomHoldReason = '';
        $newRush = null;
        $newOca = 0;
        $newDepartment = null;
        $newLocation = null;
        $addLocTDSNote = false;
        $addHoldTDSNote = false;
        $addRefreshQueueEntry = false;
        $holdTypesToAdd = array();
        $sendHoldEmail = false;
        $sendProofDueChangedEmail = false;
        $fourAllDateChanged = false;

        if ($newDepartmentId) {
            $newDepartment = $departmentsT->fetchById($newDepartmentId);
        }

        if ($newLocationId) {
            $newLocation = $locationsT->fetchById($newLocationId);
        }

        if (isset($_POST['jobJacket']['is_on_hold'])) {
            $newOnHold = 1;

            if (isset($_POST['jobJacket']['hold_reason_types'])
                && is_array($_POST['jobJacket']['hold_reason_types'])
                && count($_POST['jobJacket']['hold_reason_types'])) {
                $jobJacketHoldTypesT = new JobJacketHoldTypes();
                $newHoldReasonTypeIds = array();

                foreach ($_POST['jobJacket']['hold_reason_types'] as $newHoldReasonTypeId) {
                    $newHoldReasonTypeId = (int)$newHoldReasonTypeId;

                    if ($newHoldReasonTypeId) {
                        $newHoldReasonTypeIds[] = $newHoldReasonTypeId;
                    }
                }

                $holdTypesToAdd = $jobJacketHoldTypesT->fetchAllByIds($newHoldReasonTypeIds);
            }

            if (isset($_POST['jobJacket']['custom_hold_reason'])) {
                $newCustomHoldReason = trim($_POST['jobJacket']['custom_hold_reason']);
            }
        }

        if (isset($_POST['jobJacket']['is_rush'])) {
            $newRush = (int)$_POST['jobJacket']['is_rush'];

            if (!JobJacketRushEnum::isValidStatus($newRush)) {
                $newRush = JobJacketRushEnum::Normal;
            }
        }

        if (isset($_POST['jobJacket']['is_oca'])) {
            $newOca = 1;
        }

        function getInlineDateColumnValue($columnName) {
            $newRTDue = null;

            if (!empty($_POST['jobJacket'][$columnName])) {
                $newRTTime = strtotime($_POST['jobJacket'][$columnName]);

                if ($newRTTime) {
                    $newRTDue = date('Y-m-d', $newRTTime);
                }
            }

            return $newRTDue;
        }

        $newRTDue = getInlineDateColumnValue('rt_due');
        $newProofDue = getInlineDateColumnValue('proof_due');
        $newImageLibrarianDue = getInlineDateColumnValue('image_librarian_due');
        $newDataDue = getInlineDateColumnValue('data_due');
        $newVDSDue = getInlineDateColumnValue('vds_due');

        $note = trim($_POST['jobJacket']['note']);
        $plainPostedNote = $note;
        if (strlen($note) === '') {
            $plainPostedNote = null;
            $note = new Zend_Db_Expr('NULL');
        }

        $noteVdsQc = trim($_POST['jobJacket']['note_vds_qc']);
        $plainPostedNoteVDS = $noteVdsQc;
        if (strlen($noteVdsQc) === '') {
            $plainPostedNoteVDS = null;
            $noteVdsQc = new Zend_Db_Expr('NULL');
        }

        // DEV
        if (isset($_POST['subset_partial_proof'])) {
            $partial_proof_subsets = $_POST['subset_partial_proof'];
            $jobJacket->partial_proof_subsets = $partial_proof_subsets;
            $jobJacket->save();
        }

        if ($jobJacket->note !== $plainPostedNote) {
            $jobJacketActivitiesT->insert(array(
                'created_by' => $_SESSION['Login']['UserID'],
                'job_jacket_id' => $jobJacket->id,
                'department_id' => $jobJacket->department_id,
                'pod' => $jobJacket->pod,
                'assigned_user_id' => ($jobJacket->assigned_user_id) ? $jobJacket->assigned_user_id : new Zend_Db_Expr('NULL'),
                'rt_due' => ($jobJacket->rt_due) ? $jobJacket->rt_due : new Zend_Db_Expr('NULL'),
                'proof_due' => ($jobJacket->proof_due) ? $jobJacket->proof_due : new Zend_Db_Expr('NULL'),
                'image_librarian_due' => ($jobJacket->image_librarian_due) ? $jobJacket->image_librarian_due : new Zend_Db_Expr('NULL'),
                'data_due' => ($jobJacket->data_due) ? $jobJacket->data_due : new Zend_Db_Expr('NULL'),
                'vds_due' => ($jobJacket->vds_due) ? $jobJacket->vds_due : new Zend_Db_Expr('NULL'),
                'secondary_department' => ($jobJacket->secondary_department) ? $jobJacket->secondary_department : new Zend_Db_Expr('NULL'),
                'correction_quantity' => ($jobJacket->correction_quantity) ? $jobJacket->correction_quantity : new Zend_Db_Expr('NULL'),
                'note' => $plainPostedNote,
                'note_vds_qc' => $plainPostedNoteVDS,
                'operation' => 'note_normal',
            ));
        }

        if ($jobJacket->note_vds_qc !== $plainPostedNoteVDS) {
            $jobJacketActivitiesT->insert(array(
                'created_by' => $_SESSION['Login']['UserID'],
                'job_jacket_id' => $jobJacket->id,
                'department_id' => $jobJacket->department_id,
                'assigned_user_id' => ($jobJacket->assigned_user_id) ? $jobJacket->assigned_user_id : new Zend_Db_Expr('NULL'),
                'rt_due' => ($jobJacket->rt_due) ? $jobJacket->rt_due : new Zend_Db_Expr('NULL'),
                'proof_due' => ($jobJacket->proof_due) ? $jobJacket->proof_due : new Zend_Db_Expr('NULL'),
                'image_librarian_due' => ($jobJacket->image_librarian_due) ? $jobJacket->image_librarian_due : new Zend_Db_Expr('NULL'),
                'data_due' => ($jobJacket->data_due) ? $jobJacket->data_due : new Zend_Db_Expr('NULL'),
                'vds_due' => ($jobJacket->vds_due) ? $jobJacket->vds_due : new Zend_Db_Expr('NULL'),
                'secondary_department' => ($jobJacket->secondary_department) ? $jobJacket->secondary_department : new Zend_Db_Expr('NULL'),
                'correction_quantity' => ($jobJacket->correction_quantity) ? $jobJacket->correction_quantity : new Zend_Db_Expr('NULL'),
                'note' => $plainPostedNote,
                'note_vds_qc' => $plainPostedNoteVDS,
                'pod' => $jobJacket->pod,
                'operation' => 'note_vds',
            ));
        }

        if ($newDepartmentId != $jobJacket->department_id) {
            $jobJacketActivitiesT->insert(array(
                'created_by' => $_SESSION['Login']['UserID'],
                'job_jacket_id' => $jobJacket->id,
                'department_id' => $newDepartmentId,
                'assigned_user_id' => ($jobJacket->assigned_user_id) ? $jobJacket->assigned_user_id : new Zend_Db_Expr('NULL'),
                'rt_due' => ($jobJacket->rt_due) ? $jobJacket->rt_due : new Zend_Db_Expr('NULL'),
                'proof_due' => ($jobJacket->proof_due) ? $jobJacket->proof_due : new Zend_Db_Expr('NULL'),
                'image_librarian_due' => ($jobJacket->image_librarian_due) ? $jobJacket->image_librarian_due : new Zend_Db_Expr('NULL'),
                'data_due' => ($jobJacket->data_due) ? $jobJacket->data_due : new Zend_Db_Expr('NULL'),
                'vds_due' => ($jobJacket->vds_due) ? $jobJacket->vds_due : new Zend_Db_Expr('NULL'),
                'secondary_department' => ($jobJacket->secondary_department) ? $jobJacket->secondary_department : new Zend_Db_Expr('NULL'),
                'correction_quantity' => ($jobJacket->correction_quantity) ? $jobJacket->correction_quantity : new Zend_Db_Expr('NULL'),
                'note' => $note,
                'note_vds_qc' => $noteVdsQc,
                'previous_value' => ($jobJacket->department_id) ? $jobJacket->department_id : new Zend_Db_Expr('NULL'),
                'pod' => $jobJacket->pod,
                'operation' => 'move',
            ));

            if ($jobJacket->department_id) {
                $oldDepartment = $jobJacket->department();

                if ($oldDepartment) {
                    if ($oldDepartment->name === 'Production') {
                        movedOutOfProduction($jobJacket);
                    }

                    if ($oldDepartment->name !== 'CTP' && ($newDepartment && $newDepartment->name === 'CTP')) {
                        movedIntoCTP($jobJacket);
                    }
                }
            } else {
                if ($newDepartment && $newDepartment->name === 'CTP') {
                    movedIntoCTP($jobJacket);
                }
            }

            $addLocTDSNote = true;
        }

        if ($newLocationId != $jobJacket->location_id) {
            $jobJacketActivitiesT->insert(array(
                'created_by' => $_SESSION['Login']['UserID'],
                'job_jacket_id' => $jobJacket->id,
                'department_id' => ($jobJacket->department_id) ? $jobJacket->department_id : new Zend_Db_Expr('NULL'),
                'location_id' => $newLocationId,
                'assigned_user_id' => ($jobJacket->assigned_user_id) ? $jobJacket->assigned_user_id : new Zend_Db_Expr('NULL'),
                'rt_due' => ($jobJacket->rt_due) ? $jobJacket->rt_due : new Zend_Db_Expr('NULL'),
                'proof_due' => ($jobJacket->proof_due) ? $jobJacket->proof_due : new Zend_Db_Expr('NULL'),
                'image_librarian_due' => ($jobJacket->image_librarian_due) ? $jobJacket->image_librarian_due : new Zend_Db_Expr('NULL'),
                'data_due' => ($jobJacket->data_due) ? $jobJacket->data_due : new Zend_Db_Expr('NULL'),
                'vds_due' => ($jobJacket->vds_due) ? $jobJacket->vds_due : new Zend_Db_Expr('NULL'),
                'secondary_department' => ($jobJacket->secondary_department) ? $jobJacket->secondary_department : new Zend_Db_Expr('NULL'),
                'correction_quantity' => ($jobJacket->correction_quantity) ? $jobJacket->correction_quantity : new Zend_Db_Expr('NULL'),
                'note' => $note,
                'note_vds_qc' => $noteVdsQc,
                'previous_value' => ($jobJacket->location_id) ? $jobJacket->location_id : new Zend_Db_Expr('NULL'),
                'pod' => $jobJacket->pod,
                'operation' => 'locate',
            ));

            $addLocTDSNote = true;
        }

        $createNewAssignActivity = ($newAssignedUserId != $jobJacket->assigned_user_id);
        $createNewSecondaryDeptActivity = ($newSecondaryDepartment != $jobJacket->secondary_department);

        if ($createNewSecondaryDeptActivity && !empty($newSecondaryDepartment)) {
            $createNewAssignActivity = false;
        }

        if ($createNewAssignActivity && !empty($newAssignedUserId)) {
            $createNewSecondaryDeptActivity = false;
        }

        if ($createNewSecondaryDeptActivity) {
            $jobJacketActivitiesT->insert(array(
                'created_by' => $_SESSION['Login']['UserID'],
                'job_jacket_id' => $jobJacket->id,
                'department_id' => $jobJacket->department_id,
                'assigned_user_id' => ($jobJacket->assigned_user_id) ? $jobJacket->assigned_user_id : new Zend_Db_Expr('NULL'),
                'rt_due' => ($jobJacket->rt_due) ? $jobJacket->rt_due : new Zend_Db_Expr('NULL'),
                'proof_due' => ($jobJacket->proof_due) ? $jobJacket->proof_due : new Zend_Db_Expr('NULL'),
                'image_librarian_due' => ($jobJacket->image_librarian_due) ? $jobJacket->image_librarian_due : new Zend_Db_Expr('NULL'),
                'data_due' => ($jobJacket->data_due) ? $jobJacket->data_due : new Zend_Db_Expr('NULL'),
                'vds_due' => ($jobJacket->vds_due) ? $jobJacket->vds_due : new Zend_Db_Expr('NULL'),
                'note' => $note,
                'note_vds_qc' => $noteVdsQc,
                'operation' => 'secondary_department',
                'secondary_department' => ($newSecondaryDepartment) ? $newSecondaryDepartment : new Zend_Db_Expr('NULL'),
                'correction_quantity' => ($jobJacket->correction_quantity) ? $jobJacket->correction_quantity : new Zend_Db_Expr('NULL'),
                'pod' => $jobJacket->pod,
            ));

            if ($newDepartment
                    && $newSecondaryDepartment
                    && !SecondaryDepartmentHelper::departmentHasSecondary($newDepartment->name, $newSecondaryDepartment)) {
                throw new Exception("Secondary department {$newSecondaryDepartment} not found in {$newDepartment->name}.");
            }
        }

        if ($createNewAssignActivity) {
            $jobJacketActivitiesT->insert(array(
                'created_by' => $_SESSION['Login']['UserID'],
                'job_jacket_id' => $jobJacket->id,
                'department_id' => $jobJacket->department_id,
                'assigned_user_id' => ($newAssignedUserId) ? $newAssignedUserId : new Zend_Db_Expr('NULL'),
                'rt_due' => ($jobJacket->rt_due) ? $jobJacket->rt_due : new Zend_Db_Expr('NULL'),
                'proof_due' => ($jobJacket->proof_due) ? $jobJacket->proof_due : new Zend_Db_Expr('NULL'),
                'image_librarian_due' => ($jobJacket->image_librarian_due) ? $jobJacket->image_librarian_due : new Zend_Db_Expr('NULL'),
                'data_due' => ($jobJacket->data_due) ? $jobJacket->data_due : new Zend_Db_Expr('NULL'),
                'vds_due' => ($jobJacket->vds_due) ? $jobJacket->vds_due : new Zend_Db_Expr('NULL'),
                'secondary_department' => ($jobJacket->secondary_department) ? $jobJacket->secondary_department : new Zend_Db_Expr('NULL'),
                'correction_quantity' => ($jobJacket->correction_quantity) ? $jobJacket->correction_quantity : new Zend_Db_Expr('NULL'),
                'note' => $note,
                'note_vds_qc' => $noteVdsQc,
                'previous_value' => ($jobJacket->assigned_user_id) ? $jobJacket->assigned_user_id : new Zend_Db_Expr('NULL'),
                'pod' => $jobJacket->pod,
                'operation' => 'assign',
            ));

            $addLocTDSNote = true;
        }

        if ($newOnHold != $jobJacket->is_on_hold) {
            $holdOp = 'unhold';

            if ($newOnHold) {
                $holdOp = 'hold';
                $jobJacket->hold_added_at = date('Y-m-d H:i:s');
                $sendHoldEmail = true;
            }

            $jobJacketActivitiesT->insert(array(
                'created_by' => $_SESSION['Login']['UserID'],
                'job_jacket_id' => $jobJacket->id,
                'department_id' => $jobJacket->department_id,
                'assigned_user_id' => ($jobJacket->assigned_user_id) ? $jobJacket->assigned_user_id : new Zend_Db_Expr('NULL'),
                'rt_due' => ($jobJacket->rt_due) ? $jobJacket->rt_due : new Zend_Db_Expr('NULL'),
                'proof_due' => ($jobJacket->proof_due) ? $jobJacket->proof_due : new Zend_Db_Expr('NULL'),
                'image_librarian_due' => ($jobJacket->image_librarian_due) ? $jobJacket->image_librarian_due : new Zend_Db_Expr('NULL'),
                'data_due' => ($jobJacket->data_due) ? $jobJacket->data_due : new Zend_Db_Expr('NULL'),
                'vds_due' => ($jobJacket->vds_due) ? $jobJacket->vds_due : new Zend_Db_Expr('NULL'),
                'secondary_department' => ($jobJacket->secondary_department) ? $jobJacket->secondary_department : new Zend_Db_Expr('NULL'),
                'correction_quantity' => ($jobJacket->correction_quantity) ? $jobJacket->correction_quantity : new Zend_Db_Expr('NULL'),
                'note' => $note,
                'note_vds_qc' => $noteVdsQc,
                'pod' => $jobJacket->pod,
                'operation' => $holdOp,
            ));

            $addHoldTDSNote = true;
        }

        if ($newCustomHoldReason !== $jobJacket->custom_hold_reason) {
            $addHoldTDSNote = true;
        }

        if ($allowedToUpdateProofDue) {
            if ($newRTDue != $jobJacket->rt_due) {
                $jobJacketActivitiesT->insert(array(
                    'created_by' => $_SESSION['Login']['UserID'],
                    'job_jacket_id' => $jobJacket->id,
                    'department_id' => $jobJacket->department_id,
                    'assigned_user_id' => ($jobJacket->assigned_user_id) ? $jobJacket->assigned_user_id : new Zend_Db_Expr('NULL'),
                    'secondary_department' => ($jobJacket->secondary_department) ? $jobJacket->secondary_department : new Zend_Db_Expr('NULL'),
                    'correction_quantity' => ($jobJacket->correction_quantity) ? $jobJacket->correction_quantity : new Zend_Db_Expr('NULL'),
                    'note' => $note,
                    'note_vds_qc' => $noteVdsQc,
                    'rt_due' => ($newRTDue) ? $newRTDue : new Zend_Db_Expr('NULL'),
                    'proof_due' => ($jobJacket->proof_due) ? $jobJacket->proof_due : new Zend_Db_Expr('NULL'),
                    'image_librarian_due' => ($jobJacket->image_librarian_due) ? $jobJacket->image_librarian_due : new Zend_Db_Expr('NULL'),
                    'data_due' => ($jobJacket->data_due) ? $jobJacket->data_due : new Zend_Db_Expr('NULL'),
                    'vds_due' => ($jobJacket->vds_due) ? $jobJacket->vds_due : new Zend_Db_Expr('NULL'),
                    'pod' => $jobJacket->pod,
                    'operation' => 'rt change',
                ));

                $fourAllDateChanged = true;
            }

            if ($newImageLibrarianDue != $jobJacket->image_librarian_due) {
                $jobJacketActivitiesT->insert(array(
                    'created_by' => $_SESSION['Login']['UserID'],
                    'job_jacket_id' => $jobJacket->id,
                    'department_id' => $jobJacket->department_id,
                    'assigned_user_id' => ($jobJacket->assigned_user_id) ? $jobJacket->assigned_user_id : new Zend_Db_Expr('NULL'),
                    'secondary_department' => ($jobJacket->secondary_department) ? $jobJacket->secondary_department : new Zend_Db_Expr('NULL'),
                    'correction_quantity' => ($jobJacket->correction_quantity) ? $jobJacket->correction_quantity : new Zend_Db_Expr('NULL'),
                    'note' => $note,
                    'note_vds_qc' => $noteVdsQc,
                    'image_librarian_due' => ($newImageLibrarianDue) ? $newImageLibrarianDue : new Zend_Db_Expr('NULL'),
                    'rt_due' => ($jobJacket->rt_due) ? $jobJacket->rt_due : new Zend_Db_Expr('NULL'),
                    'proof_due' => ($jobJacket->proof_due) ? $jobJacket->proof_due : new Zend_Db_Expr('NULL'),
                    'data_due' => ($jobJacket->data_due) ? $jobJacket->data_due : new Zend_Db_Expr('NULL'),
                    'vds_due' => ($jobJacket->vds_due) ? $jobJacket->vds_due : new Zend_Db_Expr('NULL'),
                    'pod' => $jobJacket->pod,
                    'operation' => 'image_librarian_due',
                ));
            }

            if ($newDataDue != $jobJacket->data_due) {
                $jobJacketActivitiesT->insert(array(
                    'created_by' => $_SESSION['Login']['UserID'],
                    'job_jacket_id' => $jobJacket->id,
                    'department_id' => $jobJacket->department_id,
                    'assigned_user_id' => ($jobJacket->assigned_user_id) ? $jobJacket->assigned_user_id : new Zend_Db_Expr('NULL'),
                    'secondary_department' => ($jobJacket->secondary_department) ? $jobJacket->secondary_department : new Zend_Db_Expr('NULL'),
                    'correction_quantity' => ($jobJacket->correction_quantity) ? $jobJacket->correction_quantity : new Zend_Db_Expr('NULL'),
                    'note' => $note,
                    'note_vds_qc' => $noteVdsQc,
                    'data_due' => ($newDataDue) ? $newDataDue : new Zend_Db_Expr('NULL'),
                    'rt_due' => ($jobJacket->rt_due) ? $jobJacket->rt_due : new Zend_Db_Expr('NULL'),
                    'proof_due' => ($jobJacket->proof_due) ? $jobJacket->proof_due : new Zend_Db_Expr('NULL'),
                    'image_librarian_due' => ($jobJacket->image_librarian_due) ? $jobJacket->image_librarian_due : new Zend_Db_Expr('NULL'),
                    'vds_due' => ($jobJacket->vds_due) ? $jobJacket->vds_due : new Zend_Db_Expr('NULL'),
                    'pod' => $jobJacket->pod,
                    'operation' => 'data_due',
                ));
            }

            if ($newVDSDue != $jobJacket->vds_due) {
                $jobJacketActivitiesT->insert(array(
                    'created_by' => $_SESSION['Login']['UserID'],
                    'job_jacket_id' => $jobJacket->id,
                    'department_id' => $jobJacket->department_id,
                    'assigned_user_id' => ($jobJacket->assigned_user_id) ? $jobJacket->assigned_user_id : new Zend_Db_Expr('NULL'),
                    'secondary_department' => ($jobJacket->secondary_department) ? $jobJacket->secondary_department : new Zend_Db_Expr('NULL'),
                    'correction_quantity' => ($jobJacket->correction_quantity) ? $jobJacket->correction_quantity : new Zend_Db_Expr('NULL'),
                    'note' => $note,
                    'note_vds_qc' => $noteVdsQc,
                    'vds_due' => ($newVDSDue) ? $newVDSDue : new Zend_Db_Expr('NULL'),
                    'rt_due' => ($jobJacket->rt_due) ? $jobJacket->rt_due : new Zend_Db_Expr('NULL'),
                    'proof_due' => ($jobJacket->proof_due) ? $jobJacket->proof_due : new Zend_Db_Expr('NULL'),
                    'image_librarian_due' => ($jobJacket->image_librarian_due) ? $jobJacket->image_librarian_due : new Zend_Db_Expr('NULL'),
                    'data_due' => ($jobJacket->data_due) ? $jobJacket->data_due : new Zend_Db_Expr('NULL'),
                    'pod' => $jobJacket->pod,
                    'operation' => 'vds change',
                ));
            }

            if ($newProofDue != $jobJacket->proof_due) {
                $jobJacketActivitiesT->insert(array(
                    'created_by' => $_SESSION['Login']['UserID'],
                    'job_jacket_id' => $jobJacket->id,
                    'department_id' => $jobJacket->department_id,
                    'assigned_user_id' => ($jobJacket->assigned_user_id) ? $jobJacket->assigned_user_id : new Zend_Db_Expr('NULL'),
                    'secondary_department' => ($jobJacket->secondary_department) ? $jobJacket->secondary_department : new Zend_Db_Expr('NULL'),
                    'correction_quantity' => ($jobJacket->correction_quantity) ? $jobJacket->correction_quantity : new Zend_Db_Expr('NULL'),
                    'note' => $note,
                    'note_vds_qc' => $noteVdsQc,
                    'rt_due' => ($jobJacket->rt_due) ? $jobJacket->rt_due : new Zend_Db_Expr('NULL'),
                    'image_librarian_due' => ($jobJacket->image_librarian_due) ? $jobJacket->image_librarian_due : new Zend_Db_Expr('NULL'),
                    'data_due' => ($jobJacket->data_due) ? $jobJacket->data_due : new Zend_Db_Expr('NULL'),
                    'vds_due' => ($jobJacket->vds_due) ? $jobJacket->vds_due : new Zend_Db_Expr('NULL'),
                    'proof_due' => ($newProofDue) ? $newProofDue : new Zend_Db_Expr('NULL'),
                    'pod' => $jobJacket->pod,
                    'operation' => 'r1_proofs_due',
                ));

                $addRefreshQueueEntry = true;
            }
        }

        if ($newRush !== null) {
            if ($newRush != $jobJacket->is_rush) {
                $addLocTDSNote = true;

                $jobJacketActivitiesT->insert(array(
                    'created_by' => $_SESSION['Login']['UserID'],
                    'job_jacket_id' => $jobJacket->id,
                    'department_id' => $jobJacket->department_id,
                    'assigned_user_id' => ($jobJacket->assigned_user_id) ? $jobJacket->assigned_user_id : new Zend_Db_Expr('NULL'),
                    'secondary_department' => ($jobJacket->secondary_department) ? $jobJacket->secondary_department : new Zend_Db_Expr('NULL'),
                    'correction_quantity' => ($jobJacket->correction_quantity) ? $jobJacket->correction_quantity : new Zend_Db_Expr('NULL'),
                    'note' => $note,
                    'note_vds_qc' => $noteVdsQc,
                    'rt_due' => ($jobJacket->rt_due) ? $jobJacket->rt_due : new Zend_Db_Expr('NULL'),
                    'proof_due' => ($jobJacket->proof_due) ? $jobJacket->proof_due : new Zend_Db_Expr('NULL'),
                    'image_librarian_due' => ($jobJacket->image_librarian_due) ? $jobJacket->image_librarian_due : new Zend_Db_Expr('NULL'),
                    'data_due' => ($jobJacket->data_due) ? $jobJacket->data_due : new Zend_Db_Expr('NULL'),
                    'vds_due' => ($jobJacket->vds_due) ? $jobJacket->vds_due : new Zend_Db_Expr('NULL'),
                    'is_rush' => $newRush,
                    'pod' => $jobJacket->pod,
                    'operation' => 'rush',
                ));
            }

            $jobJacket->is_rush = $newRush;
        }

        if ((int)$newOca !== (int)$jobJacket->is_oca) {
            $addRefreshQueueEntry = true;
        }

        $jobJacket->department_id = $newDepartmentId;
        $jobJacket->location_id = $newLocationId;
        $jobJacket->assigned_user_id = ($newAssignedUserId) ? $newAssignedUserId : new Zend_Db_Expr('NULL');
        $jobJacket->note = $note;
        $jobJacket->note_vds_qc = $noteVdsQc;
        $jobJacket->is_on_hold = $newOnHold;
        $jobJacket->is_oca = $newOca;
        $jobJacket->secondary_department = ($newSecondaryDepartment) ? $newSecondaryDepartment : new Zend_Db_Expr('NULL');
        $jobJacket->custom_hold_reason = $newCustomHoldReason;

        if ($allowedToUpdateProofDue) {
            $jobJacket->rt_due = ($newRTDue) ? $newRTDue : new Zend_Db_Expr('NULL');
            $jobJacket->image_librarian_due = ($newImageLibrarianDue) ? $newImageLibrarianDue : new Zend_Db_Expr('NULL');
            $jobJacket->data_due = ($newDataDue) ? $newDataDue : new Zend_Db_Expr('NULL');
            $jobJacket->vds_due = ($newVDSDue) ? $newVDSDue : new Zend_Db_Expr('NULL');

            if ($jobJacket->proof_due != $newProofDue) {
                $sendProofDueChangedEmail = $jobJacket->proof_due;
            }

            $jobJacket->proof_due = ($newProofDue) ? $newProofDue : new Zend_Db_Expr('NULL');
        }

        $jobJacket->save();

        if ($addLocTDSNote) {
            $jobJacket->createJobJacketLocTDSNote($User);
        }

        if (count($holdTypesToAdd)) {
            $jobJacket->addHoldTypes($holdTypesToAdd, $User);
        } else if ($addHoldTDSNote || count($jobJacket->getHoldReasonTypeIds())) {
            $jobJacket->deleteHoldReasons();
            $jobJacket->createJobJacketHoldTDSNote($User);
        }

        if ($addRefreshQueueEntry) {
            $jobJacket->createDashboardRefreshQueueEntry();
        }

        if ($sendHoldEmail) {
            $jobJacket->sendHoldEmail($User);
        }

        if ($sendProofDueChangedEmail !== false) {
            $jobJacket->sendProofDueChangedEmail($User, $sendProofDueChangedEmail);
        }

        if ($fourAllDateChanged && $project->dam_system === '4ALL') {
            $erqDateChange = new ERQFourAllJobJacketDate($jobJacket, $User->username);
            $erqDateChange->createRequest();
        }

        if ($UserAssignees) {
            //Send Email to user
            $paceJobPart = $jobJacket->paceJobPart();

            $res = mysql_query("SELECT * FROM message_preferences WHERE user_id='{$UserAssignees->id}' LIMIT 1");

            if (mysql_num_rows($res) > 0) {
                $preference = mysql_fetch_assoc($res);
            }

            $departmentsE = new Departments();
            $departmente = $departmentsE->fetchById($newDepartmentId);

            if ($preference['assigned_me_jobjacket'] == 1 && $UserAssignees->id != $_SESSION['Login']['UserID'] && $UserAssignees->username !== $assignee->username) {
                $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
                Zend_Mail::setDefaultTransport($transport);

                $mail = new Zend_Mail();

                $rtdue = ($jobJacket->rt_due) ? date('m/d/Y', strtotime($jobJacket->rt_due)) : "";
                $is_rush = (JobJacketRushEnum::shouldFlagRush($jobJacket->is_rush)) ? '(**' . JobJacketRushEnum::description($jobJacket->is_rush) . '**)' : '';

                if (empty($is_rush)) {
                    $is_rush = (JobJacketRushEnum::shouldFlagDeprioritized($jobJacket->is_rush)) ? '(--' . JobJacketRushEnum::description($jobJacket->is_rush) . '--)' : '';
                }

                $is_oca = ($jobJacket->is_oca) ? '(**OCA**)' : '';

                if (TCF_APP_ENV === 'DEV') {
                    $mail->addTo("krio@collectfanatics.com", "Kevin Rio DEV");
                } else {
                    $mail->addTo("{$UserAssignees->email}", "{$UserAssignees->first_name} {$UserAssignees->last_name}");
                }

                $mail->setFrom("Tcf.messaging@rex3.com", "TCF");

                $mail->setSubject($is_rush . " JJ Assigned:" . $project->code . " RT:DUE: " . $rtdue . " " . $is_oca);

                $subsetBoard = "Subset";
                if ($paceJobPart->board_number != 0) {
                    $subsetBoard = "Board";
                }

                $mail->setBodyHtml("You have a new Jobjacket assigned to you or it was modified.<br><br><b style='color:red; font-weight:18;'>" . $is_rush . "{$is_oca}</b><br><b>Project: </b>" . $project->code . "<br><b>" . $subsetBoard . ": </b>" . $paceJobPart->getGroupName() . "<br><b>Department: </b>" . trim($departmente->name . " " . $jobJacket->locationName()) . "<br><b>Part: </b>" . $paceJobPart->job_part . "<br><b>PC: </b>" . $projectCoordinator->getFirstInitialLastName());

                try {
                    $mail->send();
                } catch (Exception $e) {
                    error_log($e);
                    $notT = new Notifications();
                    $notT->createFromZendMail($mail);
                }
            }
        }

        $adapter->commit();
    } catch (Exception $e) {
        $adapter->rollback();
        error_log($e);
        die("There was an error saving job jacket.");
    }

    header("Location: edit.php?id={$jobJacket->id}");
    exit();
} else if (!empty($_POST['ArchiveJacket'])) {
    $adapter = $jobJacketsT->getAdapter();
    $adapter->beginTransaction();

    try {
        $jobJacket->archive($_SESSION['Login']['UserID']);
        $adapter->commit();
    } catch (Exception $e) {
        $adapter->rollback();
        error_log($e);
        die("There was an error saving job jacket during archival.");
    }

    header("Location: edit.php?id={$jobJacket->id}");
    exit();
} else if (!empty($_POST['UnarchiveJacket'])) {
    $adapter = $jobJacketsT->getAdapter();
    $adapter->beginTransaction();

    try {
        $jobJacket->is_archived = 0;
        $jobJacket->save();

        $jobJacketActivitiesT->insert(array(
            'created_by' => $_SESSION['Login']['UserID'],
            'job_jacket_id' => $jobJacket->id,
            'department_id' => $jobJacket->department_id,
            'assigned_user_id' => ($jobJacket->assigned_user_id) ? $jobJacket->assigned_user_id : new Zend_Db_Expr('NULL'),
            'correction_quantity' => ($jobJacket->correction_quantity) ? $jobJacket->correction_quantity : new Zend_Db_Expr('NULL'),
            'note' => ($jobJacket->note) ? $jobJacket->note : new Zend_Db_Expr('NULL'),
            'note_vds_qc' => ($jobJacket->note_vds_qc) ? $jobJacket->note_vds_qc : new Zend_Db_Expr('NULL'),
            'operation' => 'unarchive',
        ));

        $jobJacket->createDashboardRefreshQueueEntry();
        $adapter->commit();
    } catch (Exception $e) {
        $adapter->rollback();
        error_log($e);
        die("There was an error saving job jacket during restore.");
    }

    header("Location: edit.php?id={$jobJacket->id}");
    exit();
} else if (!empty($_POST['AddInternalHold'])) {
    $adapter = $jobJacketsT->getAdapter();
    $adapter->beginTransaction();

    try {
        $jobJacket->is_on_internal_hold = 1;
        $jobJacket->internal_hold_user_id = $User->id;
        $reason = trim($_POST['internal_hold_reason']);

        if (strlen($reason) >= 254) {
            $reason = trim(substr($reason, 0, 254));
        }

        $jobJacket->internal_hold_reason = $reason;
        $jobJacket->internal_hold_at = date("Y-m-d H:i:s");
        $jobJacket->save();
        $adapter->commit();
    } catch (Exception $e) {
        $adapter->rollback();
        error_log($e);
        die("There was an error adding internal hold.");
    }

    header("Location: edit.php?id={$jobJacket->id}");
    exit();
} else if (!empty($_POST['RemoveInternalHold'])) {
    $adapter = $jobJacketsT->getAdapter();
    $adapter->beginTransaction();

    try {
        $jobJacket->is_on_internal_hold = 0;
        $jobJacket->internal_hold_user_id = new Zend_Db_Expr('NULL');
        $jobJacket->internal_hold_reason = new Zend_Db_Expr('NULL');
        $jobJacket->internal_hold_at = new Zend_Db_Expr('NULL');
        $jobJacket->save();
        $adapter->commit();
    } catch (Exception $e) {
        $adapter->rollback();
        error_log($e);
        die("There was an error removing internal hold.");
    }

    header("Location: edit.php?id={$jobJacket->id}");
    exit();
}

$annotationCenterLink = $jobJacket->annotationCenterUrl();

if (QCCompleteCheck::$testersOnly) {
    $showQCCompletedButton = ($User->username === 'dnall' || $User->username === 'krio' || $User->username === 'fcisneros' || $User->username === 'etanelli');
} else {
    $showQCCompletedButton = ($jobJacket->department()->name === 'QC'
        && ($User->hasRole('System Administrator')
            || isUserInAssignmentChoicesKey($User->username, 'QC')
            || $User->username === 'fcisneros'
            || $User->username === 'etanelli'));
}

$holdTypesT = new JobJacketHoldTypes();
$allHoldTypes = $holdTypesT->fetchActive();
?>
    <!DOCTYPE html
            PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>Job Jacket: Edit</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" href="//cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
        <link rel="stylesheet" href="job_jackets.css"/>
        <link rel="stylesheet" href="edit.css"/>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content">
            <div class="jacket-page-header">
                <h5>
                    Edit Job Jacket
                    <a class="view-list" href="show.php?id=<?php echo $jobJacket->id; ?>">View</a>
                    <a class="view-list" href="index.php">Back to List</a>

                    <?php if ($showQCCompletedButton) { ?>
                        <button id="qc_completed">QC Completed</button>
                    <?php } ?>
                </h5>
            </div>
            <div>
                <table class="job-jacket-info-table">
                    <tbody>
                    <tr>
                        <?php
                        $paceJobPart = $jobJacket->paceJobPart();
                        ?>
                        <th>Project:</th>
                        <td><?php echo $project->code; ?></td>
                        <th><?php echo $jobJacket->getJobJacketTypeName(); ?>:</th>
                        <td><?php echo $paceJobPart->getGroupName(); ?></td>
                        <?php if ($paceJobPart->isBackedByPace()) { ?>
                            <th>Prep Ticket:</th>
                            <td>
                                <a target="_blank"
                                   href="prep-ticket.php?paceJobPartId=<?php echo $paceJobPart->id; ?>">View</a>
                            </td>
                        <?php } ?>
                    </tr>
                    <tr>
                        <th>Job #:</th>
                        <td><?php echo $jobJacket->paceJob()->job_number; ?></td>
                        <th>Part:</th>
                        <td><?php echo $paceJobPart->job_part; ?></td>
                        <?php if ($annotationCenterLink) { ?>
                            <th>Anno Center:</th>
                            <td>
                                <a target="_blank"
                                   href="<?php echo $annotationCenterLink; ?>">View</a>
                            </td>
                        <?php } ?>
                    </tr>
                    <tr>
                        <th>Side:</th>
                        <td><?php echo $jobJacket->card_panel_side; ?></td>
                        <th>PC:</th>
                        <td><?php if ($projectCoordinator) echo $projectCoordinator->getFirstInitialLastName(); ?></td>
                        <th>Assignee</th>
                        <td>
                            <?php
                            if ($assignee) {
                                echo $assignee->getFirstInitialLastName();
                            } else if ($jobJacket->secondary_department) {
                                echo $jobJacket->secondary_department;
                            }
                            ?>
                        </td>
                    </tr>
                    <tr>
                        <th>Department</th>
                        <td><?php echo $jobJacket->department()->name; ?></td>
                        <th>Location</th>
                        <td><?php echo $jobJacket->locationName(); ?></td>
                    </tr>
                    <tr>
                        <th>RT Due</th>
                        <td><?php if ($jobJacket->rt_due) echo date('m/d/Y', strtotime($jobJacket->rt_due)); ?></td>
                        <th>Img Librarian Due</th>
                        <td><?php if ($jobJacket->image_librarian_due) echo date('m/d/Y', strtotime($jobJacket->image_librarian_due)); ?></td>
                        <th>Data Due</th>
                        <td><?php if ($jobJacket->data_due) echo date('m/d/Y', strtotime($jobJacket->data_due)); ?></td>
                        <th>VDS Due</th>
                        <td><?php if ($jobJacket->vds_due) echo date('m/d/Y', strtotime($jobJacket->vds_due)); ?></td>
                        <th>Proof Due</th>
                        <td><?php if ($jobJacket->proof_due) echo date('m/d/Y', strtotime($jobJacket->proof_due)); ?></td>
                    </tr>
                    <tr>
                        <th>Archived:</th>
                        <td><?php echo ($jobJacket->is_archived) ? 'Yes' : 'No'; ?></td>
                        <th>On Hold:</th>
                        <td><?php $jobJacket->quickOutputJobJacketHoldInfo(); ?></td>
                        <th>Rush:</th>
                        <td><?php echo JobJacketRushEnum::description($jobJacket->is_rush); ?></td>
                        <th>OCA:</th>
                        <td><?php echo ($jobJacket->is_oca) ? 'Yes' : 'No'; ?></td>
                    </tr>
                    <tr>
                        <th>RT/PC Note</th>
                        <td><?php echo nl2br(htmlspecialchars($jobJacket->note)); ?></td>
                        <th>VDS/QC Note</th>
                        <td><?php echo nl2br(htmlspecialchars($jobJacket->note_vds_qc)); ?></td>
                    </tr>
                    </tbody>
                </table>
            </div>
            <div>
                <form action="edit.php?id=<?php echo $jobJacket->id; ?>" method="post" id="job_jacket_edit_form">
                    <div class="form-group">
                        <div style="float: left; <?php if (!$allowedToChangeLocation) {
                            echo "display: none;";
                        } ?>">
                            <label for="job_jacket_location_id">Location</label>

                            <select name="jobJacket[location_id]" id="job_jacket_location_id">
                                <?php foreach ($allLocations as $allLocation) { ?>
                                    <?php $sel = ($jobJacket->location_id === $allLocation->id) ? 'selected="selected"' : ''; ?>
                                    <option <?php echo $sel; ?>
                                            value="<?php echo $allLocation->id; ?>"><?php echo $allLocation->name; ?></option>
                                <?php } ?>
                            </select>
                        </div>

                        <div style="float: left; margin-left: 40px;">
                            <label for="job_jacket_department_id">Department</label>

                            <select name="jobJacket[department_id]" id="job_jacket_department_id">
                                <?php foreach ($allDepartments as $allDepartment) { ?>
                                    <?php $sel = ($jobJacket->department_id === $allDepartment->id) ? 'selected="selected"' : ''; ?>
                                    <option <?php echo $sel; ?>
                                            value="<?php echo $allDepartment->id; ?>"><?php echo $allDepartment->name; ?></option>
                                <?php } ?>
                            </select>
                        </div>

                        <div style="float: left; margin-left: 40px;">
                            <label for="job_jacket_is_rush">Rush</label>

                            <select name="jobJacket[is_rush]" id="job_jacket_is_rush" <?php if (!JobJacketRushEnum::canEditRush($User)) echo 'disabled="disabled"' ?>>
                                <?php
                                foreach (JobJacketRushEnum::statusInfo(false) as $jjRushEnumOpt => $jjRushStatusInfo) {
                                    $sel = ((int)$jobJacket->is_rush === (int)$jjRushEnumOpt) ? "selected='selected'" : "";

                                    if ($jjRushStatusInfo['is_topps_status'] === true
                                        && empty($sel)) {
                                        continue;
                                    }

                                    echo "<option {$sel} value='{$jjRushEnumOpt}'>" . $jjRushStatusInfo['abbr'] . "</option>";
                                }
                                ?>
                            </select>
                        </div>

                        <div style="float: left; margin-left: 40px;">
                            <label for="job_jacket_is_oca">OCA</label>

                            <input type="checkbox" name="jobJacket[is_oca]" id="job_jacket_is_oca"
                                   value="1" <?php if ($jobJacket->is_oca) echo 'checked="checked"'; ?> />
                        </div>

                        <?php if(trim($jobJacket->getJobJacketTypeName()) == 'Board'){ ?>
                        <div style="float: left; margin-left: 40px;">
                            <label for="job_jacket_is_partial_proof">Partial Proof</label>
                                <input type="hidden" name="subset_partial_proof" id="subset_partial_proof" value="<?php echo $jobJacket->partial_proof_subsets; ?>"/>
                            <details class=" <?php if($jobJacket->partial_proof_subsets == "") echo 'd-none'?> ">
                                <summary>Subsets</summary>
                                <ul class="subset_list">

                                            <li>
                                                <label><input type="checkbox" class="subset_proof_partial_all" name="subset_all" value="all"/>Select All</label>
                                            </li>
                                    <?php

                                        $_query = mysql_query("SELECT DISTINCT subsets.id AS id, subsets.name AS name
                                        FROM subsets
                                        INNER JOIN cards ON cards.subset_id = subsets.id
                                        INNER JOIN card_panels ON card_panels.card_id = cards.id
                                        INNER JOIN components ON components.id = subsets.component_id
                                        WHERE components.project_id = {$project["id"]}
                                        AND card_panels.board = {$paceJobPart->board_number}
                                        ORDER BY subsets.name
                                        ");

                                        if (mysql_num_rows($_query) > 0) {
                                            while ($row = mysql_fetch_assoc($_query)) { $subset_id = $subset_id.$row["id"].',';?>
                                                <li>
                                                    <label><input type="checkbox" class="subset_proof_partial" name="subset_<?php echo $row["id"]; ?>" value="<?php echo $row["id"]; ?>" <?php echo (strpos($jobJacket->partial_proof_subsets, $row["id"]) === false) ? '' : 'checked'; ?>/><?php echo $row["name"]; ?></label>
                                                </li>
                                            <?php }
                                        }
                                        ?>
                                </ul>
                            </details>


                        </div>

                        <div style="float: left; margin-left: 10px; margin-top: 5px;">

                            <label class="switch switch-flat">
                                <input class="switch-input" id="partial_proof" type="checkbox" <?php if($jobJacket->partial_proof_subsets != "") echo 'checked'?>/>
                                <span class="switch-label" data-on="On" data-off="Off"></span>
                                <span class="switch-handle"></span>
                            </label>
                        </div>
                        <?php } ?>
                    </div>

                    <div style="clear: both;"></div>

                    <div class="form-group">
                        <label for="job_jacket_assigned_user_id">Assignee</label>

                        <select name="jobJacket[assigned_user_id]" id="job_jacket_assigned_user_id">
                        </select>
                    </div>

                    <?php if ($allowedToUpdateProofDue) { ?>
                        <?php foreach ($inlineJJDateCols as $inlineJJDateCol) { ?>
                            <div class="form-group">
                                <label for="job_jacket_<?php echo $inlineJJDateCol; ?>"><?php echo ucwords(str_replace('_', ' ', $inlineJJDateCol)); ?></label>

                                <input type="text"
                                       id="job_jacket_<?php echo $inlineJJDateCol; ?>"
                                       name="jobJacket[<?php echo $inlineJJDateCol; ?>]"
                                       value="<?php if ($jobJacket->{$inlineJJDateCol}) echo $jobJacket->{$inlineJJDateCol}; ?>"/>
                            </div>
                        <?php } ?>

                        <div class="form-group">
                            <label for="job_jacket_proof_due">Proof Due</label>

                            <input type="text"
                                   id="job_jacket_proof_due"
                                   name="jobJacket[proof_due]"
                                   value="<?php if ($jobJacket->proof_due) echo $jobJacket->proof_due; ?>"/>
                        </div>
                    <?php } ?>

                    <div style="clear: both;"></div>

                    <div class="form-group">
                        <div style="float: left;">
                            <label for="job_jacket_is_on_hold">On Hold</label>

                            <input type="checkbox" name="jobJacket[is_on_hold]" id="job_jacket_is_on_hold"
                                   value="1" <?php if ($jobJacket->is_on_hold) echo 'checked="checked"'; ?> />
                        </div>

                        <div style="float: left; margin-left: 40px;">
                            <label>Hold Reasons</label>

                            <?php
                            foreach ($allHoldTypes as $allHoldType) {
                                $sel = ($jobJacket->is_on_hold && $jobJacket->hasHoldReasonTypeAssigned($allHoldType->id)) ? 'checked="checked"' : '';
                                echo "<div><input type='checkbox' name='jobJacket[hold_reason_types][]' class='hold-reason-types-chk' value='{$allHoldType->id}' {$sel}/>{$allHoldType->name}</div>";
                            }
                            ?>

                            <div>
                                <label>Custom Hold Reason</label>

                                <textarea rows="2" name="jobJacket[custom_hold_reason]"
                                          id="job_jacket_custom_hold_reason"
                                          cols="60"><?php echo $jobJacket->custom_hold_reason; ?></textarea>
                            </div>
                        </div>
                    </div>

                    <div style="clear: both;"></div>

                    <div class="form-group">
                        <label for="job_jacket_note">RT/PC Note (optional)</label>

                        <textarea name="jobJacket[note]" id="job_jacket_note" cols="60"
                                  rows="4"><?php echo $jobJacket->note; ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="job_jacket_note_vds_qc">VDS/QC Note (optional)</label>

                        <textarea name="jobJacket[note_vds_qc]" id="job_jacket_note_vds_qc" cols="60"
                                  rows="4"><?php echo $jobJacket->note_vds_qc; ?></textarea>
                    </div>

                    <div class="form-group">
                        <input type="submit" name="EditSubmit" value="Update Job Jacket">
                    </div>
                </form>
            </div>
            <div style="margin-top: 50px;">
                <h2>Archive Status</h2>

                <?php if ($jobJacket->is_archived) { ?>
                    <h5>This job jacket is <b>archived</b>.</h5>

                    <form action="edit.php?id=<?php echo $jobJacket->id; ?>" method="post"
                          onsubmit="return confirm('Do you really want to restore this job jacket?');">
                        <input type="submit" name="UnarchiveJacket" value="Click here to restore this job jacket."
                               class="archive-button"/>
                    </form>
                <?php } else { ?>
                    <h5>This job jacket is active (<b>NOT</b> archived).</h5>

                    <form action="edit.php?id=<?php echo $jobJacket->id; ?>" method="post"
                          onsubmit="return confirm('Do you really want to archive this job jacket?');">
                        <input type="submit" name="ArchiveJacket" value="Click here to archive this job jacket."
                               class="archive-button"/>
                    </form>
                <?php } ?>
            </div>
        </div>
    </div>
    <script type="text/javascript" src="assets/jquery-1.9.1.min.js"></script>
    <script src="//cdn.jsdelivr.net/npm/flatpickr"></script>
    <script type="text/javascript" src="../script/moment2.min.js"></script>
    <script type="text/javascript" src="user_assignment_input.js"></script>
    <script type="text/javascript">
        let $massAssignmentDepartmentId, $massAssignmentAssignedUserId, $jobJacketLocationId;
        let $qcCompletedButton;
        let jobJacketId = <?php echo $jobJacket->id; ?>;
        let qcCompleteTestersOnly = <?php echo json_encode(QCCompleteCheck::$testersOnly); ?>;
        let rexPCId = <?php if ($projectCoordinator) echo $projectCoordinator->id; else echo null; ?>

            $(document).ready(function () {
                var formHasChanges = false

                function eventInputChanged() {
                    formHasChanges = true
                }

                $massAssignmentDepartmentId = $('#job_jacket_department_id')
                $massAssignmentAssignedUserId = $('#job_jacket_assigned_user_id')
                $jobJacketLocationId = $('#job_jacket_location_id')
                $qcCompletedButton = $('button#qc_completed')

                $('#job_jacket_note').on('change', eventInputChanged)
                $('#job_jacket_note_vds_qc').on('change', eventInputChanged)
                $('#job_jacket_assigned_user_id').on('change', eventInputChanged)
                $('#job_jacket_department_id').on('change', eventInputChanged)

                $('#job_jacket_edit_form').on('submit', function () {
                    formHasChanges = false
                })

                $qcCompletedButton.on('click', function () {
                    $qcCompletedButton.prop('disabled', true)

                    $.post(
                        'qcCompleteButtonClick.php',
                        {
                            jobJacketId: jobJacketId,
                        },
                        function (res) {
                            $qcCompletedButton.prop('disabled', false)

                            if (!res || (res.hasOwnProperty('error') && res.error)) {
                                if (res.hasOwnProperty('error')) {
                                    alert(res.message)
                                } else {
                                    alert('Error during QC Complete check.')
                                }
                            } else {
                                alert(res.message)

                                if (!qcCompleteTestersOnly) {
                                    let qcVal = $massAssignmentDepartmentId.find('option[text="QC"]').val()
                                    $massAssignmentDepartmentId.val(qcVal)

                                    if (rexPCId) {
                                        $massAssignmentAssignedUserId.val(rexPCId)
                                    } else {
                                        $massAssignmentAssignedUserId.val('')
                                    }

                                    formHasChanges = false
                                    $('#job_jacket_edit_form').submit()
                                }
                            }
                        },
                        'json'
                    )
                })

                $(window).on('beforeunload', function (evt) {
                    if (formHasChanges) {
                        const warning = "Job jacket changes you made have not been saved."
                        evt.returnValue = warning
                        return warning
                    }
                })

                <?php if ($allowedToUpdateProofDue) { ?>
                let $jjInlineDt = null

                <?php foreach ($inlineJJDateCols as $inlineJJDateCol) { ?>
                $jjInlineDt = $('#job_jacket_<?php echo $inlineJJDateCol; ?>')

                if ($jjInlineDt && $jjInlineDt.length) {
                    $jjInlineDt.flatpickr({
                        altInput: true,
                        altFormat: "n/j/Y",
                        dateFormat: "Y-m-d",
                    })
                }
                <?php } ?>

                let $jjProofDue = $('#job_jacket_proof_due')

                $jjProofDue.flatpickr({
                    altInput: true,
                    altFormat: "n/j/Y",
                    dateFormat: "Y-m-d",
                })
                <?php } ?>

                $massAssignmentDepartmentId.change(function (e) {
                    e.preventDefault()
                    updateAssignmentSelects()
                })

                $jobJacketLocationId.change(function (e) {
                    e.preventDefault()
                    updateAssignmentSelects()
                })

                updateAssignmentSelects()

                $("#partial_proof").change(function() {
                    if( $('#partial_proof').is(':checked') ){
                        $('details').removeClass('d-none');
                        $('#subset_partial_proof').val('<?php echo $jobJacket->partial_proof_subsets; ?>');
                    }
                    else{
                        $('details').addClass('d-none');
                        $('#subset_partial_proof').val('');
                    }
                });

                $('.subset_list .subset_proof_partial').change(function() {
                    var partial = $('#subset_partial_proof').val();
                    if(this.checked) {
                        partial = partial+$(this).val()+',';
                    } else{
                        partial = partial.replace($(this).val()+',', "");
                    }
                    $('#subset_partial_proof').val(partial);

                    if ($(".subset_list .subset_proof_partial").length == $(".subset_list .subset_proof_partial:checked").length) {
                        $(".subset_list .subset_proof_partial_all").prop("checked", true);
                    } else {
                        $(".subset_list .subset_proof_partial_all").prop("checked", false);
                    }

                });

                 // DEV
                $('.subset_list .subset_proof_partial_all').change(function() {
                    $(".subset_list .subset_proof_partial").prop("checked", this.checked);
                    if(this.checked === true){
                        $('#subset_partial_proof').val(<?php echo json_encode($subset_id) ?>);
                    }else if(this.checked === false){
                        $('#subset_partial_proof').val('');
                    }
                });

            })

        function updateAssignmentSelects() {
            let depName = $massAssignmentDepartmentId.find('option:selected').text()
            let locName = $jobJacketLocationId.find('option:selected').text()
            filterUsersAssignment(
                $massAssignmentAssignedUserId, depName, locName, 0, jobJacketId
            )
        }
    </script>
<?php include('../includes/footer.php'); ?>