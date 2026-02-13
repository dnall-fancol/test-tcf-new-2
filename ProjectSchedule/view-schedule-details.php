<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.ProjectScheduleSchedules.php');
require_once('../includes/class.ProjectScheduleTasks.php');
require_once('helper-Date.php');
require_once('helper-IsBool.php');

if(!isset($_GET['id'])) die('No schedule id provided');

$psSchedulesT = new ProjectScheduleSchedules();

$rowNum = 1;

$schedule = $psSchedulesT->fetchById($_GET['id']);
if(!$schedule) die('Schedule could not be found');

if(isset($_POST['submit'])) {
    $schedule->average_manufacturing_time = intval($_POST['average_manufacturing_time']);
    if(!$schedule->average_manufacturing_time || $schedule->average_manufacturing_time < 0) {
        $schedule->average_manufacturing_time = 0;
    }
    $newStreetDate = date('Y-m-d', strtotime($_POST['street_date']));
    if($newStreetDate !== date('Y-m-d', strtotime($schedule->street_date))) {
        $schedule->street_date = $newStreetDate;
        if($schedule->hasStreetDate()) {
            $schedule->setRequiresRefresh();
        }
    }
    $schedule->save();
} else if(isset($_GET['delete_task_id']) || isset($_GET['delete_category_id']) || isset($_GET['delete_phase_id'])) {
    if(isset($_GET['delete_task_id'])) {
        $tasksT = new ProjectScheduleTasks();
        $taskToDelete = $tasksT->fetchById($_GET['delete_task_id']);
        if($taskToDelete) {
            $taskToDelete->delete();
        }
    } else if(isset($_GET['delete_category_id'])) {
        $categoriesT = new ProjectScheduleCategories();
        $categoryToDelete = $categoriesT->fetchById($_GET['delete_category_id']);
        if($categoryToDelete) {
            $categoryToDelete->delete();
        }
    } else if(isset($_GET['delete_phase_id'])) {
        $phasesT = new ProjectSchedulePhases();
        $phaseToDelete = $phasesT->fetchById($_GET['delete_phase_id']);
        if($phaseToDelete) {
            $phaseToDelete->delete();
        }
    }

    if($schedule->hasStreetDate()) {
        $schedule->setRequiresRefresh();
        $schedule->save();
    }

    header('Location: view-schedule-details.php?id='.$schedule->id);
    exit();
} else if(isset($_GET['recalculate_schedule'])) {
    $schedule->calculateSchedule();

    header('Location: view-schedule-details.php?id='.$schedule->id);
    exit();
} else if(isset($_GET['is_refreshing'])) {
    if($schedule->is_being_recalculated) {
        echo json_encode(true);
    } else {
        echo json_encode(false);
    }
    exit();
}

$scheduleProject = $schedule->fetchProject();

if($User->hasRole('Associate Project Manager') || $User->hasRole('Topps Coordinator')) {
    $canEdit = true;
} else {
    $canEdit = false;
}

/**
 * @param ProjectScheduleSchedule $schedule
 * @param ProjectScheduleCategory $category
 * @param bool $canEdit
 * @param int $rowNum
 * @param int $level
 * @return string
 */
function fetchPSCategoryInnerDetailsView($schedule, $category, $canEdit, &$rowNum, $level = 2) {
    if($canEdit) {
        $addTask = '<a class="addTask" title="Add new task to category" href="view-task-add.php?category_id='.$category->id.'"><img src="../images/paper-add-orange.png"/></a>';
        $deleteCategory = '<a class="deleteCategory deleteConfirmationFirst" title="Delete this category" href="view-schedule-details.php?delete_category_id='.$category->id.'&id='.$schedule->id.'"><img src="../images/paper-delete.png"/></a>';
        $editCategory = '<a class="editCategory" title="Edit this category" href="view-category-add.php?id='.$category->id.'"><img src="../images/paper-edit.png"/></a>';
        $addCategory = '<a class="addCategory" title="Add category to parent category" href="view-category-add.php?parent_id='.$category->id.'"><img src="../images/paper-add.png"/></a>';
    } else {
        $addTask = '';
        $deleteCategory = '';
        $editCategory = '';
        $addCategory = '';
    }

    $forCategoryLevelSpaces = 13*$level;
    $forTaskLevelSpaces = $forCategoryLevelSpaces+26;

    $categoryClasses = array();

    if($category->isComplete()) {
        $categoryClasses[] = 'completed';
    } else if($category->isPastDue()) {
        $categoryClasses[] = 'pastDue';
    }

    $inner = '<tr id="categoryrowid_'.$category->id.'" class="'.implode(' ', $categoryClasses).'" data-parent-category="'.$category->parent_id.'" data-ident="'.$category->id.'" data-phase="'.$category->fetchPhase()->id.'">
                <td>'.$rowNum.'</td>
                <td style="padding-left: '.$forCategoryLevelSpaces.'px;"><img class="collapse-category" src="../images/arrow-down.png" />'.$category->getName().'</td>
                <td>'.PSIsBool::boolText($category->isSatisfied()).'</td>
                <td>'.PSIsBool::boolText($category->is_critical).'</td>
                <td>'.PSIsBool::boolText($category->is_milestone).'</td>
                <td>'.PSDate::daysTextString($category->duration_days).'</td>
                <td></td>
                <td></td>
                <td>'.PSDate::display($category->start_date).'</td>
                <td>'.PSDate::display($category->end_date).'</td>
                <td></td>
                <td>'.$category->notes.'</td>
                <td></td>
                <td class="editImgWrap">'.$editCategory.$addCategory.$addTask.'</td>
                <td>
                    <img data-collection="ProjectScheduleCategories" class="up-row" src="../images/up-black-arrow.png" />
                    <img data-collection="ProjectScheduleCategories" class="down-row" src="../images/down-black-arrow.png" />
                </td>
                <td class="editImgWrap">'.$deleteCategory.'</td>
            </tr>';

    $rowNum++;

    if($category->isParent()) {
        foreach($category->findChildCategories(array('sequence', 'start_date', 'id')) as $childCategory) {
            $inner .= fetchPSCategoryInnerDetailsView($schedule, $childCategory, $canEdit, $rowNum, $level+1);
        }
    }

    foreach($category->findTasks(array('sequence', 'start_date', 'id')) as $task) {
        $schedule->taskRowMapHelper[$task->id] = array('r' => $rowNum, 't' => $task->getName());

        if($canEdit) {
            $editTask = '<a class="editTask" title="Edit this task" href="view-task-add.php?category_id='.$category->id.'&task_id='.$task->id.'"><img src="../images/paper-edit.png"/></a>';
            $deleteTask = '<a class="deleteTask deleteConfirmationFirst" title="Delete this task" href="view-schedule-details.php?id='.$category->fetchPhase()->fetchProjectSchedule()->id.'&delete_task_id='.$task->id.'"><img src="../images/paper-delete.png"/></a>';
        } else {
            $editTask = '';
            $deleteTask = '';
        }

        if($task->hasDescription()) {
            $descriptionMarker = '<img src="../images/info.png" class="descriptionMarker" title="'.nl2br($task->description).'"/>';
        } else {
            $descriptionMarker = '';
        }

        $taskClasses = array('taskWrap');

        if($task->isComplete()) {
            $taskClasses[] = 'completed';
        } else if($task->isPastDue()) {
            $taskClasses[] = 'pastDue';
        }

        $predecessors = array();

        foreach($task->fetchPredecessors() as $predecessor) {
            $predecessors[] = $predecessor->id;
        }

        $predecessorWrapName = (count($predecessors)) ? 'predecessorsTaskColWrap' : '';

        $successors = array();

        foreach($task->fetchAllAncestors() as $successor) {
            $successors[] = $successor->id;
        }

        $successorWrapName = (count($successors)) ? 'successorsTaskColWrap' : '';

        $startDateOverrideIndicator = ($task->isStartDateOverridden()) ? '<img class="date-override-indicator" src="../images/exclamation.png" title="Date override from '.PSDate::display($task->start_date).'"/>' : '';
        $endDateOverrideIndicator = ($task->isEndDateOverridden()) ? '<img class="date-override-indicator" src="../images/exclamation.png" title="Date override from '.PSDate::display($task->end_date).'"/>' : '';

        $inner .= '<tr id="taskrowid_'.$task->id.'" class="'.implode(' ', $taskClasses).'" data-ident="'.$task->id.'" data-phase="'.$category->fetchPhase()->id.'" data-category="'.$category->id.'">
                        <td>'.$rowNum.'</td>
                        <td style="padding-left: '.$forTaskLevelSpaces.'px;">'.$task->getName().$descriptionMarker.'</td>
                        <td>'.PSIsBool::boolText($task->is_satisfied).'</td>
                        <td>'.PSIsBool::boolText($task->is_critical).'</td>
                        <td>'.PSIsBool::boolText($task->is_milestone).'</td>
                        <td>'.PSDate::daysTextString($task->getDurationDays()).'</td>
                        <td class="'.$predecessorWrapName.'" data-taskpredecessoridmap="'.implode(',', $predecessors).'"></td>
                        <td class="'.$successorWrapName.'" data-tasksuccessoridmap="'.implode(',', $successors).'"></td>
                        <td>'.PSDate::display($task->getStartDateDisplay()).$startDateOverrideIndicator.'</td>
                        <td>'.PSDate::display($task->getEndDateDisplay()).$endDateOverrideIndicator.'</td>
                        <td>'.PSDate::display($task->satisfied_at).'</td>
                        <td>'.$task->notes.'</td>
                        <td>'.$task->fetchResourceDisplay().'</td>
                        <td class="editImgWrap">'.$editTask.'</td>
                        <td>
                            <img data-collection="ProjectScheduleTasks" class="up-row" src="../images/up-black-arrow.png" />
                            <img data-collection="ProjectScheduleTasks" class="down-row" src="../images/down-black-arrow.png" />
                        </td>
                        <td class="editImgWrap">'.$deleteTask.'</td>
                    </tr>';

        $rowNum++;
    }

    return $inner;
}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
        <title>TCF :: PS Project Schedule Details</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="//code.jquery.com/ui/1.10.3/themes/smoothness/jquery-ui.min.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/jquery.qtip.min.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="css/style.css"/>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <div style="margin-bottom: 15px;">
                <h1 style="display: inline;">Project Schedule Details</h1>
                <div class="inline">
                    <a target="_blank" href="script-excel-report-schedule-details.php?project_schedule_id=<?php echo $schedule->id; ?>">
                        <img src="../images/download.png" />
                    </a>
                </div>
                <div class="right inline inline-form-wrap">
                    <form action="" method="post">
                        <div>
                            <label for="street_date">Street Date</label>
                            <input style="width: 85px;" type="text" <?php if(PSDate::exists($schedule->street_date)) echo "value='".PSDate::display($schedule->street_date, 'm/d/Y')."'"; ?> name="street_date" id="street_date"/>
                        </div>
                        <div>
                            <label for="average_manufacturing_time">Avg Manufacturing Time</label>
                            <input style="width: 50px;" type="text" <?php if($schedule->average_manufacturing_time) echo "value='".$schedule->average_manufacturing_time."'"; ?> name="average_manufacturing_time" id="average_manufacturing_time"/>
                        </div>
                        <div>
                            <input type="submit" name="submit" value="Update"/>
                        </div>
                    </form>
                </div>
                <div class="right inline" style="margin-right: 25px;">
                    <div class="health-bar-wrap" id="healthBarWrap_<?php echo $schedule->id; ?>"></div>
                </div>
            </div>
            <div>
                <table>
                    <thead>
                    <tr>
                        <th>Project</th>
                        <th>Created</th>
                        <th></th>
                        <?php if($schedule->requiresRefresh() || $schedule->is_being_recalculated) { ?><th style="color: #d21b1b; font-weight: 900;">Recalculate</th><?php } ?>
                    </tr>
                    </thead>
                    <tbody>
                    <tr>
                        <td><?php echo $scheduleProject->code; ?></td>
                        <td><?php echo PSDate::display($schedule->created_at); ?></td>
                        <?php
                        if($canEdit) {
                            $addPhase = '<a class="addPhase" title="Add phase to schedule" href="view-phase-add.php?schedule_id='.$schedule->id.'"><img src="../images/paper-add.png"/></a>';
                        } else {
                            $addPhase = '';
                        }
                        ?>
                        <td class="editImgWrap"><?php echo $addPhase; ?></td>
                        <?php if($schedule->requiresRefresh() || $schedule->is_being_recalculated) { ?>
                            <td>
                                <?php if($schedule->is_being_recalculated) { ?>
                                    <b style="color: #d21b1b;">This schedule is currently being recalculated. You will be redirected when complete.</b>
                                <?php } else { ?>
                                    Are you done editing this schedule?
                                    <a href="view-schedule-details.php?id=<?php echo $schedule->id; ?>&recalculate_schedule=1">Click here</a> to recalculate.
                                <?php } ?>
                            </td>
                        <?php } ?>
                    </tr>
                    </tbody>
                </table>
            </div>
            <div>
                <table class="tableWithFloatingHeader">
                    <thead>
                    <tr>
                        <th></th>
                        <th>Project Timeline</th>
                        <th>Satisfied</th>
                        <th>Critical</th>
                        <th>Milestone</th>
                        <th>Duration</th>
                        <th>Predecessors</th>
                        <th>Successors</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Satisfied At</th>
                        <th>Notes</th>
                        <th>Resource</th>
                        <th>Modify</th>
                        <th>Move</th>
                        <th>Delete</th>
                    </tr>
                    </thead>
                    <tbody id="timelineBody">
                    <?php $schedule->setScheduleSummaryDetails(); ?>
                    <tr data-ident="">
                        <td><?php echo $rowNum; $rowNum++; ?></td>
                        <td><?php echo $schedule->summaryName; ?></td>
                        <td><?php echo PSIsBool::boolText($schedule->isSatisfied()); ?></td>
                        <td></td>
                        <td></td>
                        <td><?php echo PSDate::daysTextString($schedule->summaryDuration); ?></td>
                        <td></td>
                        <td></td>
                        <td><?php echo PSDate::display($schedule->summaryStartDate); ?></td>
                        <td><?php echo PSDate::display($schedule->summaryEndDate); ?></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                    </tr>
                    <?php foreach($schedule->findPhases(array('sequence', 'start_date', 'id')) as $phase) { ?>
                        <?php
                        $phaseClasses = array();

                        if($phase->isComplete()) {
                            $phaseClasses[] = 'completed';
                        } else if($phase->isPastDue()) {
                            $phaseClasses[] = 'pastDue';
                        }

                        if($canEdit) {
                            $editPhase = '<a class="editPhase" title="Edit this phase" href="view-phase-add.php?id='.$phase->id.'"><img src="../images/paper-edit.png"/></a>';
                            $deletePhase = '<a class="deletePhase deleteConfirmationFirst" title="Delete this phase" href="view-schedule-details.php?delete_phase_id='.$phase->id.'&id='.$schedule->id.'"><img src="../images/paper-delete.png"/></a>';
                            $addCategory = '<a class="addCategory" title="Add category to phase" href="view-category-add.php?phase_id='.$phase->id.'"><img src="../images/paper-add.png"/></a>';
                        } else {
                            $editPhase = '';
                            $deletePhase = '';
                            $addCategory = '';
                        }
                        ?>
                        <tr id="phaserowid_<?php echo $phase->id ?>" class="<?php echo implode(' ', $phaseClasses); ?>" data-ident="<?php echo $phase->id; ?>">
                            <td><?php echo $rowNum; $rowNum++; ?></td>
                            <td><img class="collapse-phase" src="../images/arrow-down.png" /><?php echo $phase->getName(); ?></td>
                            <td><?php echo PSIsBool::boolText($phase->isSatisfied()); ?></td>
                            <td></td>
                            <td></td>
                            <td><?php echo PSDate::daysTextString($phase->duration_days); ?></td>
                            <td></td>
                            <td></td>
                            <td><?php echo PSDate::display($phase->start_date); ?></td>
                            <td><?php echo PSDate::display($phase->end_date); ?></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td class="editImgWrap"><?php echo $editPhase.$addCategory; ?></td>
                            <td>
                                <img data-collection="ProjectSchedulePhases" class="up-row" src="../images/up-black-arrow.png" />
                                <img data-collection="ProjectSchedulePhases" class="down-row" src="../images/down-black-arrow.png" />
                            </td>
                            <td class="editImgWrap"><?php echo $deletePhase; ?></td>
                        </tr>
                        <?php
                        foreach($phase->findCategories(array('sequence', 'start_date', 'id')) as $category) {
                            if($category->parent_id) {  continue; }
                            ?>
                            <?php echo fetchPSCategoryInnerDetailsView($schedule, $category, $canEdit, $rowNum); ?>
                        <?php } ?>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <script src="//code.jquery.com/jquery-1.9.1.min.js"></script>
    <script src="//code.jquery.com/ui/1.10.3/jquery-ui.min.js"></script>
    <script src="../script/jquery.qtip.min.js"></script>
    <script src="js/schedule-health-bar.js"></script>
    <script type="text/javascript">
        var taskRowMap = <?php echo json_encode($schedule->taskRowMapHelper); ?>;
        var recalculateInterval = null;
        var scheduleId = <?php echo $schedule->id; ?>;

        $(document).ready(function() {
            $("#street_date").datepicker({
                changeMonth: true,
                changeYear: true
            });

            <?php if($schedule->is_being_recalculated) { ?>
            startRecalculateInterval();
            <?php } ?>

            <?php if($schedule->hasStreetDate() && $schedule->calculated) { ?>
            getHealthBars([scheduleId]);
            <?php } ?>

            $('#average_manufacturing_time').on('keypress', verifyNumberInput);

            function verifyNumberInput(ev) {
                var keyCode = window.event ? ev.keyCode : ev.which;
                //codes for 0-9
                if (keyCode < 48 || keyCode > 57) {
                    //codes for backspace, delete, enter
                    if (keyCode != 0 && keyCode != 8 && keyCode != 13 && !ev.ctrlKey) {
                        ev.preventDefault();
                    }
                }
            }
        });
    </script>
    <script src="js/share-template-and-schedule.js"></script>
    <script src="js/sequence.js"></script>
    <script src="../script/floating_table_header.js"></script>
<?php include('../includes/footer.php'); ?>