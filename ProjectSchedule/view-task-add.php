<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.ProjectScheduleCategories.php');
require_once('../includes/class.ProjectScheduleTasks.php');
require_once('helper-Date.php');

if(!$User->hasRole('Associate Project Manager') && !$User->hasRole('Topps Coordinator')) {
    die('Only users with the APM or Topps Coordinator role can view this page.');
}

$tasksT = new ProjectScheduleTasks();
$categoriesT = new ProjectScheduleCategories();
$usersT = new Users();
$predecessorsT = new ProjectScheduleTaskPredecessors();

$task = null;
$selectedPredecessors = array();

if(isset($_GET['task_id'])) {
    $task = $tasksT->fetchById($_GET['task_id']);
    if(!$task) die('Task not found');
    $category = $task->fetchCategory();

    foreach($predecessorsT->fetchAllByTaskId($task->id) as $predecessor) {
        $selectedPredecessors[] = $predecessor->predecessor_task_id;
    }
} else {
    if(isset($_GET['category_id'])) {
        $category = $categoriesT->fetchById($_GET['category_id']);
        if(!$category) die('Category not found');
    } else {
        die('Category not set');
    }
}

$phase = $category->fetchPhase();
$schedule = $phase->fetchProjectSchedule();

$possiblePredecessors = $schedule->fetchAllTasks();
$possibleResources = $usersT->fetchAllActiveUsers();

$errors = array();
$closeWindow = false;

if(isset($_POST['submit'])) {
    $_POST['is_milestone'] = (isset($_POST['is_milestone'])) ? 1 : 0;
    $_POST['is_satisfied'] = (isset($_POST['is_satisfied'])) ? 1 : 0;

    if(!empty($_POST['start_date_override']) && !PSDate::exists($_POST['start_date_override'])) {
        $errors[] = 'Invalid start date';
    }

    if(!empty($_POST['end_date_override']) && !PSDate::exists($_POST['end_date_override'])) {
        $errors[] = 'Invalid end date';
    }

    $newTaskData = array(
        'category_id' => $_POST['category_id'],
        'name' => trim($_POST['name']),
        'is_milestone' => $_POST['is_milestone'],
        'is_satisfied' => $_POST['is_satisfied'],
        'start_date_override' => $_POST['start_date_override'],
        'end_date_override' => $_POST['end_date_override'],
        'duration_days' => intval($_POST['duration_days']),
        'notes' => trim($_POST['notes']),
        'description' => trim($_POST['description']),
        'resource' => $_POST['resource']
    );

    $selectedPredecessors = (isset($_POST['predecessor_ids'])) ? $_POST['predecessor_ids'] : array();

    if(empty($newTaskData['name'])) $errors[] = 'Please enter a valid name';

    $categoryNew = $categoriesT->fetchById($newTaskData['category_id']);
    if(!$categoryNew) $errors[] = 'Category could not be found';

    if($newTaskData['duration_days'] < 0) $errors[] = 'Please enter a valid duration';

    if(count($errors) === 0) {
        $newTaskData['start_date_override'] = PSDate::display($newTaskData['start_date_override'], 'Y-m-d').' 00:00:00';
        $newTaskData['end_date_override'] = PSDate::display($newTaskData['end_date_override'], 'Y-m-d').' 00:00:00';

        $requiresRecalculateSchedule = false;
        $closeWindow = true;

        if(empty($_POST['resource'])) {
            $newTaskData['resource'] = new Zend_Db_Expr('NULL');
        }

        if(isset($_POST['id'])) {
            $taskBeforeUpdate = $tasksT->fetchById($_POST['id']);
            if($taskBeforeUpdate) {
                if($newTaskData['duration_days'] != $taskBeforeUpdate->duration_days) {
                    $requiresRecalculateSchedule = true;
                }
            }
            $tasksT->update($newTaskData, array('id = ?' => $_POST['id']));
            $taskIdCheck = $_POST['id'];
            $taskCheck = $tasksT->fetchById($taskIdCheck);

            foreach($predecessorsT->fetchAllByTaskId($taskIdCheck) as $taskCheckPred) {
                if(!in_array($taskCheckPred->predecessor_task_id, $selectedPredecessors)) {
                    $taskCheckPred->delete();
                    $requiresRecalculateSchedule = true;
                }
            }

            foreach($selectedPredecessors as $predecessorId) {
                if(!$predecessorsT->fetchByTaskIdAndPredecessorTaskId($taskIdCheck, $predecessorId)) {
                    $predecessorsT->insert(array(
                        'task_id' => $taskIdCheck,
                        'predecessor_task_id' => $predecessorId
                    ));
                    $requiresRecalculateSchedule = true;
                }
            }
        } else {
            $taskIdCheck = $tasksT->insert($newTaskData);
            $taskCheck = $tasksT->fetchById($taskIdCheck);

            foreach($selectedPredecessors as $predecessorId) {
                $predecessorsT->insert(array(
                    'task_id' => $taskIdCheck,
                    'predecessor_task_id' => $predecessorId
                ));
            }

            $requiresRecalculateSchedule = true;
        }

        if($taskCheck->isCircularDependency()) {
            foreach($predecessorsT->fetchAllByTaskId($taskIdCheck) as $circularPredecessor) {
                $circularPredecessor->delete();
            }
            $closeWindow = false;
            $errors[] = 'This change creates a circular dependency. Please enter predecessor tasks again.';
        }

        if(count($errors) === 0 && $requiresRecalculateSchedule) {
            if($schedule->hasStreetDate()) {
                $schedule->setRequiresRefresh();
                $schedule->save();
            }
        }
    }
} else if($task) {
    $newTaskData = $task->toArray();
}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
        <title>TCF :: PS Add Task</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../script/chosen/chosen.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="css/style.css"/>

        <style type="text/css">
            #content { min-height: 0px !important; }
        </style>

        <?php if ($closeWindow === true) { ?>
            <script type="text/javascript">
                window.opener.location.reload();
                window.close();
            </script>
        <?php exit(); } ?>
    </head>
<body>
<div id="contatiner">
    <div id="content">
        <div id="main_content" class="fullwidth">
            <h1><?php echo ($task) ? 'Edit' : 'Add'; ?> Task</h1>
            <div class="form-wrap">
                <?php if(count($errors)) { ?>
                    <div class="errors-wrap">
                        <ul>
                            <?php
                            foreach($errors as $error) {
                                echo '<li>'.$error.'</li>';
                            }
                            ?>
                        </ul>
                    </div>
                <?php } ?>
                <form action="" method="post">
                    <div class="form_group">
                        <label for="predecessor_ids">Predecessor</label>
                        <select multiple="multiple" name="predecessor_ids[]" id="predecessor_ids">
                            <?php
                            foreach($possiblePredecessors as $possibleTaskPredecessor) {
                                if(!$task || $possibleTaskPredecessor->id != $task->id) {
                                    $sel_ = (in_array($possibleTaskPredecessor->id, $selectedPredecessors)) ? "selected='selected'" : '';
                                    echo "<option {$sel_} value='{$possibleTaskPredecessor->id}'>{$possibleTaskPredecessor->name}</option>";
                                }
                            }
                            ?>
                        </select>
                    </div>

                    <div class="form_group">
                        <label for="name">Name</label>
                        <input type="text" name="name" id="name" value="<?php if(isset($newTaskData)) echo $newTaskData['name']; ?>" />
                    </div>

                    <div class="form_group">
                        <label for="duration_days">Duration</label>
                        <input type="text" name="duration_days" id="duration_days" value="<?php if(isset($newTaskData)) echo $newTaskData['duration_days']; ?>" />
                    </div>

                    <div class="form_group">
                        <label for="start_date_override">Start Date Override</label>
                        <input type="text" name="start_date_override" id="start_date_override" value="<?php if(isset($newTaskData) && PSDate::exists($newTaskData['start_date_override'])) echo PSDate::display($newTaskData['start_date_override']); ?>" />
                    </div>

                    <div class="form_group">
                        <label for="end_date_override">End Date Override</label>
                        <input type="text" name="end_date_override" id="end_date_override" value="<?php if(isset($newTaskData) && PSDate::exists($newTaskData['end_date_override'])) echo PSDate::display($newTaskData['end_date_override']); ?>" />
                    </div>

                    <div class="form_group">
                        <label for="is_milestone">Milestone?</label>
                        <input type="checkbox" name="is_milestone" id="is_milestone" <?php if(isset($newTaskData) && $newTaskData['is_milestone']) echo "checked='checked'"; ?> />
                    </div>

                    <div class="form_group">
                        <label for="is_satisfied">Satisfied?</label>
                        <input type="checkbox" name="is_satisfied" id="is_satisfied" <?php if(isset($newTaskData) && $newTaskData['is_satisfied']) echo "checked='checked'"; ?> />
                    </div>

                    <div class="form_group">
                        <label for="notes">Notes</label>
                        <textarea name="notes" id="notes"><?php if(isset($newTaskData)) echo $newTaskData['notes']; ?></textarea>
                    </div>

                    <div class="form_group">
                        <label for="description">Description</label>
                        <textarea name="description" id="description"><?php if(isset($newTaskData)) echo $newTaskData['description']; ?></textarea>
                    </div>

                    <div class="form_group">
                        <label for="resource">Resource</label>
                        <select name="resource" id="resource">
                            <option value="">None</option>
                            <?php
                            foreach(ProjectScheduleTask::$resourceTypes as $resourceTypeK => $resourceTypeV) {
                                $sel = (isset($newTaskData) && $newTaskData['resource'] == $resourceTypeK) ? "selected='selected'" : '';
                                echo "<option {$sel} value='{$resourceTypeK}'>{$resourceTypeV}</option>";
                            }
                            foreach($possibleResources as $possibleUserResource) {
                                $sel = (isset($newTaskData) && $newTaskData['resource'] == $possibleUserResource->id) ? "selected='selected'" : '';
                                echo "<option {$sel} value='{$possibleUserResource->id}'>{$possibleUserResource->getFirstInitialLastName()}</option>";
                            }
                            ?>
                        </select>
                    </div>

                    <input type="hidden" name="category_id" value="<?php if(isset($newTaskData)) echo $newTaskData['category_id']; else echo $category->id; ?>" id="category_id"/>

                    <?php if ($task) { ?>
                    <input type="hidden" name="id" value="<?php echo $task->id ?>" id="id"/>
                    <?php } ?>

                    <input type="submit" name="submit" value="Submit"/>
                </form>
            </div>
        </div>
    </div>
    <script src="../script/jquery-2.0.3.min.js"></script>
    <script src="../script/chosen/chosen.jquery.min.js"></script>
    <script type="text/javascript">
        $(document).ready(function() {
            $("#predecessor_ids").chosen();
        });
    </script>
</div>
</body>
</html>