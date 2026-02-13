<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.ProjectSchedulePhases.php');

if(!$User->hasRole('Associate Project Manager') && !$User->hasRole('Topps Coordinator')) {
    die('Only users with the APM or Topps Coordinator role can view this page.');
}

$phasesT = new ProjectSchedulePhases();
$schedulesT = new ProjectScheduleSchedules();

$phase = null;
$schedule = null;

if(isset($_GET['id'])) {
    $phase = $phasesT->fetchById($_GET['id']);
    if(!$phase) die('Phase not found');
    $schedule = $phase->fetchProjectSchedule();
} else {
    if(isset($_GET['schedule_id'])) {
        $schedule = $schedulesT->fetchById($_GET['schedule_id']);
        if(!$schedule) die('Schedule not found');
    } else {
        die('Phase not set');
    }
}

$errors = array();
$closeWindow = false;

if(isset($_POST['submit'])) {
    $newData = array(
        'name' => trim($_POST['name']),
        'project_schedule_id' => $_POST['project_schedule_id']
    );

    if(empty($newData['name'])) $errors[] = 'Please enter a valid name';

    if(count($errors) === 0) {
        $closeWindow = true;

        if(isset($_POST['id'])) {
            $phasesT->update($newData, array('id = ?' => $_POST['id']));
        } else {
            $phasesT->insert($newData);
        }
    }
} else if($phase) {
    $newData = $phase->toArray();
}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>TCF :: PS Add Phase</title>
    <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
    <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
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
            <h1><?php echo ($phase) ? 'Edit' : 'Add'; ?> Phase</h1>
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
                        <label for="name">Name</label>
                        <input type="text" name="name" id="name" value="<?php if(isset($newData)) echo $newData['name']; ?>" />
                    </div>

                    <input type="hidden" name="project_schedule_id" value="<?php echo $schedule->id ?>" id="project_schedule_id"/>

                    <?php if ($phase) { ?>
                        <input type="hidden" name="id" value="<?php echo $phase->id ?>" id="id"/>
                    <?php } ?>

                    <input type="submit" name="submit" value="Submit"/>
                </form>
            </div>
        </div>
    </div>
    <script src="../script/jquery-2.0.3.min.js"></script>
    <script type="text/javascript">
        $(document).ready(function() {
            $('#name').focus();
        });
    </script>
</div>
</body>
</html>