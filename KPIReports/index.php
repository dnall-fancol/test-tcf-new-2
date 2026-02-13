<?php
exit();
require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.KPIReports.php');
require_once('../includes/class.Milestones.php');
require_once('../includes/class.DesignTask.php');

$prT = new Projects();
$repT = new KPIReports();
$miT = new Milestones();
$latestReports = $repT->fetchLatest(50);
$projectsDrop = $prT->fetchAllProjects('code');
$milestones = $miT->fetchAllMilestones();
$newReportCreated = false;

if (isset($_GET['newReportCreated']) && $_GET['newReportCreated']) {
    $newReportCreated = true;
}

?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
            "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>TCF :: KPI Reports</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <link rel="stylesheet" type="text/css" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../ProofReviewCenter/js/media/css/demo_table.css"/>

        <style type="text/css">
            .clearfix:after {
                content: ".";
                visibility: hidden;
                display: block;
                height: 0;
                clear: both;
            }

            .request-new-wrap {
                margin-bottom: 30px;
            }

            #report_table {
                width: auto;
            } .form-group { } .form-group-left {
                float: left;
            }

            .form-group-left:not(:first-child) {
                margin-left: 20px;
            }

            .milestone-form-groups label {
                font-weight: normal;
                text-transform: none;
                margin-top: 2px;
            }

            .milestone-form-groups .form-group-left:not(:first-child) {
                margin-left: 0;
            }

            .milestone-form-groups .form-group .form-group-left:nth-child(2) {
                margin-right: 12px;
            }

            #new-report-created {
                margin-bottom: 30px;
                background-color: #71c786;
                padding: 3px;
                text-align: center;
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
                <?php if ($newReportCreated) { ?>
                    <div id="new-report-created">
                        <h3>Your report request has been created. You will receive an email shortly.</h3>
                    </div>
                <?php } ?>

                <h4>Request New KPI Report</h4>

                <form action="request-new.php" method="post">
                    <div class="form-group">
                        <div class="form-group-left">
                            <label for="projectsList">Projects to include (one per line)</label>
                            <textarea name="projectsList" id="projectsList" cols="30" rows="10"></textarea>
                        </div>

                        <div class="form-group-left">
                            <label for="projectsDrop">Select a project</label>

                            <select name="projectsDrop" id="projectsDrop">
                                <option value=""></option>

                                <?php foreach ($projectsDrop as $projectDrop) { ?>
                                    <option value="<?php echo $projectDrop->code; ?>"><?php echo $projectDrop->code; ?></option>
                                <?php } ?>
                            </select>
                        </div>

                        <div class="form-group-left">
                            <label for="addProjectsByCY">Add projects by CY*</label>
                            <input type="text" id="addProjectsByCY" name="addProjectsByCY" placeholder="22"
                                   maxlength="2"/>
                            <button id="addProjectsByCYBtn">Add CY projects to list</button>
                        </div>
                    </div>

                    <div class="clearfix"></div>

                    <div>
                        <label for="prepressInclude">Prepress milestones to include</label>

                        <div class="milestone-form-groups">
                            <?php foreach ($milestones as $milestone) { ?>
                                <div class="form-group">
                                    <div class="form-group-left">
                                        <input type="checkbox" id="prepress_<?php echo $milestone->id; ?>"
                                               name="prepress[]" value="<?php echo $milestone->id; ?>"/>
                                    </div>

                                    <div class="form-group-left">
                                        <label for="prepress_<?php echo $milestone->id; ?>"><?php echo $milestone->name; ?></label>
                                    </div>
                                </div>
                            <?php } ?>
                        </div>
                    </div>

                    <div class="clearfix"></div>

                    <div>
                        <label for="designInclude">Design tasks to include</label>

                        <div class="milestone-form-groups">
                            <?php foreach (DesignTask::$design_milestones as $designMiK => $designMi) { ?>
                                <div class="form-group">
                                    <div class="form-group-left">
                                        <input type="checkbox" id="design_<?php echo $designMiK; ?>"
                                               name="design[]" value="<?php echo $designMiK; ?>"/>
                                    </div>

                                    <div class="form-group-left">
                                        <label for="design_<?php echo $designMiK; ?>"><?php echo $designMi['name']; ?></label>
                                    </div>
                                </div>
                            <?php } ?>
                        </div>
                    </div>

                    <div class="clearfix"></div>

                    <div>
                        <label for="Dates between">Date range</label>

                        <div>
                            <input type="date" name="start"/>
                            to
                            <input type="date" name="end"/>
                        </div>
                    </div>

                    <div class="clearfix"></div>

                    <input type="hidden" name="request_new_report" value="1">
                    <input type="submit" name="requester" value="Request New Report" style="margin-top: 20px;">
                </form>
            </div>

            <div class="recent-wrap">
                <h4>Recent Reports</h4>

                <table cellpadding="0" cellspacing="0" id="report_table">
                    <thead>
                    <tr>
                        <th>ID</th>
                        <th>User</th>
                        <th>Created</th>
                        <th>Started</th>
                        <th>Completed</th>
                        <th>File Name</th>
                        <th>Has Errors</th>
                        <th>Errors</th>
                    </tr>
                    </thead>
                    <tbody id="table_body">
                    <?php foreach ($latestReports as $report) { ?>
                        <tr>
                            <td><?php echo $report['id']; ?></td>
                            <td><?php echo $report->username(); ?></td>
                            <td><?php echo $report->formatUIDate('created_at'); ?></td>
                            <td><?php echo $report->formatUIDate('started_at'); ?></td>
                            <td><?php echo $report->formatUIDate('completed_at'); ?></td>
                            <td><?php echo $report->httpDownloadLink(); ?></td>
                            <td><?php echo ($report['has_errors']) ? 'Yes' : ''; ?></td>
                            <td><?php echo $report['errors']; ?></td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <script src="../ProofReviewCenter/js/media/js/jquery.dataTables.js"></script>

    <script type="text/javascript">
        $(document).ready(function () {
            $('#report_table').dataTable({
                aaSorting: [],
                bSort: false,
                bFilter: false,
                bInfo: false,
                bPaginate: false,
            })

            let $optionsProjectList = $('#projectsList')
            let $projectsDrop = $('#projectsDrop')

            $projectsDrop.change(function () {
                let addProjCode = $projectsDrop.val()

                if (addProjCode) {
                    $optionsProjectList.val($optionsProjectList.val() + addProjCode + "\n")
                    $projectsDrop.val('')
                }
            })

            $('#addProjectsByCYBtn').click(function (e) {
                e.preventDefault()
                let cy = $('#addProjectsByCY').val().trim()
                let cyi = parseInt(cy)

                if (cy.length !== 2 || !cyi) {
                    alert('Please provide a year formatted with two numbers, such as 22 or 23.')
                    return
                }

                $projectsDrop.find('option').each(function () {
                    let optionProjectCode = $(this).attr('value')

                    if (optionProjectCode.startsWith(cy)) {
                        $optionsProjectList.val($optionsProjectList.val() + optionProjectCode + "\n")
                    }
                })
            })
        })
    </script>
<?php include('../includes/footer.php'); ?>