<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.ProjectScheduleTemplates.php');
require_once('../includes/class.ProjectScheduleTemplateTasks.php');
require_once('../includes/class.ProjectCategories.php');

if(!isset($_GET['id'])) die('No template id provided');

$psSchedulesT = new ProjectScheduleTemplates();
$projectCategoriesT = new ProjectCategories();

$schedule = $psSchedulesT->fetchById($_GET['id']);
if(!$schedule) die('Template could not be found');

if(!$User->hasRole('Associate Project Manager') && !$User->hasRole('Topps Coordinator')) {
    die('Only the APM or Topps Coordinator can use this page.');
}

if(isset($_POST['SaveAs'])) {
    $isHobby = (isset($_POST['is_hobby'])) ? 1 : 0;
    $isChrome = (isset($_POST['is_chrome'])) ? 1 : 0;
    $isOncard = (isset($_POST['is_on_card'])) ? 1 : 0;

    $saveAsTemplate = $schedule->saveAsAnotherTemplate(
        $_POST['name'], $_POST['project_category_id'],
        $isHobby, $isChrome, $isOncard, $_POST['project_size']
    );
    header("Location: view-template-details.php?id=".$saveAsTemplate->id);
    exit();
}
?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
        <title>TCF :: PS Project Template Save As</title>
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
            <div style="margin-bottom: 15px;">
                <h1 style="display: inline;">Project Template Save As - <?php echo $schedule->name; ?></h1>
            </div>
            <form name="SaveAsForm" action="" method="post">
                <div>
                    <table>
                        <thead>
                        <tr>
                            <th>Name</th>
                            <th>Project Category</th>
                            <th>Is Hobby?</th>
                            <th>Is Chrome?</th>
                            <th>Is On Card?</th>
                            <th>Project Size</th>
                        </tr>
                        </thead>
                        <tbody>
                        <tr>
                            <td><input id="name" type="text" name="name" /></td>
                            <td>
                                <select name="project_category_id">
                                    <?php
                                    foreach($projectCategoriesT->fetchAll() as $projectCategory) {
                                        $sel = ($projectCategory->id == $schedule->project_category_id) ? 'selected="selected"' : '';
                                        echo "<option {$sel} value='{$projectCategory->id}'>{$projectCategory->name}</option>";
                                    }
                                    ?>
                                </select>
                            </td>
                            <td><input type="checkbox" name="is_hobby" <?php if($schedule->is_hobby) echo 'checked="checked"'; ?> /></td>
                            <td><input type="checkbox" name="is_chrome" <?php if($schedule->is_chrome) echo 'checked="checked"'; ?> /></td>
                            <td><input type="checkbox" name="is_on_card" <?php if($schedule->is_on_card) echo 'checked="checked"'; ?> /></td>
                            <td>
                                <select name="project_size">
                                    <?php
                                    foreach(array('s' => 'Small', 'm' => 'Medium', 'l' => 'Large') as $projectSize => $projectSizeL) {
                                        $sel = ($projectSize == $schedule->project_size) ? 'selected="selected"' : '';
                                        echo "<option {$sel} value='{$projectSize}'>{$projectSizeL}</option>";
                                    }
                                    ?>
                                </select>
                            </td>
                        </tr>
                        </tbody>
                    </table>
                </div>
                <div>
                    <button name="SaveAs" type="submit">Save</button>
                </div>
            </form>
        </div>
    </div>
<script src="//code.jquery.com/jquery-1.9.1.min.js"></script>
<script type="text/javascript">
    $('#SaveAsForm').submit(function() {
        var errors = [];

        if($('#name').length < 1) {
            errors.push('Please enter a name');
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