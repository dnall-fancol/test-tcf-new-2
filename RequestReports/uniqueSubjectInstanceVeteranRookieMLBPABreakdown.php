<?php
require_once('../login/loginChecker.php');

$wasFormSubmitted = false;
$year = null;
$uniqueness = null;

if(isset($_POST) && isset($_POST['processSI'])) {
    $wasFormSubmitted = true;
    $year = $_POST['year'];
    $uniqueness = $_POST['uniqueness'];

    if($year === '14') {
        $projectWhere = "AND pr.code IN ('14T1BB', '14MTSB', '14TTRI', '14GQBB', '14THBB', '14TBB1')";
    } else {
        $projectWhere = "AND SUBSTRING(pr.code, 1, 2) = '13'";
    }

    if($uniqueness === 'overall') {
        $groupBy = "GROUP BY subject_name";
        $orderBy = "ORDER BY subject_name";
        $projectSelect = "GROUP_CONCAT(DISTINCT pr.code separator ' | ') project_code";
    } else {
        $groupBy = "GROUP BY project_code, subject_name";
        $orderBy = "ORDER BY project_code, subject_name";
        $projectSelect = "pr.code project_code";
    }

    $res_subjects = mysql_query("
        SELECT
            CONCAT(cs.first_name, ' ', cs.last_name) subject_name,
            COUNT(ca.id) total,
            {$projectSelect}
        FROM projects pr
        INNER JOIN components co ON pr.id = co.project_id
        INNER JOIN subsets su ON co.id = su.component_id
        INNER JOIN cards ca ON su.id = ca.subset_id
        INNER JOIN card_panels cp ON ca.id = cp.card_id
        INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
        WHERE
            ca.active = 1
            AND pr.project_category_id = 1
            AND (cs.legal = 'Rookie' OR cs.legal = 'Veteran')
            {$projectWhere}
        {$groupBy}
        {$orderBy}
    ");
}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
        <title>TCF</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <script type="text/javascript" src="../script/table_to_csv.js"></script>
        <style type="text/css">
            input { margin-right: 10px; }
            form label, form input { display: inline; }
            form { margin-bottom: 5px; }
            #stats_table, #subject_results { width: auto; }
            #table_to_excel {
                float: right;
            }
            #table_to_excel:hover {
                cursor: pointer;
            }
        </style>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <form action="" method="post">
                <label for="year">Year</label>
                2014 <input type="radio" name="year" value="14" <?php if(!$wasFormSubmitted || $year === '14') echo 'checked="checked"'; ?>/>
                2013 <input type="radio" name="year" value="13" <?php if($wasFormSubmitted && $year === '13') echo 'checked="checked"'; ?>/>

                <label for="organize">Uniqueness</label>
                Overall <input type="radio" name="uniqueness" value="overall" <?php if(!$wasFormSubmitted || $uniqueness === 'overall') echo 'checked="checked"'; ?>/>
                Project <input type="radio" name="uniqueness" value="project" <?php if($wasFormSubmitted && $uniqueness === 'project') echo 'checked="checked"'; ?>/>

                <input name="processSI" type="submit" />
            </form>
            <div id="stats"></div>
            <?php if($wasFormSubmitted) { ?>
            <img src='../images/blue-down-arrow.png' title="Export to Excel" id='table_to_excel'/>
            <table id="subject_results">
                <thead>
                <tr>
                    <?php
                    if($uniqueness === 'overall') {
                        echo "<th>Name</th><th>Total Cards</th><th>Projects</th>";
                    } else {
                        echo "<th>Project</th><th>Name</th><th>Total Cards</th>";
                    }
                    ?>
                </tr>
                </thead>
                <tbody>
                <?php
                    $subjectTotals = array();
                    $totalCardsInSample = 0;

                    while($row_subject = mysql_fetch_assoc($res_subjects)) {
                        echo "<tr>";

                        if($uniqueness === 'overall') {
                            echo "<td>{$row_subject['subject_name']}</td>";
                            echo "<td>{$row_subject['total']}</td>";
                            echo "<td>{$row_subject['project_code']}</td>";
                        } else {
                            echo "<td>{$row_subject['project_code']}</td>";
                            echo "<td>{$row_subject['subject_name']}</td>";
                            echo "<td>{$row_subject['total']}</td>";
                        }

                        echo "</tr>";

                        $totalCardsInSample += $row_subject['total'];
                        $subjectTotals[$row_subject['subject_name']] = 1;
                    }
                ?>
                </tbody>
            </table>
            <table id="stats_table">
                <thead>
                <tr>
                    <th>Unique subject instances</th>
                    <th>Total Cards</th>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td><?php echo count($subjectTotals); ?></td>
                    <td><?php echo $totalCardsInSample; ?></td>
                </tr>
                </tbody>
            </table>
            <?php } ?>
        </div>
    </div>
    <script type="text/javascript">
        $(document).ready(function() {
            var stats_table = $('#stats_table');
            if(stats_table.length) {
                var stats_wrap = $('#stats');
                stats_table.remove();
                stats_wrap.empty().append(stats_table);
            }

            $('#table_to_excel').click(function() {
                table_to_excel($('#subject_results'), '', 'MLBPA Breakdown', 'none');
                $(this).remove();
            });
        });
    </script>
<?php include('../includes/footer.php'); ?>