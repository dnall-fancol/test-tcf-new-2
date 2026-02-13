<?php

require_once '../login/loginChecker.php';
require_once '../includes/class.JobJackets.php';
require_once 'events/movedOutOfProduction.php';
require_once 'events/movedIntoCTP.php';

$jobJacketsT = new JobJackets();
$departmentsT = new Departments();
$locationsT = new Locations();
$usersT = new Users();
$jobJacketActivitiesT = new JobJacketActivities();

function returnError($message)
{
    echo json_encode(array(
        'error' => true,
        'message' => $message,
    ));

    exit();
}

function resSuccess()
{
    echo json_encode(array(
        'error' => false
    ));

    exit();
}

if (empty($_POST['rowIds']) || !is_array($_POST['rowIds'])) {
    returnError("No rows provided.");
}

/**
 * @var User $User
 */

$departmentId = null;
$locationId = null;
$isRush = (isset($_POST['isRush'])) ? $_POST['isRush'] : null;
$department = null;
$location = null;
$pod = null;
$compositionComplexity = null;
$assignedUserId = null;
$assignedUser = null;
$assignedUserToNone = false;
$assignedUserToCXS = null;
$massAssignmentNote = null;
$massAssignmentNoteVdsQc = null;
$noteAddMethod = 'replace';
$allowedToUpdateProofDue = JobJacket::allowedToUpdateJJInlineDates($User);
$allowedToClearNote = false;
$clearVDSQCNote = false;
$clearRTPCNote = false;
$jobJackets = array();
$holdTypesToAdd = array();
$isOnHold = null;
$customHoldReason = '';

if (isset($_POST['isOnHold'])) {
    $isOnHoldPost = trim($_POST['isOnHold']);

    if ($isOnHoldPost !== '') {
        if ($isOnHoldPost === '1') {
            $isOnHold = 1;
        } else if ($isOnHoldPost === '0') {
            $isOnHold = 0;
        }
    }
}

if (isset($_POST['pod'])) {
    $podPost = trim($_POST['pod']);

    if ($podPost !== '') {
        $pod = (int)$podPost;
    }
}

if (isset($_POST['composition_complexity'])) {
    $compositionComplexityPost = (int)$_POST['composition_complexity'];

    if ($compositionComplexityPost) {
        $compositionComplexity = $compositionComplexityPost;
    }
}

foreach ($_POST['rowIds'] as $rowId) {
    $rowId = (int)$rowId;

    if ($rowId) {
        $jobJacket = $jobJacketsT->fetchById($rowId);

        if ($jobJacket) {
            $jobJackets[$jobJacket->id] = $jobJacket;
        } else {
            returnError("Job Jacket id {$rowId} could not be loaded.");
        }
    }
}

if (!count($jobJackets)) {
    returnError("No job jackets found to update.");
}

if ($User->hasRole('Rex Coordinator')
    || $User->hasRole('Prepress Supervisor')) {
    $allowedToClearNote = true;
}

if (!empty($_POST['note_add_method'])) {
    $noteAddMethod = $_POST['note_add_method'];
}

if (!empty($_POST['departmentId'])) {
    $departmentId = (int)$_POST['departmentId'];

    if ($departmentId) {
        $department = $departmentsT->fetchById($departmentId);

        if (!$department) {
            returnError("Department not found.");
        }
    }
}

if (!empty($_POST['locationId'])) {
    $locationId = (int)$_POST['locationId'];

    if ($locationId) {
        $location = $locationsT->fetchById($locationId);

        if (!$location) {
            returnError("Location not found.");
        }
    }
}

if ($isRush !== null
    && $isRush !== ''
    && $isRush !== 'no_change') {
    $isRush = (int)$isRush;

    if (!JobJacketRushEnum::isValidStatus($isRush)) {
        $isRush = null;
    }
} else {
    $isRush = null;
}

if ($allowedToClearNote) {
    if (isset($_POST['clearVDSQCNote'])) {
        $clearVDSQCNote = (bool)$_POST['clearVDSQCNote'];
    }

    if (isset($_POST['clearRTPCNote'])) {
        $clearRTPCNote = (bool)$_POST['clearRTPCNote'];
    }
}

if (!empty($_POST['assignedUserId'])) {
    if ($_POST['assignedUserId'] === 'none') {
        $assignedUserToNone = true;
    } else if (SecondaryDepartmentHelper::secondaryExists($_POST['assignedUserId'])) {
        $assignedUserToCXS = $_POST['assignedUserId'];

        if ($department
            && !SecondaryDepartmentHelper::departmentHasSecondary($department->name, $assignedUserToCXS)) {
            returnError("Secondary department {$assignedUserToCXS} not found in {$department->name}.");
        }
    } else {
        $assignedUserId = (int)$_POST['assignedUserId'];

        if ($assignedUserId) {
            $assignedUser = $usersT->fetchById($assignedUserId);

            if (!$assignedUser) {
                returnError("Assigned user not found.");
            }
        }
    }
}

if (!empty($_POST['note'])) {
    $massAssignmentNote = trim($_POST['note']);

    if (empty($massAssignmentNote)) {
        $massAssignmentNote = null;
    }
}

if (!empty($_POST['note_vds_qc'])) {
    $massAssignmentNoteVdsQc = trim($_POST['note_vds_qc']);

    if (empty($massAssignmentNoteVdsQc)) {
        $massAssignmentNoteVdsQc = null;
    }
}

function getInlineDateColValue($colName)
{
    $massAssignmentRTDue = null;

    if (!empty($_POST[$colName])) {
        $maRTDue = trim($_POST[$colName]);

        if (!empty($maRTDue)) {
            $maRTDueTime = strtotime($maRTDue);

            if ($maRTDueTime) {
                $massAssignmentRTDue = date('Y-m-d', $maRTDueTime);
            }
        }

        if (empty($massAssignmentRTDue)) {
            returnError("Date provided for {$colName} is not valid.");
        }
    }

    return $massAssignmentRTDue;
}

$setDatesIfEmpty = false;

if (!empty($_POST['set_dates_if_empty'])) {
    $setDatesIfEmpty = (bool)$_POST['set_dates_if_empty'];
}

$massAssignmentRTDue = getInlineDateColValue('rt_due');
$massAssignmentProofDue = getInlineDateColValue('proof_due');
$massAssignmentImageLibrarianDue = getInlineDateColValue('image_librarian_due');
$massAssignmentDataDue = getInlineDateColValue('data_due');
$massAssignmentVDSDue = getInlineDateColValue('vds_due');
$emptyDates = array();

if ($setDatesIfEmpty) {
    foreach (array('rt_due', 'proof_due', 'image_librarian_due', 'data_due', 'vds_due') as $dateColInl) {
        if (array_key_exists($dateColInl, $_POST) && $_POST[$dateColInl] === '') {
            $emptyDates[] = $dateColInl;
        }
    }
}

if (isset($_POST['custom_hold_reason'])) {
    $customHoldReason = trim($_POST['custom_hold_reason']);
}

if (isset($_POST['hold_reason_types'])
    && is_array($_POST['hold_reason_types'])
    && count($_POST['hold_reason_types'])) {
    $jobJacketHoldTypesT = new JobJacketHoldTypes();
    $newHoldReasonTypeIds = array();

    foreach ($_POST['hold_reason_types'] as $newHoldReasonTypeId) {
        $newHoldReasonTypeId = (int)$newHoldReasonTypeId;

        if ($newHoldReasonTypeId) {
            $newHoldReasonTypeIds[] = $newHoldReasonTypeId;
        }
    }

    $holdTypesToAdd = $jobJacketHoldTypesT->fetchAllByIds($newHoldReasonTypeIds);
}

foreach ($jobJackets as $jobJacket) {
    if ($compositionComplexity) {
        $jjType = $jobJacket->jobJacketType();

        if (!$jjType || $jjType->name !== 'Subset') {
            returnError('Composition complexity can only be set for subset job jackets.');
        }
    }
}

$adapter = $jobJacketsT->getAdapter();
$adapter->beginTransaction();

try {
    foreach ($jobJackets as $jobJacket) {
        $oldAssignedUserId = $jobJacket->assigned_user_id;
        $oldDepartmentId = $jobJacket->department_id;
        $oldLocationId = $jobJacket->location_id;
        $oldPod = $jobJacket->pod;
        $jjNote = $jobJacket->note;
        $jjNoteVdsQc = $jobJacket->note_vds_qc;
        $jjRTDue = $massAssignmentRTDue;
        $jjproofDue = $massAssignmentProofDue;
        $jjImageLibrarianDue = $massAssignmentImageLibrarianDue;
        $jjDataDue = $massAssignmentDataDue;
        $jjVDSDue = $massAssignmentVDSDue;
        $oldRTDue = $jobJacket->rt_due;
        $oldproofDue = $jobJacket->proof_due;
        $oldImageLibrarianDue = $jobJacket->image_librarian_due;
        $oldDataDue = $jobJacket->data_due;
        $oldVDSDue = $jobJacket->vds_due;
        $oldJjNote = $jjNote;
        $oldJjNoteVdsQc = $jjNoteVdsQc;
        $oldSecondaryDepartment = $jobJacket->secondary_department;
        $oldIsRush = $jobJacket->is_rush;
        $addLocTDSNote = false;
        $addHoldTDSNote = false;
        $sendHoldEmail = false;
        $sendProofDueChangedEmail = false;
        $fourAllDateChanged = false;

        if ($clearRTPCNote) {
            $jjNote = null;
        }

        if ($clearVDSQCNote) {
            $jjNoteVdsQc = null;
        }

        if ($massAssignmentNote) {
            if ($noteAddMethod === 'append') {
                $jjNote = trim($jjNote . "\n" . $massAssignmentNote);
            } else {
                $jjNote = $massAssignmentNote;
            }
        }

        if ($massAssignmentNoteVdsQc) {
            if ($noteAddMethod === 'append') {
                $jjNoteVdsQc = trim($jjNoteVdsQc . "\n" . $massAssignmentNoteVdsQc);
            } else {
                $jjNoteVdsQc = $massAssignmentNoteVdsQc;
            }
        }

        if ($oldJjNote !== $jjNote) {
            $jobJacketActivitiesT->insert(array(
                'created_by' => $_SESSION['Login']['UserID'],
                'job_jacket_id' => $jobJacket->id,
                'department_id' => ($oldDepartmentId) ? $oldDepartmentId : new Zend_Db_Expr('NULL'),
                'location_id' => ($oldLocationId) ? $oldLocationId : new Zend_Db_Expr('NULL'),
                'assigned_user_id' => ($oldAssignedUserId) ? $oldAssignedUserId : new Zend_Db_Expr('NULL'),
                'note' => ($jjNote) ? $jjNote : new Zend_Db_Expr('NULL'),
                'note_vds_qc' => ($jjNoteVdsQc) ? $jjNoteVdsQc : new Zend_Db_Expr('NULL'),
                'rt_due' => ($oldRTDue) ? $oldRTDue : new Zend_Db_Expr('NULL'),
                'proof_due' => ($oldproofDue) ? $oldproofDue : new Zend_Db_Expr('NULL'),
                'image_librarian_due' => ($oldImageLibrarianDue) ? $oldImageLibrarianDue : new Zend_Db_Expr('NULL'),
                'data_due' => ($oldDataDue) ? $oldDataDue : new Zend_Db_Expr('NULL'),
                'vds_due' => ($oldVDSDue) ? $oldVDSDue : new Zend_Db_Expr('NULL'),
                'secondary_department' => ($oldSecondaryDepartment) ? $oldSecondaryDepartment : new Zend_Db_Expr('NULL'),
                'correction_quantity' => ($jobJacket->correction_quantity) ? $jobJacket->correction_quantity : new Zend_Db_Expr('NULL'),
                'pod' => $oldPod,
                'operation' => 'note_normal',
            ));
        }

        if ($oldJjNoteVdsQc !== $jjNoteVdsQc) {
            $jobJacketActivitiesT->insert(array(
                'created_by' => $_SESSION['Login']['UserID'],
                'job_jacket_id' => $jobJacket->id,
                'department_id' => ($oldDepartmentId) ? $oldDepartmentId : new Zend_Db_Expr('NULL'),
                'location_id' => ($oldLocationId) ? $oldLocationId : new Zend_Db_Expr('NULL'),
                'assigned_user_id' => ($oldAssignedUserId) ? $oldAssignedUserId : new Zend_Db_Expr('NULL'),
                'note' => ($jjNote) ? $jjNote : new Zend_Db_Expr('NULL'),
                'note_vds_qc' => ($jjNoteVdsQc) ? $jjNoteVdsQc : new Zend_Db_Expr('NULL'),
                'rt_due' => ($oldRTDue) ? $oldRTDue : new Zend_Db_Expr('NULL'),
                'proof_due' => ($oldproofDue) ? $oldproofDue : new Zend_Db_Expr('NULL'),
                'image_librarian_due' => ($oldImageLibrarianDue) ? $oldImageLibrarianDue : new Zend_Db_Expr('NULL'),
                'data_due' => ($oldDataDue) ? $oldDataDue : new Zend_Db_Expr('NULL'),
                'vds_due' => ($oldVDSDue) ? $oldVDSDue : new Zend_Db_Expr('NULL'),
                'secondary_department' => ($oldSecondaryDepartment) ? $oldSecondaryDepartment : new Zend_Db_Expr('NULL'),
                'correction_quantity' => ($jobJacket->correction_quantity) ? $jobJacket->correction_quantity : new Zend_Db_Expr('NULL'),
                'pod' => $oldPod,
                'operation' => 'note_vds',
            ));
        }

        if (empty($jjNote)) {
            $jjNote = new Zend_Db_Expr('NULL');
        }

        if (empty($jjNoteVdsQc)) {
            $jjNoteVdsQc = new Zend_Db_Expr('NULL');
        }

        if ($department && $department->id != $jobJacket->department_id) {
            $jobJacketActivitiesT->insert(array(
                'created_by' => $_SESSION['Login']['UserID'],
                'job_jacket_id' => $jobJacket->id,
                'department_id' => $department->id,
                'assigned_user_id' => ($oldAssignedUserId) ? $oldAssignedUserId : new Zend_Db_Expr('NULL'),
                'note' => $jjNote,
                'note_vds_qc' => $jjNoteVdsQc,
                'rt_due' => ($oldRTDue) ? $oldRTDue : new Zend_Db_Expr('NULL'),
                'proof_due' => ($oldproofDue) ? $oldproofDue : new Zend_Db_Expr('NULL'),
                'image_librarian_due' => ($oldImageLibrarianDue) ? $oldImageLibrarianDue : new Zend_Db_Expr('NULL'),
                'data_due' => ($oldDataDue) ? $oldDataDue : new Zend_Db_Expr('NULL'),
                'vds_due' => ($oldVDSDue) ? $oldVDSDue : new Zend_Db_Expr('NULL'),
                'secondary_department' => ($oldSecondaryDepartment) ? $oldSecondaryDepartment : new Zend_Db_Expr('NULL'),
                'correction_quantity' => ($jobJacket->correction_quantity) ? $jobJacket->correction_quantity : new Zend_Db_Expr('NULL'),
                'previous_value' => ($jobJacket->department_id) ? $jobJacket->department_id : new Zend_Db_Expr('NULL'),
                'pod' => $oldPod,
                'operation' => 'move',
            ));

            if ($jobJacket->department_id) {
                $oldDepartment = $jobJacket->department();

                if ($oldDepartment) {
                    if ($oldDepartment->name === 'Production') {
                        movedOutOfProduction($jobJacket);
                    }

                    if ($oldDepartment->name !== 'CTP' && $department->name === 'CTP') {
                        movedIntoCTP($jobJacket);
                    }
                }
            } else {
                if ($department->name === 'CTP') {
                    movedIntoCTP($jobJacket);
                }
            }

            $jobJacket->department_id = $department->id;
            $addLocTDSNote = true;
        }

        if ($location && $location->id != $jobJacket->location_id) {
            $jobJacketActivitiesT->insert(array(
                'created_by' => $_SESSION['Login']['UserID'],
                'job_jacket_id' => $jobJacket->id,
                'location_id' => $location->id,
                'department_id' => ($oldDepartmentId) ? $oldDepartmentId : new Zend_Db_Expr('NULL'),
                'assigned_user_id' => ($oldAssignedUserId) ? $oldAssignedUserId : new Zend_Db_Expr('NULL'),
                'note' => $jjNote,
                'note_vds_qc' => $jjNoteVdsQc,
                'rt_due' => ($oldRTDue) ? $oldRTDue : new Zend_Db_Expr('NULL'),
                'proof_due' => ($oldproofDue) ? $oldproofDue : new Zend_Db_Expr('NULL'),
                'image_librarian_due' => ($oldImageLibrarianDue) ? $oldImageLibrarianDue : new Zend_Db_Expr('NULL'),
                'data_due' => ($oldDataDue) ? $oldDataDue : new Zend_Db_Expr('NULL'),
                'vds_due' => ($oldVDSDue) ? $oldVDSDue : new Zend_Db_Expr('NULL'),
                'secondary_department' => ($oldSecondaryDepartment) ? $oldSecondaryDepartment : new Zend_Db_Expr('NULL'),
                'correction_quantity' => ($jobJacket->correction_quantity) ? $jobJacket->correction_quantity : new Zend_Db_Expr('NULL'),
                'previous_value' => ($jobJacket->location_id) ? $jobJacket->location_id : new Zend_Db_Expr('NULL'),
                'pod' => $oldPod,
                'operation' => 'locate',
            ));

            $jobJacket->location_id = $location->id;
            $addLocTDSNote = true;
        }

        if ($assignedUser && $assignedUser->id != $jobJacket->assigned_user_id) {
            $jobJacketActivitiesT->insert(array(
                'created_by' => $_SESSION['Login']['UserID'],
                'job_jacket_id' => $jobJacket->id,
                'department_id' => ($oldDepartmentId) ? $oldDepartmentId : new Zend_Db_Expr('NULL'),
                'location_id' => ($oldLocationId) ? $oldLocationId : new Zend_Db_Expr('NULL'),
                'assigned_user_id' => $assignedUser->id,
                'note' => $jjNote,
                'note_vds_qc' => $jjNoteVdsQc,
                'rt_due' => ($oldRTDue) ? $oldRTDue : new Zend_Db_Expr('NULL'),
                'proof_due' => ($oldproofDue) ? $oldproofDue : new Zend_Db_Expr('NULL'),
                'image_librarian_due' => ($oldImageLibrarianDue) ? $oldImageLibrarianDue : new Zend_Db_Expr('NULL'),
                'data_due' => ($oldDataDue) ? $oldDataDue : new Zend_Db_Expr('NULL'),
                'vds_due' => ($oldVDSDue) ? $oldVDSDue : new Zend_Db_Expr('NULL'),
                'secondary_department' => ($oldSecondaryDepartment) ? $oldSecondaryDepartment : new Zend_Db_Expr('NULL'),
                'correction_quantity' => ($jobJacket->correction_quantity) ? $jobJacket->correction_quantity : new Zend_Db_Expr('NULL'),
                'pod' => $oldPod,
                'operation' => 'assign',
            ));

            $jobJacket->assigned_user_id = $assignedUser->id;
            $jobJacket->secondary_department = new Zend_Db_Expr('NULL');
            $addLocTDSNote = true;
        } else if ($assignedUserToNone) {
            $jobJacketActivitiesT->insert(array(
                'created_by' => $_SESSION['Login']['UserID'],
                'job_jacket_id' => $jobJacket->id,
                'department_id' => ($oldDepartmentId) ? $oldDepartmentId : new Zend_Db_Expr('NULL'),
                'location_id' => ($oldLocationId) ? $oldLocationId : new Zend_Db_Expr('NULL'),
                'assigned_user_id' => new Zend_Db_Expr('NULL'),
                'note' => $jjNote,
                'note_vds_qc' => $jjNoteVdsQc,
                'rt_due' => ($oldRTDue) ? $oldRTDue : new Zend_Db_Expr('NULL'),
                'proof_due' => ($oldproofDue) ? $oldproofDue : new Zend_Db_Expr('NULL'),
                'image_librarian_due' => ($oldImageLibrarianDue) ? $oldImageLibrarianDue : new Zend_Db_Expr('NULL'),
                'data_due' => ($oldDataDue) ? $oldDataDue : new Zend_Db_Expr('NULL'),
                'vds_due' => ($oldVDSDue) ? $oldVDSDue : new Zend_Db_Expr('NULL'),
                'secondary_department' => ($oldSecondaryDepartment) ? $oldSecondaryDepartment : new Zend_Db_Expr('NULL'),
                'correction_quantity' => ($jobJacket->correction_quantity) ? $jobJacket->correction_quantity : new Zend_Db_Expr('NULL'),
                'previous_value' => ($jobJacket->assigned_user_id) ? $jobJacket->assigned_user_id : new Zend_Db_Expr('NULL'),
                'pod' => $oldPod,
                'operation' => 'assign',
            ));

            $jobJacket->assigned_user_id = new Zend_Db_Expr('NULL');
            $jobJacket->secondary_department = new Zend_Db_Expr('NULL');
            $addLocTDSNote = true;
        } else if ($assignedUserToCXS) {
            $jobJacketActivitiesT->insert(array(
                'created_by' => $_SESSION['Login']['UserID'],
                'job_jacket_id' => $jobJacket->id,
                'department_id' => ($oldDepartmentId) ? $oldDepartmentId : new Zend_Db_Expr('NULL'),
                'location_id' => ($oldLocationId) ? $oldLocationId : new Zend_Db_Expr('NULL'),
                'assigned_user_id' => new Zend_Db_Expr('NULL'),
                'note' => $jjNote,
                'note_vds_qc' => $jjNoteVdsQc,
                'rt_due' => ($oldRTDue) ? $oldRTDue : new Zend_Db_Expr('NULL'),
                'proof_due' => ($oldproofDue) ? $oldproofDue : new Zend_Db_Expr('NULL'),
                'image_librarian_due' => ($oldImageLibrarianDue) ? $oldImageLibrarianDue : new Zend_Db_Expr('NULL'),
                'data_due' => ($oldDataDue) ? $oldDataDue : new Zend_Db_Expr('NULL'),
                'vds_due' => ($oldVDSDue) ? $oldVDSDue : new Zend_Db_Expr('NULL'),
                'operation' => 'secondary_department',
                'secondary_department' => $assignedUserToCXS,
                'correction_quantity' => ($jobJacket->correction_quantity) ? $jobJacket->correction_quantity : new Zend_Db_Expr('NULL'),
                'pod' => $oldPod,
            ));

            $jobJacket->secondary_department = $assignedUserToCXS;
            $jobJacket->assigned_user_id = new Zend_Db_Expr('NULL');
            $addLocTDSNote = true;
        }

        if ($allowedToUpdateProofDue) {
            if (($jjRTDue || ($setDatesIfEmpty && in_array('rt_due', $emptyDates, true))) && $jjRTDue != $oldRTDue) {
                $jobJacketActivitiesT->insert(array(
                    'created_by' => $_SESSION['Login']['UserID'],
                    'job_jacket_id' => $jobJacket->id,
                    'department_id' => ($oldDepartmentId) ? $oldDepartmentId : new Zend_Db_Expr('NULL'),
                    'location_id' => ($oldLocationId) ? $oldLocationId : new Zend_Db_Expr('NULL'),
                    'assigned_user_id' => ($jobJacket->assigned_user_id) ? $jobJacket->assigned_user_id : new Zend_Db_Expr('NULL'),
                    'secondary_department' => ($oldSecondaryDepartment) ? $oldSecondaryDepartment : new Zend_Db_Expr('NULL'),
                    'correction_quantity' => ($jobJacket->correction_quantity) ? $jobJacket->correction_quantity : new Zend_Db_Expr('NULL'),
                    'note' => $jjNote,
                    'note_vds_qc' => $jjNoteVdsQc,
                    'rt_due' => ($jjRTDue) ? $jjRTDue : new Zend_Db_Expr('NULL'),
                    'proof_due' => ($oldproofDue) ? $oldproofDue : new Zend_Db_Expr('NULL'),
                    'image_librarian_due' => ($oldImageLibrarianDue) ? $oldImageLibrarianDue : new Zend_Db_Expr('NULL'),
                    'data_due' => ($oldDataDue) ? $oldDataDue : new Zend_Db_Expr('NULL'),
                    'vds_due' => ($oldVDSDue) ? $oldVDSDue : new Zend_Db_Expr('NULL'),
                    'pod' => $oldPod,
                    'operation' => 'rt change',
                ));

                $jobJacket->rt_due = ($jjRTDue) ? $jjRTDue : new Zend_Db_Expr('NULL');
                $fourAllDateChanged = true;
            }

            if (($jjImageLibrarianDue || ($setDatesIfEmpty && in_array('image_librarian_due', $emptyDates, true))) && $jjImageLibrarianDue != $oldImageLibrarianDue) {
                $jobJacketActivitiesT->insert(array(
                    'created_by' => $_SESSION['Login']['UserID'],
                    'job_jacket_id' => $jobJacket->id,
                    'department_id' => ($oldDepartmentId) ? $oldDepartmentId : new Zend_Db_Expr('NULL'),
                    'location_id' => ($oldLocationId) ? $oldLocationId : new Zend_Db_Expr('NULL'),
                    'assigned_user_id' => ($jobJacket->assigned_user_id) ? $jobJacket->assigned_user_id : new Zend_Db_Expr('NULL'),
                    'secondary_department' => ($oldSecondaryDepartment) ? $oldSecondaryDepartment : new Zend_Db_Expr('NULL'),
                    'correction_quantity' => ($jobJacket->correction_quantity) ? $jobJacket->correction_quantity : new Zend_Db_Expr('NULL'),
                    'note' => $jjNote,
                    'note_vds_qc' => $jjNoteVdsQc,
                    'image_librarian_due' => ($jjImageLibrarianDue) ? $jjImageLibrarianDue : new Zend_Db_Expr('NULL'),
                    'rt_due' => ($oldRTDue) ? $oldRTDue : new Zend_Db_Expr('NULL'),
                    'proof_due' => ($oldproofDue) ? $oldproofDue : new Zend_Db_Expr('NULL'),
                    'data_due' => ($oldDataDue) ? $oldDataDue : new Zend_Db_Expr('NULL'),
                    'vds_due' => ($oldVDSDue) ? $oldVDSDue : new Zend_Db_Expr('NULL'),
                    'pod' => $oldPod,
                    'operation' => 'image_librarian_due',
                ));

                $jobJacket->image_librarian_due = ($jjImageLibrarianDue) ? $jjImageLibrarianDue : new Zend_Db_Expr('NULL');
            }

            if (($jjDataDue || ($setDatesIfEmpty && in_array('data_due', $emptyDates, true))) && $jjDataDue != $oldDataDue) {
                $jobJacketActivitiesT->insert(array(
                    'created_by' => $_SESSION['Login']['UserID'],
                    'job_jacket_id' => $jobJacket->id,
                    'department_id' => ($oldDepartmentId) ? $oldDepartmentId : new Zend_Db_Expr('NULL'),
                    'location_id' => ($oldLocationId) ? $oldLocationId : new Zend_Db_Expr('NULL'),
                    'assigned_user_id' => ($jobJacket->assigned_user_id) ? $jobJacket->assigned_user_id : new Zend_Db_Expr('NULL'),
                    'secondary_department' => ($oldSecondaryDepartment) ? $oldSecondaryDepartment : new Zend_Db_Expr('NULL'),
                    'correction_quantity' => ($jobJacket->correction_quantity) ? $jobJacket->correction_quantity : new Zend_Db_Expr('NULL'),
                    'note' => $jjNote,
                    'note_vds_qc' => $jjNoteVdsQc,
                    'data_due' => ($jjDataDue) ? $jjDataDue : new Zend_Db_Expr('NULL'),
                    'rt_due' => ($oldRTDue) ? $oldRTDue : new Zend_Db_Expr('NULL'),
                    'proof_due' => ($oldproofDue) ? $oldproofDue : new Zend_Db_Expr('NULL'),
                    'image_librarian_due' => ($oldImageLibrarianDue) ? $oldImageLibrarianDue : new Zend_Db_Expr('NULL'),
                    'vds_due' => ($oldVDSDue) ? $oldVDSDue : new Zend_Db_Expr('NULL'),
                    'pod' => $oldPod,
                    'operation' => 'data_due',
                ));

                $jobJacket->data_due = ($jjDataDue) ? $jjDataDue : new Zend_Db_Expr('NULL');
            }

            if (($jjVDSDue || ($setDatesIfEmpty && in_array('vds_due', $emptyDates, true))) && $jjVDSDue != $oldVDSDue) {
                $jobJacketActivitiesT->insert(array(
                    'created_by' => $_SESSION['Login']['UserID'],
                    'job_jacket_id' => $jobJacket->id,
                    'department_id' => ($oldDepartmentId) ? $oldDepartmentId : new Zend_Db_Expr('NULL'),
                    'location_id' => ($oldLocationId) ? $oldLocationId : new Zend_Db_Expr('NULL'),
                    'assigned_user_id' => ($jobJacket->assigned_user_id) ? $jobJacket->assigned_user_id : new Zend_Db_Expr('NULL'),
                    'secondary_department' => ($oldSecondaryDepartment) ? $oldSecondaryDepartment : new Zend_Db_Expr('NULL'),
                    'correction_quantity' => ($jobJacket->correction_quantity) ? $jobJacket->correction_quantity : new Zend_Db_Expr('NULL'),
                    'note' => $jjNote,
                    'note_vds_qc' => $jjNoteVdsQc,
                    'vds_due' => ($jjVDSDue) ? $jjVDSDue : new Zend_Db_Expr('NULL'),
                    'rt_due' => ($oldRTDue) ? $oldRTDue : new Zend_Db_Expr('NULL'),
                    'proof_due' => ($oldproofDue) ? $oldproofDue : new Zend_Db_Expr('NULL'),
                    'image_librarian_due' => ($oldImageLibrarianDue) ? $oldImageLibrarianDue : new Zend_Db_Expr('NULL'),
                    'data_due' => ($oldDataDue) ? $oldDataDue : new Zend_Db_Expr('NULL'),
                    'pod' => $oldPod,
                    'operation' => 'vds change',
                ));

                $jobJacket->vds_due = ($jjVDSDue) ? $jjVDSDue : new Zend_Db_Expr('NULL');
            }

            if (($jjproofDue || ($setDatesIfEmpty && in_array('proof_due', $emptyDates, true))) && $jjproofDue != $oldproofDue) {
                $jobJacketActivitiesT->insert(array(
                    'created_by' => $_SESSION['Login']['UserID'],
                    'job_jacket_id' => $jobJacket->id,
                    'department_id' => ($oldDepartmentId) ? $oldDepartmentId : new Zend_Db_Expr('NULL'),
                    'location_id' => ($oldLocationId) ? $oldLocationId : new Zend_Db_Expr('NULL'),
                    'assigned_user_id' => ($jobJacket->assigned_user_id) ? $jobJacket->assigned_user_id : new Zend_Db_Expr('NULL'),
                    'secondary_department' => ($oldSecondaryDepartment) ? $oldSecondaryDepartment : new Zend_Db_Expr('NULL'),
                    'correction_quantity' => ($jobJacket->correction_quantity) ? $jobJacket->correction_quantity : new Zend_Db_Expr('NULL'),
                    'note' => $jjNote,
                    'note_vds_qc' => $jjNoteVdsQc,
                    'proof_due' => ($jjproofDue) ? $jjproofDue : new Zend_Db_Expr('NULL'),
                    'rt_due' => ($oldRTDue) ? $oldRTDue : new Zend_Db_Expr('NULL'),
                    'image_librarian_due' => ($oldImageLibrarianDue) ? $oldImageLibrarianDue : new Zend_Db_Expr('NULL'),
                    'data_due' => ($oldDataDue) ? $oldDataDue : new Zend_Db_Expr('NULL'),
                    'vds_due' => ($oldVDSDue) ? $oldVDSDue : new Zend_Db_Expr('NULL'),
                    'pod' => $oldPod,
                    'operation' => 'r1_proofs_due',
                ));

                if ($jobJacket->proof_due != $jjproofDue) {
                    $sendProofDueChangedEmail = $jobJacket->proof_due;
                }

                $jobJacket->proof_due = ($jjproofDue) ? $jjproofDue : new Zend_Db_Expr('NULL');
                $jobJacket->createDashboardRefreshQueueEntry();
            }
        }

        if ($isRush !== null) {
            if ($isRush != $jobJacket->is_rush) {
                $addLocTDSNote = true;

                $jobJacketActivitiesT->insert(array(
                    'created_by' => $_SESSION['Login']['UserID'],
                    'job_jacket_id' => $jobJacket->id,
                    'department_id' => ($oldDepartmentId) ? $oldDepartmentId : new Zend_Db_Expr('NULL'),
                    'location_id' => ($oldLocationId) ? $oldLocationId : new Zend_Db_Expr('NULL'),
                    'assigned_user_id' => ($oldAssignedUserId) ? $oldAssignedUserId : new Zend_Db_Expr('NULL'),
                    'note' => $jjNote,
                    'note_vds_qc' => $jjNoteVdsQc,
                    'rt_due' => ($oldRTDue) ? $oldRTDue : new Zend_Db_Expr('NULL'),
                    'proof_due' => ($oldproofDue) ? $oldproofDue : new Zend_Db_Expr('NULL'),
                    'image_librarian_due' => ($oldImageLibrarianDue) ? $oldImageLibrarianDue : new Zend_Db_Expr('NULL'),
                    'data_due' => ($oldDataDue) ? $oldDataDue : new Zend_Db_Expr('NULL'),
                    'vds_due' => ($oldVDSDue) ? $oldVDSDue : new Zend_Db_Expr('NULL'),
                    'secondary_department' => ($oldSecondaryDepartment) ? $oldSecondaryDepartment : new Zend_Db_Expr('NULL'),
                    'correction_quantity' => ($jobJacket->correction_quantity) ? $jobJacket->correction_quantity : new Zend_Db_Expr('NULL'),
                    'is_rush' => $isRush,
                    'pod' => $oldPod,
                    'operation' => 'rush',
                ));
            }

            $jobJacket->is_rush = $isRush;
        }

        if ($isOnHold !== null) {
            if ($isOnHold != (int)$jobJacket->is_on_hold) {
                $jobJacket->is_on_hold = $isOnHold;
                $addHoldTDSNote = true;
                $holdOp = 'unhold';

                if ($isOnHold) {
                    $holdOp = 'hold';
                    $jobJacket->hold_added_at = date('Y-m-d H:i:s');
                    $sendHoldEmail = true;
                } else {
                    $jobJacket->deleteHoldReasons();
                    $jobJacket->custom_hold_reason = '';
                }

                $jobJacketActivitiesT->insert(array(
                    'created_by' => $_SESSION['Login']['UserID'],
                    'job_jacket_id' => $jobJacket->id,
                    'department_id' => ($oldDepartmentId) ? $oldDepartmentId : new Zend_Db_Expr('NULL'),
                    'location_id' => ($oldLocationId) ? $oldLocationId : new Zend_Db_Expr('NULL'),
                    'assigned_user_id' => ($oldAssignedUserId) ? $oldAssignedUserId : new Zend_Db_Expr('NULL'),
                    'note' => $jjNote,
                    'note_vds_qc' => $jjNoteVdsQc,
                    'rt_due' => ($oldRTDue) ? $oldRTDue : new Zend_Db_Expr('NULL'),
                    'proof_due' => ($oldproofDue) ? $oldproofDue : new Zend_Db_Expr('NULL'),
                    'image_librarian_due' => ($oldImageLibrarianDue) ? $oldImageLibrarianDue : new Zend_Db_Expr('NULL'),
                    'data_due' => ($oldDataDue) ? $oldDataDue : new Zend_Db_Expr('NULL'),
                    'vds_due' => ($oldVDSDue) ? $oldVDSDue : new Zend_Db_Expr('NULL'),
                    'secondary_department' => ($oldSecondaryDepartment) ? $oldSecondaryDepartment : new Zend_Db_Expr('NULL'),
                    'correction_quantity' => ($jobJacket->correction_quantity) ? $jobJacket->correction_quantity : new Zend_Db_Expr('NULL'),
                    'is_rush' => ($oldIsRush || $oldIsRush === 0) ? $oldIsRush : new Zend_Db_Expr('NULL'),
                    'pod' => $oldPod,
                    'operation' => $holdOp
                ));
            }

            if ($jobJacket->is_on_hold && $isOnHold) {
                if (count($holdTypesToAdd)) {
                    $jobJacket->addHoldTypes($holdTypesToAdd, $User, false);
                }

                if (!empty($customHoldReason)) {
                    $jobJacket->custom_hold_reason = $customHoldReason;
                }
            }
        }

        if ($pod !== null) {
            if ($pod != (int)$jobJacket->pod) {
                $jobJacket->pod = $pod;

                $jobJacketActivitiesT->insert(array(
                    'created_by' => $_SESSION['Login']['UserID'],
                    'job_jacket_id' => $jobJacket->id,
                    'department_id' => ($oldDepartmentId) ? $oldDepartmentId : new Zend_Db_Expr('NULL'),
                    'location_id' => ($oldLocationId) ? $oldLocationId : new Zend_Db_Expr('NULL'),
                    'assigned_user_id' => ($oldAssignedUserId) ? $oldAssignedUserId : new Zend_Db_Expr('NULL'),
                    'note' => $jjNote,
                    'note_vds_qc' => $jjNoteVdsQc,
                    'rt_due' => ($oldRTDue) ? $oldRTDue : new Zend_Db_Expr('NULL'),
                    'proof_due' => ($oldproofDue) ? $oldproofDue : new Zend_Db_Expr('NULL'),
                    'image_librarian_due' => ($oldImageLibrarianDue) ? $oldImageLibrarianDue : new Zend_Db_Expr('NULL'),
                    'data_due' => ($oldDataDue) ? $oldDataDue : new Zend_Db_Expr('NULL'),
                    'vds_due' => ($oldVDSDue) ? $oldVDSDue : new Zend_Db_Expr('NULL'),
                    'secondary_department' => ($oldSecondaryDepartment) ? $oldSecondaryDepartment : new Zend_Db_Expr('NULL'),
                    'correction_quantity' => ($jobJacket->correction_quantity) ? $jobJacket->correction_quantity : new Zend_Db_Expr('NULL'),
                    'is_rush' => ($oldIsRush || $oldIsRush === 0) ? $oldIsRush : new Zend_Db_Expr('NULL'),
                    'pod' => $jobJacket->pod,
                    'previous_value' => $oldPod,
                    'operation' => 'pod_change',
                ));
            }
        }

        if (isset($_POST['subset_partial_proof'])) {
            $partial_proof_subsets = $_POST['subset_partial_proof'];
            $jobJacket->partial_proof_subsets = $partial_proof_subsets;
            $jobJacket->save();
            if ($partial_proof_subsets === '') {
                $_SESSION["partial_proof_subset"] = array();
            } else {
                $_SESSION["partial_proof_subset"] = explode(',', $partial_proof_subsets);
            }
        } else {
            $jobJacket->note = $jjNote;
            $jobJacket->note_vds_qc = $jjNoteVdsQc;
            $jobJacket->save();
        }

        if ($addLocTDSNote) {
            $jobJacket->createJobJacketLocTDSNote($User);
        }

        if ($addHoldTDSNote) {
            $jobJacket->createJobJacketHoldTDSNote($User);
        }

        if ($sendHoldEmail) {
            $jobJacket->sendHoldEmail($User);
        }

        if ($sendProofDueChangedEmail !== false) {
            $jobJacket->sendProofDueChangedEmail($User, $sendProofDueChangedEmail);
        }

        $project = $jobJacket->paceJob()->project();

        if ($fourAllDateChanged && $project->dam_system === '4ALL') {
            $erqDateChange = new ERQFourAllJobJacketDate($jobJacket, $User->username);
            $erqDateChange->createRequest();
        }

        $paceJobPart = $jobJacket->paceJobPart();
        $hasSubsetEdit = false;

        if ($compositionComplexity) {
            $hasSubsetEdit = true;
        }

        if ($hasSubsetEdit && $paceJobPart && $paceJobPart->subset_id) {
            $subsetsT = new Subsets();
            $subset = $subsetsT->fetchById($paceJobPart->subset_id, true);

            if ($subset) {
                $sideLong = ($jobJacket->card_panel_side === 'F') ? 'front' : 'back';
                $compositionComplexitySide = "composition_complexity_{$sideLong}";
                $subset->{$compositionComplexitySide} = $compositionComplexity;
                $subset->save();
            }
        }

        if ($jobJacket->assigned_user_id) {
            //Send Email to user
            $UserAssignees = $usersT->fetchById($jobJacket->assigned_user_id);
            $res = mysql_query("SELECT assigned_me_jobjacket FROM message_preferences WHERE user_id='{$UserAssignees->id}' LIMIT 1");
            $preference = mysql_fetch_assoc($res);

            if ($preference
                && $preference['assigned_me_jobjacket']
                && $UserAssignees->id != $_SESSION['Login']['UserID']) {
                $departmentName = '';

                if ($department) {
                    $departmentName = $department->name;
                }

                if ($location) {
                    $departmentName .= " {$location->name}";
                }

                $departmentName = trim($departmentName);

                $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
                Zend_Mail::setDefaultTransport($transport);
                $mail = new Zend_Mail();
                $rtdue = ($jobJacket->rt_due) ? date('m/d/Y', strtotime($jobJacket->rt_due)) : "";

                $is_rush = (JobJacketRushEnum::shouldFlagRush($jobJacket->is_rush)) ? '(**' . JobJacketRushEnum::description($jobJacket->is_rush) . '**)' : '';

                if (empty($is_rush)) {
                    $is_rush = (JobJacketRushEnum::shouldFlagDeprioritized($jobJacket->is_rush)) ? '(--' . JobJacketRushEnum::description($jobJacket->is_rush) . '--)' : '';
                }

                $is_oca = ($jobJacket->is_oca) ? '(**OCA**)' : '';
                $projectCoordinator = $project->get_coordinator();
                $mail->addTo("{$UserAssignees->email}", "{$UserAssignees->first_name} {$UserAssignees->last_name}");
                // $mail->addTo("ydelsol@rex3.com", "Yadanys Ruiz Del Sol"); 
                $mail->setFrom("Tcf.messaging@rex3.com", "TCF");
                $mail->setSubject($is_rush . " JJ Assigned:" . $project->code . " RT:DUE: " . $rtdue . " " . $is_oca);

                $subsetBoard = "Subset";
                if ($paceJobPart->board_number != 0) {
                    $subsetBoard = "Board";
                }

                $mail->setBodyHtml("You have a new Jobjacket assigned to you or it was modified.<br><br><b style='color:red; font-weight:18;'>" . $is_rush . "{$is_oca}</b><br><b>Project: </b>" . $project->code . "<br><b>" . $subsetBoard . ": </b>" . $paceJobPart->getGroupName() . "<br><b>Department: </b>" . $departmentName . "<br><b>Part: </b>" . $paceJobPart->job_part . "<br><b>PC: </b>" . $projectCoordinator->getFirstInitialLastName());

                try {
                    $mail->send();
                } catch (Exception $e) {
                    error_log($e);
                    $notT = new Notifications();
                    $notT->createFromZendMail($mail);
                }
            }
        }
    }

    $adapter->commit();
} catch (Exception $e) {
    $adapter->rollback();
    error_log($e);
    returnError($e->getMessage());
}

resSuccess();
