<?php
/**
 * IS THIS STILL USED? If so, the script needs to be updated to use the API for getting data from the archive.
 * Using the database to query the cumulus_mirror_topps_archive will not display the correct data anymore.
 */
exit();

require_once '../includes/config.inc.php';
require_once '../Dashboard/imageBillingHelper.php';

if(!empty($_GET['from_date']) && !empty($_GET['to_date'])) {
    $from_date = $_GET['from_date'];
    $to_date = $_GET['to_date'];
} else {
    $from_date = '2011-05-01';
    $to_date = '2012-05-31';
}

$from_stamp = strtotime($from_date);
$to_stamp = strtotime($to_date);
$from_date = date('Y-m-d', $from_stamp);
$to_date = date('Y-m-d', $to_stamp);

echo "
    <form method='get' action=''>
    <label>From</label><input type='text' name='from_date' value='{$from_date}'/>
    <label>To</label><input type='text' name='to_date' value='{$to_date}'/>
    <input type='submit' value='Submit'/>
    </form>
";

$tcf_db = 'topps_card_factory';
$iv_prod_db = 'cumulus_mirror_topps_production';
$iv_archive_db = 'cumulus_mirror_topps_archive';

echo "All PU image records between {$from_date} and {$to_date} <br/><br/>";

$pickups = array('PU PIP' => array(), 'PU' => array());
$res_categories = mysql_query("SELECT `name` FROM project_categories ORDER BY `name`");
while($row_cats = mysql_fetch_assoc($res_categories)) {
    $pickups['PU'][$row_cats['name']] = 0;
    $pickups['PU PIP'][$row_cats['name']] = 0;
}

function should_count_image_history($row_image_version, $from_stamp, $to_stamp) {
    $parsed_action = ImageBillingHelper::parse_action($row_image_version);
    if($parsed_action['date_stamp'] >= $from_stamp && $parsed_action['date_stamp'] <= $to_stamp) {
        return true;
    } else {
        return false;
    }
}

foreach(array($iv_prod_db, $iv_archive_db) as $iv_db_to_check) {
    $ivquery_with_pip = "
        SELECT ivh.*, pc.name `Project Category`
        FROM {$iv_db_to_check}.image_version_history ivh
        INNER JOIN {$tcf_db}.projects pr ON SUBSTRING(ivh.image_name, 1, 6) = pr.code
        INNER JOIN {$tcf_db}.project_categories pc ON pr.project_category_id = pc.id
        WHERE
            ivh.action LIKE '%PU:%'
            AND ivh.action LIKE '%:PIP%'
            AND SUBSTRING(ivh.image_name, 1, 6) != '99ZZZZ'
    ";

    $ivquery = "
        SELECT ivh.*, pc.name `Project Category`
        FROM {$iv_db_to_check}.image_version_history ivh
        INNER JOIN {$tcf_db}.projects pr ON SUBSTRING(ivh.image_name, 1, 6) = pr.code
        INNER JOIN {$tcf_db}.project_categories pc ON pr.project_category_id = pc.id
        WHERE
            ivh.action LIKE '%PU:%'
            AND ivh.action NOT LIKE '%:PIP%'
            AND SUBSTRING(ivh.image_name, 1, 6) != '99ZZZZ'
    ";

    $res_image_versions = mysql_query($ivquery);
    $res_image_versions_with_pip = mysql_query($ivquery_with_pip);

    while($row_image_version = mysql_fetch_assoc($res_image_versions)) {
        if(should_count_image_history($row_image_version, $from_stamp, $to_stamp)) {
            $pickups['PU'][$row_image_version['Project Category']]++;
        }
    }

    while($row_image_version = mysql_fetch_assoc($res_image_versions_with_pip)) {
        if(should_count_image_history($row_image_version, $from_stamp, $to_stamp)) {
            $pickups['PU PIP'][$row_image_version['Project Category']]++;
        }
    }
}

foreach($pickups as $pu_type => $v) {
    echo "<b>{$pu_type}</b> <br/>";
    foreach($v as $cat_name => $cat_num) {
        echo "{$cat_name}: {$cat_num} <br/>";
    }
    echo "<br/>";
}

echo "<hr/>";

echo "
    All currently active cards from a Subject List that were on a Proof Set between {$from_date} and {$to_date} <br/><br/>
";

$cards_produced_query = "
    SELECT
        pc.name `Project Category`,
        COUNT(DISTINCT ca.id) `Number Cards Composed`
    FROM cards ca
    INNER JOIN subsets su ON ca.subset_id = su.id
    INNER JOIN components co ON su.component_id = co.id
    INNER JOIN projects pr ON co.project_id = pr.id
    INNER JOIN project_categories pc ON pr.project_category_id = pc.id
    INNER JOIN card_panels cp ON ca.id = cp.card_id
    INNER JOIN proof_set_pages psp ON cp.id = psp.card_panel_id
    INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
    WHERE
        ca.active = 1
        AND psp.is_blank = 0
        AND ps.robot_round_letter=''
        AND pr.code != '99ZZZZ'
        AND (ps.date_published >= '{$from_date}' AND ps.date_published <= '{$to_date}')
    GROUP BY pc.id
    ORDER BY pc.name
";

$cards_produced_res = mysql_query($cards_produced_query);
while($cards_produced_row = mysql_fetch_assoc($cards_produced_res)) {
    echo "{$cards_produced_row['Project Category']}: {$cards_produced_row['Number Cards Composed']} <br/>";
}
