<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.JobJackets.php');

$projectId = null;
$board = null;

if (!empty($_GET['projectId'])) {
    $projectId = (int)$_GET['projectId'];
}

if (!empty($_GET['board'])) {
    $board = (int)$_GET['board'];
}

if (!$projectId) {
    die('No project id specified');
}

if (!$board) {
    die('No board specified');
}

$paceJobsT = new PaceJobs();
$paceJob = $paceJobsT->fetchByProjectId($projectId);

if (!$paceJob) {
    die('Pace job not found');
}

$paceJobPartsT = new PaceJobParts();
$paceJobPart = $paceJobPartsT->fetchByPaceJobAndBoardNo($paceJob->id, $board);

if (!$paceJobPart) {
    die('No pace job part found');
}

$jobJacketsT = new JobJackets();
$jobJackets = $jobJacketsT->fetchAllByPaceJobPartId($paceJobPart->id);

/**
 * @var $jobJacketsWithPartialProofs JobJacket[]
 */
$jobJacketsWithPartialProofs = array();

foreach ($jobJackets as $jobJacket) {
    if ($jobJacket->hasPartialProofs()) {
        $jobJacketsWithPartialProofs[] = $jobJacket;
    }
}

$subsetsT = new Subsets();
$project = $paceJob->project();

?>
    <!DOCTYPE html
            PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>Job Jackets Partial Proof Info</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
        <link rel="stylesheet" href="../css/product_change_request.css"/>
        <link rel="stylesheet" href="job_jackets.css"/>

        <style type="text/css">
            #content {
                width: 97%;
                padding-right: 35px !important;
            }

            table {
                height: auto;
                width: auto;
            }

            #main-table_filter {
                display: block;
            }

            .clearfix:after {
                content: ".";
                visibility: hidden;
                display: block;
                height: 0;
                clear: both;
            }

            div.project-side-wrap {
                display: inline;
                float: left;
                width: 370px;
                margin-right: 8px;
            }
        </style>
    </head>
<body class="pcr_index">
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <div style="margin-bottom: 10px;" class="">
                <div style="">
                    <h5 style="display: inline;">Job Jacket Partial Proof Info</h5>
                </div>
            </div>
            <div>
                <?php
                $allSubsetIds = array('F' => array(), 'B' => array());
                ?>
                <div>
                    <?php foreach ($jobJacketsWithPartialProofs as $jobJacket) { ?>
                        <?php
                        $subsetIdsPartialForJJ = $jobJacket->getPartialProofSubsetIds();

                        if (!count($subsetIdsPartialForJJ)) {
                            continue;
                        }
                        ?>
                        <div class="project-side-wrap">
                            <h3>
                                <a href="show.php?id=<?php echo $jobJacket->id; ?>">
                                    <?php echo "{$project->code} Board {$jobJacket->name_description} {$jobJacket->card_panel_side}"; ?>
                                </a>
                            </h3>

                            <table>
                                <thead>
                                <tr>
                                    <th>Board Subsets</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php
                                $allSubsetIds[$jobJacket->card_panel_side] = array_merge($allSubsetIds[$jobJacket->card_panel_side], $subsetIdsPartialForJJ);

                                $resSubsetsWithBoards = mysql_query("SELECT DISTINCT su.name 
                                                                        FROM subsets su
                                                                        INNER JOIN cards ca ON su.id = ca.subset_id
                                                                        INNER JOIN card_panels cap ON ca.id = cap.card_id AND cap.board = {$board}
                                                                        WHERE su.id IN (" . implode(",", $subsetIdsPartialForJJ) . ")
                                                                        ORDER BY su.name");
                                ?>
                                <?php while ($rowSubsetsWithBoard = mysql_fetch_assoc($resSubsetsWithBoards)) { ?>
                                    <tr>
                                        <td><?php echo $rowSubsetsWithBoard['name']; ?></td>
                                    </tr>
                                <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    <?php } ?>
                </div>
                <div class="clearfix"></div>
                <?php
                $allSubsetIds['F'] = array_unique($allSubsetIds['F']);
                $allSubsetIds['B'] = array_unique($allSubsetIds['B']);
                ?>
                <div>
                    <h3>
                        <?php echo "{$project->code}"; ?>
                    </h3>
                    <?php foreach ($allSubsetIds as $allSubsetIdSide => $allSubsetId) { ?>
                        <?php
                        if (!count($allSubsetId)) {
                            continue;
                        }
                        ?>
                        <div class="project-side-wrap">
                            <table>
                                <thead>
                                <tr>
                                    <th><?php echo $allSubsetIdSide; ?> Subsets</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php
                                $subsets = $subsetsT->fetchAll(
                                    $subsetsT->select()
                                        ->where('id in (?)', $allSubsetId)
                                        ->order('name')
                                );
                                ?>
                                <?php foreach ($subsets as $subset) { ?>
                                    <tr>
                                        <td><?php echo $subset['name']; ?></td>
                                    </tr>
                                <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    <?php } ?>
                </div>
            </div>
        </div>
    </div>
<?php include('../includes/footer.php'); ?>