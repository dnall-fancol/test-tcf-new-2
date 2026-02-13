<?php

require_once("../login/loginChecker.php");
require_once("../includes/class.Projects.php");
require_once("../includes/class.Users.php");
require_once("../includes/class.Roles.php");
require_once("../includes/class.UserRoles.php");

$projectsClass = new Projects();
$usersClass = new Users();
$rolesClass = new Roles();
$userRolesClass = new UserRoles();

if(isset($_REQUEST['set_brand_managers']) && isset($_REQUEST['brand_manager_id'])) {
    $projects_id_arr = json_decode($_REQUEST['set_brand_managers'], true);
    foreach($projects_id_arr as $project_id) {
        $project = $projectsClass->fetchById($project_id);
        $project->brand_manager = $_REQUEST['brand_manager_id'];
        $project->save();
    }
    exit();
}

$projects = $projectsClass->fetchActive('code');
$role = $rolesClass->fetchByName('Brand Manager');
$users_ = $userRolesClass->getUsersByRoleId($role->id);
$users = array();
foreach($users_ as $user_) {
    $users[] = $usersClass->fetchById($user_->user_id);
}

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
    <table id="manager_table">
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
    <select id='brand_managers'>
    <?php
    echo "<option value=''>Brand Managers</option>";
    foreach($users as $user) {
        echo "<option value='{$user->id}'>{$user->first_name} {$user->last_name}</option>";
    }
    ?>
    </select>
    <br/><br/>
    <button id="add_brand_managers">Add Brand Managers</button>
    <img src='../images/spinner.gif' id='saving_gif'/>
    </body>
    <script type="text/javascript">
        $(document).ready(function() {
            $('#manager_table').tablesorter({
                sortList: [[3,0], [1,0]]
            });
        });

        $('#add_brand_managers').click(function() {
            var brand_manager_id = $('#brand_managers').val();
            var projects = [];
            
            $('.projchk:checked:visible').each(function() {
                projects.push($(this).attr('id').split('_').pop());
            });

            if(!brand_manager_id || projects.length == 0) {
                alert('Please select projects and a brand manager');
                return;
            }

            projects = JSON.stringify(projects);
            $('#saving_gif').show();

            $.ajax({
                type: "POST",
                url: "projectManagersQuick.php",
                data: "set_brand_managers="+projects+"&brand_manager_id="+brand_manager_id,
                dataType: "text",
                success: function(data) {
                    $('#saving_gif').hide();
                    //$('.projchk').attr('checked', false);
                }
            });
        });
    </script>
</html>