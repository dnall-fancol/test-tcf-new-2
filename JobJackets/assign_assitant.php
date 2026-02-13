<?php

ini_set("max_execution_time", "160");
set_time_limit(160);

require_once('../login/loginChecker.php');
require_once('../includes/class.JobJackets.php');
require_once('../includes/class.Departments.php');
require_once('../includes/class.PaceJobs.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.PaceJobParts.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.CardPanels.php');

/*if ($User->username !== 'krio') {
    die("Page undergoing maintenance.");
}*/

if ($User->username === 'krio') {
    $log = true;
}

if ($log) {
    ini_set('display_startup_errors', 1);
    ini_set('display_errors', 1);
    error_reporting(-1);
}

$assigneesDepartmentList = assignmentChoices();
$jobJacketsT = new JobJackets();
$departmentsT = new Departments();
$paceJobsT = new PaceJobs();
$projectsT = new Projects();
$paceJobPartsT = new PaceJobParts();
$subsetsT = new Subsets();
$cardpanelsT = new CardPanels();

$sort = "";
if (isset($_GET["sort"])) {
    $sort = $_GET["sort"];
}

$countUnAssigned = 0;
$countUnAssignedImpo = 0;
$unAssignedLibrarian = 0;

$dep = 'Img Lib / Retouch';
$dep_name = "Retoucher";
if (isset($_GET["dep"])) {
    $dep = $_GET["dep"];
}

if ($dep == 'Img Lib / Retouch') {
    $dep_name = "Retoucher";
    $unAssigned = $jobJacketsT->fetchAllByUnAssignedByDepProjectActive(2);
    $countUnAssigned = count($unAssigned);
    $unAssignedImpo = $jobJacketsT->fetchAllByUnAssignedImpoByDepImpoProjectActive(2);
    $countUnAssignedImpo = count($unAssignedImpo);
    $unAssignedLibrarian = count($jobJacketsT->fetchAllByUnAssignedByDepProjectActive(6));
} else {
    $dep_name = "Operator";
    $department_id = $departmentsT->fetchByName($dep);
    if ($department_id != '') {
        $unAssigned = $jobJacketsT->fetchAllByUnAssignedByDepProjectActive($department_id["id"]);
        $countUnAssigned = count($unAssigned);
        $unAssignedImpo = $jobJacketsT->fetchAllByUnAssignedImpoByDepImpoProjectActive($department_id["id"]);
        $countUnAssignedImpo = count($unAssignedImpo);
        $unAssignedLibrarian = count($jobJacketsT->fetchAllByUnAssignedByDepProjectActive($department_id["id"]));
    }
}

$json = file_get_contents('../public_access/assign_assistant_active.json');
// Decode Json into an array
$json = json_decode($json, true);
$isMainUserList = false;

if ($User->username === 'rteachout'
    || $User->username === 'krio'
    || $User->username === 'ydelsol'
    || $User->hasRole('Rex Coordinator')) {
    $isMainUserList = true;

    if (isset($_GET["user_id"])) {
        $user_id = $_GET["user_id"];

        if (isset($json[$dep][$user_id]) && $json[$dep][$user_id] == 1) {
            $json[$dep][$user_id] = 0;
        } else {
            $json[$dep][$user_id] = 1;
        }

        $json = json_encode($json);
        file_put_contents('../public_access/assign_assistant_active.json', $json);
    }

    $json = file_get_contents('../public_access/assign_assistant_active.json');
    // Decode Json into an array
    $json = json_decode($json, true);
}

?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
            "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>TCF :: Assign Assistant Dashboard</title>
        <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/css/bootstrap.min.css"
              integrity="sha384-ggOyR0iXCbMQv3Xipma34MD+dH/1fQ784/j6cY/iJTQUOhcWr7x9JvoRxT2MZw1T"
              crossorigin="anonymous">
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
        <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css"
              media="screen"/>
        <link rel="stylesheet" type="text/css" media="all" href="../script/tablesorter-2.17.3/css/theme.default.css"/>
        <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.8.1/css/all.css"
              integrity="sha384-50oBUHEmvpQ+1lW4y57PTFmhCaXp0ML5d60M1M7uH2+nqUivzIebhndOJK28anvf"
              crossorigin="anonymous">

        <link href="../css/html5tooltips.css" rel="stylesheet">
        <link href="../css/html5tooltips.animation.css" rel="stylesheet">

        <link href="assign_assistant.css?v2=2" rel="stylesheet">
    </head>

    <div class="loader dnone"></div>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <h5>
                <div id="image_filters">
                    Assign Assistant Dashboard - Rex
                    <select id="sel_departments">
                        <option value="">Select by Department</option>
                        <?php
                        $selec = '';
                        foreach ($assigneesDepartmentList as $assigneesDepName => $assigneesDepList) {
                            if ($dep == $assigneesDepName) {
                                $selec = 'selected="selected"';
                            } else {
                                $selec = '';
                            }
                            echo "<option value='" . $assigneesDepName . "' " . $selec . ">" . $assigneesDepName . "</option>";
                        }
                        ?>
                    </select>
                    <input type="hidden" id="sort" value="<?php echo $sort ?>"/>
                </div>
                <span id="right_top_menu">
                <?php if ($countUnAssigned > 0 || $countUnAssigned > 0) {
                    echo 'RU: ';
                } ?>
                    <?php if ($countUnAssigned > 0) { ?>
                        <span class="count_ru px-1 mb-2 text-light bg-warning"><?php echo $countUnAssigned ?></span>
                        <span class="text-warning font-weight-bold">JJ</span>
                    <?php } ?>
                    <?php if ($countUnAssignedImpo > 0) { ?>
                        <span class="count_ru px-1 mb-2 text-light bg-danger"><?php echo $countUnAssignedImpo ?></span>
                        <span class="text-danger font-weight-bold">IMPO</span>
                    <?php } ?>
                    <?php if ($unAssignedLibrarian > 0) { ?>
                        <span class="count_ru px-1 mb-2 text-light bg-info"><?php echo $unAssignedLibrarian ?></span>
                        <span class="text-info font-weight-bold">IL</span>
                    <?php } ?>
                </span>
            </h5>
            <div id="action_buttons">
                <div class="alert-message d-none"></div>
            </div>

            <div class="container-fluid">
                <div class="row">
                    <table id="assigmentAssitantTable" class="table table-striped table-hover">
                        <thead>
                        <tr>
                            <th><i class="fa fa-sort" aria-hidden="true"></i></th>
                            <th><?php echo $dep_name; ?> <i class="fa fa-sort" aria-hidden="true"></i></th>
                            <th>Job Jacket <i class="fa fa-sort" aria-hidden="true"></i></th>
                            <th>Due Today <i class="fa fa-sort" aria-hidden="true"></i></th>
                            <th>On Hold <i class="fa fa-sort" aria-hidden="true"></i></th>
                            <th>Notes <i class="fa fa-sort" aria-hidden="true"></i></th>
                            <th>Corrections <i class="fa fa-sort" aria-hidden="true"></i></th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php
                        $bg_notes = 'background-color: #F5F5F5;';
                        $notes_color = 0;
                        echo '<pre>';
                        foreach ($assigneesDepartmentList as $assigneesDepName => $assigneesDepList) {
                            if ($assigneesDepName === $dep) {
                                foreach ($assigneesDepList['users'] as $assigneeUser) {
                                    if (isset($json[$dep][$assigneeUser->id]) && $json[$dep][$assigneeUser->id] == 2) {
                                        continue;
                                    }

                                    $jobJackets = $jobJacketsT->fetchAllByAssignedUserIdProjectActive($assigneeUser->id, 0);
                                    $count = count($jobJackets);
                                    $dueToday = 0;
                                    $notes = '';
                                    $notes_color = 0;
                                    $ccorrect = array();
                                    $hold = 0;
                                    $correction_quantity = 0;
                                    $corrections = 0;

                                    if ($count > 0) {
                                        foreach ($jobJackets as $jobJacket) {
                                            if ($jobJacket["rt_due"] == date('Y-m-d')) {
                                                $dueToday++;
                                            }

                                            $correc = explode(' ', $jobJacket["note"]);
                                            $correc2 = explode('*', $jobJacket["note"]);

                                            if (isset($correc2[1])) {
                                                if (!isset($ccorrect[$correc2[1]])) {
                                                    array_push($ccorrect, array($correc2[1] => 1));
                                                } else {
                                                    $ccorrect[$correc2[1]]++;
                                                }
                                            }

                                            $checked = ($jobJacket["is_on_hold"] == 1) ? "checked" : "";

                                            if ($jobJacket["is_on_hold"] == 1) {
                                                $hold++;
                                            }

                                            $is_rush = (JobJacketRushEnum::shouldFlagRush($jobJacket->is_rush)) ? '(**' . JobJacketRushEnum::description($jobJacket->is_rush) . '**)' : '( Not Rush )';
                                            $subset = '';

                                            if ($assigneesDepName === 'Img Lib / Retouch') {
                                                if ($jobJacket->subset_id == 0) {
                                                    $subset = 'Board ' . $jobJacket->board_number;

                                                    // Search Corrections
                                                    $sql = mysql_query("SELECT  count(pspa.id) as count
                                                                            FROM job_jackets jj         
                                                                            INNER JOIN pace_jobs pace ON jj.pace_job_id = pace.id
                                                                            INNER JOIN pace_job_parts pace_part
                                                                                        ON jj.pace_job_part_id = pace_part.id AND pace.id = pace_part.pace_job_id AND pace_part.board_number != 0
                                                                            INNER JOIN projects pr ON pace.project_id = pr.id
                                                                            INNER JOIN components co ON pr.id = co.project_id
                                                                            INNER JOIN subsets su ON co.id = su.component_id
                                                                            INNER JOIN cards ca ON su.id = ca.subset_id AND ca.active = 1
                                                                            INNER JOIN card_panels cap ON ca.id = cap.card_id AND cap.board = pace_part.board_number
                                                                            INNER JOIN proof_set_page_annotations pspa ON cap.id = pspa.card_panel_id AND pspa.category_id IN (6, 16, 19, 23, 24, 25, 27, 28, 30, 31, 33, 34, 35, 59, 60, 61, 62, 63, 64) AND pspa.is_addressed = 0
                                                                            INNER JOIN proof_set_pages psp on pspa.proof_set_page_id = psp.id AND psp.card_panel_side = jj.card_panel_side AND psp.is_blank = 0
                                                                            INNER JOIN proof_sets ps
                                                                                        ON psp.proof_set_id = ps.id AND ps.date_published != '0000-00-00 00:00:00' AND ps.licensor_num = 0
                                                                            WHERE jj.id = {$jobJacket["id"]}
                                                                            ");
                                                } else {
                                                    $subsetT = $subsetsT->fetchById($jobJacket->subset_id);
                                                    $subset = $subsetT->name;

                                                    // Search Corrections
                                                    $sql = mysql_query("SELECT count(pspa.id) as count
                                                                FROM job_jackets jj
                                                                INNER JOIN pace_jobs pace ON jj.pace_job_id = pace.id
                                                                INNER JOIN pace_job_parts pace_part
                                                                            ON jj.pace_job_part_id = pace_part.id AND pace.id = pace_part.pace_job_id AND pace_part.subset_id != 0
                                                                INNER JOIN cards ca ON pace_part.subset_id = ca.subset_id AND ca.active = 1
                                                                INNER JOIN card_panels cap ON ca.id = cap.card_id AND cap.board = 0
                                                                INNER JOIN proof_set_page_annotations pspa ON cap.id = pspa.card_panel_id AND pspa.category_id in (6, 16, 19, 23, 24, 25, 27, 28, 30, 31, 33, 34, 35, 59, 60, 61, 62, 63, 64) AND pspa.is_addressed = 0
                                                                INNER JOIN proof_set_pages psp
                                                                            ON psp.id = pspa.proof_set_page_id AND psp.card_panel_side = jj.card_panel_side AND psp.is_blank = 0
                                                                INNER JOIN proof_sets ps
                                                                            ON psp.proof_set_id = ps.id AND ps.date_published != '0000-00-00 00:00:00' AND ps.licensor_num = 0
                                                                WHERE jj.id = {$jobJacket["id"]}  
                                                                ");
                                                }

                                                $corrections = 0;
                                                $row = mysql_fetch_assoc($sql);

                                                if ($row) {
                                                    $corrections = $row['count'];
                                                }
                                            } else {
                                                $corrections = $jobJacket->correction_quantity;
                                            }

                                            if ($notes_color > 0) {
                                                $notes .= '<p class="p-1" style="' . $bg_notes . '"><a target="_blank" href="../Dashboard/routing.php?goto_anno_center_from_job_jacket=' . $jobJacket["id"] . '">Anno</a> - ' . $jobJacket->project_code . ' ' . $subset . ' - ' . $corrections . ' cxs - ' . $is_rush . ' - Hold <input type="checkbox" ' . $checked . '/></p>';
                                                $notes_color--;
                                            } else {
                                                $notes .= '<p class="p-1" style=""><a target="_blank" href="../Dashboard/routing.php?goto_anno_center_from_job_jacket=' . $jobJacket["id"] . '">Anno</a> - ' . $jobJacket->project_code . ' ' . $subset . ' - ' . $corrections . ' cxs - ' . $is_rush . ' - Hold <input type="checkbox" ' . $checked . '/></p>';
                                                $notes_color++;
                                            }

                                            $correction_quantity += $corrections;
                                        }
                                    }

                                    $div_note = '"' . 'note_div_' . $assigneeUser->id . '"';
                                    $check = (isset($json[$dep][$assigneeUser->id]) && $json[$dep][$assigneeUser->id] == 0) ? 'checked' : '';
                                    $search_check = (isset($json[$dep][$assigneeUser->id])) ? $json[$dep][$assigneeUser->id] : 1;

                                    echo "<tr>";
                                    if ($isMainUserList) {
                                        echo "<td><input type='checkbox' id='r_{$assigneeUser->id}' class='checkbox-case' onclick='activeForRetouch({$assigneeUser->id})' {$check}/><span class='d-none'>{$search_check}</span></td>";
                                    } else {
                                        echo "<td><input type='checkbox' id='r_{$assigneeUser->id}' class='checkbox-case' {$check}/><span class='d-none'>{$search_check}</span></td>";
                                    }
                                    echo "<td value='{$assigneeUser->id}'>{$assigneeUser->getFirstInitialLastName()}</td>";
                                    echo "<td>{$count}</td>";
                                    echo "<td>{$dueToday}</td>";
                                    echo "<td>{$hold}</td>";
                                    if ($notes != '') {
                                        echo "<td><img src='../images/yellow_notepad.png' class='' onclick='showModal({$div_note})' data-note='{$div_note}'/><div class='d-none note_div_{$assigneeUser->id}'>{$notes}</div></td>";
                                        echo "<td><b>{$correction_quantity} cxs</b> </td>";
                                    } else {
                                        echo "<td></td>";
                                        echo "<td></td>";
                                    }

                                    echo "</tr>";


                                }
                            }
                        }

                        ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="../script/jquery-1.9.1.min.js"></script>
    <script src="../script/jquery-migrate-1.2.1.min.js"></script>
    <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.js"></script>
    <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>
    <script src="../script/tablesorter-2.17.3/js/jquery.tablesorter.min.js"></script>
    <script src="../script/tablesorter-2.17.3/js/jquery.tablesorter.widgets.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/jquery-confirm/3.3.2/jquery-confirm.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-confirm/3.3.2/jquery-confirm.min.js"></script>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert-dev.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.css"/>

    <script type="text/javascript">
        var sort = '<?php echo $sort; ?>';
        var dep = "<?php echo $dep; ?>";
    </script>

    <script src="assign_assistant.js?v3=3"></script>

    <script src="../script/html5tooltips.js"></script>
<?php include('../includes/footer.php'); ?>