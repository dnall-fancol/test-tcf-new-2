<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.PCRRequests.php');

$pcrRequestsT = new PCRRequests();
$pcrStatusesT = new PCRStatuses();

$completedStatus = $pcrStatusesT->fetchByName('Completed');

if (isset($_GET['id']) && $id = intval($_GET['id'])) {
    $request = $pcrRequestsT->fetchById($id);
    if (!$request) {
        die('There was an error locating this PCR.');
    }
} else {
    die('There was an error formatting this PCR request.');
}

if ($request->status()->name != 'Approved' && $request->status()->name != 'Completed') {
    header("Location: edit.php?id=" . $request->id);
    exit();
}
?>
    <!DOCTYPE html
            PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>PCR: Details</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" href="../css/product_change_request.css"/>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content">
            <div>
                <h5>
                    Product Change Request
                    <small style="float: right;">ID: <?php echo $request->id; ?></small>
                </h5>
            </div>
            <?php if ($request->urgent) { ?>
                <p style='line-height: 40px'>
                    <img src="../images/urgent.png" style="width: 40px; vertical-align: middle;"/>
                    This request is urgent.
                </p>
            <?php } ?>
            <?php if ($request->financial) { ?>
                <p style='line-height: 40px'>
                    <img src="../images/urgent.png" style="width: 40px; vertical-align: middle;"/>
                    This request has financial implications.
                </p>
            <?php } ?>
            <div>
                <table class="pcr_layout">
                    <tbody>
                    <tr>
                        <td><label>Project</label></td>
                        <td><label>Change Type</label></td>
                        <td><label>Priority</label></td>
                        <td><label>Submitted By</label></td>
                        <td><label>Status</label></td>
                        <td><label>Created On</label></td>
                        <td><label>Due On</label></td>
                        <td><label>Cut Bait Due On</label></td>
                        <?php if ($request->project()->hasStreetDate()) { ?>
                            <td><label>Street Date</label></td>
                        <?php } ?>
                    </tr>
                    <tr>
                        <td>
                            <?php
                            $project = $request->project();
                            $allProjDistType = detectProjectDistributionType($project);
                            echo $project->code;
                            echo "<br/>";
                            echo $allProjDistType->name;

                            if ($allProjDistType->name === 'TEL Unstaged' || $allProjDistType->name === 'TEL') {
                                echo "<br/>";
                                echo $project->name;
                            }
                            ?>
                        </td>
                        <td>
                            <?php
                            echo implode("<br/>", $request->getChangeTypeNames());

                            if ($request->hasChangeTypeName('Other')) {
                                echo ': ' . $request->other_change_type_description;
                            }
                            ?>
                        </td>
                        <td><?php echo $request->priority()->name ?></td>
                        <td><?php echo $request->created_by()->getFirstInitialLastName(); ?></td>
                        <td>
                            <?php echo $request->status()->name; ?>
                            by
                            <?php echo $request->status_last_updated_by()->getFirstInitialLastName(); ?>
                        </td>
                        <td><?php echo date('n/j/y', strtotime($request->created_at)); ?></td>
                        <td><?php if ($request->due_on != '0000-00-00') echo date('n/j/y', strtotime($request->due_on)); ?></td>
                        <td><?php if ($request->cut_bait_due_on != '0000-00-00') echo date('n/j/y', strtotime($request->cut_bait_due_on)); ?></td>
                        <?php if ($request->project()->hasStreetDate()) { ?>
                            <td><?php echo date('n/j/y', strtotime($request->project()->street_date)); ?></td>
                        <?php } ?>
                    </tr>
                    </tbody>
                </table>
                <table class="pcr_layout">
                    <tbody>
                    <tr>
                        <td><label>Component(s)</label></td>
                    </tr>
                    <tr>
                        <td>
                            <?php
                            $subsetNames = array();
                            foreach ($request->subsets() as $subset) {
                                $subsetNames[] = $subset->name;
                            }
                            echo implode(', ', $subsetNames);
                            ?>
                        </td>
                    </tr>
                    </tbody>
                </table>
                <table class="pcr_layout">
                    <tbody>
                    <tr>
                        <td><label>Business Case for Change</label></td>
                    </tr>
                    <tr>
                        <td><?php echo nl2br($request->business_case_for_change); ?></td>
                    </tr>
                    </tbody>
                </table>
                <table class="pcr_layout">
                    <tbody>
                    <tr>
                        <td><label>Change Requested</label></td>
                    </tr>
                    <tr>
                        <td><?php echo nl2br($request->change_requested); ?></td>
                    </tr>
                    </tbody>
                </table>
                <?php if ($request->status()->name === 'Approved' || $request->status()->name === 'Completed') { ?>
                    <?php if ($User->hasRole('Planning Team') || $User->hasRole('System Administrator')) { ?>
                        <form action="requestHelper.php" method="post">
                            <table class="pcr_layout" style="width: auto;">
                                <tbody>
                                <tr>
                                    <td>
                                        <label class="inline">Completed?</label>
                                        <span class="radio-wrap"><input type="radio" name="completed"
                                                                        value="0" <?php if ($request->status_id != $completedStatus->id) echo 'checked="checked"'; ?> /> No</span>
                                        <span class="radio-wrap"><input type="radio" name="completed"
                                                                        value="1" <?php if ($request->status_id == $completedStatus->id) echo 'checked="checked"'; ?> /> Yes</span>
                                    </td>
                                    <td>
                                        <input type="hidden" name="id" value="<?php echo $request->id ?>"/>
                                        <input type="hidden" name="user_id" value="<?php echo $User->id ?>"/>
                                        <input type="submit" name="updateComplete" value="Save Status"/>
                                    </td>
                                </tr>
                                </tbody>
                            </table>
                        </form>
                    <?php } ?>
                <?php } ?>
                <?php if ($User->hasRole('Planning Team') || $User->hasRole('System Administrator') || $User->hasRole('Topps Coordinator') || $User->hasRole('Associate Project Manager')) { ?>
                    <form action="requestHelper.php" method="post" id="updateDueOnForm">
                        <table class="pcr_layout" style="width: auto;">
                            <tbody>
                            <tr>
                                <td>
                                    <label class="inline">Due On</label>
                                    <input type="text" name="due_on" id="due_on"
                                           value="<?php if ($request->due_on != '0000-00-00') echo date('m/d/y', strtotime($request->due_on)); ?>"/>
                                </td>
                                <td>
                                    <input type="hidden" name="id" value="<?php echo $request->id ?>"/>
                                    <input type="hidden" name="user_id" value="<?php echo $User->id ?>"/>
                                    <input type="submit" name="updateDueOn" value="Save Due On"/>
                                </td>
                            </tr>
                            </tbody>
                        </table>
                    </form>
                <?php } ?>
                <div>
                    <ul id="success_messages">
                        <?php if (!empty($_REQUEST['success_messages'])) {
                            $success_messages = json_decode($_REQUEST['success_messages']);
                            foreach ($success_messages as $success_message) {
                                echo '<li>' . $success_message . '</li>';
                            }
                        } ?>
                    </ul>
                </div>
                <div class="pcr_container_wrap">
                    <label>History</label>
                    <table id="request_history">
                        <thead>
                        <th>Action</th>
                        <th>User</th>
                        <th>Date</th>
                        </thead>
                        <tbody>
                        <?php
                        foreach ($request->logs() as $log) {
                            echo '<tr>';
                            echo "<td>{$log->description}</td>";
                            echo "<td>{$log->created_by()->getFirstInitialLastName()}</td>";
                            echo "<td>" . date('m/d/y', strtotime($log->created_at)) . "</td>";
                            echo '</tr>';
                        }
                        ?>
                        </tbody>
                    </table>
                </div>
                <?php if ($request->status()->name === 'Approved') { ?>
                    <div>
                        <a href="edit.php?id=<?php echo $request->id; ?>&overrideApprovedStatus=1">Override Approval</a>
                    </div>
                <?php } ?>
            </div>
        </div>
    </div>
    <script type="text/javascript" src="//code.jquery.com/jquery-1.9.1.min.js"></script>
    <script type="text/javascript" src="../script/moment2.min.js"></script>

    <script>
        $(document).ready(function () {
            $('#updateDueOnForm').submit(function (e) {
                var due_on = $.trim($('#due_on').val());
                var errors = [];

                if (!due_on) {
                    errors.push('Please enter a due on date (MM/DD/YY)');
                }

                if (due_on && !isValidDate(due_on)) {
                    errors.push('Enter a valid due on date (MM/DD/YY).');
                }

                if (errors.length) {
                    alert(errors.join("\n"));
                    return false;
                }

                return true;
            });
        });

        function isValidDate(dateStr) {
            return moment(dateStr, "MM/DD/YY", true).isValid();
        }
    </script>
<?php include('../includes/footer.php'); ?>