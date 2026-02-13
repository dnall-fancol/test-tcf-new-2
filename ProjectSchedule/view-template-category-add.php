<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.ProjectScheduleTemplateCategories.php');
require_once('../includes/class.ProjectScheduleTemplatePhases.php');

if(!$User->hasRole('Associate Project Manager') && !$User->hasRole('Topps Coordinator')) {
    die('Only users with the APM or Topps Coordinator role can view this page.');
}

$categoriesT = new ProjectScheduleTemplateCategories();
$phasesT = new ProjectScheduleTemplatePhases();

$category = null;
$phase = null;
$parent = null;

if(isset($_GET['id'])) {
    $category = $categoriesT->fetchById($_GET['id']);
    if(!$category) die('Category not found');
    $phase = $category->fetchPhase();

    if($category->parent_id) {
        $parent = $category->fetchParent();
    }
} else {
    if(isset($_GET['template_phase_id'])) {
        $phase = $phasesT->fetchById($_GET['template_phase_id']);
        if(!$phase) die('Phase not found');
    } else if(isset($_GET['parent_id'])) {
        $parent = $categoriesT->fetchById($_GET['parent_id']);
        if(!$parent) die('Parent category not found');
        $phase = $parent->fetchPhase();
    } else {
        die('Category not set');
    }
}

$errors = array();
$closeWindow = false;

if(isset($_POST['submit'])) {
    $newData = array(
        'name' => trim($_POST['name']),
        'template_phase_id' => $_POST['template_phase_id'],
        'parent_id' => $_POST['parent_id'],
    );

    if(empty($newData['name'])) $errors[] = 'Please enter a valid name';

    if(count($errors) === 0) {
        $closeWindow = true;

        if(empty($_POST['parent_id'])) {
            $newData['parent_id'] = new Zend_Db_Expr('NULL');
        }

        if(isset($_POST['id'])) {
            $categoriesT->update($newData, array('id = ?' => $_POST['id']));
        } else {
            $categoriesT->insert($newData);
        }
    }
} else if($category) {
    $newData = $category->toArray();
}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>TCF :: PS Add Category</title>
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
            <h1><?php echo ($category) ? 'Edit' : 'Add'; ?> Category</h1>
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

                    <input type="hidden" name="template_phase_id" value="<?php echo $phase->id ?>" id="template_phase_id"/>

                    <input type="hidden" name="parent_id" value="<?php if($parent) echo $parent->id ?>" id="parent_id"/>

                    <?php if($category) { ?>
                        <input type="hidden" name="id" value="<?php echo $category->id ?>" id="id"/>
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