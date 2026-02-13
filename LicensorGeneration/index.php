<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.LicensorGenerationSides.php');
require_once('../includes/class.Projects.php');
require_once('ProcessQueue.php');

$lgsT = new LicensorGenerationSides();
$projectsT = new Projects();
$allProjects = $projectsT->fetchInLicensorQueue();
$allSides = array('FR', 'BK',);

$filters = array(
    'f_status' => ProcessQueue::STATUS_QUEUED,
    'f_project' => '',
    'f_card' => '',
    'f_panel' => '',
    'f_side' => '',
    'numToShowEntries' => 25,
);

if (isset($_GET['Filters'])) {
    $filters['f_status'] = $_GET['f_status'];
    $filters['f_project'] = (int)$_GET['f_project'];
    $filters['f_card'] = $_GET['f_card'];
    $filters['f_panel'] = $_GET['f_panel'];
    $filters['f_side'] = $_GET['f_side'];
    $filters['numToShowEntries'] = (int)$_GET['numToShowEntries'];

    if ($filters['f_status'] !== 'all') {
        $filters['f_status'] = (int)$filters['f_status'];
    }
}
?>
    <!DOCTYPE html
            PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>Licensor JPEG Queue</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
        <link rel="stylesheet" href="../css/product_change_request.css"/>

        <link href="../script/datatables/media/css/jquery.dataTables.min.css" rel="stylesheet" media="screen">
        <link href="../script/datatables/media/css/jquery.dataTables_themeroller.css" rel="stylesheet" media="screen">

        <style type="text/css">
            #content {
                width: 97%;
                padding-right: 35px !important;
            }
        </style>
    </head>
<body class="pcr_index">
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <div style="margin-bottom: 10px;">
                <h5 style="display: inline;">Licensor JPEG Queue</h5>
                <a style="float: right;" href="new.php">
                    <p style='line-height: 16px; float: right;'>
                        <img src="../images/grey_plus.png" style="vertical-align: middle;"/> Add to queue
                    </p>
                </a>
            </div>
            <div>
                <div class="filters">
                    <form action="" method="get">
                        <table class="pcr_layout no-bottom-pad-tds">
                            <tbody>
                            <tr>
                                <td><label>Status</label></td>
                                <td><label>Project</label></td>
                                <td><label>Card</label></td>
                                <td><label>Panel</label></td>
                                <td><label>Side</label></td>
                                <td></td>
                            </tr>
                            <tr>
                                <td>
                                    <select name="f_status" id="f_status">
                                        <option value="all">All</option>
                                        <?php
                                        foreach ($lgsT->statusNameIndex() as $allStatusId => $allStatusName) {
                                            $sel = ($filters['f_status'] === $allStatusId) ? 'selected="selected"' : '';
                                            echo "<option {$sel} value='{$allStatusId}'>{$allStatusName}</option>";
                                        }
                                        ?>
                                    </select>
                                </td>
                                <td>
                                    <select name="f_project" id="f_project">
                                        <option value="">All</option>
                                        <?php
                                        foreach ($allProjects as $allProject) {
                                            $sel = ($filters['f_project'] === $allProject->id) ? 'selected="selected"' : '';
                                            echo "<option {$sel} value='{$allProject->id}'>{$allProject->code}</option>";
                                        }
                                        ?>
                                    </select>
                                </td>
                                <td>
                                    <input type="text" name="f_card"
                                           id="f_card"
                                           value="<?php if (!empty($filters['f_card'])) echo $filters['f_card'] ?>"/>
                                </td>
                                <td>
                                    <input type="text" name="f_panel"
                                           id="f_panel"
                                           value="<?php if (!empty($filters['f_panel'])) echo $filters['f_panel'] ?>"/>
                                </td>
                                <td>
                                    <select name="f_side" id="f_side">
                                        <option value="">All</option>
                                        <?php
                                        foreach ($allSides as $allSide) {
                                            $sel = ($filters['f_side'] === $allSide) ? 'selected="selected"' : '';
                                            echo "<option {$sel} value='{$allSide}'>{$allSide}</option>";
                                        }
                                        ?>
                                    </select>
                                </td>
                                <td>
                                    <input id="numToShowEntries" type="hidden" name="numToShowEntries"
                                           value="<?php echo $filters['numToShowEntries']; ?>"/>

                                    <input type="submit" name="Filters" value="Submit">

                                    <a href="index.php"><img src="../images/broom.png" title="Reset Filters"/></a>
                                </td>
                            </tr>
                            </tbody>
                        </table>
                    </form>
                </div>
                <div>
                    <table id="main-table">
                        <thead>
                        <tr>
                            <th>Q Id</th>
                            <th>Created</th>
                            <th>Project</th>
                            <th>Card</th>
                            <th>Pan</th>
                            <th>Sd</th>
                            <th>Status</th>
                            <th>Started</th>
                            <th>Completed</th>
                            <th>Force</th>
                            <th>Result</th>
                        </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <script type="text/javascript" src="//code.jquery.com/jquery-1.9.1.min.js"></script>
    <script type="text/javascript" src="//cdnjs.cloudflare.com/ajax/libs/moment.js/2.8.4/moment.min.js"></script>
    <script type="text/javascript" src="../script/datatables/media/js/jquery.dataTables.min.js"></script>
    <script type="text/javascript" src="//cdn.datatables.net/plug-ins/1.10.12/sorting/datetime-moment.js"></script>

    <script type="text/javascript">
        var f = <?php echo json_encode($filters); ?>;
    </script>

    <script type="text/javascript" src="index.js?v=1"></script>
<?php include('../includes/footer.php'); ?>