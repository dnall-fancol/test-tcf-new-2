<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');

$projectsT = new Projects();
$projects = $projectsT->fetchAllProjects('code');
$project = null;
$groupSourcesBy = null;
$sourceStatus = null;
$pickupStatus = null;
$includeToppsCardID = null;

if (isset($_GET['projectId'])) {
    $projectId = (int)$_GET['projectId'];

    if ($projectId) {
        $project = $projectsT->fetchById($projectId);
    }
}

if (isset($_GET['groupSourcesBy'])) {
    $groupSourcesBy = trim($_GET['groupSourcesBy']);
}

if (isset($_GET['sourceStatus'])) {
    $sourceStatus = trim($_GET['sourceStatus']);
}

if (isset($_GET['pickupStatus'])) {
    $pickupStatus = trim($_GET['pickupStatus']);
}

if (isset($_GET['includeToppsCardID'])) {
    $includeToppsCardID = trim($_GET['includeToppsCardID']);
}

?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
        "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>Pickup Source Report</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
        <style type="text/css">
            .clearfix:after {
                content: ".";
                visibility: hidden;
                display: block;
                height: 0;
                clear: both;
            }

            h1, h2, h3, h4, h5, h6 {
                text-transform: none !important;
            }

            div.form-g {
                display: inline;
                float: left;
                width: 150px;
            }

            div.form-g:not(:first-child) {
                margin-left: 10px;
            }

            #top-row h5 {
                margin-top: 0;
                padding-top: 0;
                margin-bottom: 0;
                padding-bottom: 0;
            }

            #cps_view {
                margin-top: 20px;
                margin-left: 5px;
            }

            .cps-wrap {
                margin-bottom: 15px;
                margin-left: 15px;
            }

            .cps-pickups-wrap, .cps-annos-wrap {
                margin-top: 2px;
                margin-left: 15px;
            }

            .cps-row {

            }

            .cps-row > span {
                margin-right: 7px;
            }

            .cps-row:not(.cps-pickup-row) {

            }

            .cps-pickup-row, .cps-anno-row {
                margin-left: 15px;
            }

            #project_form_submit {
                margin-top: 15px;
            }

            #loadingDataSpinner {
                display: none;
                margin-top: 5px;
            }

            #loadingDataSpinner img {
                width: 20px;
            }

            h6.cps-pickups-header, h6.cps-annos-header {
                font-size: 11px;
                font-weight: bold;
            }

            .summary_table {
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
            <div id="top-row">
                <h5>Pickup Source Report</h5>

                <form action="pickupSourceReport.php" method="get">
                    <div class="form-g">
                        <label for="projectId">Project</label>

                        <select name="projectId" id="projectId">
                            <?php foreach ($projects as $projectSel) { ?>
                                <?php $sel = ($project && $projectSel->id === $project->id) ? $sel = "selected" : ''; ?>
                                <option <?php echo $sel; ?>
                                    value="<?php echo $projectSel->id; ?>"><?php echo $projectSel->code; ?></option>
                            <?php } ?>
                        </select>
                    </div>

                    <div class="form-g">
                        <label for="groupSourcesBy">Group sources by</label>

                        <select name="groupSourcesBy" id="groupSourcesBy">
                            <option <?php if ($groupSourcesBy === 'Single List') echo "selected"; ?>
                                value="Single List">
                                Single List
                            </option>
                            <option <?php if ($groupSourcesBy === 'Board') echo "selected"; ?> value="Board">
                                Board
                            </option>
                            <option <?php if ($groupSourcesBy === 'Subset') echo "selected"; ?> value="Subset">
                                Subset
                            </option>
                        </select>
                    </div>

                    <div class="form-g">
                        <label for="sourceStatus">Source proof status</label>

                        <select name="sourceStatus" id="sourceStatus">
                            <option <?php if ($sourceStatus === 'approved') echo "selected"; ?> value="approved">
                                Approved
                            </option>
                            <option <?php if ($sourceStatus === 'any') echo "selected"; ?> value="any">Any</option>
                        </select>
                    </div>

                    <div class="form-g">
                        <label for="pickupStatus">Pickup proof status</label>

                        <select name="pickupStatus" id="pickupStatus">
                            <option <?php if ($pickupStatus === 'not approved') echo "selected"; ?>
                                value="not approved">Not Approved
                            </option>
                            <option <?php if ($pickupStatus === 'any') echo "selected"; ?> value="any">Any</option>
                        </select>
                    </div>

                    <div class="form-g">
                        <label for="includeToppsCardID">Topps Card ID</label>
                        <input type="text"
                               name="includeToppsCardID"
                               id="includeToppsCardID"
                               placeholder="Topps Card ID"
                               value="<?php echo $includeToppsCardID; ?>"/>
                    </div>

                    <div class="form-g">
                        <input type="submit" value="Load Project" name="submit" id="project_form_submit">
                        <div id="loadingDataSpinner"><img src="../images/spinner.gif"></div>
                    </div>
                </form>
            </div>

            <div class="clearfix"></div>

            <div id="cps_view"></div>
        </div>
    </div>
    <script src="../script/jquery-2.0.3.min.js" type="text/javascript"></script>
    <script type="text/javascript" src="../script/hide_headers_and_footers.js"></script>
    <script type="text/javascript">
        let projectId
        let $cpsView
        let $loadingDataSpinner
        let loadingData = false

        $(document).ready(function () {
            $('#hide_tcf_headers').click()
            $cpsView = $('#cps_view')
            $loadingDataSpinner = $('#loadingDataSpinner')
            projectId = +$('#projectId').val()

            if (projectId) {
                loadProjectData()
            }
        })

        function loadProjectData() {
            loadingData = true
            toggleLoadingDataSpinner()

            $.get(
                'pickupSourceReportFetch.php',
                {
                    projectId: projectId,
                    groupSourcesBy: $('#groupSourcesBy').val(),
                    sourceStatus: $('#sourceStatus').val(),
                    pickupStatus: $('#pickupStatus').val(),
                    includeToppsCardID: $('#includeToppsCardID').val(),
                    includeAnnotations: 1,
                },
                function (res) {
                    loadingData = false
                    $cpsView.empty()
                    $cpsView.append(res)
                    $cpsView.show()
                    toggleLoadingDataSpinner()
                },
                'html'
            )
        }

        function toggleLoadingDataSpinner() {
            if (loadingData) {
                $loadingDataSpinner.show()
            } else {
                $loadingDataSpinner.hide()
            }
        }
    </script>
<?php include('../includes/footer.php'); ?>