<?php
require_once('../login/loginChecker.php');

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
                AND projects.code <> '13PDBB'
                AND projects.code <> '13HMIL'
                AND projects.code <> '14PDBB'
                AND projects.code <> '14HMIL'
                AND projects.code <> '15PDBB'
                AND projects.code <> '15HMIL'
                AND projects.code <> '16PDBB'
                AND projects.code <> '16HMIL'
                AND (
                  projects.code LIKE '13%'
                  OR projects.code LIKE '14%'
                  OR projects.code LIKE '15%'
                  OR projects.code LIKE '16%'
                )
                ORDER BY card_subjects.first_name, card_subjects.last_name, card_subjects.team, card_subjects.legal";

$res_subjects = mysql_query($query);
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
            <p>
                Unique subject instances, as defined by a unique combination of:<br/><br/>

                FIRST NAME<br/>
                LAST NAME<br/>
                TEAM<br/>
                LEGAL<br/><br/>

                From projects categorized as Baseball in CY13, CY14, CY15 and CY16, excluding 13PDBB, 13HMIL, 14PDBB, 14HMIL, 15PDBB, 15HMIL, 16PDBB, 16HMIL.
            </p>
            <img src='../images/blue-down-arrow.png' title="Export to Excel" id='table_to_excel'/>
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
                ?>
                </tbody>
            </table>
        </div>
    </div>
    <script type="text/javascript">
        $('#table_to_excel').click(function() {
            table_to_excel($('#subject_results'), '', 'UnqSub', 'none');
            $(this).remove();
        });
    </script>
<?php include('../includes/footer.php'); ?>