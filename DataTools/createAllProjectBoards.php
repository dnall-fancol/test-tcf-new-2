<?php
require_once('../includes/config.inc.php');
require_once('../includes/class.ProjectBoards.php');

$pbT = new ProjectBoards();

$res = mysql_query("SELECT pr.id project_id, cp.board
                    FROM projects pr
                    INNER JOIN components co ON pr.id = co.project_id
                    INNER JOIN subsets su ON co.id = su.component_id
                    INNER JOIN cards ca ON su.id = ca.subset_id
                    INNER JOIN card_panels cp ON ca.id = cp.card_id
                    WHERE
                        pr.active
                        AND NOT pr.shipped_product
                        AND ca.active
                        AND cp.board
                    GROUP BY pr.id, cp.board");

while($row = mysql_fetch_assoc($res)) {
    $pbT->fetchByProjectIdAndBoard($row['project_id'], $row['board'], true);
}
