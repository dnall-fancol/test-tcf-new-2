<?php

require_once("../login/loginChecker.php");
require_once("../includes/class.Projects.php");
require_once("../includes/class.Subsets.php");
require_once("../includes/class.Vendors.php");

$projectsClass = new Projects();
$subsetsClass = new Subsets();
$vendorsClass = new Vendors();

if(isset($_REQUEST['set_vendors']) && isset($_REQUEST['retouch_vendor'])) {
    $retouch_vendor_id = $_REQUEST['retouch_vendor'];
    $projects_id_arr = json_decode($_REQUEST['set_vendors'], true);
    foreach($projects_id_arr as $project_id) {
        $project = $projectsClass->fetchById($project_id);
        $project->retouch_vendor = $retouch_vendor_id;
        $project->save();

        $subsets = $subsetsClass->fetchByProject($project->id);
        foreach($subsets as $subset) {
            if(empty($subset->retouch_vendor)) {
                $subset->retouch_vendor = $retouch_vendor_id;
                $subset->save();
            }
        }
    }
    exit();
}

$projects = $projectsClass->fetchActive('code');
$vendors = $vendorsClass->fetchAll();

?>
<html>
    <head>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <script src="../ProofReviewCenter/js/jquery.tablesorter.min.js"></script>
        <style type="text/css">
            #saving_gif { display: none; width: 16px; }
            th, td { padding: 5px; }
        </style>
    </head>
    <body>
    This tool will make the selected vendor the default retouch vendor for the selected projects.
    It will also assign the vendor to related subsets that DO NOT already have an assigned retouch vendor.
    <table id="vendor_table">
        <thead>
            <tr>
                <th></th>
                <th>Code</th>
                <th>Name</th>
                <th>Category</th>
            </tr>
        </thead>
        <tbody>
        <?php
        foreach($projects as $project) {
            $cat_res = mysql_query("SELECT `name` FROM project_categories WHERE id={$project['project_category_id']}");
            $cat = mysql_fetch_assoc($cat_res);
            echo "<tr><td><input id='projchk_{$project['id']}' class='projchk' type='checkbox'/></td><td>{$project['code']}</td><td>{$project['name']}</td><td>{$cat['name']}</td></tr>";
        }
        ?>
        </tbody>
    </table>

    <br/><br/>
    <select id='vendors'>
    <?php
    echo "<option value=''>Retouch Vendors</option>";
    foreach($vendors as $vendor) {
        echo "<option value='{$vendor->id}'>{$vendor->company}</option>";
    }
    ?>
    </select>
    <br/><br/>
    <button id="add_vendors">Add Vendors</button>
    <img src='../images/spinner.gif' id='saving_gif'/>
    </body>
    <script type="text/javascript">
        $(document).ready(function() {
            $('#vendor_table').tablesorter({
                sortList: [[3,0], [1,0]]
            });
        });

        $('#add_vendors').click(function() {
            var vendor_id = $('#vendors').val();
            var projects = [];
            var button = $(this);
            button.hide();
            
            $('.projchk:checked:visible').each(function() {
                projects.push($(this).attr('id').split('_').pop());
            });

            if(!vendor_id || projects.length == 0) {
                alert('Please select projects and a vendor');
                return;
            }

            projects = JSON.stringify(projects);
            $('#saving_gif').show();

            $.ajax({
                type: "POST",
                url: "vendorsSetBulk.php",
                data: "set_vendors="+projects+"&retouch_vendor="+vendor_id,
                dataType: "text",
                success: function(data) {
                    $('#saving_gif').hide();
                    button.show();
                }
            });
        });
    </script>
</html>