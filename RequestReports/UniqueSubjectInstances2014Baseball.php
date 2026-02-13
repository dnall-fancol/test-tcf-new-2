<?php
require_once('../login/loginChecker.php');

$first_name = '';
$last_name = '';
$team = '';
$legal = '';

if(!empty($_REQUEST['first_name']))
    $first_name = $_REQUEST['first_name'];

if(!empty($_REQUEST['last_name']))
    $last_name = $_REQUEST['last_name'];

if(!empty($_REQUEST['team']))
    $team = $_REQUEST['team'];

if(!empty($_REQUEST['legal']))
    $legal = $_REQUEST['legal'];

$wasFormSubmitted = true;(isset($_POST) && isset($_POST['processSI'])) ? true: false;

if($wasFormSubmitted)
{
    $query = "SELECT DISTINCT 
                    card_subjects.first_name, 
                    card_subjects.last_name, 
                    card_subjects.team,
                    card_subjects.legal
                FROM card_subjects
                INNER JOIN card_panels ON card_panels.id = card_subjects.card_panel_id
                INNER JOIN cards ON cards.id = card_panels.card_id
                INNER JOIN subsets ON subsets.id = cards.subset_id
                INNER JOIN components ON components.id = subsets.component_id
                INNER JOIN projects ON projects.id = components.project_id
                WHERE cards.active 
                AND card_subjects.inactive = '' 
                AND card_subjects.alternate = ''
                AND projects.project_category_id = 1
                AND (projects.code = '15TBB1' OR projects.code like '14%')
                AND projects.code != '14PDBB' 
                AND projects.code != '14TDBB' 
                AND projects.code != '14HMIL' 
                AND projects.code != '14TBB1' ";

    if (strlen($first_name))
    {
        $query .= " AND card_subjects.first_name LIKE '%" . mysql_real_escape_string($first_name) . "%'";
    }

    if (strlen($last_name))
    {
        $query .= " AND card_subjects.last_name LIKE '%" . mysql_real_escape_string($last_name) . "%'";
    }

    if (strlen($team))
    {
        $query .= " AND card_subjects.team LIKE '%" . mysql_real_escape_string($team) . "%'";
    }

    if (strlen($legal))
    {
        $query .= " AND card_subjects.legal LIKE '%" . mysql_real_escape_string($legal) . "%'";
    }

    $query .= " ORDER BY card_subjects.first_name, card_subjects.last_name, card_subjects.team, card_subjects.legal";

    $res_subjects = mysql_query($query);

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
            <h1>2014 Baseball Unique Subjects</h1>
            <img src='../images/blue-down-arrow.png' title="Export to Excel" id='table_to_excel'/>
            <form action="" method="post">
                <label>First Name</label> <input type="text" size="15" name="first_name" value="<?php echo $first_name; ?>"/>
                <label>Last Name</label> <input type="text" size="15" name="last_name" value="<?php echo $last_name; ?>"/>
                <label>Team</label> <input type="text" size="15" name="team" value="<?php echo $team; ?>"/>
                <label>Legal</label> <input type="text" size="15" name="legal" value="<?php echo $legal; ?>"/>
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
                        echo "<td>{$row_subject['team']}</td>";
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