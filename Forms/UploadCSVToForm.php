<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.Forms.php');

$formsT = new Forms();

if (!$formsT->userHasAccessToManageForms($User)) {
    die('Please request access to this page by contacting dev.');
}

$form = null;

if (!empty($_GET['formId'])) {
    $form = $formsT->fetchById((int)$_GET['formId']);
}

if (!$form) {
    throw new Exception('Invalid form id');
}

$project = $form->getProject();

if (!empty($_POST['submit'])) {


    header("Location: manageGrid.php?formId={$form->id}");
    exit();
}

?>
    <!DOCTYPE html
            PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>Forms: Upload CSV</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="css/manage.css"/>
    </head>a
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <div>
                <h5>
                    Upload CSV
                    <br/>
                    <?php echo "{$project->code} {$form->name}"; ?>

                    <?php if ($form->name_description) { ?>
                        <br/><b><?php echo $form->name_description; ?></b>
                    <?php } ?>
                </h5>
            </div>
            <div class="add-form-form">
                <form action="_uploadCSVToForm.php?formId=<?php echo $form->id; ?>"
                      method="post" enctype="multipart/form-data">
                    <div class="add-form-form-group">
                        <label>Select CSV File</label>

                        <input type="file" name="csv_file" required
                               accept=".csv"/>
                    </div>


                    <div class="add-form-form-group">
                        <input type="submit" name="submit" value="Upload &amp; Assign Slots"/>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <script type="text/javascript" src="//code.jquery.com/jquery-1.9.1.min.js"></script>

    <script type="text/javascript">

    </script>
<?php include('../includes/footer.php'); ?>