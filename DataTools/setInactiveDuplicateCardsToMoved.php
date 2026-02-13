<?php
exit();
set_time_limit(2000);
ini_set("memory_limit", "1G");
ini_set("max_execution_time", "2000");

require_once('../includes/config.inc.php');
require_once('../includes/class.Projects.php');

$projectsClass = new Projects();
$projects = $projectsClass->fetchActive();

echo "<pre>";

foreach ($projects as $project) {
    // get all the cards in the project with dupes
    $res_all_cards = mysql_query("SELECT ca.*, COUNT(*) as num_times_in_project
                                  FROM projects pr
                                  INNER JOIN components co ON pr.id = co.project_id
                                  INNER JOIN subsets su ON co.id = su.component_id
                                  INNER JOIN cards ca ON su.id = ca.subset_id
                                  WHERE
                                      pr.id={$project['id']}
                                  GROUP BY ca.topps_card_id
                                  HAVING num_times_in_project > 1");

    // go through dupes and set the inactive version to moved_to with the subset_id of the active version
    while ($card_with_dupe = mysql_fetch_assoc($res_all_cards)) {
        // get the active version
        $res_active_card = mysql_query("SELECT ca.*
                                        FROM projects pr
                                        INNER JOIN components co ON pr.id = co.project_id
                                        INNER JOIN subsets su ON co.id = su.component_id
                                        INNER JOIN cards ca ON su.id = ca.subset_id
                                        WHERE
                                            pr.id={$project['id']}
                                            AND ca.topps_card_id='{$card_with_dupe['topps_card_id']}'
                                            AND ca.active=1");

        $row_active_card = mysql_fetch_assoc($res_active_card);

        if ($row_active_card) {
            // go through the inactive versions and set the moved_to_subset_id equal to the active versions subset_id
            $res_inactive_cards = mysql_query("SELECT ca.*
                                               FROM projects pr
                                               INNER JOIN components co ON pr.id = co.project_id
                                               INNER JOIN subsets su ON co.id = su.component_id
                                               INNER JOIN cards ca ON su.id = ca.subset_id
                                               WHERE
                                                   pr.id={$project['id']}
                                                   AND ca.topps_card_id='{$card_with_dupe['topps_card_id']}'
                                                   AND ca.active=0
                                                   AND ca.moved_to_subset_id IS NULL");

            while ($row_inactive_card = mysql_fetch_assoc($res_inactive_cards)) {
                mysql_query("UPDATE cards SET moved_to_subset_id={$row_active_card['subset_id']}
                             WHERE id={$row_inactive_card['id']}");

                print_r($row_inactive_card);
            }
        } else {
            // If both of the cards are set to inactive we need to put some logic here
            // How do we know which one should get the moved_to?
            // Pick at random? Use the dt_updated_field and the older date gets the moved_to?
        }
    }
}

echo "</pre>";

?>