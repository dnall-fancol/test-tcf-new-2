<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../Dashboard/class.CurrentBudgetNumbers.php');

if (!isset($_GET['projectCode'])) {
    die('No project code provided.');
}

$projectsT = new Projects();
$project = $projectsT->fetchByCode($_GET['projectCode']);

if (!$project) {
    die('No project found.');
}

$budgetNums = new CurrentBudgetNumbers($project->id);
?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
            "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>TCF :: Compositions Per Round</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/jquery.tablesorter.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <style type="text/css">
            .cpr-table {
                width: auto;
            }
        </style>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <h5>Compositions Per Round - <?php echo $project->code; ?></h5>

            <table class="cpr-table">
                <thead>
                <tr>
                    <th></th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td>All</td>
                    <td><?php echo $budgetNums->numbers['current_compositions']; ?></td>
                </tr>
                <tr>
                    <td>Subset/Board</td>
                    <td><?php echo $budgetNums->current_compositions_subset_board; ?></td>
                </tr>
                <tr>
                    <td>Impositions</td>
                    <td><?php echo $budgetNums->current_compositions_imposition; ?></td>
                </tr>
                <?php for ($i = 1; $i < 30; $i++) {
                    $resRound = CurrentBudgetNumbers::get_res_num_compositions_subset_board($project->code, $i);
                    $numCompositions = mysql_num_rows($resRound);
                    if (!$numCompositions) {
                        continue;
                    }
                    ?>
                    <tr>
                        <td>Subset/Board Round <?php echo $i; ?></td>
                        <td><?php echo $numCompositions; ?></td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
<?php include('../includes/footer.php'); ?>