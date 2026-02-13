<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.X3ProjectExportFiles.php');

$twsrT = new X3ProjectExportFiles();
$latestReports = $twsrT->fetchLatest(30);
$projectsT = new Projects();
$allProjects = $projectsT->fetchAllProjects('code');

?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
            "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>TCF :: X3 Project Export Files</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <script src="../ProofReviewCenter/js/media/js/jquery.dataTables.js"></script>
        <link rel="stylesheet" type="text/css" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../ProofReviewCenter/js/media/css/demo_table.css"/>
        <style type="text/css">
            .request-new-wrap {
                margin-bottom: 30px;
            }

            #request-new-report-form > div {
                margin-bottom: 10px;
            }

            #request-new-report-form > div.checkboxes .checkbox {
                margin-right: 5px;
            }
        </style>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <div class="request-new-wrap">
                <h4>Request New Report</h4>

                <form action="request-new.php" method="post" id="request-new-report-form">
                    <div>
                        <select name="project_id" id="request_new_project_id">
                            <?php foreach ($allProjects as $allProject) { ?>
                                <option value="<?php echo $allProject->id; ?>">
                                    <?php echo $allProject->code; ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>

                    <div class="checkboxes">
                        <?php foreach (X3ProjectExportFile::$allModules as $allModule) { ?>
                            <span class="checkbox">
                                <input type="checkbox" name="modules[]" value="<?php echo $allModule ?>"/>
                                <?php echo $allModule; ?>
                            </span>
                        <?php } ?>
                    </div>

                    <input type="hidden" name="request_new_report" value="1">

                    <div>
                        <input type="submit" name="requester" value="Request New Report">
                    </div>
                </form>
            </div>

            <div class="recent-wrap">
                <h4>Last 30 Reports</h4>

                <table cellpadding="0" cellspacing="0" id="report_table">
                    <thead>
                    <tr>
                        <th>ID</th>
                        <th>Project</th>
                        <th>Modules</th>
                        <th>User</th>
                        <th>Created</th>
                        <th>Started</th>
                        <th>Completed</th>
                        <th>File Name</th>
                        <th>Has Errors</th>
                        <th>Errors</th>
                        <th>Requeue</th>
                    </tr>
                    </thead>
                    <tbody id="table_body">
                    <?php foreach ($latestReports as $report) { ?>
                        <tr>
                            <td><?php echo $report['id']; ?></td>
                            <td><?php echo $report->projectCode(); ?></td>
                            <td><?php echo $report['modules']; ?></td>
                            <td><?php echo $report->username(); ?></td>
                            <td><?php echo $report->formatUIDate('created_at'); ?></td>
                            <td><?php echo $report->formatUIDate('started_at'); ?></td>
                            <td><?php echo $report->formatUIDate('completed_at'); ?></td>
                            <td><?php echo $report->httpDownloadLink(); ?></td>
                            <td><?php echo ($report['has_errors']) ? 'Yes' : ''; ?></td>
                            <td><?php echo $report['errors']; ?></td>
                            <td>
                                <form action="request-requeue.php" method="post">
                                    <input type="hidden" name="id" value="<?php echo $report['id']; ?>">
                                    <input type="submit" name="Requeue" value="RQ">
                                </form>
                            </td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <script type="text/javascript">
        $('#report_table').dataTable({
            aaSorting: [],
            bSort: false,
            bFilter: false,
            bInfo: false,
            bPaginate: false,
        });
    </script>
<?php include('../includes/footer.php'); ?>