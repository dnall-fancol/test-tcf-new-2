<?php

require_once('../login/loginChecker.php');

/**
 * @var User $User
 */

$compTextMap = array(
    'CLOUDFLOW_CLOUD' => 'NEW CLOUD',
    'RAMPAGE' => 'OLD ON-PREM',
);

?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
            "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>TCF :: Project Comp Locations</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <style type="text/css">
            h5 {
                text-transform: none;
                margin: 0px;
                padding: 0px 0px 10px 0px;
                display: block;
            }

            h6 {
                text-transform: none;
                display: block;
            }

            #summary {
                width: auto;
            }

            .cloudflow-cloud {
                font-weight: 700;
                color: green;
            }

            .rampage {
                font-weight: 700;
                color: red;
            }
        </style>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <h5>
                Project Composition Locations
            </h5>

            <table id="summary">
                <thead>
                <tr>
                    <th>Location</th>
                    <th>Project</th>
                    <th>Toggle Type</th>
                    <th>Override Version Folders</th>
                    <th>Regenerate All Licensors</th>
                </tr>
                </thead>
                <tbody>
                <?php
                $res = mysql_query("select id, code, composition_system from projects where active = 1 and shipped_product = 0 and billed = 0 order by composition_system, code");
                ?>
                <?php while ($row = mysql_fetch_assoc($res)) { ?>
                    <tr id="project<?php echo $row['id']; ?>"
                        data-project-id="<?php echo($row['id']); ?>"
                        data-toggle-to-type="<?php echo ($row['composition_system'] === 'CLOUDFLOW_CLOUD') ? 'RAMPAGE' : 'CLOUDFLOW_CLOUD'; ?>">
                        <td>
                            <?php
                            if (isset($compTextMap[$row['composition_system']])) {
                                if ($row['composition_system'] === 'CLOUDFLOW_CLOUD') {
                                    $compSysClass = 'cloudflow-cloud';
                                } else {
                                    $compSysClass = 'rampage';
                                }

                                echo "<span class='{$compSysClass}'>{$compTextMap[$row['composition_system']]}</span>";
                            } else {
                                echo $row['code'];
                            }
                            ?>
                        </td>
                        <td><?php echo $row['code']; ?></td>
                        <td>
                            <?php if ($User->hasRole('Prepress Supervisor')) { ?>
                                <button class="toggle_type">
                                    Switch
                                    to <?php echo ($row['composition_system'] === 'CLOUDFLOW_CLOUD') ? 'OLD ON-PREM' : 'NEW CLOUD'; ?>
                                </button>
                            <?php } ?>
                        </td>
                        <td>
                            <?php if ($row['composition_system'] === 'CLOUDFLOW_CLOUD'
                                && $User->hasRole('Prepress Supervisor')) { ?>
                                <form method="post" action="../ProofReviewCenter/_createCPSVersionFoldersProject.php">
                                    <input type="hidden" name="projectCode" value="<?php echo $row['code']; ?>">
                                    <input type="submit" name="Submit" value="Generate Fake Version Folders"/>
                                </form>
                            <?php } ?>
                        </td>
                        <td>
                            <?php if ($row['composition_system'] === 'CLOUDFLOW_CLOUD'
                                && $User->hasRole('Prepress Supervisor')) { ?>
                                <form method="post" action="../ProofReviewCenter/_generateLicensorsProject.php">
                                    <input type="hidden" name="projectCode" value="<?php echo $row['code']; ?>">
                                    <input type="submit" name="Submit" value="Regenerate All Licensors"/>
                                </form>
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
    <script type="text/javascript" src="../ProofReviewCenter/js/jquery.tablesorter.min.js"></script>
    <script type="text/javascript" src="../script/jquery.stickytableheaders.js"></script>
    <script type="text/javascript">
        $(document).ready(function () {
            $("#summary").tablesorter({sortList: [[0, 0]]});
            $("#summary").stickyTableHeaders();

            $('.toggle_type').click(function () {
                let $btn = $(this)
                let $td = $btn.closest('td')
                let $tr = $btn.closest('tr')
                let projectId = $tr.attr('data-project-id')
                let newType = $tr.attr('data-toggle-to-type')
                $btn.remove()

                $.post(
                    '_updateProjectCompLocation.php',
                    {
                        projectId: projectId,
                        type: newType,
                    },
                    function (res) {
                        $td.append(`Composition type updated to ${newType}. Refresh to update list.`)
                    }
                )
            })
        });
    </script>
<?php include('../includes/footer.php'); ?>