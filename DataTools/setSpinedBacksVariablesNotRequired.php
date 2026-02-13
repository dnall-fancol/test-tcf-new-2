<?php

require_once('../includes/config.inc.php');

$q =
"UPDATE subset_panels sp
INNER JOIN subsets su ON sp.subset_id = su.id
INNER JOIN card_types ct ON su.card_type = ct.id
SET sp.variables_not_required_back = 1
WHERE
	ct.name LIKE '%spine%'
";

mysql_query($q);

?>