<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.JobJackets.php');

set_time_limit(0);
ini_set("memory_limit", "1G");
ini_set("max_execution_time", "0");

if (TCF_APP_ENV !== 'PROD') {
    ini_set('display_startup_errors', 1);
    ini_set('display_errors', 1);
    error_reporting(-1);
}

$massUpdaterRow = null;

if (!empty($_GET['id'])) {
    $id = (int)$_GET['id'];

    if ($id) {
        $res = mysql_query("SELECT * FROM job_jacket_mass_updaters WHERE id = {$id} LIMIT 1");
        $massUpdaterRow = mysql_fetch_assoc($res);
    }
}

if (!$massUpdaterRow) {
    die('There was an error locating this job jacket mass updater file.');
}

if ($massUpdaterRow['processed_at']) {
    die('This job jacket mass updater file has already been processed.');
}

function csvToAssoc($filePath)
{
    $csv = array_map('str_getcsv', file($filePath));

    if ($csv[0][0] !== 'Code') {
        $csv[0][0] = substr($csv[0][0], 3); // get rid of BOM if it exists
    }

    array_walk($csv, function (&$a) use ($csv) {
        $a = array_combine($csv[0], $a);
    });

    array_shift($csv);
    return $csv;
}

function parseToJobJackets($map)
{
    $jjMap = array();

    foreach ($map as $row) {
        if (empty($row)
            || !is_array($row)
            || empty($row['Code'])
            || empty($row['Type'])
            || empty($row['Subset/Board'])) {
            continue;
        }

        $subBoarSplit = explode(" - ", $row['Subset/Board']);
        $splitCount = count($subBoarSplit);

        if (isset($row["ï»¿Code"])) {
            $projectCode = $row["ï»¿Code"];
        } else {
            $projectCode = $row['Code'];
        }

        if (empty($projectCode)) {
            continue;
        }

        $searchWherePJP = null;

        if ($row['Type'] === 'Subset' || $row['Type'] === 'Unknown') {
            if ($splitCount === 2 && is_numeric($subBoarSplit[0])) {
                $subsetId = (int)$subBoarSplit[0];

                if ($subsetId) {
                    $searchWherePJP = " AND pjp.subset_id = {$subsetId} ";
                }
            }
        } else if ($row['Type'] === 'Board') {
            if ($splitCount === 2) {
                $boardSplit = explode(" ", $subBoarSplit[0]);
                $boardNumber = (int)$boardSplit[1];

                if ($boardNumber) {
                    $searchWherePJP = " AND pjp.board_number = {$boardNumber} ";
                }
            }
        }

        if (!$searchWherePJP) {
            continue;
        }

        $prCodeSearch = mysql_real_escape_string($projectCode);

        $res = mysql_query("SELECT jj.id, 
                                          jj.name_description, 
                                          jj.is_rush, 
                                          jj.card_panel_side,
                                          u.username, 
                                          d.name AS department_name
                           FROM projects pr
                           INNER JOIN pace_jobs pj ON pr.id = pj.project_id
                           INNER JOIN pace_job_parts pjp ON pj.id = pjp.pace_job_id {$searchWherePJP}
                           INNER JOIN job_jackets jj ON pj.id = jj.pace_job_id AND pjp.id = jj.pace_job_part_id
                           LEFT JOIN departments d ON jj.department_id = d.id
                           LEFT JOIN users u ON jj.assigned_user_id = u.id
                           WHERE pr.code = '{$prCodeSearch}' AND pr.active = 1");

        if (mysql_error()) {
            die('There was an error locating the job jackets.');
        }

        while ($row = mysql_fetch_assoc($res)) {
            $jjMap[] = array(
                'project_code' => $projectCode,
                'name_description' => $row['name_description'],
                'is_rush' => $row['is_rush'],
                'job_jacket_id' => $row['id'],
                'username' => $row['username'],
                'department_name' => $row['department_name'],
                'card_panel_side' => $row['card_panel_side'],
            );
        }
    }

    return $jjMap;
}

$map = csvToAssoc(PATH_APPLICATION_BASE . "UploadedFiles\JobJackets\MassUpdaters\\" . $massUpdaterRow['file_name']);
$map = parseToJobJackets($map);

if (empty($map)) {
    die('There was an error parsing this job jacket mass updater file.');
}

$updateToDefault = JobJacketRushEnum::ToppsRushL1;

if (stripos($massUpdaterRow['file_name'], 'High') !== false) {
    $updateToDefault = JobJacketRushEnum::ToppsRushL2;
}
?>
    <!DOCTYPE html
            PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>Job Jacket Mass Updater: Review</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" href="job_jackets.css"/>

        <style type="text/css">
            h5 {
                text-transform: none;
            }

            table.jj-list-table {
                width: auto;
                margin-top: 15px;
            }
        </style>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content">
            <div class="jacket-page-header">
                <h5>
                    Job Jacket Mass Updater: Review
                </h5>
            </div>

            <div>
                <div>
                    <label for="is_rush_update_to">Update the following checked JJs to: </label>

                    <select id="is_rush_update_to" name="is_rush_update_to">
                        <?php foreach (JobJacketRushEnum::statusInfo(false, true, true) as $jjRushEnumOpt => $jjRushInfo) { ?>
                            <?php $sel = ($updateToDefault === $jjRushEnumOpt) ? 'selected="selected"' : ''; ?>
                            <option value="<?php echo $jjRushEnumOpt; ?>" <?php echo $sel; ?>><?php echo $jjRushInfo['abbr']; ?></option>
                        <?php } ?>
                    </select>
                </div>
                <div>
                    <p>
                        All checked Job Jackets in the below list will be updated to the above selected rush status.
                        <br/>
                        Any JJs currently assigned to the above status will be reset to Normal unless they are checked below.
                    </p>
                </div>
            </div>

            <div>
                <table class="jj-list-table">
                    <thead>
                    <tr>
                        <th></th>
                        <th>Project</th>
                        <th>Group</th>
                        <th>Side</th>
                        <th>Rush</th>
                        <th>Dept</th>
                        <th>Assigned</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($map as $row) { ?>
                        <?php
                        $row['is_rush'] = (int)$row['is_rush'];
                        $checked = false;

                        // if the JJ is currently set to something other than the new status
                        // and the JJ is currently either set to Normal or another Topps rush status
                        if ($row['is_rush'] !== $updateToDefault
                            && (JobJacketRushEnum::isValidStatusTopps($row['is_rush'])
                                || $row['is_rush'] === JobJacketRushEnum::Normal)) {
                            $checked = true;
                        }
                        ?>
                        <tr>
                            <td>
                                <input
                                    <?php if ($checked) echo 'checked'; ?>
                                    <?php if (!$checked) echo 'disabled'; ?>
                                        type="checkbox"
                                        class="jj-chk"
                                        value="<?php echo $row['job_jacket_id']; ?>" />
                            </td>
                            <td><?php echo $row['project_code']; ?></td>
                            <td><?php echo $row['name_description']; ?></td>
                            <td><?php echo $row['card_panel_side']; ?></td>
                            <td><?php echo JobJacketRushEnum::description($row['is_rush']); ?></td>
                            <td><?php echo $row['department_name']; ?></td>
                            <td><?php echo $row['username']; ?></td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
            <div>
                <button id="update_btn">Update</button>
            </div>
        </div>
    </div>
    <script type="text/javascript" src="assets/jquery-1.9.1.min.js"></script>
    <script type="text/javascript">
        let massUpdaterRowId = <?php echo $massUpdaterRow['id']; ?>;

        $(document).ready(function () {
            $('#update_btn').click(function () {
                let $btn = $(this);
                $btn.prop('disabled', true);
                let checked = $('.jj-chk:checked');
                let ids = [];

                checked.each(function () {
                    let id = +$(this).val();

                    if (id) {
                        ids.push(id);
                    }
                });

                if (ids.length) {
                    updateJobJackets(ids, function () {
                        $btn.prop('disabled', false);
                    });
                } else {
                    alert('Please select at least one job jacket.');
                    $btn.prop('disabled', false);
                }
            });
        });

        function updateJobJackets(checkedIds, cb) {
            $.post('_massUpdater.php', {
                'ids': checkedIds,
                'update_to': +$('#is_rush_update_to').val(),
                'mass_updater_row_id': massUpdaterRowId,
            }, function (data) {
                if (data.hasOwnProperty('error') && data.error) {
                    alert(data.message)
                    cb()
                } else {
                    alert('Mass update complete.')
                    window.location = "massUpdaterUpload.php"
                }
            }, 'json');
        }
    </script>
<?php include('../includes/footer.php'); ?>