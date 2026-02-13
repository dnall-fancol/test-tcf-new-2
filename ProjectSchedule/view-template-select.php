<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.ProjectCategories.php');
require_once('../includes/class.ProjectScheduleTemplates.php');
require_once('helper-IsBool.php');
require_once('helper-Date.php');

if(!$User->hasRole('Associate Project Manager') && !$User->hasRole('Topps Coordinator')) {
    die('Only users with the APM or Topps Coordinator role can view this page.');
}

$projectsT = new Projects();
$projectCategoriesT = new ProjectCategories();
$projectScheduleTemplatesT = new ProjectScheduleTemplates();

$projectsToChoose = $projectsT->fetchActiveAndNotShipped('code');

if(isset($_POST['create_from_template'])) {
    $template = $projectScheduleTemplatesT->fetchById($_POST['template_id']);
    if(!$template) die('Error locating requested template');
    $project = $projectsT->fetchById($_POST['project_id']);
    if(!$project) die('Error locating requested project');
    $projectSchedule = $template->createProjectSchedule($project);
    header('Location: view-schedule-details.php?id='.$projectSchedule->id);
    exit();
} else if(isset($_GET['submit'])) {
    $projectId = $_GET['project_id'];
    $project = $projectsT->fetchById($projectId);
    if(!$project) {
        die('Project could not be found');
    }
    $isHobby = (isset($_GET['is_hobby'])) ? 1 : 0;
    $isChrome = (isset($_GET['is_chrome'])) ? 1 : 0;
    $isOnCard = (isset($_GET['is_on_card'])) ? 1 : 0;
    $projectSize = (isset($_GET['project_size'])) ? $_GET['project_size'] : 'm';
    $templates = $projectScheduleTemplatesT->find('name ASC', null, $isHobby, $isChrome, $isOnCard, $projectSize);
    $searched = true;
} else {
    $projectId = null;
    $isHobby = null;
    $isChrome = null;
    $isOnCard = null;
    $projectSize = null;
    $searched = false;
    $templates = array();
}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
        <title>TCF :: PS Template List</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="css/style.css"/>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <div class="inline-form-wrap">
                <form action="" method="get" id="selectForm">
                    <div class="form_group">
                        <label for="project_id">Project</label>
                        <select name="project_id" id="project_id">
                            <?php
                            foreach($projectsToChoose as $project_) {
                                $sel_ = ($project_->id == $projectId) ? "selected='selected'" : '';
                                echo "<option {$sel_} value='{$project_->id}'>{$project_->code} - {$project_->name}</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="form_group">
                        <label for="is_hobby">Hobby?</label>
                        <input type="checkbox" <?php if($isHobby === 1) echo "checked='checked'"; ?> name="is_hobby" id="is_hobby"/>
                    </div>
                    <div class="form_group">
                        <label for="is_chrome">Chrome?</label>
                        <input type="checkbox" <?php if($isChrome === 1) echo "checked='checked'"; ?> name="is_chrome" id="is_chrome"/>
                    </div>
                    <div class="form_group">
                        <label for="is_on_card">On-Card?</label>
                        <input type="checkbox" <?php if($isOnCard === 1) echo "checked='checked'"; ?> name="is_on_card" id="is_on_card"/>
                    </div>
                    <div class="form_group">
                        <label for="project_size">Project Size</label>
                        <select name="project_size" id="project_size">
                            <option value=""></option>
                            <?php
                            foreach(array('s' => 'Small', 'm' => 'Medium', 'l' => 'Large') as $projectSize_ => $projectSizeL_) {
                                $sel_ = ($projectSize_ == $projectSize) ? "selected='selected'" : '';
                                echo "<option {$sel_} value='{$projectSize_}'>{$projectSizeL_}</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <input type="submit" name="submit" value="Submit"/>
                </form>
            </div>
            <div>
                <table>
                    <thead>
                    <tr>
                        <th>Name</th>
                        <th>Hobby</th>
                        <th>Chrome</th>
                        <th>On-Card</th>
                        <th>Created</th>
                        <th>Use</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php
                    foreach($templates as $template) {
                        echo '<tr>';

                        echo "<td><a href='view-template-details.php?id={$template->id}'>{$template->getName()}</a></td>";
                        echo '<td>'.PSIsBool::boolText($template->is_hobby).'</td>';
                        echo '<td>'.PSIsBool::boolText($template->is_chrome).'</td>';
                        echo '<td>'.PSIsBool::boolText($template->is_on_card).'</td>';
                        echo '<td>'.PSDate::display($template->created_at).'</td>';

                        echo '<td><form method="post" action="">';
                        echo '<input type="submit" name="create_from_template" value="Create"
                            title="Create a project schedule using this template"/>';
                        echo '<input type="hidden" name="template_id" value="'.$template->id.'"/>';
                        echo '<input type="hidden" name="project_id" value="'.$projectId.'"/>';
                        echo '</form></td>';

                        echo '</tr>';
                    }
                    ?>
                    </tbody>
                </table>
            </div>
            <?php
            if($searched === true && count($templates) === 0) {
                echo '<div>No templates could be found matching that search criteria</div>';
            } else if($searched === false) {
                echo '<div>Please select a project to create a project schedule for</div>';
            }
            ?>
        </div>
    </div>
    <script src="../script/jquery-2.0.3.min.js"></script>
    <script type="text/javascript">
        $('#selectForm').submit(function() {
            var errors = [];

            if(!$('#project_size').val()) {
                errors.push('Select a project size');
            }

            if(errors.length > 0) {
                alert(errors.join('\n'));
                return false;
            } else {
                return true;
            }
        });
    </script>
<?php include('../includes/footer.php'); ?>