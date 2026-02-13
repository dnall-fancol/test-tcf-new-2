<?php
require_once('../login/loginChecker.php');

$active = 1;
$shippedProduct = 0;

if (isset($_GET['active'])) {
    $active = intval($_GET['active']);
}

if (isset($_GET['shipped_product'])) {
    $shippedProduct = intval($_GET['shipped_product']);
}

$projectsTable = new Projects();
$sel = $projectsTable->select();
$sel->where('active = ?', $active);
$sel->where('shipped_product = ?', $shippedProduct);
$sel->order('code');
/**
 * @var Project[] $projectsList
 */
$projectsList = $projectsTable->fetchAll($sel);

$usersClass = new Users();
$userPrefs = new MessagingUserPreferences($User->id);
?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
            "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>TCF :: Project Contacts</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <script src="../ProofReviewCenter/js/jquery-ui-1.8.1.custom.min.js"></script>
        <script src="../ProofReviewCenter/js/media/js/jquery.dataTables.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.pack.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>
        <script type="text/javascript" src="../script/validation.js"></script>
        <link rel="stylesheet" type="text/css" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" href="ui/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../ProofReviewCenter/js/media/css/demo_table.css"/>
        <style type="text/css">
            .openProject {
                border-bottom: none;
                color: #067EBD;
                text-decoration: none;
            }

            .openProject:hover {
                border-bottom: 1px dotted #067EBD;
                text-decoration: none !important;
            }

            #projectListTable_length, #projectListTable_paginate, #projectListTable_info {
                display: none;
            }

            #projectListTable_filter {
                float: left;
                text-align: left;
                margin-bottom: 20px;
            }

            #projectListTable {
                clear: left;
            }

            table thead tr th {
                font-size: 10px;
                font-weight: 300;
            }

            .sorting {
                background: none !important;
            }

            #content {
                width: 960px !important;
            }

            #top_nav_main {
                width: 1000px;
            }

            select.change-user-type {
                margin-left: 0;
            }

            #hide_shipped_chk {
                margin-right: 25px;
            }

            #projectListTable_wrapper {
                margin-top: 90px;
            }

            form > div {
                display: inline;
                float: left;
                margin-right: 25px;
            }
        </style>
        <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css"
              media="screen"/>
        <?php
        if ($userPrefs->stretch_project_details_to_window_size) {
            echo '
                <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>

                <style type="text/css">
                    #main_content, #content {  width: 99% !important; }
                    #top_nav_main { width: 99.8%; }
                </style>
            ';
        }
        ?>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <h4>Project List</h4>
            <div>
                <form action="projectContacts.php" method="get">
                    <div>
                        <label for="active">Active</label>
                        <select name="active" id="active">
                            <option <?php if ($active) echo 'selected'; ?> value="1">Active</option>
                            <option <?php if (!$active) echo 'selected'; ?> value="0">Inactive</option>
                        </select>
                    </div>

                    <div>
                        <label for="shipped_product">Shipped Product</label>
                        <select name="shipped_product" id="shipped_product">
                            <option <?php if (!$shippedProduct) echo 'selected'; ?> value="0">Not Shipped</option>
                            <option <?php if ($shippedProduct) echo 'selected'; ?> value="1">Shipped</option>
                        </select>
                    </div>

                    <div>
                        <input type="submit" name="submit" value="Submit">
                    </div>
                </form>
            </div>
            <table cellpadding="0" cellspacing="0" id="projectListTable">
                <thead>
                <tr>
                    <th>Code</th>
                    <th>Name</th>
                    <th width="35">Active</th>
                    <th title="PC" width="75">PC</th>
                    <th title="Topps Coordinator" width="75">Topps Coord</th>
                    <th width="75">Topps PM</th>
                    <th width="70">Brand Manager</th>
                    <th width="70">ABM</th>
                    <th width="70">Art Director</th>
                    <th width="70">Designer 1</th>
                    <th width="70">Designer 2</th>
                    <th width="70">Editor</th>
                    <th width="70">APM</th>
                    <th width="70" title="Production Assistant">PA</th>
                    <th width="70">Mastered By</th>
                    <th title="Default Retouch Vendor">Retoucher</th>
                    <th title="Default Print Vendor">Printer</th>
                </tr>
                </thead>
                <tbody id="table_body">
                <?php $i = 0; ?>
                <?php
                foreach ($projectsList as $rowProjects) {
                    $extra_classes = '';
                    $retouch_vendor_project = $rowProjects->get_retouch_vendor();
                    $print_vendor_project = $rowProjects->get_print_vendor();

                    if ($rowProjects['shipped_product']) {
                        $extra_classes .= 'shipped_product ';
                    }
                    ?>
                    <tr class="projectRow <?php echo $extra_classes; ?>"
                        id="project_<?php echo $rowProjects['code']; ?>_<?php echo $rowProjects['id']; ?>"
                        class="<?php echo ($i & 1) ? "odd" : ""; ?>">
                        <td><?php echo $rowProjects['code']; ?></td>
                        <td><?php echo $rowProjects['name']; ?></td>
                        <td><?php echo ($rowProjects['active'] == 1) ? "<img src='../images/green_check.gif' style='width: 14px; opacity: .50;' />" : "<img src='../images/red_x.png' style='width: 14px; opacity: .50;' />"; ?></td>
                        <?php
                        $userTypes = array(
                            'production_coordinator',
                            'production_coordinator_topps',
                            'project_manager_topps',
                            'brand_manager',
                            'assistant_brand_manager',
                            'art_director',
                            'lead_designer',
                            'designer',
                            'subject_list_editor',
                            'associate_project_manager',
                            'production_assistant',
                            'mastered_by'
                        );
                        foreach ($userTypes as $userType) {
                            echo '<td class="edit-user-type" id="pr_' . $rowProjects['id'] . '_' . $userType . '">';
                            if ($rowProjects[$userType] && $pUser = $usersClass->fetchById($rowProjects[$userType])) {
                                echo $pUser->getFirstInitialLastName();
                            }
                            echo '</td>';
                        }
                        ?>
                        <td>
                            <?php if ($retouch_vendor_project) echo $retouch_vendor_project->company; ?>
                        </td>
                        <td>
                            <?php if ($print_vendor_project) echo $print_vendor_project->company; ?>
                        </td>
                    </tr>
                    <?php $i++; ?>
                <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
    <script type="text/javascript">
        $('#projectListTable').dataTable({
            "aaSorting": [[0, 'asc']],
            "iDisplayLength": 9999,
            "aoColumns": [
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null
            ],
            "bAutoWidth": false,
            "oLanguage": {
                "sLengthMenu": 'Display <select>' +
                    '<option value="15">15</option>' +
                    '<option value="30">30</option>' +
                    '<option value="45">45</option>' +
                    '<option value="99999">All</option>' +
                    '</select> records'
            }
        });
    </script>
<?php include('../includes/footer.php'); ?>