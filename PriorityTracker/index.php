<?php
exit();

require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');

$projectsT = new Projects();
$projects = $projectsT->fetchActiveAndNotShipped('code', null, true);

$userCanEdit = $User->hasRole('Priority Manager');

?>
<!DOCTYPE html
        PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Priority Tracker</title>
    <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
    <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
    <link rel="stylesheet" href="assets/css/index.css?v14=14"/>

    <link href="//cdn.datatables.net/2.3.2/css/dataTables.dataTables.css" rel="stylesheet" media="screen">
    <link href="//cdn.datatables.net/rowreorder/1.5.0/css/rowReorder.dataTables.css" rel="stylesheet"
          media="screen">
</head>
<html class="pcr_index">
<body id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
<div id="content">
    <div id="main_content" class="fullwidth">
        <div id="loader">
            <img src="../images/spinner.gif" alt="Loading Spinner"/>
        </div>
        <div id="priority_list_wrapper">
            <div>
                <table id="priority_table">
                    <thead>
                    <tr>
                        <?php if ($userCanEdit) { ?>
                            <th></th><?php } ?>
                        <th title="Priority">Pri</th>
                        <th>Project</th>
                        <th>Group</th>
                        <th>Side</th>
                        <th>CQ</th>
                        <th>JJ</th>
                        <th>JJ Dept</th>
                        <th>JJ Assignment</th>
                        <th>JJ Loc</th>
                        <th>JJ Hold</th>
                        <th>Notes</th>
                        <th>Updated</th>
                        <?php if ($userCanEdit) { ?>
                            <th></th><?php } ?>
                    </tr>
                    </thead>
                    <tfoot>
                    <tr>
                        <?php if ($userCanEdit) { ?>
                            <th></th><?php } ?>
                        <th></th>
                        <th></th>
                        <th></th>
                        <th></th>
                        <th></th>
                        <th></th>
                        <th></th>
                        <th></th>
                        <th></th>
                        <th></th>
                        <th></th>
                        <th></th>
                        <?php if ($userCanEdit) { ?>
                            <th></th><?php } ?>
                    </tr>
                    </tfoot>
                </table>
            </div>
        </div>
        <div class="clearfix"></div>
        <div>
            <?php if ($userCanEdit) { ?>
                <div id="priority_list_add_wrap" class="inline-card">
                    <div class="add-list-control-group">
                        <h6>Add New Priority</h6>
                    </div>
                    <div class="add-list-control-group">
                        <label for="add_projects_list">Select Project</label>

                        <select id="add_projects_list">
                            <option></option>

                            <?php foreach ($projects as $project) { ?>
                                <option value="<?php echo $project->id; ?>">
                                    <?php echo $project->code; ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="add-list-control-group">
                        <label for="add_group_list">Select Group</label>
                        <select id="add_group_list"></select>
                    </div>
                    <div class="add-list-control-group">
                        <label for="add_group_side">Select Side</label>
                        <select id="add_group_side">
                            <option value="F">Front</option>
                            <option value="B">Back</option>
                            <option value="FB">F + B</option>
                        </select>
                    </div>
                    <div class="add-list-control-group">
                        <label for="add_only_if_unapproved">Only Add If Unapproved</label>
                        <input type="checkbox" id="add_only_if_unapproved"
                               value="1" checked="checked"/>
                    </div>
                    <div class="add-list-control-group">
                        <label for="add_group_notes">Notes</label>
                        <textarea id="add_group_notes" rows="6" cols="35"></textarea>
                    </div>
                    <div class="add-list-control-group">
                        <button id="add_group_button">Add Group</button>
                    </div>
                </div>
                <div id="priority_list_history" class="inline-card">
                    <div class="add-list-control-group">
                        <h6>History</h6>
                    </div>
                    <div class="add-list-control-group">
                        <table>
                            <thead>
                            <tr>
                                <th>Project</th>
                                <th>Group</th>
                                <th>Side</th>
                                <th>By</th>
                                <th>At</th>
                                <th>Pri</th>
                                <th>Active</th>
                                <th>Active Reason</th>
                                <th>Notes</th>
                            </tr>
                            </thead>
                            <tbody id="priority_list_history_tbody"></tbody>
                        </table>
                    </div>
                </div>
            <?php } ?>
        </div>
        <div class="clearfix"></div>
        <div>
            <button id="clear_all_priorities">Clear All Priorities</button>
        </div>
        <div class="clearfix"></div>
    </div>
    <script type="text/javascript" src="//code.jquery.com/jquery-3.7.1.js"></script>
    <script type="text/javascript" src="//cdn.datatables.net/2.3.2/js/dataTables.js"></script>
    <script type="text/javascript" src="//cdn.datatables.net/rowreorder/1.5.0/js/dataTables.rowReorder.js"></script>
    <script type="text/javascript" src="//cdn.datatables.net/rowreorder/1.5.0/js/rowReorder.dataTables.js"></script>

    <script type="text/javascript">
        var userCanEdit = <?php echo json_encode($userCanEdit); ?>;
    </script>

    <script type="text/javascript" src="assets/js/index.js?v23=23"></script>
</div>
</body>
</html>