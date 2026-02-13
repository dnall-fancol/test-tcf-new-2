<?php
require_once('../login/loginChecker.php');

if(!empty($_REQUEST['from']))
    $from = $_REQUEST['from'];
else
    $from = '01/01/2011';

if(!empty($_REQUEST['to']))
    $to = $_REQUEST['to'];
else
    $to = '12/31/2011';

if(!empty($_REQUEST['project_category']))
    $project_category = $_REQUEST['project_category'];
else
    $project_category = 1;

if(isset($_REQUEST['includeAutoTypes']))
    $includeAutoTypes = 1;
else
    $includeAutoTypes = 0;

if(isset($_REQUEST['includeRelicTypes']))
    $includeRelicTypes = 1;
else
    $includeRelicTypes = 0;

$from = date("m/d/Y", strtotime($from));
$to = date("m/d/Y", strtotime($to));

$project_cat_res = mysql_query("SELECT id,name FROM project_categories ORDER BY name");

$autoTypes = array('autos', 'autographs', 'auto relics', 'autograph relics', 'autographed relics');
$relicTypes = array('relics');

$wasFormSubmitted = (isset($_POST) && isset($_POST['processSI'])) ? true: false;

if($wasFormSubmitted)
{
    if($includeAutoTypes && !$includeRelicTypes)
    {
        $whereCoNameIn = "'".implode("','", $autoTypes)."'";
    }
    else if(!$includeAutoTypes && $includeRelicTypes)
    {
        $whereCoNameIn = "'".implode("','", $relicTypes)."'";
    }
    else if($includeAutoTypes && $includeRelicTypes)
    {
        $whereCoNameIn = "'".implode("','", array_merge($autoTypes, $relicTypes))."'";
    }
    else
    {
        die('Please select at least one auto or relic type to show.');
    }

    $res_subjects = mysql_query("
        SELECT
            cs.first_name,
            cs.last_name,
            REPLACE(REPLACE(cs.team, '™', ''), '®', '') rep_team,
            GROUP_CONCAT(cs.legal) legal
        FROM subject_lists sl
        INNER JOIN projects pr ON sl.project_id = pr.id
        INNER JOIN components co ON pr.id = co.project_id
        INNER JOIN subsets su ON co.id = su.component_id
        INNER JOIN cards ca ON su.id = ca.subset_id
        INNER JOIN card_panels cp ON ca.id = cp.card_id
        INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
        WHERE
            ca.active = 1
            AND pr.project_category_id = {$project_category}
            AND sl.completed_upload = 1
            AND co.name IN ({$whereCoNameIn})
            AND sl.inserted >= STR_TO_DATE('{$from}', '%m/%d/%Y')
            AND sl.inserted <= STR_TO_DATE('{$to}', '%m/%d/%Y') + INTERVAL 1 DAY
        GROUP BY cs.first_name, cs.last_name, rep_team
    ");
}

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>TCF</title>
    <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
    <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>\
    <script type="text/javascript" src="../script/table_to_csv.js"></script>
    <style type="text/css">
        input { margin-right: 10px; }
        form label, form input { display: inline; }
        form { margin-bottom: 5px; }
        #table_to_excel {
            top: 10px;
            right: 10px;
            position: absolute;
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
            <img src='../images/blue-down-arrow.png' title="Export to Excel" id='table_to_excel'/>
            <form action="" method="post">
                <label>From</label> <input type="text" name="from" value="<?php echo $from; ?>"/>
                <label>To</label> <input type="text" name="to" value="<?php echo $to; ?>"/>
                <select name="project_category">
                    <?php
                    while($pc_row = mysql_fetch_assoc($project_cat_res)) {
                        if($project_category == $pc_row['id'])
                            $sel = "selected='selected'";
                        else
                            $sel = '';
                        echo "<option {$sel} value='{$pc_row['id']}'>{$pc_row['name']}</option>";
                    }
                    ?>
                </select>
                Autos <input type="checkbox" name="includeAutoTypes" <?php if(!$wasFormSubmitted || $includeAutoTypes) echo 'checked="checked"'; ?>/>
                Relics <input type="checkbox" name="includeRelicTypes" <?php if(!$wasFormSubmitted || $includeRelicTypes) echo 'checked="checked"'; ?>/>
                <input name="processSI" type="submit" />
            </form>
            <table id="subject_results">
                <thead>
                <tr>
                    <th>First</th>
                    <th>Last</th>
                    <th>Team</th>
                    <th>Legal</th>
                </tr>
                </thead>
                <tbody>
                <?php
                if($wasFormSubmitted)
                {
                    while($row_subject = mysql_fetch_assoc($res_subjects)) {
                        $row_subject['first_name'] = trim($row_subject['first_name']);
                        $row_subject['last_name'] = trim($row_subject['last_name']);
                        if(strlen($row_subject['first_name']) === 0 && strlen($row_subject['last_name']) === 0) {
                            continue;
                        }
                        echo "<tr>";
                        echo "<td>{$row_subject['first_name']}</td>";
                        echo "<td>{$row_subject['last_name']}</td>";
                        echo "<td>{$row_subject['rep_team']}</td>";
                        echo "<td>{$row_subject['legal']}</td>";
                        echo "</tr>";
                    }
                }
                ?>
                </tbody>
            </table>
        </div>
    </div>
    <script type="text/javascript">
        $('#table_to_excel').click(function() {
            table_to_excel($('#subject_results'), '', 'UnqSubInstAutosAndRelics', 'none');
            $(this).remove();
        });
    </script>
<?php include('../includes/footer.php'); ?>