<?php
/**
 * IS THIS STILL USED? If so, the script needs to be updated to use the API for getting data from the archive.
 * Using the database to query the cumulus_mirror_topps_archive will not display the correct data anymore.
 */
exit();

require_once('../login/loginChecker.php');
require_once('../includes/class.ProjectCategories.php');

$q =
   "SELECT
        pc.name project_category_name,
        TRIM(SUBSTRING_INDEX(SUBSTRING_INDEX(ivh.`action`,'\t',2),'\t',-1)) retouch_date
    FROM cumulus_mirror_topps_production.image_version_history ivh
    INNER JOIN topps_card_factory.projects pr ON ivh.project_code = pr.code
    INNER JOIN topps_card_factory.project_categories pc ON pr.project_category_id = pc.id
    WHERE
        ivh.project_code<>'99ZZZZ'
        AND (
            ivh.`action` LIKE '%:RM:%'
            OR ivh.`action` LIKE '%RT:%'
            OR ivh.`action` LIKE '%OUCH MASTER%'
        )

    UNION ALL

    SELECT
        pc.name project_category_name,
        TRIM(SUBSTRING_INDEX(SUBSTRING_INDEX(ivh.`action`,'\t',2),'\t',-1)) retouch_date
    FROM cumulus_mirror_topps_archive.image_version_history ivh
    INNER JOIN topps_card_factory.projects pr ON ivh.project_code = pr.code
    INNER JOIN topps_card_factory.project_categories pc ON pr.project_category_id = pc.id
    WHERE
        ivh.project_code<>'99ZZZZ'
        AND (
            ivh.`action` LIKE '%:RM:%'
            OR ivh.`action` LIKE '%RT:%'
            OR ivh.`action` LIKE '%OUCH MASTER%'
        )
";

$res = mysql_query($q);
$months_arr = array();
$projectCategoriesT = new ProjectCategories();
$allProjectCategories = $projectCategoriesT->fetchAll();

while($row = mysql_fetch_assoc($res))
{
    if(empty($row['retouch_date'])) continue;
    $ret_dt_stamp = strtotime($row['retouch_date']);
    $month_number = date("m", $ret_dt_stamp);
    $year = date("Y", $ret_dt_stamp);
    if($year == '1969') continue;
    $month_str = "{$year}-{$month_number}";

    if(!isset($months_arr[$month_str]))
    {
        $months_arr[$month_str] = array();

        foreach($allProjectCategories as $projectCategory) {
            $months_arr[$month_str][$projectCategory->name] = 0;
        }
    }

    $months_arr[$month_str][$row['project_category_name']]++;
}

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
        <head>
            <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
            <title>TCF :: Retouching category months</title>
                <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
                <script type="text/javascript" src="../ProofReviewCenter/js/jquery.tablesorter.min.js"></script>
                <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
                <style type="text/css">
                    table tbody td { padding: 2px 7px; }
                </style>
        </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
<div id="content">
    <div id="main_content" class="fullwidth">
        <?php
        echo "
            <table class='tableWithFloatingHeader'>
                <thead>
                    <tr>
                        <th>Month</th>";
                        foreach($allProjectCategories as $projectCategory_)
                        {
                            echo "<th>{$projectCategory_->name}</th>";
                        }
        echo "      </tr>
                </thead>
                <tbody id='report_tbody'>
        ";

        ksort($months_arr);

        foreach($months_arr as $month_str => $info_str)
        {
            echo "
                <tr>
                    <td>{$month_str}</td>";
                    foreach($info_str as $info_str_val)
                    {
                        echo "<td>{$info_str_val}</td>";
                    }
            echo "</tr>
            ";
        }

        echo "
                </tbody>
            </table>
        ";
        ?>
    </div>
</div>
<script type="text/javascript" src="../script/floating_table_header.js"></script>
<script type="text/javascript" >
    $(document).ready(function()
    {
        var rows = $('#report_tbody').find('tr');
        var num_rows = rows.length;
        var rows_to_delete = num_rows - 24;
        if(rows_to_delete > 0)
        {
            var deleted_rows = 0;
            rows.each(function()
            {
                if(deleted_rows >= rows_to_delete) return false;
                $(this).hide();
                deleted_rows++;
            });
        }
    });
</script>
<?php include('../includes/footer.php'); ?>