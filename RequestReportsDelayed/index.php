<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.DelayedRequestReports.php');

$repsT = new DelayedRequestReports();
$usersT = new Users();

$availableReports = array(
    'SubjectListExtract',
    'DataContentExport',
    'Frames',
    'MonthlyVolume',
    'ProofSets',
    'JobJackets',
    'JobJacketKickbacks',
    'GroupCPSRoundsProofed',
    'JobJacketListPage',
    'GlobalList',
    'GlobalAnnotations',
    'PCRList',
    'OnCardSL',
    'CropNotes'
);

sort($availableReports);

$view = $availableReports[0];

if (!empty($_GET['view'])
    && in_array($_GET['view'], $availableReports, true)) {
    $view = trim($_GET['view']);
}

if (!empty($_POST['requestReport'])) {
    $delayedRequestReportId = $repsT->insert(array(
        'created_at' => date("Y-m-d H:i:s"),
        'generator' => $_POST['generator'],
        'settings' => json_encode($_POST['settings']),
        'created_by_user_id' => $User->id,
    ));

    if (!empty($_POST['avoidRedirectUseAsAPI'])) {
        echo json_encode(array(
            'id' => $delayedRequestReportId,
        ));
    } else {
        header("Location: index.php?view={$view}");
    }

    exit();
}

$generatorName = "RRD{$view}Generator";

if (!class_exists($generatorName)) {
    $genPath = PATH_APPLICATION_BASE . "RequestReportsDelayed/ReportGenerators/{$generatorName}.php";
    require_once($genPath);
}

$defaultGen = new $generatorName(new DelayedRequestReport());
$defaultCcs = $defaultGen->getCcEmails();

/**
 * @var DelayedRequestReport[] $reps
 */
$reps = $repsT->fetchAll(
    $repsT->select()
        ->where('generator = ?', $generatorName)
        ->order('created_at DESC')
        ->limit(250)
);

function parseSettingsArr($arr)
{
    foreach ($arr as $settingKey => $settingVal) {
        if (is_array($settingVal)) {
            parseSettingsArr($settingVal);
        } else {
            $settingKeyFormatted = str_replace('_', ' ', $settingKey);
            echo "<b>{$settingKeyFormatted}:</b> {$settingVal}<br/>";
        }
    }
}

?>
<html lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
    <script src="../ProofReviewCenter/js/jquery-ui-1.8.1.custom.min.js"></script>
    <link rel="stylesheet" type="text/css" href="../css/styles.css"/>
    <title>Request Reports Delayed</title>
    <style>
        .auto-cc-wrap {
            margin-top: 15px;
        }

        .auto-cc-wrap ul {
            margin-top: 8px;
        }
    </style>
</head>
<body>
<div id="contatiner">
    <?php include('../includes/header.php'); ?>
    <?php include('../includes/menu.php'); ?>
    <div id="content">
        <div>
            <form action="index.php" method="get">
                <select name="view">
                    <?php
                    echo "<option value='{$view}'>Change Report</option>";

                    foreach ($availableReports as $availableReport) {
                        $sel = ($view === $availableReport) ? 'selected' : '';
                        echo "<option {$sel} value='{$availableReport}'>{$availableReport}</option>";
                    }
                    ?>
                </select>

                <input type="submit" value="Change Report">
            </form>
        </div>

        <h3>Request <?php echo $view; ?> Report</h3>

        <div class="div_separator">
            <?php include("FormGenerators/RRD{$view}Form.php"); ?>

            <?php if (count($defaultCcs)) { ?>
                <div class="auto-cc-wrap">
                    <p><b>The following users are automatically CC'd on this report:</b></p>

                    <ul>
                        <?php
                        foreach ($defaultCcs as $defaultCcEmail => $defaultCcName) {
                            echo "<li>{$defaultCcName} {$defaultCcEmail}</li>";
                        }
                        ?>
                    </ul>
                </div>
            <?php } ?>
        </div>

        <div style="margin-top: 50px;">
            <h3>Report Requests</h3>

            <table style="width: auto; height: auto;" cellpadding="0" cellspacing="0">
                <thead>
                <tr>
                    <th>Created At</th>
                    <th>Created By</th>
                    <th>Settings</th>
                    <th>Started At</th>
                    <th>Download Report</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($reps as $rep) { ?>
                    <?php
                    $createdBy = $usersT->fetchById($rep->created_by_user_id, true);
                    ?>
                    <tr>
                        <td><?php echo $rep->created_at; ?></td>
                        <td><?php echo $createdBy->username; ?></td>
                        <td><?php parseSettingsArr(json_decode($rep->settings, true)); ?></td>
                        <td><?php echo $rep->started_at; ?></td>
                        <td>
                            <?php if ($rep->generated_file_name) { ?>
                                <a href="<?php echo str_replace('http://', 'https://', URL_APPLICATION_BASE) . $rep->generated_file_name; ?>"
                                   target="_blank"><?php echo basename($rep->generated_file_name); ?></a>
                            <?php } else if (!$rep->started_at) { ?>
                                Waiting for generator to start.
                            <?php } else { ?>
                                Waiting for generator to complete.
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include('../includes/footer.php'); ?>
</body>
</html>