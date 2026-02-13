<?php

require_once('../login/loginChecker.php');
require_once('includes/AutoSatisfyPrepressMilestonesParse.php');

$errors = array();
$results = array();

if (isset($_FILES) && !empty($_FILES['filedata'])) {
    $allowed = array('csv', 'CSV');
    $filename = $_FILES['filedata']['name'];
    $ext = pathinfo($filename, PATHINFO_EXTENSION);

    if (!in_array($ext, $allowed)) {
        die("Please upload a CSV file.");
    }

    $csvTable = quickCSVToAssoc($_FILES['filedata']['tmp_name']);
    $parse = new AutoSatisfyPrepressMilestonesParse($csvTable, $User);
    $parse->verify();
    $errors = $parse->getErrors();

    if (!count($errors)) {
        $parse->update();
        $results = $parse->qetResults();
    }
}

?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
            "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=UTF-8"/>
        <title>TCF :: Prepress Milestone Satisfy Uploader</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <script type="text/javascript" src="../script/json2.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../ObjectManagementTools/ui/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../Dashboard/DashStyle.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../ProofReviewCenter/css/dmstyle.css"/>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <style type="text/css">
            h4 {
                margin-bottom: 20px;
            }
        </style>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <div>
                <h4>Auto Satisfy Prepress Milestones Uploader</h4>
            </div>

            <?php if (count($errors)) { ?>
                <div>
                    <h5>Errors in upload</h5>

                    <table>
                        <thead>
                        <tr>
                            <th>Error message</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($errors as $error) { ?>
                            <tr>
                                <td><?php echo $error; ?></td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                </div>
            <?php } ?>

            <?php if (count($results)) { ?>
                <div>
                    <h5>Upload results</h5>

                    <table>
                        <thead>
                        <tr>
                            <th>Project</th>
                            <th>Group</th>
                            <th>Milestone</th>
                            <th>Result</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($results as $result) { ?>
                            <tr>
                                <td><?php echo $result['Project']; ?></td>
                                <td><?php echo $result['Group']; ?></td>
                                <td><?php echo $result['Milestone']; ?></td>
                                <td><?php echo $result['Result']; ?></td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                </div>
            <?php } ?>

            <div>
                <p>Required columns:</p>

                <table style="width: auto;">
                    <tbody>
                    <tr>
                        <?php
                        foreach (AutoSatisfyPrepressMilestonesParse::$requiredCols as $reqCol) {
                            echo "<td>{$reqCol}</td>";
                        }
                        ?>
                    </tr>
                    <tr>
                        <td colspan="<?php echo count(AutoSatisfyPrepressMilestonesParse::$requiredCols); ?>">
                            By default it will complete everything on the list, unless "cancel" is found in the "Completed?" column.
                        </td>
                    </tr>
                    </tbody>
                </table>

                <form action="autoSatisfyPrepressMilestones.php" method="post" enctype="multipart/form-data">
                    <div>
                        <input type="file" name="filedata" accept="text/csv"/>
                    </div>

                    <div style="margin-top: 35px;">
                        <input type="submit" name="submit" value="Upload">
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php include('../includes/footer.php'); ?>