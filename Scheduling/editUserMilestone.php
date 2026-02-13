<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.ProofgroupMilestones.php');

$subsetId = (!empty($_GET['subset_id'])) ? (int)$_GET['subset_id'] : null;
$boardNumber = (!empty($_GET['board_number'])) ? (int)$_GET['board_number'] : null;
$milestoneSystemName = (!empty($_GET['milestone_system_name'])) ? $_GET['milestone_system_name'] : null;

if (!$subsetId || !$milestoneSystemName) {
    die('A subset and milestone must be provided');
}

if (!$boardNumber || $boardNumber < 1) {
    $boardNumber = null;
}

$proofgroupMilestoneRow = null;
$milestonesT = new Milestones();
$subsetsT = new Subsets();
$subset = $subsetsT->fetchById($subsetId);
$milestone = $milestonesT->fetchBySystemName($milestoneSystemName);

if (!$subset) {
    die('Subset not found.');
}

if (!$milestone) {
    die('Milestone not found.');
}

$component = $subset->getComponent();
$project = $component->getProject();

if ($boardNumber) {
    $proofgroupMilestoneQ = "select proofgroup_milestones.id, 
                                    proofgroup_milestones.estimated_date,
                                    proofgroup_milestones.actual_date
                 from milestones
                          inner join project_milestones on milestones.id = project_milestones.milestone_id
                          inner join proofgroup_milestones
                                     on project_milestones.id = proofgroup_milestones.project_milestone_id
                 where milestones.system_name = '{$milestone->system_name}'
                   and proofgroup_milestones.subset_id = {$subsetId}
                   and proofgroup_milestones.board_number = {$boardNumber}
                   and proofgroup_milestones.applicable = 1";
} else {
    $proofgroupMilestoneQ = "select proofgroup_milestones.id,
                                    proofgroup_milestones.actual_date,
                                    proofgroup_milestones.estimated_date
                             from milestones
                                      inner join project_milestones on milestones.id = project_milestones.milestone_id
                                      inner join proofgroup_milestones
                                                 on project_milestones.id = proofgroup_milestones.project_milestone_id
                             where milestones.system_name = '{$milestone->system_name}'
                               and proofgroup_milestones.subset_id = {$subsetId}
                               and (proofgroup_milestones.board_number IS NULL OR proofgroup_milestones.board_number = 0)
                               and proofgroup_milestones.applicable = 1";
}

$proofgroupMilestoneRes = mysql_query($proofgroupMilestoneQ);
$proofgroupMilestoneRow = mysql_fetch_assoc($proofgroupMilestoneRes);

if (!$proofgroupMilestoneRow) {
    die('No user milestone found.');
}

if ($proofgroupMilestoneRow['actual_date']) {
    die('User milestone already completed.');
}

$estimatedDateFormatted = '';

if ($proofgroupMilestoneRow['estimated_date']) {
    $estimatedDateFormatted = date('m/d/Y', strtotime($proofgroupMilestoneRow['estimated_date']));
}

?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
            "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>Edit User Milestone</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../script/air-datepicker/css/datepicker.css"/>
        <style type="text/css">
            #main_content {
                width: 99% !important;
            }

            .summary-wrap {
                margin-top: 10px;
            }

            .summary-table {
                width: auto;
            }

            .clearfix:after {
                content: ".";
                visibility: hidden;
                display: block;
                height: 0;
                clear: both;
            }

            span, label {
                font-weight: bold;
                font-size: 13px;
            }

            .header-desc span {
                margin-right: 15px;
                font-size: 15px;
                font-weight: normal;
            }

            .summary-wrap label {
                display: block;
                margin-bottom: 5px;
            }

            div.summary-wrap input {
                font-size: 14px;
                border: 0 !important;
                padding: 5px;
                margin-right: 8px;
            }

            div.summary-wrap input.date-input {
                width: 115px;
            }

            #revisions-loader-wrap, #submit-loader-wrap {
                display: none;
            }

            #history_table {
                display: none;
            }
        </style>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <div class="header-desc">
                <?php
                $boardDesc = ($boardNumber) ? "Board {$boardNumber}" : "";
                echo "<div><span>{$project->code}</span><span>{$component->name}</span></div>";
                echo "<div><span>{$subset->name}</span><span>{$boardDesc}</span></div>";
                echo "<div><span>{$milestone->name}</span></div>";
                ?>
            </div>

            <div class="clearfix"></div>

            <div class="summary-wrap">
                <label for="user_milestone_input">Revise the Due Date:</label>

                <input type="text"
                       id="user_milestone_input"
                       name="user_milestone_input"
                       class="date-input"
                       data-pgm-id="<?php echo $proofgroupMilestoneRow['id']; ?>"
                       value="<?php echo $estimatedDateFormatted; ?>">

                <button id="user_milestone_submit">Submit</button>
                <div id="submit-loader-wrap"><img src="../images/spinner.gif" style="width: 16px;"/></div>
            </div>

            <div class="clearfix"></div>

            <div class="summary-wrap" style="margin-top: 20px;">
                <span>Latest Revisions:</span>

                <div id="revisions-loader-wrap"><img src="../images/spinner.gif" style="width: 16px;"/></div>

                <table class="summary-table" style="margin-top: 5px;" id="history_table">
                    <thead>
                    <tr>
                        <th>Date of Revision</th>
                        <th>User</th>
                        <th>Estimated Date</th>
                    </tr>
                    </thead>
                    <tbody id="history_table_body"></tbody>
                </table>
            </div>
        </div>
    </div>
    <script src="../script/jquery-1.9.1.min.js"></script>
    <script src="../script/jquery-migrate-1.2.1.min.js"></script>
    <script type="text/javascript" src="../script/air-datepicker/js/datepicker.js"></script>
    <script type="text/javascript" src="../script/air-datepicker/js/i18n/datepicker.en.js"></script>
    <script type="text/javascript" src="../script/hide_headers_and_footers.js"></script>
    <script type="text/javascript">
        let $historyTableBody = null;
        let $revisionsLoaderWrap = null;
        let $submitLoaderWrap = null;
        let $historyTable = null;

        $(document).ready(function () {
            $('#hide_tcf_headers').click()

            let $dateInput = $('.date-input');

            $dateInput.datepicker({
                language: 'en',
                dateFormat: 'mm/dd/yyyy',
                minDate: new Date(),
            })

            $dateInput.change(function () {
                var that = $(this);
                var inputted = $.trim(that.val());

                if (inputted) {
                    $.get(
                        'getFormattedDate.php',
                        {date: inputted, format: 'm/d/Y'},
                        function (result) {
                            that.val(result);
                        }
                    );
                }
            });

            $('#user_milestone_submit').click(function () {
                let $thatSubmit = $(this);
                $thatSubmit.hide();
                $submitLoaderWrap.css({'display': 'inline'});

                let $input = $('#user_milestone_input');
                let inputted = $.trim($input.val());
                let pgm_id = +$input.data('pgm-id');

                $.post(
                    '_saveEditUserMilestone.php',
                    {
                        pgm_id: pgm_id,
                        estimated_date: inputted,
                    },
                    function (result) {
                        if (result && result.hasOwnProperty('error') && result.error) {
                            alert(result.error);
                        }

                        loadHistory();
                        $thatSubmit.show();
                        $submitLoaderWrap.hide();
                    },
                    'json'
                );
            });

            $historyTableBody = $('#history_table_body');
            $revisionsLoaderWrap = $('#revisions-loader-wrap');
            $submitLoaderWrap = $('#submit-loader-wrap');
            $historyTable = $('#history_table');

            loadHistory();
        });

        function loadHistory() {
            setLoadingHistory();

            $.get(
                '_loadPGMHistory.php',
                {
                    subset_id: <?php echo $subsetId; ?>,
                    board_number: <?php echo ($boardNumber) ? $boardNumber : 0; ?>,
                    milestone_system_name: '<?php echo $milestone->system_name; ?>',
                },
                function (result) {
                    renderHistory(result);
                },
                'json'
            );
        }

        function renderHistory(result) {
            $historyTableBody.empty();

            $.each(result, function (index, history) {
                $historyTableBody.append(
                    '<tr class="summary-row" data-history-id="' + history.id + '">' +
                    '<td>' + history.historyCreatedAtFormatted + '</td>' +
                    '<td>' + history.historyCreatedBy + '</td>' +
                    '<td>' + history.changeValueFormatted + '</td>' +
                    '</tr>'
                );
            });

            $revisionsLoaderWrap.hide();
            $historyTable.show();
        }

        function setLoadingHistory() {
            $revisionsLoaderWrap.show();
            $historyTable.hide();
        }
    </script>
<?php include('../includes/footer.php'); ?>