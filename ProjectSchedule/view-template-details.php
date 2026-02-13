<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.ProjectScheduleTemplates.php');
require_once('../includes/class.ProjectScheduleTemplateTasks.php');
require_once('helper-Date.php');
require_once('helper-IsBool.php');

if(!isset($_GET['id'])) die('No template id provided');

$psSchedulesT = new ProjectScheduleTemplates();

$rowNum = 1;

$schedule = $psSchedulesT->fetchById($_GET['id']);
if(!$schedule) die('Template could not be found');

if(isset($_GET['delete_task_id']) || isset($_GET['delete_category_id']) || isset($_GET['delete_phase_id'])) {
    if(isset($_GET['delete_task_id'])) {
        $tasksT = new ProjectScheduleTemplateTasks();
        $taskToDelete = $tasksT->fetchById($_GET['delete_task_id']);
        if($taskToDelete) {
            $taskToDelete->delete();
        }
    } else if(isset($_GET['delete_category_id'])) {
        $categoriesT = new ProjectScheduleTemplateCategories();
        $categoryToDelete = $categoriesT->fetchById($_GET['delete_category_id']);
        if($categoryToDelete) {
            $categoryToDelete->delete();
        }
    } else if(isset($_GET['delete_phase_id'])) {
        $phasesT = new ProjectScheduleTemplatePhases();
        $phaseToDelete = $phasesT->fetchById($_GET['delete_phase_id']);
        if($phaseToDelete) {
            $phaseToDelete->delete();
        }
    }

    header("Location: view-template-details.php?id=".$schedule->id);
    exit();
}

if($User->hasRole('Associate Project Manager') || $User->hasRole('Topps Coordinator')) {
    $canEdit = true;
} else {
    $canEdit = false;
}

/**
 * @param ProjectScheduleTemplate $schedule
 * @param ProjectScheduleTemplateCategory $category
 * @param bool $canEdit
 * @param int $rowNum
 * @param int $level
 * @return string
 */
function fetchPSCategoryInnerDetailsView($schedule, $category, $canEdit, &$rowNum, $level = 2) {
    if($canEdit) {
        $addTask = '<a class="addTask" title="Add new task to category" href="view-template-task-add.php?template_category_id='.$category->id.'"><img src="../images/paper-add-orange.png"/></a>';
        $deleteCategory = '<a class="deleteCategory deleteConfirmationFirst" title="Delete this category" href="view-template-details.php?delete_category_id='.$category->id.'&id='.$schedule->id.'"><img src="../images/paper-delete.png"/></a>';
        $editCategory = '<a class="editCategory" title="Edit this category" href="view-template-category-add.php?id='.$category->id.'"><img src="../images/paper-edit.png"/></a>';
        $addCategory = '<a class="addCategory" title="Add category to parent category" href="view-template-category-add.php?parent_id='.$category->id.'"><img src="../images/paper-add.png"/></a>';
    } else {
        $addTask = '';
        $deleteCategory = '';
        $editCategory = '';
        $addCategory = '';
    }

    $forCategoryLevelSpaces = 13*$level;
    $forTaskLevelSpaces = $forCategoryLevelSpaces+26;

    $inner = '<tr id="categoryrowid_'.$category->id.'" data-parent-category="'.$category->parent_id.'" data-ident="'.$category->id.'" data-phase="'.$category->fetchPhase()->id.'">
                <td>'.$rowNum.'</td>
                <td style="padding-left: '.$forCategoryLevelSpaces.'px;"><img class="collapse-category" src="../images/arrow-down.png" />'.$category->getName().'</td>
                <td>'.PSIsBool::boolText($category->is_milestone).'</td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td class="editImgWrap">'.$editCategory.$addCategory.$addTask.'</td>
                <td>
                    <img data-collection="ProjectScheduleTemplateCategories" class="up-row" src="../images/up-black-arrow.png" />
                    <img data-collection="ProjectScheduleTemplateCategories" class="down-row" src="../images/down-black-arrow.png" />
                </td>
                <td class="editImgWrap">'.$deleteCategory.'</td>
            </tr>';

    $rowNum++;

    if($category->isParent()) {
        foreach($category->findChildCategories(array('sequence', 'id')) as $childCategory) {
            $inner .= fetchPSCategoryInnerDetailsView($schedule, $childCategory, $canEdit, $rowNum, $level+1);
        }
    }

    foreach($category->findTasks(array('sequence', 'id')) as $task) {
        $schedule->taskRowMapHelper[$task->id] = array('r' => $rowNum, 't' => $task->getName());

        if($canEdit) {
            $editTask = '<a class="editTask" title="Edit this task" href="view-template-task-add.php?template_category_id='.$category->id.'&task_id='.$task->id.'"><img src="../images/paper-edit.png"/></a>';
            $deleteTask = '<a class="deleteTask deleteConfirmationFirst" title="Delete this task" href="view-template-details.php?id='.$category->fetchPhase()->fetchTemplate()->id.'&delete_task_id='.$task->id.'"><img src="../images/paper-delete.png"/></a>';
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

        $inner .= '<tr id="taskrowid_'.$task->id.'" class="'.implode(' ', $taskClasses).'" data-ident="'.$task->id.'" data-phase="'.$category->fetchPhase()->id.'" data-category="'.$category->id.'">
                        <td>'.$rowNum.'</td>
                        <td style="padding-left: '.$forTaskLevelSpaces.'px;">'.$task->getName().$descriptionMarker.'</td>
                        <td>'.PSIsBool::boolText($task->is_milestone).'</td>
                        <td>'.PSDate::daysTextString($task->getDurationDays()).'</td>
                        <td class="'.$predecessorWrapName.'" data-taskpredecessoridmap="'.implode(',', $predecessors).'"></td>
                        <td class="'.$successorWrapName.'" data-tasksuccessoridmap="'.implode(',', $successors).'"></td>
                        <td>'.$task->fetchResourceDisplay().'</td>
                        <td class="editImgWrap">'.$editTask.'</td>
                        <td>
                            <img data-collection="ProjectScheduleTemplateTasks" class="up-row" src="../images/up-black-arrow.png" />
                            <img data-collection="ProjectScheduleTemplateTasks" class="down-row" src="../images/down-black-arrow.png" />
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
        <title>TCF :: PS Project Template Details</title>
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
                <h1 style="display: inline;">Project Template Details</h1>
                <div style="float: right; margin-right: 20px;">
                    <a class="button2" href="view-template-save-as.php?id=<?php echo $schedule->id; ?>">Save As</a>
                </div>
            </div>
            <div>
                <table>
                    <thead>
                    <tr>
                        <th>Name</th>
                        <th>Created</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <tr>
                        <td><?php echo $schedule->getName(); ?></td>
                        <td><?php echo PSDate::display($schedule->created_at); ?></td>
                        <?php
                        if($canEdit) {
                            $addPhase = '<a class="addPhase" title="Add phase to schedule" href="view-template-phase-add.php?template_id='.$schedule->id.'"><img src="../images/paper-add.png"/></a>';
                        } else {
                            $addPhase = '';
                        }
                        ?>
                        <td class="editImgWrap"><?php echo $addPhase; ?></td>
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
                        <th>Milestone</th>
                        <th>Duration</th>
                        <th>Predecessors</th>
                        <th>Successors</th>
                        <th>Resource</th>
                        <th>Modify</th>
                        <th>Move</th>
                        <th>Delete</th>
                    </tr>
                    </thead>
                    <tbody id="timelineBody">
                    <?php foreach($schedule->findPhases(array('sequence', 'id')) as $phase) {
                        if($canEdit) {
                            $editPhase = '<a class="editPhase" title="Edit this phase" href="view-template-phase-add.php?id='.$phase->id.'"><img src="../images/paper-edit.png"/></a>';
                            $deletePhase = '<a class="deletePhase deleteConfirmationFirst" title="Delete this phase" href="view-template-details.php?delete_phase_id='.$phase->id.'&id='.$schedule->id.'"><img src="../images/paper-delete.png"/></a>';
                            $addCategory = '<a class="addCategory" title="Add category to phase" href="view-template-category-add.php?template_phase_id='.$phase->id.'"><img src="../images/paper-add.png"/></a>';
                        } else {
                            $editPhase = '';
                            $deletePhase = '';
                            $addCategory = '';
                        }
                    ?>
                        <tr id="phaserowid_<?php echo $phase->id; ?>" data-ident="<?php echo $phase->id; ?>">
                            <td><?php echo $rowNum; $rowNum++; ?></td>
                            <td><img class="collapse-phase" src="../images/arrow-down.png" /><?php echo $phase->getName(); ?></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td class="editImgWrap"><?php echo $editPhase.$addCategory; ?></td>
                            <td>
                                <img data-collection="ProjectScheduleTemplatePhases" class="up-row" src="../images/up-black-arrow.png" />
                                <img data-collection="ProjectScheduleTemplatePhases" class="down-row" src="../images/down-black-arrow.png" />
                            </td>
                            <td class="editImgWrap"><?php echo $deletePhase; ?></td>
                        </tr>
                        <?php
                        foreach($phase->findCategories(array('sequence', 'id')) as $category) {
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
    <script type="text/javascript">
        var taskRowMap = <?php echo json_encode($schedule->taskRowMapHelper); ?>;
    </script>
    <script src="js/share-template-and-schedule.js"></script>
    <script src="js/sequence.js"></script>
    <script src="../script/floating_table_header.js"></script>
<?php include('../includes/footer.php'); ?>