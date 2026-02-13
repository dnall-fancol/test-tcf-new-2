<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.JobJackets.php');

/**
 * @var User $User
 */

$jobJacketsT = new JobJackets();
$jobJacketTypesT = new JobJacketTypes();
$departmentsT = new Departments();
$projectsT = new Projects();
$usersT = new Users();
$holdTypesT = new JobJacketHoldTypes();
$locationsT = new Locations();

$allHoldTypes = $holdTypesT->fetchActive();
$allDepartments = $departmentsT->fetchAll();
$allLocations = $locationsT->fetchAll();
$allJobJacketTypes = $jobJacketTypesT->fetchAll();
$allUsers = $usersT->getUsersFromJobJackets();
$subset_id = '';

$defaultPageLength = 25;
$allowedToUpdateProofDue = JobJacket::allowedToUpdateJJInlineDates($User);
$allowedToClearNotes = false;
$allowedToChangeLocation = JobJacket::allowedToChangeLocation($User);
$list_subset_partial_proof = array(); //DEV
$showProofDue = true;

if ($User->username !== 'fcisneros'
        && $User->username !== 'cgonzalez'
        && $User->username !== 'dgolan'
        && isUserInAssignmentChoicesKey($User->username, 'VDS')) {
    $showProofDue = false;
}

if ($User->hasRole('Rex Coordinator')
        || $User->username === 'fcisneros'
        || $User->username === 'etanelli') {
    $allowedToClearNotes = true;
}

if (!empty($_GET['clearFilters'])) {
    $_SESSION['TCFJobJacketsFilters'] = null;
    $_SESSION['TCFJobJacketsPageStart'] = 0;
    $_SESSION['TCFJobJacketsTableOrder7'] = array();
    $_SESSION["partial_proof_subset"] = array();

    header("Location: index.php");
    exit();
}

$filters = array(
        'job_jacket_type_id' => null,
        'department_id' => null,
        'location_id' => null,
        'project_id' => 'active',
        'assignee_user_id' => 'all',
        'numToShowEntries' => $defaultPageLength,
        'job_part' => '',
        'description' => '',
        'job_jacket_status' => 'active',
        'job_jacket_hold' => 'either',
        'job_jacket_rush' => 'all',
        'job_jacket_oca' => 'either',
        'job_jacket_partial_proof' => 'either',
        'show_notes' => 1,
        'pod' => '',
        'tier' => '',
        'composition_complexity' => '',
        'production_coordinator' => null,
);

if (!empty($_GET['filters'])) {
    if (isset($_GET['filters']['job_jacket_type_id'])) {
        $filters['job_jacket_type_id'] = (int)$_GET['filters']['job_jacket_type_id'];

        if (!$filters['job_jacket_type_id']) {
            $filters['job_jacket_type_id'] = null;
        }
    }

    if (isset($_GET['filters']['department_id'])) {
        $filters['department_id'] = $_GET['filters']['department_id'];

        if (!$filters['department_id']) {
            $filters['department_id'] = null;
        }
    }

    if (isset($_GET['filters']['location_id'])) {
        $filters['location_id'] = (int)$_GET['filters']['location_id'];

        if (!$filters['location_id']) {
            $filters['location_id'] = null;
        }
    }

    if (isset($_GET['filters']['production_coordinator'])) {
        $filters['production_coordinator'] = (int)$_GET['filters']['production_coordinator'];

        if (!$filters['production_coordinator']) {
            $filters['production_coordinator'] = null;
        }
    }

    if (isset($_GET['filters']['project_id'])) {
        $filters['project_id'] = $_GET['filters']['project_id'];

        if (!$filters['project_id']) {
            $filters['project_id'] = 'active';
        }
    }

    if (isset($_GET['filters']['assignee_user_id'])) {
        $filters['assignee_user_id'] = $_GET['filters']['assignee_user_id'];

        if (!$filters['assignee_user_id']) {
            $filters['assignee_user_id'] = 'all';
        }
    }

    if (isset($_GET['filters']['numToShowEntries'])) {
        $filters['numToShowEntries'] = (int)$_GET['filters']['numToShowEntries'];

        if (!$filters['numToShowEntries']) {
            $filters['numToShowEntries'] = $defaultPageLength;
        }
    }

    if (isset($_GET['filters']['description'])) {
        $filters['description'] = trim($_GET['filters']['description']);
    }

    if (isset($_GET['filters']['job_part'])) {
        $filters['job_part'] = trim($_GET['filters']['job_part']);
    }

    if (isset($_GET['filters']['job_jacket_status'])) {
        $filters['job_jacket_status'] = trim($_GET['filters']['job_jacket_status']);
    }

    if (isset($_GET['filters']['job_jacket_hold'])) {
        $filters['job_jacket_hold'] = trim($_GET['filters']['job_jacket_hold']);
    }

    if (isset($_GET['filters']['job_jacket_rush'])) {
        $filters['job_jacket_rush'] = trim($_GET['filters']['job_jacket_rush']);
    }

    if (isset($_GET['filters']['job_jacket_oca'])) {
        $filters['job_jacket_oca'] = trim($_GET['filters']['job_jacket_oca']);
    }

    if (isset($_GET['filters']['job_jacket_partial_proof'])) {
        $filters['job_jacket_partial_proof'] = trim($_GET['filters']['job_jacket_partial_proof']);
    }

    if (isset($_GET['filters']['show_notes'])) {
        $filters['show_notes'] = (int)$_GET['filters']['show_notes'];
    }

    if (isset($_GET['filters']['pod']) && $_GET['filters']['pod'] !== '') {
        $filters['pod'] = (int)$_GET['filters']['pod'];
    }

    if (isset($_GET['filters']['tier']) && $_GET['filters']['tier'] !== '') {
        $filters['tier'] = $_GET['filters']['tier'];
    }

    if (isset($_GET['filters']['composition_complexity']) && $_GET['filters']['composition_complexity'] !== '') {
        $filters['composition_complexity'] = $_GET['filters']['composition_complexity'];
    }

    $_SESSION['TCFJobJacketsFilters'] = $filters;
    $_SESSION['TCFJobJacketsPageStart'] = 0;
} else {
    if (isset($_SESSION['TCFJobJacketsFilters']) && is_array($_SESSION['TCFJobJacketsFilters'])) {
        foreach ($_SESSION['TCFJobJacketsFilters'] as $sessFilterKey => $sessFilterVal) {
            if (array_key_exists($sessFilterKey, $filters)) {
                $filters[$sessFilterKey] = $sessFilterVal;
            }
        }
    }
}

$tableOrder = array();
$pageStart = 0;

if (isset($_SESSION['TCFJobJacketsPageStart'])) {
    $pageStart = (int)$_SESSION['TCFJobJacketsPageStart'];
}

if (isset($_SESSION['TCFJobJacketsTableOrder7'])
        && is_array($_SESSION['TCFJobJacketsTableOrder7'])
        && count($_SESSION['TCFJobJacketsTableOrder7'])) {
    foreach ($_SESSION['TCFJobJacketsTableOrder7'] as $orderInfo) {
        $tableOrder[] = array(
                $orderInfo['column'],
                $orderInfo['dir'],
        );
    }
} else {
    $rushColumnIndex = 9;
    $projectColumnIndex = 6;
    $descriptionColumnIndex = 8;
    $sideColumnIndex = 7;

    if (!$showProofDue) {
        $proofDueColumnIndex = 13;
    } else {
        $proofDueColumnIndex = 14;
    }

    $tableOrder = array(
            array($rushColumnIndex, 'desc'),
            array($projectColumnIndex, 'asc'),
            array($descriptionColumnIndex, 'asc'),
            array($sideColumnIndex, 'asc'),
            array($proofDueColumnIndex, 'asc'),
    );
}

$allProjects = $projectsT->getProjectsFromJobJackets($filters['project_id']);
$holdTypesT = new JobJacketHoldTypes();
$allHoldTypes = $holdTypesT->fetchActive();

function getProjectUserAssignmentList()
{
    $res = mysql_query("SELECT DISTINCT
                                    users.id,
                                    users.first_name,
                                    users.last_name
                                FROM users
                                INNER JOIN projects ON projects.production_coordinator = users.id
                                INNER JOIN user_roles ON users.id = user_roles.user_id
                                INNER JOIN roles ON user_roles.role_id = roles.id
                                INNER JOIN role_permissions ON roles.id = role_permissions.role_id
                                INNER JOIN resources ON role_permissions.resource_id = resources.id
                                INNER JOIN pace_jobs ON projects.id = pace_jobs.project_id
                                INNER JOIN pace_job_parts ON pace_jobs.id = pace_job_parts.pace_job_id
                                INNER JOIN job_jackets ON pace_job_parts.id = job_jackets.pace_job_part_id AND job_jackets.is_archived = 0
                                WHERE
									users.active=1
                                    AND projects.active=1
                                    AND projects.is_test_project = 0
                                    AND (roles.role_name='Rex Coordinator' OR resources.resource_name='Rex Coordinating')
                                ORDER BY users.first_name, users.last_name
                                ");

    $options = array();

    while ($row = mysql_fetch_assoc($res)) {
        $options[] = array(
            'id' => (int)$row['id'],
            'name' => trim("{$row['first_name']} {$row['last_name']}"),
        );
    }

    return $options;
}

$productionCoordinators = getProjectUserAssignmentList();

?>
    <!DOCTYPE html
            PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>Job Jackets List</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
        <link rel="stylesheet" href="//cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
        <link rel="stylesheet" href="../css/product_change_request.css"/>
        <link rel="stylesheet" href="job_jackets.css?v5=5"/>
        <link rel="stylesheet" type="text/css" href="DataTables/datatables.min.css"/>
        <link rel="stylesheet" href="job_jackets_index.css?v26=26"/>
        <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css"
              media="screen"/>
    </head>
<body class="pcr_index jj_index">
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <div style="margin-bottom: 10px;">
                <h5 style="display: inline;">Job Jackets</h5>

                <a style="float: right;" href="new.php">
                    <p style='line-height: 16px; float: right;'>
                        <img src="../images/grey_plus.png" style="vertical-align: middle;"/> Add New Job Jacket
                    </p>
                </a>

                <a style="float: right; margin-right: 30px; text-decoration: none;"
                   href="../ContactLists/index.php?projectId=<?php if ($filters['project_id']) echo $filters['project_id']; ?>"
                   target="_blank">
                    <img src="../images/email.png" style="vertical-align: middle;"/> Contact Lists
                </a>

                <span id="exportJobJacketListPage" style="float: right; margin-right: 30px;">
                    Export To File
                </span>
            </div>
            <div>
                <div class="filters">
                    <form action="index.php" method="get">
                        <table class="pcr_layout no-bottom-pad-tds">
                            <tbody>
                            <tr>
                                <td><label>Location</label></td>
                                <td><label>Department</label></td>
                                <td><label>Type</label></td>
                                <td><label>Assignee</label></td>
                                <td><label>Project</label></td>
                                <td><label>Comp Level</label></td>
                                <td><label>Tier</label></td>
                                <td><label>Pod</label></td>
                                <td><label>Part</label></td>
                                <td><label>JJ Status</label></td>
                                <td><label>Hold</label></td>
                                <td><label>Rush</label></td>
                                <td><label>OCA</label></td>
                            </tr>
                            <tr>
                                <td>
                                    <select name="filters[location_id]" id="filters_location_id" tabindex="0">
                                        <option value="">All</option>
                                        <?php
                                        foreach ($allLocations as $allLocation) {
                                            $sel = ($filters['location_id'] == $allLocation->id) ? 'selected="selected"' : '';
                                            echo "<option {$sel} value='{$allLocation->id}'>{$allLocation->name}</option>";
                                        }
                                        ?>
                                    </select>
                                </td>
                                <td>
                                    <select name="filters[department_id]" id="filters_department_id" tabindex="0">
                                        <option value="">All</option>
                                        <?php
                                        foreach ($allDepartments as $allDepartment) {
                                            $sel = ($filters['department_id'] == $allDepartment->id) ? 'selected="selected"' : '';
                                            echo "<option {$sel} value='{$allDepartment->id}'>{$allDepartment->name}</option>";
                                        }
                                        ?>
                                        <option value="routing" <?php if ($filters['department_id'] === 'routing') echo 'selected="selected"'; ?>>
                                            Routing
                                        </option>
                                    </select>
                                </td>
                                <td>
                                    <select name="filters[job_jacket_type_id]" id="filters_job_jacket_type_id"
                                            tabindex="1">
                                        <option value="">All</option>
                                        <?php
                                        foreach ($allJobJacketTypes as $allJobJacketType) {
                                            $sel = ($filters['job_jacket_type_id'] == $allJobJacketType->id) ? 'selected="selected"' : '';
                                            echo "<option {$sel} value='{$allJobJacketType->id}'>{$allJobJacketType->name}</option>";
                                        }
                                        ?>
                                    </select>
                                </td>
                                <td>
                                    <select name="filters[assignee_user_id]" id="filters_assignee_user_id" tabindex="2">
                                        <option <?php if ($filters['assignee_user_id'] === 'all') echo 'selected="selected"'; ?>
                                                value="all">All
                                        </option>

                                        <option <?php if ($filters['assignee_user_id'] === 'unassigned') echo 'selected="selected"'; ?>
                                                value="unassigned">Unassigned
                                        </option>

                                        <?php foreach (SecondaryDepartmentHelper::allSecondaries() as $secondaryDep) { ?>
                                            <option <?php if ($filters['assignee_user_id'] === $secondaryDep) echo 'selected="selected"'; ?>
                                                    value="<?php echo $secondaryDep; ?>"><?php echo $secondaryDep; ?>
                                            </option>
                                        <?php } ?>

                                        <?php
                                        foreach ($allUsers as $allUser) {
                                            $sel = ($filters['assignee_user_id'] == $allUser->id) ? 'selected="selected"' : '';
                                            echo "<option {$sel} value='{$allUser->id}'>{$allUser->getFirstInitialLastName()}</option>";
                                        }
                                        ?>
                                    </select>
                                </td>
                                <td>
                                    <select name="filters[project_id]" id="filters_project_id" tabindex="3">
                                        <option value="active" <?php echo ($filters['project_id'] === 'active') ? 'selected="selected"' : ''; ?>>
                                            Active
                                        </option>
                                        <option value="inactive" <?php echo ($filters['project_id'] === 'inactive') ? 'selected="selected"' : ''; ?>>
                                            Inactive
                                        </option>
                                        <option value="all" <?php echo ($filters['project_id'] === 'all') ? 'selected="selected"' : ''; ?>>
                                            All
                                        </option>
                                        <?php
                                        foreach ($allProjects as $allProject) {
                                            $sel = ((int)$filters['project_id'] === (int)$allProject->id) ? 'selected="selected"' : '';
                                            echo "<option {$sel} value='{$allProject->id}'>{$allProject->code}</option>";
                                        }
                                        ?>
                                    </select>
                                </td>
                                <td>
                                    <select name="filters[composition_complexity]" id="filters_composition_complexity" tabindex="3">
                                        <option value="" <?php echo ($filters['composition_complexity'] === '') ? 'selected="selected"' : ''; ?>>All</option>
                                        <option value="unassigned" <?php echo ($filters['composition_complexity'] === 'unassigned') ? 'selected="selected"' : ''; ?>>None</option>
                                        <?php
                                        for ($tierI = 1; $tierI <= Project::maxCompositionComplexity(); $tierI++) {
                                            $sel = ($filters['composition_complexity'] !== 'unassigned' && $filters['composition_complexity'] !== '' && (int)$filters['composition_complexity'] === $tierI) ? 'selected="selected"' : '';
                                            echo "<option {$sel} value='{$tierI}'>{$tierI}</option>";
                                        }
                                        ?>
                                    </select>
                                </td>
                                <td>
                                    <select name="filters[tier]" id="filters_tier" tabindex="3">
                                        <option value="" <?php echo ($filters['tier'] === '') ? 'selected="selected"' : ''; ?>>All</option>
                                        <option value="unassigned" <?php echo ($filters['tier'] === 'unassigned') ? 'selected="selected"' : ''; ?>>None</option>
                                        <?php
                                        for ($tierI = 0; $tierI <= Project::maxTier(); $tierI++) {
                                            $sel = ($filters['tier'] !== 'unassigned' && $filters['tier'] !== '' && (int)$filters['tier'] === $tierI) ? 'selected="selected"' : '';
                                            echo "<option {$sel} value='{$tierI}'>{$tierI}</option>";
                                        }
                                        ?>
                                    </select>
                                </td>
                                <td>
                                    <select name="filters[pod]" id="filters_pod" tabindex="3">
                                        <option value="" <?php echo ($filters['pod'] === '') ? 'selected="selected"' : ''; ?>>All</option>
                                        <option value="0" <?php echo ($filters['pod'] === 0) ? 'selected="selected"' : ''; ?>>None</option>
                                        <?php
                                        for ($podI = 1; $podI <= JobJacket::$defaultNumPods; $podI++) {
                                            $sel = ($filters['pod'] === $podI) ? 'selected="selected"' : '';
                                            echo "<option {$sel} value='{$podI}'>{$podI}</option>";
                                        }
                                        ?>
                                    </select>
                                </td>
                                <td>
                                    <input type="type" id="filters_job_part" name="filters[job_part]" tabindex="4"
                                           value="<?php echo $filters['job_part']; ?>">
                                </td>
                                <td>
                                    <select name="filters[job_jacket_status]" id="filters_job_jacket_status"
                                            tabindex="5">
                                        <option value="active" <?php if ($filters['job_jacket_status'] === 'active') echo 'selected="selected"'; ?>>
                                            Active
                                        </option>
                                        <option value="active_rejected" <?php if ($filters['job_jacket_status'] === 'active_rejected') echo 'selected="selected"'; ?>>
                                            Active Rejected
                                        </option>
                                        <option value="active_approved" <?php if ($filters['job_jacket_status'] === 'active_approved') echo 'selected="selected"'; ?>>
                                            Active Approved
                                        </option>
                                        <option value="active_out_for_proof" <?php if ($filters['job_jacket_status'] === 'active_out_for_proof') echo 'selected="selected"'; ?>>
                                            Active Out for Proof
                                        </option>
                                        <option value="active_never_proofed" <?php if ($filters['job_jacket_status'] === 'active_never_proofed') echo 'selected="selected"'; ?>>
                                            Active Never Proofed
                                        </option>
                                        <option value="archived" <?php if ($filters['job_jacket_status'] === 'archived') echo 'selected="selected"'; ?>>
                                            Archived
                                        </option>
                                        <option value="either" <?php if ($filters['job_jacket_status'] === 'either') echo 'selected="selected"'; ?>>
                                            All
                                        </option>
                                    </select>
                                </td>
                                <td>
                                    <select name="filters[job_jacket_hold]" id="filters_job_jacket_hold"
                                            tabindex="5">
                                        <option value="none" <?php if ($filters['job_jacket_hold'] === 'none') echo 'selected="selected"'; ?>>
                                            No Holds
                                        </option>
                                        <option value="with" <?php if ($filters['job_jacket_hold'] === 'with') echo 'selected="selected"'; ?>>
                                            Only Holds
                                        </option>
                                        <option value="either" <?php if ($filters['job_jacket_hold'] === 'either') echo 'selected="selected"'; ?>>
                                            Either
                                        </option>
                                    </select>
                                </td>
                                <td>
                                    <select name="filters[job_jacket_rush]" id="filters_job_jacket_rush"
                                            tabindex="5">
                                        <option value="all" <?php if ($filters['job_jacket_rush'] === 'all') echo 'selected="selected"'; ?>>
                                            All
                                        </option>
                                        <option value="any_1_2_3_6" <?php if ($filters['job_jacket_rush'] === 'any_1_2_3_6') echo 'selected="selected"'; ?>>
                                            All Rushed
                                        </option>
                                        <option value="any_3_6" <?php if ($filters['job_jacket_rush'] === 'any_3_6') echo 'selected="selected"'; ?>>
                                            L1 &amp; L1E
                                        </option>
                                        <?php foreach (JobJacketRushEnum::statusInfo(false, null, false) as $jjRushEnumOpt => $jjRushInfo) { ?>
                                            <option value="match_<?php echo $jjRushEnumOpt; ?>" <?php if ($filters['job_jacket_rush'] === "match_{$jjRushEnumOpt}") echo 'selected="selected"'; ?>>
                                                <?php echo $jjRushInfo['abbr']; ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                </td>
                                <td>
                                    <select name="filters[job_jacket_oca]" id="filters_job_jacket_oca"
                                            tabindex="5">
                                        <option value="none" <?php if ($filters['job_jacket_oca'] === 'none') echo 'selected="selected"'; ?>>
                                            No OCA
                                        </option>
                                        <option value="only" <?php if ($filters['job_jacket_oca'] === 'only') echo 'selected="selected"'; ?>>
                                            Only OCA
                                        </option>
                                        <option value="either" <?php if ($filters['job_jacket_oca'] === 'either') echo 'selected="selected"'; ?>>
                                            Either
                                        </option>
                                    </select>
                                </td>
                            </tr>
                            </tbody>
                        </table>

                        <table class="pcr_layout no-bottom-pad-tds" style="width: auto;">
                            <tbody>
                            <tr>
                                <td><label>Description</label></td>
                                <td><label>Partial Proof</label></td>
                                <td><label>Show Notes</label></td>
                                <td><label>PC</label></td>
                                <td></td>
                            </tr>
                            <tr>
                                <td>
                                    <input type="text" name="filters[description]" tabindex="6"
                                           value="<?php echo $filters['description']; ?>">
                                </td>
                                <td>
                                    <select name="filters[job_jacket_partial_proof]"
                                            id="filters_job_jacket_partial_proof"
                                            tabindex="5">
                                        <option value="none" <?php if ($filters['job_jacket_partial_proof'] === 'none') echo 'selected="selected"'; ?>>
                                            No Partial Proof
                                        </option>
                                        <option value="only" <?php if ($filters['job_jacket_partial_proof'] === 'only') echo 'selected="selected"'; ?>>
                                            Only Partial Proof
                                        </option>
                                        <option value="either" <?php if ($filters['job_jacket_partial_proof'] === 'either') echo 'selected="selected"'; ?>>
                                            Either
                                        </option>
                                    </select>
                                </td>
                                <td>
                                    <input name="filters[show_notes]"
                                           type="radio"
                                           value="1"
                                            <?php if ($filters['show_notes']) echo 'checked="checked"'; ?>
                                           tabindex="6"/> Yes

                                    <input name="filters[show_notes]"
                                           type="radio"
                                           value="0"
                                            <?php if (!$filters['show_notes']) echo 'checked="checked"'; ?>
                                           /> No
                                </td>
                                <td>
                                    <select name="filters[production_coordinator]" id="filters_production_coordinator" tabindex="0">
                                        <option value="">All</option>
                                        <?php
                                        foreach ($productionCoordinators as $productionCoordinator) {
                                            $sel = ($filters['production_coordinator'] == $productionCoordinator['id']) ? 'selected="selected"' : '';
                                            echo "<option {$sel} value='{$productionCoordinator['id']}'>{$productionCoordinator['name']}</option>";
                                        }
                                        ?>
                                    </select>
                                </td>
                                <td>
                                    <div class="filters-bottom-buttons">
                                        <input id="numToShowEntries" type="hidden" name="filters[numToShowEntries]"
                                               value="<?php echo $filters['numToShowEntries']; ?>"/>

                                        <input type="submit" name="Filters" value="Search" id="filters_submit"
                                               tabindex="7">

                                        <a href="index.php?clearFilters=1"><img src="../images/broom.png"
                                                                                title="Reset Filters"/></a>
                                    </div>
                                </td>
                            </tr>
                            </tbody>
                        </table>
                    </form>
                </div>
                <div>
                    <table id="main-table">
                        <thead>
                        <tr>
                            <th></th>
                            <th></th>
                            <th title="Location">Loc</th>
                            <th title="Department">Dept</th>
                            <th title="Assignee">Assignee</th>
                            <th title="EPace Job / Part">EPace</th>
                            <th>Project</th>
                            <th title="Side">Sd</th>
                            <th>Description</th>
                            <th>Rush</th>
                            <th>RT Due</th>
                            <th title="Image Librarian Due">ILib Due</th>
                            <th title="Data Due">Data Due</th>
                            <th title="VDS Due">VDS Due</th>
                            <th title="Proof Due">Proof Due</th>
                            <th>Hold</th>
                            <th>OCA</th>
                            <th title="Correction Quantity">CQ</th>
                            <th>RT/PC Note</th>
                            <th>VDS/QC Note</th>
                            <th>Comp Lev</th>
                            <th title="R1 Proofs">R1</th>
                            <th title="R2 Proofs">R2</th>
                            <th title="Files To Printer">Files</th>
                            <th>Type</th>
                            <th>PC</th>
                            <th>Pod</th>
                        </tr>
                        </thead>
                    </table>
                </div>
                <div>
                    <form action="indexMassAssignment.php" method="post" id="mass_assignment_form">
                        <div class="mass-assignment-row">
                            <div class="mass-assignment-col" style="<?php if (!$allowedToChangeLocation) {
                                echo "display: none;";
                            } ?>">
                                <label for="mass_assignment_location_id">Location</label>

                                <select name="massAssignment[location_id]" id="mass_assignment_location_id">
                                    <option value=""></option>
                                    <?php
                                    foreach ($allLocations as $allLocation) {
                                        echo "<option value='{$allLocation->id}'>{$allLocation->name}</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="mass-assignment-col">
                                <label for="mass_assignment_department_id">Department</label>

                                <select name="massAssignment[department_id]" id="mass_assignment_department_id">
                                    <option value=""></option>
                                    <?php
                                    foreach ($allDepartments as $allDepartment) {
                                        echo "<option value='{$allDepartment->id}'>{$allDepartment->name}</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="mass-assignment-col">
                                <label for="mass_assignment_composition_complexity">Comp Level</label>

                                <select name="massAssignment[composition_complexity]" id="mass_assignment_composition_complexity">
                                    <option value=""></option>
                                    <?php
                                    for ($podIM = 1; $podIM <= Project::maxCompositionComplexity(); $podIM++) {
                                        echo "<option value='{$podIM}'>{$podIM}</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <?php if (in_array($User->username, array('cgonzalez', 'dgolan', 'fcisneros', 'fharami', 'krio', 'vsita',), true)) { ?>
                                <div class="mass-assignment-col">
                                    <label for="mass_assignment_pod">Pod</label>

                                    <select name="massAssignment[pod]" id="mass_assignment_pod">
                                        <option value=""></option>
                                        <option value="0">None</option>
                                        <?php
                                        for ($podIM = 1; $podIM <= JobJacket::$defaultNumPods; $podIM++) {
                                            echo "<option value='{$podIM}'>{$podIM}</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                            <?php } ?>
                            <div class="mass-assignment-col">
                                <label for="mass_assignment_assigned_user_id">Assignee</label>

                                <select name="massAssignment[assigned_user_id]" id="mass_assignment_assigned_user_id">
                                    <option value=""></option>
                                </select>
                            </div>

                            <?php if (JobJacketRushEnum::canEditRush($User)) { ?>
                                <div class="mass-assignment-col">
                                    <label for="mass_assignment_is_rush">Rush</label>

                                    <select name="massAssignment[is_rush]" id="mass_assignment_is_rush">
                                        <option value="no_change"></option>

                                        <?php
                                        foreach (JobJacketRushEnum::statusInfo(false, null, false) as $jjRushEnumOpt => $jjRushInfo) {
                                            echo "<option value='{$jjRushEnumOpt}'>" . $jjRushInfo['abbr'] . "</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                            <?php } ?>

                            <?php if ($allowedToUpdateProofDue) { ?>
                                <div style="max-width: 250px;" class="mass-assignment-col">
                                    <label for="mass_assignment_rt_due">RT Due</label>
                                    <input type="text" id="mass_assignment_rt_due" name="massAssignment[rt_due]">
                                </div>

                                <div style="max-width: 250px;" class="mass-assignment-col">
                                    <label for="mass_assignment_image_librarian_due">Img Lib Due</label>
                                    <input type="text" id="mass_assignment_image_librarian_due"
                                           name="massAssignment[image_librarian_due]">
                                </div>

                                <div style="max-width: 250px;" class="mass-assignment-col">
                                    <label for="mass_assignment_data_due">Data Due</label>
                                    <input type="text" id="mass_assignment_data_due" name="massAssignment[data_due]">
                                </div>

                                <div style="max-width: 250px;" class="mass-assignment-col">
                                    <label for="mass_assignment_vds_due">VDS Due</label>
                                    <input type="text" id="mass_assignment_vds_due" name="massAssignment[vds_due]">
                                </div>

                                <div style="max-width: 250px;" class="mass-assignment-col">
                                    <label for="mass_assignment_proof_due">Proof Due</label>
                                    <input type="text" id="mass_assignment_proof_due" name="massAssignment[proof_due]">
                                </div>
                            <?php } ?>
                        </div>
                        <div class="mass-assignment-row">
                            <div class="mass-assignment-col mass-assignment-note-col">
                                <label for="mass_assignment_note">Note</label>
                                <textarea name="massAssignment[note]"
                                          id="mass_assignment_note"
                                          rows="5"></textarea>
                            </div>

                            <?php if ($allowedToClearNotes) { ?>
                                <div style="max-width: 250px;" class="mass-assignment-col">
                                    <label for="mass_assignment_clear_note">Clear Existing Note</label>
                                    <input type="checkbox"
                                           id="mass_assignment_clear_note"
                                           name="massAssignment[clear_note]">
                                </div>
                            <?php } ?>

                            <div class="mass-assignment-col">
                                <div>
                                    <label for="isOnHold">Hold</label>

                                    <select name="isOnHold" id="isOnHold">
                                        <option value=""></option>
                                        <option value="1">Add Hold</option>
                                        <option value="0">Remove Hold</option>
                                    </select>
                                </div>

                                <div id="hold_reasons_wrap">
                                    <label>Hold Reasons</label>

                                    <?php
                                    foreach ($allHoldTypes as $allHoldType) {
                                        echo "<div>
                                                <label class='hold-reason-types-label'><input type='checkbox' name='hold_reason_types[]' class='hold-reason-types-chk' value='{$allHoldType->id}' />{$allHoldType->name}</label>
                                              </div>";
                                    }
                                    ?>

                                    <textarea name="custom_hold_reason"
                                              id="custom_hold_reason"
                                              class="custom-hold-reason-txt"
                                              placeholder="Custom hold reason"></textarea>
                                </div>
                            </div>

                            <div class="mass-assignment-col">
                                <!-- DEV -->
                                <?php
                                if (isset($filters['project_id'])
                                        && is_numeric($filters['project_id'])
                                        && (int)$filters['project_id']) {
                                    $projectsTable = new Projects();
                                    $project = $projectsTable->fetchById($filters['project_id']);

                                    ?>
                                    <div style="float: left; margin-left: 40px;">
                                        <label for="job_jacket_is_partial_proof">Partial Proof</label>
                                        <input type="hidden" name="subset_partial_proof" id="subset_partial_proof"
                                               value=""/>
                                        <span class="expand_proof"
                                              style="position: relative; float: right; top: -30px; left: 160px; cursor: pointer;"><img
                                                    class="show_partial_proof" data-id="23587"
                                                    title="Expand Partial Proof" style="margin-bottom: -5px;" width="18"
                                                    height="16" src="../images/nav_plus.png"> Expand</span>
                                        <details
                                                class="d-none <?php //echo empty($_SESSION["partial_proof_subset"]) ? 'd-none' : ''; ?> ">
                                            <summary>Subsets</summary>
                                            <ul class="subset_list">

                                                <li>
                                                    <label><input type="checkbox" class="subset_proof_partial_all"
                                                                  name="subset_all" value="all"
                                                                  onclick="selectPartialProof()"/>Select All</label>
                                                </li>
                                                <?php
                                                foreach ($project->getSubsets('name') as $subset) {
                                                    $subset_id = $subset_id . $subset->id . ',';
                                                    array_push($list_subset_partial_proof, array('id' => $subset->id, 'name' => $subset->name)); ?>
                                                    <li>
                                                        <label><input type="checkbox"
                                                                      class="subset_proof_partial pp_<?php echo $subset->id; ?>"
                                                                      name="subset_<?php echo $subset->id; ?>"
                                                                      value="<?php echo $subset->id; ?>" <?php echo (in_array($subset->id, $_SESSION["partial_proof_subset"]) === false) ? '' : 'checked'; ?>/><?php echo $subset->name; ?>
                                                        </label>
                                                    </li>
                                                <?php } ?>
                                            </ul>
                                        </details>
                                    </div>

                                    <div style="float: left; margin-left: 10px; margin-top: 5px;">

                                        <label class="switch switch-flat">
                                            <input class="switch-input" id="partial_proof"
                                                   type="checkbox" <?php echo empty($_SESSION["partial_proof_subset"]) ? '' : 'checked'; ?>/>
                                            <span class="switch-label" data-on="On" data-off="Off"></span>
                                            <span class="switch-handle"></span>
                                        </label>
                                    </div>
                                <?php } ?>
                            </div>
                        </div>
                        <div>
                            <input type="submit" value="Edit RT/PC Notes" id="mass_assignment_submit_rt_pc"
                                   class="mass-submit-button"/>
                            <input type="submit" value="Edit VDS/QC Notes" id="mass_assignment_submit_vds_qc"
                                   class="mass-submit-button"/>
                            <input type="submit" value="Edit Partial Proof" id="mass_assignment_submit_partial_proof"
                                   class="mass-submit-button"/>
                            <input type="button" value="Over Due" id="mass_assignment_submit_over_due"
                                   class="mass-submit-button"/>

                            <div id="mass_assignment_loading">
                                <img src="../images/spinner.gif"/>
                                <span>Saving...</span>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <script type="text/javascript" src="assets/pdfmake.min.js"></script>
    <script type="text/javascript" src="assets/vfs_fonts.js"></script>
    <script type="text/javascript" src="DataTables/datatables.min.js"></script>
    <script src="//cdn.jsdelivr.net/npm/flatpickr" type="text/javascript"></script>
    <script type="text/javascript" src="assets/moment.min.js"></script>
    <script type="text/javascript" src="assets/datetime-moment.js"></script>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert-dev.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.css"/>
    <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.js"></script>
    <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>

    <script type="text/javascript">
        var f = <?php echo json_encode($filters); ?>;
        var tableOrder = <?php echo json_encode($tableOrder); ?>;
        var pageStart = <?php echo json_encode($pageStart); ?>;
        var allowedToUpdateproofDue = <?php echo json_encode($allowedToUpdateProofDue); ?>;
        var allowedToClearNotes = <?php echo json_encode($allowedToClearNotes); ?>;
        var jj_partial_proof = '';
        var $subset_id = '';
        $subset_id = <?php echo json_encode($subset_id); ?>;
        var list_subset_partial_proof = <?php echo json_encode($list_subset_partial_proof); ?>;
        var allHoldTypes = <?php echo json_encode($allHoldTypes->toArray()); ?>;
        var showProofDue = <?php echo ($showProofDue) ? 'true' : 'false'; ?>
    </script>

    <script type="text/javascript" src="index.js?z33=33"></script>
    <script type="text/javascript" src="user_assignment_input.js?v4=4"></script>
<?php include('../includes/footer.php'); ?>