<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.ProjectCategories.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.DesignTask.php');
require_once('../includes/class.DesignMilestoneIntervals.php');

$designMilestoneIntervalsT = new DesignMilestoneIntervals();
$projectCategoriesT = new ProjectCategories();
$projectsT = new Projects();

$allProjectCategories = $projectCategoriesT->fetchActive();
$allProjects = $projectsT->fetchActiveAndNotShipped('code');

$projectCategory = null;
$project = null;
$designMilestoneInterval = null;
$notifications = array();
$showMilestones = false;
$saveRedirectKey = '';
$saveRedirectVal = '';

if(!empty($_GET['projectCategoryId'])) {
    $projectCategory = $projectCategoriesT->fetchById($_GET['projectCategoryId']);
    $designMilestoneInterval = $projectCategory->getDesignMilestoneInterval();
    $showMilestones = true;
    $saveRedirectKey = 'projectCategoryId';
    $saveRedirectVal = $projectCategory->id;
} else if(!empty($_GET['projectId'])) {
    die('No longer creating project level design intervals.');
    $project = $projectsT->fetchById($_GET['projectId']);
    $designMilestoneInterval = $project->getDesignMilestoneInterval();
    $showMilestones = true;
    $saveRedirectKey = 'projectId';
    $saveRedirectVal = $project->id;

    if(!$designMilestoneInterval) {
        $projectProjectCategory = $project->getProjectCategory();

        if($projectProjectCategory) {
            $designMilestoneInterval = $projectProjectCategory->getDesignMilestoneInterval();

            if($designMilestoneInterval) {
                $notifications[] = 'No active design milestone interval found for project. Using project category template.';
            }
        }
    }
}

if(!empty($_GET['saved'])) {
    $notifications[] = 'Design milestone interval has been saved.';

    if($project) {
        $notifications[] = "You can now apply this to {$project->code} by viewing <a href='manageDesignSchedule.php?project_id={$project->id}'>Edit Design Schedule</a>.";
    } else if($projectCategory) {
        $notifications[] = "You can now apply this interval to any project in the {$projectCategory->name} category by viewing <a href='manageDesignSchedule.php'>Edit Design Schedule</a> and selecting a project.";
    }
}

if(!empty($_POST['save'])) {
    $newInterval = array();

    foreach($_POST['DesignMilestoneInterval'] as $designTaskId => $designTaskInfo) {
        if(!isset($designTaskInfo['applicable']) || trim($designTaskInfo['num_days']) === '') {
            $newInterval[$designTaskId] = new Zend_Db_Expr('NULL');
        } else {
            $newInterval[$designTaskId] = intval(trim($designTaskInfo['num_days']));
        }
    }

    $newInterval['user_id'] = $User->id;

    $intervalId = $designMilestoneIntervalsT->insert($newInterval);

    if($project) {
        $project->design_milestone_interval_id = $intervalId;
        $project->save();
    } else if($projectCategory) {
        $projectCategory->design_milestone_interval_id = $intervalId;
        $projectCategory->save();
    }

    header("Location: manageDesignMilestones.php?{$saveRedirectKey}={$saveRedirectVal}&saved=1");
    exit();
}

if(!$designMilestoneInterval && $showMilestones) {
    $notifications[] = 'No active design milestone interval found for selection. Using default template.';
}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
        "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>TCF :: Manage Design Milestones</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/design_schedule.css"/>
        <style type="text/css">
            .num_days_input { width: 70px; }
            .filters, .notifications { margin-bottom: 20px; }
        </style>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content">
            <div class="filters">
                <label>Load milestone intervals by</label>

                <label for="categorySel">category</label>
                <select id="categorySel">
                    <option value=""></option>
                    <?php foreach($allProjectCategories as $allProjectCategory) { ?>
                        <option <?php if($projectCategory && $projectCategory->id === $allProjectCategory->id) echo 'selected'; ?>
                            value="<?php echo $allProjectCategory->id; ?>"><?php echo $allProjectCategory->name; ?></option>
                    <?php } ?>
                </select>

                <!--<label>or</label>

                <label for="projectSel">project</label>
                <select id="projectSel">
                    <option value=""></option>
                    <?php foreach($allProjects as $allProject) { ?>
                        <option <?php if($project && $project->id === $allProject->id) echo 'selected'; ?>
                            value="<?php echo $allProject->id; ?>"><?php echo $allProject->code; ?></option>
                    <?php } ?>
                </select>-->
            </div>
            <?php if(count($notifications)) { ?>
                <div class="notifications">
                    <ul>
                        <?php foreach($notifications as $notification) { ?>
                            <li><?php echo $notification; ?></li>
                        <?php } ?>
                    </ul>
                </div>
            <?php } ?>
            <?php if($showMilestones) { ?>
                <div class="milestone-wrap">
                    <form action="<?php echo "manageDesignMilestones.php?{$saveRedirectKey}={$saveRedirectVal}"; ?>" method="post">
                        <table>
                            <thead>
                            <tr>
                                <th>Milestone</th>
                                <th>Applicable?</th>
                                <th># Days</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach(DesignTask::$design_milestones as $designMilestoneId => $designMilestone) { ?>
                                <tr>
                                    <td><?php echo $designMilestone['name']; ?></td>
                                    <td>
                                        <input type="checkbox" <?php if(!$designMilestoneInterval || $designMilestoneInterval[$designMilestoneId] !== null) echo 'checked'; ?>
                                               name="DesignMilestoneInterval[<?php echo $designMilestoneId; ?>][applicable]">
                                    </td>
                                    <td>
                                        <input type="text" class="num_days_input"
                                               name="DesignMilestoneInterval[<?php echo $designMilestoneId; ?>][num_days]"
                                               value="<?php if(!$designMilestoneInterval) echo DesignTask::$design_milestones[$designMilestoneId]['default_num_days']; else echo $designMilestoneInterval[$designMilestoneId]; ?>">
                                    </td>
                                </tr>
                            <?php } ?>
                            </tbody>
                        </table>

                        <input type="submit" name="save" value="Save">
                    </form>
                </div>
            <?php } ?>
        </div>
    </div>
    <script type="text/javascript" src="../script/jquery-1.9.1.min.js"></script>
    <script type="text/javascript" src="../script/manageDesignMilestones.js"></script>
<?php include('../includes/footer.php'); ?>