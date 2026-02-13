<?php

require_once '../login/loginChecker.php';
require_once '../includes/class.JobJackets.php';

$jobJacketsT = new JobJackets();

$jobJacketTypeId = (int)$_REQUEST['f']['job_jacket_type_id'];
$departmentId = trim($_REQUEST['f']['department_id']);
$locationId = (int)$_REQUEST['f']['location_id'];
$productionCoordinator = (int)$_REQUEST['f']['production_coordinator'];
$showNotes = (isset($_REQUEST['f']['show_notes'])) ? (int)$_REQUEST['f']['show_notes'] : 1;
$projectId = $_REQUEST['f']['project_id'];
$assigneeUserId = $_REQUEST['f']['assignee_user_id'];
$pageStart = (int)$_REQUEST['start'];
$description = trim($_REQUEST['f']['description']);
$jobPart = trim($_REQUEST['f']['job_part']);
$jacketStatus = trim($_REQUEST['f']['job_jacket_status']);
$jacketHold = trim($_REQUEST['f']['job_jacket_hold']);
$jacketRush = trim($_REQUEST['f']['job_jacket_rush']);
$jacketOca = trim($_REQUEST['f']['job_jacket_oca']);
$pod = trim($_REQUEST['f']['pod']);
$tier = trim($_REQUEST['f']['tier']);
$compositionComplexityF = trim($_REQUEST['f']['composition_complexity']);
$jacketPartialProof = trim($_REQUEST['f']['job_jacket_partial_proof']);

$orders = array();

foreach ($_REQUEST['order'] as $orderInfo) {
    if (isset($orderInfo['column'])
        && isset($orderInfo['dir'])
        && isset($_REQUEST['columns'][$orderInfo['column']]['name'])) {
        $orders[] = array(
            'sort_col' => $_REQUEST['columns'][$orderInfo['column']]['name'],
            'sort_direction' => $orderInfo['dir'],
        );
    }
}

$length = (int)$_REQUEST['length'];

/**
 * @var JobJacket[] $results
 */
$results = $jobJacketsT->listSearch($jobJacketTypeId, $departmentId, $locationId, $jacketStatus, $jacketHold, $jacketRush, $jacketOca, $projectId,
    $assigneeUserId, $description, $jobPart, $jacketPartialProof, $pod, $tier, $compositionComplexityF, $productionCoordinator, $orders,
    $pageStart, $length, false);

$resultTotal = $jobJacketsT->listSearch($jobJacketTypeId, $departmentId, $locationId, $jacketStatus, $jacketHold, $jacketRush, $jacketOca, $projectId,
    $assigneeUserId, $description, $jobPart, $jacketPartialProof, $pod, $tier, $compositionComplexityF, $productionCoordinator, $orders,
    null, null, true);

$result = array(
    'data' => array(),
    'recordsTotal' => $resultTotal,
    'recordsFiltered' => $resultTotal,
    'draw' => (int)$_REQUEST['draw'],
);

$userHasProjectAdminPerm = false;

/**
 * @var User $User
 */
if ($User->has_perm('Project Management') || $User->has_perm('Card Management')) {
    $userHasProjectAdminPerm = true;
}

$partial_prood = '';
$array_partial_proof_subsets = array();

function formatScheduleDate(JobJacket $jobJacket, $prop)
{
    $formatted = '';

    if ($jobJacket->{$prop}) {
        $time = strtotime($jobJacket->{$prop});

        if ($time) {
            $fullDate = date('n/j/Y', $time);
            $abbrDate = date('n/j', $time);

            $formatted = "<span title='{$fullDate}'>{$abbrDate}</span>";
        }
    }

    return $formatted;
}

foreach ($results as $jobJacket) {
    $view = "<a href='show.php?id={$jobJacket->id}'>View</a>";
    $edit = "<a href='edit.php?id={$jobJacket->id}'>Edit</a>";
    $annos = "<a target='_blank' href='../Dashboard/routing.php?goto_anno_center_from_job_jacket={$jobJacket->id}'>Anno</a>";
    $cloudDesignation = null;

    if ($userHasProjectAdminPerm) {
        $projectCode = "<div><a target='_blank' href='../ObjectManagementTools/specificProject.php?projectId={$jobJacket->project_id}'>{$jobJacket->project_code}</a></div>";
    } else {
        $projectCode = "<div>{$jobJacket->project_code}</div>";
    }

    if ($jobJacket->composition_system === 'CLOUDFLOW_CLOUD') {
        $cloudDesignation = "<div class='composition-sys-disp'>NEW CLOUD</div>";
    } else if ($jobJacket->composition_system === 'RAMPAGE') {
        $cloudDesignation = "<div class='composition-sys-disp'>RAMPAGE</div>";
    }

    if ($cloudDesignation) {
        $projectCode = $cloudDesignation . $projectCode;
    }

    $afterProjectCodeFlags = array();

    if ($jobJacket->tier !== null) {
        $afterProjectCodeFlags[] = "<span class='tier-flag'>Tier {$jobJacket->tier}</span>";
    }

    if ((bool)$jobJacket->clean_proofing) {
        $afterProjectCodeFlags[] = "<span class='cap-routing-flag'>CAP Routing</span>";
    }

    if (count($afterProjectCodeFlags)) {
        $projectCode .= implode(' | ', $afterProjectCodeFlags);
    }

    if ($jobJacket->job_jacket_type_name === 'Subset') {
        $description = "<a href='osleForwarder.php?jobJacketId={$jobJacket->id}' target='_blank'>{$jobJacket->name_description}</a>";
    } else {
        $description = $jobJacket->name_description;
    }

    if ($jobJacket->secondary_description) {
        $description .= "<br/>{$jobJacket->secondary_description}";
    }

    if ((int)$jobJacket->proof_status === (int)JobJacketProofStatusEnum::Rejected) {
        $description = "<span class='has-rejected-jj'>{$description}</span>";
    }

    if ($jobJacket->is_oca) {
        $ocaSel = 'checked="checked"';
    } else {
        $ocaSel = '';
    }

    $holdReasonContent = '';

    if ($jobJacket->is_on_hold) {
        $holdSel = 'checked="checked"';
        $holdReasonTypeIds = array();
        $holdReasonTypeNames = array();

        foreach ($jobJacket->getHoldReasonTypes() as $reasonType) {
            $holdReasonTypeIds[] = $reasonType->id;
            $holdReasonTypeNames[] = $reasonType->name;
        }

        if ($jobJacket->custom_hold_reason) {
            $holdReasonTypeNames[] = $jobJacket->custom_hold_reason;
        }

        if (count($holdReasonTypeNames)) {
            $hoverContent = implode("\n", $holdReasonTypeNames);
            $holdAddedDtFormat = '';

            if ($jobJacket->hold_added_at) {
                $holdAddedDtFormat = date(JobJacket::holdAtFormat(), strtotime($jobJacket->hold_added_at));
                $hoverContent = $holdAddedDtFormat . "\n" . $hoverContent;
            }

            $holdReasonContent = '<span class="hold-reason-content-trigger" data-hold-added-dt="' . $holdAddedDtFormat . '" data-selected-hold-type-ids="' . implode(",", $holdReasonTypeIds) . '" data-custom-hold-reason="' . $jobJacket->custom_hold_reason . '"><img src="../images/info.png" title="' . $hoverContent . '" style="vertical-align: middle;"/></span>';
        }
    } else {
        $holdSel = '';
    }

    $rushDisabled = (!JobJacketRushEnum::canEditRush($User)) ? 'disabled="disabled"' : '';
    $rushSel = "<select class=\"rush-table-jj rush_L_" . $jobJacket->is_rush . "\" {$rushDisabled}>"; // DEV
    //DEV 
    $pp = ($jobJacket->partial_proof_subsets != '') ? '<img class="show_partial_proof" data-id="' . $jobJacket->id . '" data-description="' . $jobJacket->name_description . '" data-project="' . $jobJacket->project_code . '" title="Partial Proof Subset" style="margin-bottom: -5px;" width="18" height="16" src="../images/work.png">' : '';

    foreach (JobJacketRushEnum::statusInfo(false) as $jjRushEnumOpt => $jjRushInfo) {
        $rushSelected = ((int)$jobJacket->is_rush === (int)$jjRushEnumOpt) ? "selected='selected'" : "";

        if (JobJacketRushEnum::isValidStatusTopps($jjRushEnumOpt)
            && empty($rushSelected)) {
            continue;
        }

        $rushSel .= "<option {$rushSelected} value='{$jjRushEnumOpt}'>" . $jjRushInfo['abbr'] . "</option>";
    }

    $rushSel .= "</select>";

    $assigneeName = $jobJacket->assigned_user_name;

    if (empty($assigneeName) && $jobJacket->secondary_department) {
        $assigneeName = $jobJacket->secondary_department;
    }

    $holdColContent = '<input type="checkbox" class="hold-table-jj" ' . $holdSel . '/>' . $holdReasonContent;
    $viewLinks = array();

    foreach (array($view, $edit, $annos, $pp,) as $viewLink) {
        $viewLink = trim($viewLink);

        if (!empty($viewLink)) {
            $viewLinks[] = $viewLink;
        }
    }

    $noteWrap = '';

    if ($jobJacket->partial_proof_subsets != '') {
        $noteWrap .= '<span class="has-rejected-jj">***PARTIAL PROOF***</span><br>';
    }

    $note = htmlspecialchars($jobJacket->note);
    $noteVdsQc = htmlspecialchars($jobJacket->note_vds_qc);
    $note = nl2br($note);
    $noteVdsQc = nl2br($noteVdsQc);

    if (!$showNotes) {
        if ($note) {
            $note = "<span class='show-jj-note disable-inline-note-edit' onclick=\"showJJNote(`{$note}`)\"><img src='../images/icons/comment_32.png'/></span>";
        }

        if ($noteVdsQc) {
            $noteVdsQc = "<span class='show-jj-note disable-inline-note-edit' onclick=\"showJJNote(`{$noteVdsQc}`)\"><img src='../images/icons/comment_32.png'/></span>";
        }
    }

    $noteWrap .= $note;

    $cq = "{$jobJacket->correction_quantity}";

    if ($jobJacket->annotation_category_count) {
        $cq .= "<span class='anno-cat-count-list'>{$jobJacket->annotation_category_count} cats</span>";
    }

    if ($jobJacket->location_name === 'Coppell') {
        $locName = 'Cop';
    } else {
        $locName = $jobJacket->location_name;
    }

    $type = $jobJacket->job_jacket_type_name;

    if ($type === 'Subset') {
        $type = 'Sub';
    } else if ($type === 'Board') {
        $type = 'Brd';
    } else if ($type === 'Imposition') {
        $type = 'Imp';
    }

    $dept = $jobJacket->department_name;

    if ($dept === 'Production') {
        $dept = 'Prod';
    } else if ($dept === 'Assembly') {
        $dept = 'Asmb';
    } else if ($dept === 'Retouching') {
        $dept = 'Ret';
    } else if ($dept === 'Image Librarian') {
        $dept = 'Img';
    } else if ($dept === 'Preflight') {
        $dept = 'Pref';
    }

    $sideLong = ($jobJacket->card_panel_side === 'F') ? 'front' : 'back';
    $compositionComplexitySideStr = "composition_complexity_{$sideLong}";
    $compositionComplexity = '';

    if (isset($jobJacket->$compositionComplexitySideStr)
        && $jobJacket->$compositionComplexitySideStr !== null) {
        $compositionComplexity = (int)$jobJacket->$compositionComplexitySideStr;
    }

    $result['data'][] = array(
        'DT_RowId' => $jobJacket->id,
        'check' => '',
        'view' => implode("<br/>", $viewLinks),
        'location' => $locName,
        'department' => $dept,
        'assignee' => $assigneeName,
        'epace' => "{$jobJacket->pace_job_job_number}<br/>{$jobJacket->pace_job_part_job_part}",
        'project' => $projectCode,
        'sides' => $jobJacket->card_panel_side,
        'description' => $description,
        'rush' => $rushSel,
        'correction_quantity' => $cq,
        'oca' => '<input type="checkbox" class="oca-table-jj" ' . $ocaSel . '/>',
        'rt_due' => ($jobJacket->rt_due) ? date('n/j/Y', strtotime($jobJacket->rt_due)) : '',
        'proof_due' => ($jobJacket->proof_due) ? date('n/j/Y', strtotime($jobJacket->proof_due)) : '',
        'image_librarian_due' => ($jobJacket->image_librarian_due) ? date('n/j/Y', strtotime($jobJacket->image_librarian_due)) : '',
        'data_due' => ($jobJacket->data_due) ? date('n/j/Y', strtotime($jobJacket->data_due)) : '',
        'vds_due' => ($jobJacket->vds_due) ? date('n/j/Y', strtotime($jobJacket->vds_due)) : '',
        'hold' => $holdColContent,
        'note' => $noteWrap,
        'note_vds_qc' => $noteVdsQc,
        'r1_proofs' => formatScheduleDate($jobJacket, 'r1_proofs'),
        'r2_proofs' => formatScheduleDate($jobJacket, 'r2_proofs'),
        'files_print' => formatScheduleDate($jobJacket, 'files_print'),
        'type' => $type,
        'partial_proof_subsets' => $jobJacket->partial_proof_subsets,
        'csr' => $jobJacket->csr,
        'pod' => ((int)$jobJacket->pod === 0) ? '' : $jobJacket->pod,
        'composition_complexity' => $compositionComplexity,
    );

    if ($partial_prood != $jobJacket->partial_proof_subsets) {
        $partial_prood = $jobJacket->partial_proof_subsets;
        $partial_proof_subsets = explode(',', $partial_prood);
        foreach ($partial_proof_subsets as $pps) {
            if (trim($pps) == '') continue;
            if (!in_array(trim($pps), $array_partial_proof_subsets)) {
                array_push($array_partial_proof_subsets, trim($pps));
            }
        }
    }
}

$_SESSION['TCFJobJacketsTableOrder7'] = $_REQUEST['order'];
$_SESSION['TCFJobJacketsPageStart'] = $pageStart;
$_SESSION['TCFJobJacketsFilters']['numToShowEntries'] = $length;
$_SESSION["partial_proof_subset"] = $array_partial_proof_subsets; // DEV

echo json_encode($result);
