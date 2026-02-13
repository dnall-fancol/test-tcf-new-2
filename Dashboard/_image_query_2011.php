<?php

require_once('../includes/config.inc.php');

$query = "
SELECT
    ci.*
FROM projects pr
INNER JOIN project_categories pc ON pr.project_category_id = pc.id
INNER JOIN components co ON pr.id = co.project_id
INNER JOIN subsets su ON co.id = su.component_id
INNER JOIN cards ca ON su.id = ca.subset_id
INNER JOIN card_panels cp ON ca.id = cp.card_id
INNER JOIN card_images ci ON cp.id = ci.card_panel_id
WHERE
    pr.code <> '99ZZZZ'
    AND pc.name='Baseball'
    AND ci.pickup_image=''
    AND YEAR(ci.image_received) = 2011";

$res = mysql_query($query);

echo "Total images: " . mysql_num_rows($res);

echo "<br/> <br/>
      Images received with these requirements.. <br/>
      Do not belong to 99ZZZZ <br/>
      From the Baseball category <br/>
      Do not have a pickup source <br/>
      Marked as received in 2011 <br/> <br/>
      Important to note: this only includes images that belong to subject list cards. <br/>";

echo "<pre>";
echo $query;
echo "</pre>";

?>