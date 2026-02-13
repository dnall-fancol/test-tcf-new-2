<?php
exit();

require_once('../login/loginChecker.php');

$usersT = new Users();

?>
    <!DOCTYPE html
            PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>Priority Tracker History</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
        <link rel="stylesheet" href="assets/css/index.css"/>
    </head>
<body class="pcr_index">
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
    <div id="main_content" class="fullwidth">
        <div id="page_title">
            <h5>Priority Tracker History</h5>
        </div>
        <div id="priority_list_wrapper">
            <div>
                <table id="priority_table">
                    <thead>
                    <tr>
                        <th>Project</th>
                        <th>Group</th>
                        <th>Side</th>
                        <th>By</th>
                        <th>At</th>
                        <th title="Priority">Pri</th>
                        <th>Active</th>
                        <th>Active Reason</th>
                        <th>Notes</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php
                    $resPriorityList = mysql_query("SELECT pph.id, 
                                    pr.code as project_code, 
                                    su.name as group_name,
                                    pp.group_side,
                                    pph.history
                                FROM prepress_priority_histories pph
                                INNER JOIN prepress_priorities pp on pph.prepress_priority_id = pp.id
                                INNER JOIN projects pr ON pp.project_id = pr.id
                                INNER JOIN components co ON pr.id = co.project_id
                                INNER JOIN subsets su ON co.id = su.component_id and su.id = pp.group_id
                                WHERE
                                     pp.group_type = 'subset'
                            UNION
                                SELECT pph.id, 
                                    pr.code as project_code, 
                                    concat('Board ', cap.board) as group_name,
                                    pp.group_side,
                                    pph.history
                                FROM prepress_priority_histories pph
                                INNER JOIN prepress_priorities pp on pph.prepress_priority_id = pp.id
                                INNER JOIN projects pr ON pp.project_id = pr.id
                                INNER JOIN components co ON pr.id = co.project_id
                                INNER JOIN subsets su ON co.id = su.component_id
                                INNER JOIN cards ca ON su.id = ca.subset_id
                                INNER JOIN card_panels cap ON ca.id = cap.card_id AND cap.board = pp.group_id
                                WHERE
                                     pp.group_type = 'board'
                            ORDER BY id desc
                            limit 2000
                            ");
                    ?>
                    <?php while ($rowPriorityList = mysql_fetch_assoc($resPriorityList)) { ?>
                        <?php
                        $rowPriorityList['history'] = json_decode($rowPriorityList['history'], true);
                        $rowPriorityList['history']['by'] = '';

                        if ($rowPriorityList['history']['updated_by_user_id']) {
                            $by = $usersT->fetchById($rowPriorityList['history']['updated_by_user_id'], true);

                            if ($by) {
                                $rowPriorityList['history']['by'] = $by->username;
                            }
                        }

                        if (!$rowPriorityList['history']['notes']) {
                            $rowPriorityList['history']['notes'] = '';
                        }

                        if (!$rowPriorityList['history']['priority_order']) {
                            $rowPriorityList['history']['priority_order'] = '';
                        }
                        ?>
                        <tr>
                            <td><?php echo $rowPriorityList['project_code']; ?></td>
                            <td><?php echo $rowPriorityList['group_name']; ?></td>
                            <td><?php echo $rowPriorityList['group_side']; ?></td>
                            <td><?php echo $rowPriorityList['history']['by']; ?></td>
                            <td><?php echo $rowPriorityList['history']['updated_at']; ?></td>
                            <td><?php echo $rowPriorityList['history']['priority_order']; ?></td>
                            <td><?php echo $rowPriorityList['history']['active']; ?></td>
                            <td><?php echo $rowPriorityList['history']['active_reason']; ?></td>
                            <td><?php echo $rowPriorityList['history']['notes']; ?></td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <script type="text/javascript" src="//code.jquery.com/jquery-3.7.1.js"></script>
<?php include('../includes/footer.php'); ?>