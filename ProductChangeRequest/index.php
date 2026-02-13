<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.PCRRequests.php');

$pcrStatusesT = new PCRStatuses();
$projectsT = new Projects();
$addSubsetsT = new PCRAdditionalSubsets();
$changeTypesT = new PCRChangeTypes();
$prioritiesT = new PCRPriorities();
$projectDivisionsT = new ProjectDivisions();

$allStatuses = $pcrStatusesT->fetchAll();
$allProjects = $projectsT->fetchInPCR();
$allAdditionalSubsets = $addSubsetsT->fetchAll();
$allChangeTypes = $changeTypesT->fetchAll();
$allPriorities = $prioritiesT->fetchAll();
$allProjectDivisions = $projectDivisionsT->fetchAllForList();

$pendingStatus = $pcrStatusesT->fetchByName('Pending');

$filters = array(
    'f_status_id' => $pendingStatus->id,
    'f_project_id' => '',
    'f_subset_id' => '',
    'f_change_type_id' => '',
    'f_project_division_id' => '',
    'f_staged' => '',
    'f_priority_id' => '',
    'f_urgent' => '',
    'f_for_engineering_meeting' => '',
    'numToShowEntries' => 25,
    'set' => false
);

if (isset($_GET['Filters'])) {
    $filters['f_status_id'] = $_GET['f_status_id'];
    $filters['f_project_id'] = $_GET['f_project_id'];
    $filters['f_subset_id'] = $_GET['f_subset_id'];
    $filters['f_change_type_id'] = $_GET['f_change_type_id'];
    $filters['f_project_division_id'] = $_GET['f_project_division_id'];
    $filters['f_staged'] = $_GET['f_staged'];
    $filters['f_priority_id'] = $_GET['f_priority_id'];
    $filters['f_urgent'] = isset($_GET['f_urgent']) ? 1 : '';
    $filters['f_for_engineering_meeting'] = isset($_GET['f_for_engineering_meeting']) ? 1 : '';
    $filters['numToShowEntries'] = (int)$_GET['numToShowEntries'];
    $filters['set'] = true;
}
?>
    <!DOCTYPE html
            PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>PCR</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
        <link rel="stylesheet" href="../css/product_change_request.css?ver=7"/>

        <link href="../script/datatables/media/css/jquery.dataTables.min.css" rel="stylesheet" media="screen">
        <link href="../script/datatables/media/css/jquery.dataTables_themeroller.css" rel="stylesheet" media="screen">

        <style type="text/css">
            #content {
                width: 97%;
                padding-right: 35px !important;
            }

            #staged_filter_wrap {
                margin-top: 5px;
            }

            #f_project_id {
                max-width: 225px;
            }
        </style>
    </head>
<body class="pcr_index">
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <div style="margin-bottom: 10px;">
                <h5 style="display: inline;">Product Change Requests</h5>
                <a style="float: right;" href="new.php">
                    <p style='line-height: 16px; float: right;'>
                        <img src="../images/grey_plus.png" style="vertical-align: middle;"/> Create PCR
                    </p>
                </a>
            </div>
            <div>
                <div class="filters">
                    <form action="" method="get">
                        <table class="pcr_layout no-bottom-pad-tds">
                            <tbody>
                            <tr>
                                <td><label>Status</label></td>
                                <td><label>Project</label></td>
                                <td><label>Division</label></td>
                                <td><label>Component</label></td>
                                <td><label>Type</label></td>
                                <td><label>Priority</label></td>
                                <td><Label>Urgent</Label></td>
                                <td><Label>Engineering</Label></td>
                                <td></td>
                            </tr>
                            <tr>
                                <td>
                                    <select name="f_status_id" id="f_status_id">
                                        <option value="">All</option>
                                        <?php
                                        foreach ($allStatuses as $allStatus) {
                                            $sel = ($filters['f_status_id'] == $allStatus->id) ? 'selected="selected"' : '';
                                            echo "<option {$sel} value='{$allStatus->id}'>{$allStatus->name}</option>";
                                        }
                                        ?>
                                    </select>
                                </td>
                                <td>
                                    <select name="f_project_id" id="f_project_id">
                                        <option value="">All</option>
                                        <?php
                                        foreach ($allProjects as $allProject) {
                                            $sel = ($filters['f_project_id'] == $allProject->id) ? 'selected="selected"' : '';
                                            $allProjSelText = $allProject->code;
                                            $allProjDistType = detectProjectDistributionType($allProject);

                                            if ($allProjDistType->name === 'TEL Unstaged' || $allProjDistType->name === 'TEL') {
                                                if ($allProject->name) {
                                                    $allProjSelText .= " - " . $allProject->name;
                                                }

                                                $allProjSelText .= " ($allProjDistType->name)";
                                            }

                                            echo "<option {$sel} value='{$allProject->id}'>{$allProjSelText}</option>";
                                        }
                                        ?>
                                    </select>
                                </td>
                                <td>
                                    <select name="f_project_division_id" id="f_project_division_id">
                                        <option value="">All Divisions</option>
                                        <?php
                                        foreach ($allProjectDivisions as $allProjectDivision) {
                                            $sel = ($filters['f_project_division_id'] == $allProjectDivision->id) ? 'selected="selected"' : '';
                                            echo "<option {$sel} value='{$allProjectDivision->id}'>{$allProjectDivision->name}</option>";
                                        }
                                        ?>
                                    </select>

                                    <div id="staged_filter_wrap">
                                        <select name="f_staged" id="f_staged">
                                            <option <?php if ($filters['f_staged'] === 'all') echo 'selected="selected"'; ?>
                                                    value="all">Include Staged & Unstaged
                                            </option>
                                            <option <?php if ($filters['f_staged'] === 'staged') echo 'selected="selected"'; ?>
                                                    value="staged">Staged Only
                                            </option>
                                            <option <?php if ($filters['f_staged'] === 'unstaged') echo 'selected="selected"'; ?>
                                                    value="unstaged">Unstaged Only
                                            </option>
                                        </select>
                                    </div>
                                </td>
                                <td>
                                    <select name="f_subset_id" id="f_subset_id">
                                        <option value="">All</option>
                                        <optgroup label="Project Subsets" id="subset_ids_opt"></optgroup>
                                        <optgroup label="Additional Components">
                                            <?php
                                            foreach ($allAdditionalSubsets as $allAdditionalSubset) {
                                                $sub_val = 'pcr_subset_id_' . $allAdditionalSubset->id;
                                                $sel = ($filters['f_subset_id'] == $sub_val) ? 'selected="selected"' : '';
                                                echo '<option ' . $sel . ' value="' . $sub_val . '">' . $allAdditionalSubset->name . '</option>';
                                            }
                                            ?>
                                        </optgroup>
                                    </select>
                                </td>
                                <td>
                                    <select name="f_change_type_id" id="f_change_type_id">
                                        <option value="">All</option>
                                        <?php
                                        foreach ($allChangeTypes as $allChangeType) {
                                            $sel = ($filters['f_change_type_id'] == $allChangeType->id) ? 'selected="selected"' : '';
                                            echo '<option ' . $sel . ' value="' . $allChangeType->id . '">' . $allChangeType->name . '</option>';
                                        }
                                        ?>
                                    </select>
                                </td>
                                <td>
                                    <select name="f_priority_id" id="f_priority_id">
                                        <option value="">All</option>
                                        <?php
                                        foreach ($allPriorities as $allPriority) {
                                            $sel = ($filters['f_priority_id'] == $allPriority->id) ? 'selected="selected"' : '';
                                            echo '<option ' . $sel . ' value="' . $allPriority->id . '">' . $allPriority->name . '</option>';
                                        }
                                        ?>
                                    </select>
                                </td>
                                <td>
                                    <input type="checkbox" name="f_urgent"
                                           id="f_urgent" <?php if (!empty($filters['f_urgent'])) echo "checked='checked'" ?> />
                                </td>
                                <td>
                                    <input type="checkbox" name="f_for_engineering_meeting"
                                           id="f_for_engineering_meeting" <?php if (!empty($filters['f_for_engineering_meeting'])) echo "checked='checked'" ?> />
                                </td>
                                <td>
                                    <input id="numToShowEntries" type="hidden" name="numToShowEntries"
                                           value="<?php echo $filters['numToShowEntries']; ?>"/>

                                    <input type="submit" name="Filters" value="Submit">

                                    <a href="index.php"><img src="../images/broom.png" title="Reset Filters"/></a>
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
                            <th>View</th>
                            <th>Submitted</th>
                            <th>Due</th>
                            <th>CB Due</th>
                            <th>Status Updated</th>
                            <th>Status</th>
                            <th>Project</th>
                            <th>Type</th>
                            <th>Priority</th>
                            <th>Component(s)</th>
                        </tr>
                        </thead>
                    </table>
                </div>
                <div id="bagWrap">
                    <div>
                        <button id="addRequestToBag">Add Selected PCRs To Stitch Job Bag</button>
                    </div>
                    <div>
                        <h5>Current Stitch Job Bag</h5>

                        <span id="currentBagCount">0 PCRs in bag</span>

                        <ul id="bagList"></ul>
                    </div>
                    <div>
                        <button id="finalizeBag">Finalize Stitch Job Bag (send to stitcher)</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script type="text/javascript" src="//code.jquery.com/jquery-1.9.1.min.js"></script>
    <script type="text/javascript" src="//cdnjs.cloudflare.com/ajax/libs/moment.js/2.8.4/moment.min.js"></script>
    <script type="text/javascript" src="../script/datatables/media/js/jquery.dataTables.min.js"></script>
    <script type="text/javascript" src="//cdn.datatables.net/plug-ins/1.10.12/sorting/datetime-moment.js"></script>

    <script type="text/javascript">
        var f = <?php echo json_encode($filters); ?>;
    </script>

    <script type="text/javascript" src="index.js?ver8=8"></script>
    <script type="text/javascript" src="stitch_job_bag.js?ver=1"></script>
<?php include('../includes/footer.php'); ?>