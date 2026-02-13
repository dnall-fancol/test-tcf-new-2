<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.ProjectScheduleSchedules.php');
require_once('helper-IsBool.php');
require_once('helper-Date.php');

$projectsT = new Projects();
$psSchedulesT = new ProjectScheduleSchedules();

if(isset($_POST['setScheduleDescription'])) {
    $schedule_ = $psSchedulesT->fetchById($_POST['setScheduleDescription']);
    if($schedule_) {
        $schedule_->description = $_POST['description'];
        $schedule_->save();
    }
    exit();
}

$searched = false;
$projectId = null;

if(isset($_GET['submit'])) {
    if(!empty($_GET['project_id'])) {
        $projectId = $_GET['project_id'];
    }

    $searched = true;
}

$projectsWithSchedules = $projectsT->fetchWithGlobalProjectSchedule();
$schedules = $psSchedulesT->find($projectId);
$scheduleIdsWithStreetAndCalculated = array();

if(!empty($_GET['exportToExcel'])) {
    require_once('helper-ExcelExport.php');

    $report = new PSExcelProjectScheduleList($schedules, $User);

    header("Location: excel_reports/".$report->file_name);
    exit();
}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
        <title>TCF :: PS Schedule List</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="css/style.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../script/datatables/css/jquery.dataTables.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="//code.jquery.com/ui/1.10.3/themes/smoothness/jquery-ui.min.css"/>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <h1>Schedule List <img src="../images/download.png" title="Download Excel Output" id="export-schedule-list-excel"/></h1>
            <div class="inline-form-wrap">
                <form action="" method="get">
                    <div class="form_group">
                        <label for="project_id">Project</label>
                        <select name="project_id" id="project_id">
                            <option value="">Project</option>
                            <?php
                            foreach($projectsWithSchedules as $project_) {
                                $sel_ = ($project_->id == $projectId) ? "selected='selected'" : '';
                                echo "<option {$sel_} value='{$project_->id}'>{$project_->code}</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <input type="submit" name="submit" value="Submit"/>
                </form>
            </div>
            <div>
                <table id="viewScheduleListTable">
                    <thead>
                    <tr>
                        <th>Project</th>
                        <th>Start</th>
                        <th>End</th>
                        <th>Duration</th>
                        <th>Avg Manufacturing Time</th>
                        <th>Description</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php
                    foreach($schedules as $schedule) {
                        if($schedule->hasStreetDate()) {
                            $schedule->setScheduleSummaryDetails();

                            if($schedule->calculated) {
                                $scheduleIdsWithStreetAndCalculated[] = $schedule->id;
                            }
                        }

                        echo '<tr id="scheduleid_'.$schedule->id.'">';

                        $project = $schedule->fetchProject();

                        echo "<td><a href='view-schedule-details.php?id={$schedule->id}'>{$project->code}</a></td>";

                        $firstStartTask = $schedule->fetchFirstStartDate();
                        $lastEndTask = $schedule->fetchLastEndDate();

                        echo "<td>";
                        if($firstStartTask) {
                            echo PSDate::display($firstStartTask->start_date);
                        }
                        echo "</td>";

                        echo "<td>";
                        if($lastEndTask) {
                            echo PSDate::display($lastEndTask->end_date);
                        }
                        echo "</td>";

                        echo "<td>";
                        if($schedule->summaryDuration) {
                            echo PSDate::daysTextString($schedule->summaryDuration);
                        }
                        echo "</td>";

                        echo "<td>";
                        if($schedule->average_manufacturing_time) {
                            echo $schedule->average_manufacturing_time;
                        }
                        echo "</td>";

                        echo "<td>
                            <span class='schedule_description_default'>
                                <img src='../images/paper-edit.png' class='schedule_description_edit_link'/>
                                <span class='schedule_description'>{$schedule->description}</span>
                            </span>
                            <span class='schedule_description_edit'>
                                <textarea class='schedule_description_edit_box'>{$schedule->description}</textarea>
                                <button class='schedule_description_save'>Save</button>
                            </span>
                        </td>";

                        echo "<td><div id='healthBarWrap_{$schedule->id}' class='health-bar-wrap'></div></td>";

                        echo '</tr>';
                    }
                    ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <script src="//code.jquery.com/jquery-1.9.1.min.js"></script>
    <script src="//code.jquery.com/ui/1.10.3/jquery-ui.min.js"></script>

    <script src="../script/datatables/js/jquery.dataTables.min.js"></script>
    <script src="js/schedule-health-bar.js"></script>

    <script type="text/javascript">
        $(document).ready(function() {
            $('#viewScheduleListTable').dataTable({
                "iDisplayLength" : 9999
            });

            $('.schedule_description_edit_link').click(function() {
                var that = $(this);
                var row = that.closest('tr');

                var schedule_description_default = row.find('.schedule_description_default');
                var schedule_description_edit = row.find('.schedule_description_edit');

                schedule_description_default.hide();
                schedule_description_edit.show();
            });

            $('.schedule_description_save').click(function() {
                var that = $(this);
                var row = that.closest('tr');
                var new_description = $.trim(that.closest('td').find('.schedule_description_edit_box').val());

                $.post(document.URL, { setScheduleDescription : row.attr('id').split('_').pop(), description : new_description }, function() {
                    row.find('.schedule_description').text(new_description);

                    var schedule_description_default = row.find('.schedule_description_default');
                    var schedule_description_edit = row.find('.schedule_description_edit');

                    schedule_description_default.show();
                    schedule_description_edit.hide();
                });
            });

            var scheduleIdsWithStreetAndCalculated = <?php echo json_encode($scheduleIdsWithStreetAndCalculated); ?>;

            if(scheduleIdsWithStreetAndCalculated.length > 0) {
                getHealthBars(scheduleIdsWithStreetAndCalculated);
            }

            $('#export-schedule-list-excel').click(function() {
                var ex = '&exportToExcel=1';
                if(window.location.href.indexOf('?') === -1) {
                    ex = '?' + ex;
                }
                window.open(window.location.href+ex);
            });
        });
    </script>
<?php include('../includes/footer.php'); ?>