<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.ParallelTypes.php');
require_once('../includes/class.ParallelCardInspectionRejectionReasons.php');
require_once('../includes/class.ParallelCards.php');

$parallelCardsClass = new ParallelCards();
$all_parallel_cards = $parallelCardsClass->fetchAll();
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>TCF</title>
    <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
    <style type="text/css">
    </style>
</head>
<body>
<div id="contatiner">
    <?php include('../includes/header.php'); ?>
    <?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <table>
                <thead>
                <tr>
                    <th>Card #</th>
                    <th>Subset</th>
                    <th>Parallel</th>
                    <th>#req-#app-#rej</th>
                </tr>
                </thead>
                <tbody>
                <?php
                foreach($all_parallel_cards as $parallel_card)
                {
                    $parallel_card->fetchParallelSubset();
                    $parallel_card->fetchCard();
                    $parallel_card->setup_completion_stats();
                    if($parallel_card->num_required <= 0) continue;
                    $num = $parallel_card->num_required - $parallel_card->num_approved - $parallel_card->num_rejected;
                    if($num < 1) continue;
                    $subset = $parallel_card->parallel_subset->fetchSubset();
                    $project = $subset->getComponent()->getProject();
                    if($project->code == '99ZZZZ') continue;
                    echo "<tr>";
                    echo "<td>{$parallel_card->card->getCardNumber($parallel_card->plate_number)}</td>";
                    echo "<td>{$project->code}::{$subset->name}</td>";
                    echo "<td>{$parallel_card->quickFetchParallelTypeName()}</td>";
                    echo "<td>{$num}</td>";
                    echo "</tr>";
                }
                ?>
                </tbody>
            </table>
        </div>
    </div>
<?php include('../includes/footer.php'); ?>