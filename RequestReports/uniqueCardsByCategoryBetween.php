<?php

require_once '../includes/config.inc.php';

$from_date = $_GET['from'];
$to_date = $_GET['to'];

$tcf_db = 'topps_card_factory';

echo "All currently active cards from a Subject List that were on a Proof Set between {$from_date} and {$to_date}. By Category. <br/><br/>";

$cards_produced_query = "
        SELECT pc.name               `Project Category`,
           COUNT(DISTINCT ca.id) `Number Cards Composed`
        FROM (SELECT ps.id
              FROM proof_sets ps
              WHERE ps.date_published >= '{$from_date}'
                AND ps.date_published <= '{$to_date}'
                AND ps.robot_round_letter = '') proof_set_ids
                 INNER JOIN proof_set_pages psp ON psp.proof_set_id = proof_set_ids.id and psp.is_blank = 0
                 INNER JOIN projects pr ON psp.project_code = pr.code and pr.is_test_project = 0
                 INNER JOIN project_categories pc ON pr.project_category_id = pc.id
                 INNER JOIN card_panels cp ON psp.card_panel_id = cp.id
                 INNER JOIN cards ca on cp.card_id = ca.id and ca.active = 1
        GROUP BY pc.name
        ORDER BY pc.name
";

echo "<div>";
echo "<table style='width: auto;'>";
echo "<thead>";
echo "<tr>";
echo "<th>Project Category</th>";
echo "<th>Number Cards Composed</th>";
echo "</tr>";
echo "</thead>";
echo "<tbody>";
$cards_produced_res = mysql_query($cards_produced_query);
while ($cards_produced_row = mysql_fetch_assoc($cards_produced_res)) {
    echo "<tr>";
    echo "<td>{$cards_produced_row['Project Category']}</td>";
    echo "<td>{$cards_produced_row['Number Cards Composed']}</td>";
    echo "</tr>";
}
echo "</tbody>";
echo "</table>";
echo "</div>";

echo "<hr/>";

echo "
    All currently active cards from a Subject List that were on a Proof Set and Total CPS Compositions between {$from_date} and {$to_date}. By Editor. <br/><br/>
";

$cards_produced_query = "
    SELECT CONCAT(edit.first_name, ' ', edit.last_name) editor_name,
       COUNT(DISTINCT ca.id)                        `Number Cards Composed`,
       COUNT(*)                                     `Total CPS Published`
    FROM (SELECT ps.id
          FROM proof_sets ps
          WHERE ps.date_published >= '{$from_date}'
            AND ps.date_published <= '{$to_date}'
            AND ps.robot_round_letter = '') proof_set_ids
             INNER JOIN proof_set_pages psp ON psp.proof_set_id = proof_set_ids.id and psp.is_blank = 0
             INNER JOIN projects pr ON psp.project_code = pr.code and pr.is_test_project = 0
             INNER JOIN users edit ON pr.subject_list_editor = edit.id
             INNER JOIN card_panels cp ON psp.card_panel_id = cp.id
             INNER JOIN cards ca on cp.card_id = ca.id and ca.active = 1
    GROUP BY edit.id
    ORDER BY edit.first_name, edit.last_name
";

echo "<div>";
echo "<table style='width: auto;'>";
echo "<thead>";
echo "<tr>";
echo "<th>Editor</th>";
echo "<th>Number Cards Composed</th>";
echo "<th>Total CPS Published</th>";
echo "</tr>";
echo "</thead>";
echo "<tbody>";
$cards_produced_res = mysql_query($cards_produced_query);
while ($cards_produced_row = mysql_fetch_assoc($cards_produced_res)) {
    echo "<tr>";
    echo "<td>{$cards_produced_row['editor_name']}</td>";
    echo "<td>{$cards_produced_row['Number Cards Composed']}</td>";
    echo "<td>{$cards_produced_row['Total CPS Published']}</td>";
    echo "</tr>";
}
echo "</tbody>";
echo "</table>";
echo "</div>";

echo "<hr/>";

echo "Number of active cards per year and category. <br/><br/>";

$cards_produced_query = "
    SELECT
        SUBSTRING(pr.code, 1, 2) `Year`,
        pc.name `Project Category`,
        COUNT(DISTINCT ca.id) `Number Cards`,
        COUNT(DISTINCT su.id) `Number Subsets`
    FROM cards ca
    INNER JOIN subsets su ON su.id = ca.subset_id
    INNER JOIN components co ON su.component_id = co.id
    INNER JOIN projects pr ON co.project_id = pr.id
    INNER JOIN project_categories pc ON pr.project_category_id = pc.id
    WHERE
        ca.active
    GROUP BY Year, pc.name
    ORDER BY Year, pc.name
";

echo "<div>";
echo "<table style='width: auto;'>";
echo "<thead>";
echo "<tr>";
echo "<th>Year</th>";
echo "<th>Category</th>";
echo "<th>Num Subsets</th>";
echo "<th>Num Cards</th>";
echo "</tr>";
echo "</thead>";
echo "<tbody>";
$cards_produced_res = mysql_query($cards_produced_query);
while ($cards_produced_row = mysql_fetch_assoc($cards_produced_res)) {
    echo "<tr>";
    echo "<td>{$cards_produced_row['Year']}</td>";
    echo "<td>{$cards_produced_row['Project Category']}</td>";
    echo "<td>{$cards_produced_row['Number Subsets']}</td>";
    echo "<td>{$cards_produced_row['Number Cards']}</td>";
    echo "</tr>";
}
echo "</tbody>";
echo "</table>";
echo "</div>";
