<?php

require_once('../login/loginChecker.php');
require_once('class.ProductionLocks.php');
$subset_id = mysql_real_escape_string($_REQUEST['subset_id']);
$sub_res = mysql_query("SELECT su.*, pr.code AS project_code
                        FROM subsets su
                        INNER JOIN components co ON su.component_id = co.id
                        INNER JOIN projects pr ON co.project_id = pr.id
                        WHERE su.id='{$subset_id}'");
$subset = mysql_fetch_assoc($sub_res);

$user_res = mysql_query("select * from users where id='{$_SESSION['Login']['UserID']}'");
$current_user = mysql_fetch_assoc($user_res);

if(stripos($current_user['company'], 'rex') !== false) {
    $current_user['is_rex_user'] = true;
} else {
    $current_user['is_rex_user'] = false;
}

if(isset($_GET['lock_id'])) {
    ProductionLocks::lock_card_panel($_GET['lock_id'], $_GET['side']);
} else if(isset($_GET['unlock_id'])) {
    ProductionLocks::unlock_card_panel($_GET['unlock_id'], $_GET['side']);
}

$query = "SELECT
            cp.id AS panel_id,
            sp.panel_code,
            ca.topps_card_id,
            su.name AS subset_name,
            cp.production_lock_back,
            cp.production_lock_front,
            ca.active,
            CONCAT(cs.first_name, ' ', cs.last_name) AS full_name
          FROM projects pr
          INNER JOIN components co ON co.project_id = pr.id
          INNER JOIN subsets su ON su.component_id = co.id
          INNER JOIN cards ca ON ca.subset_id = su.id
          INNER JOIN card_panels cp ON ca.id = cp.card_id
          INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
          INNER JOIN card_subjects cs ON cs.id = (
                                                    SELECT cs_in.id
                                                    FROM card_subjects cs_in
                                                    WHERE cs_in.card_panel_id = cp.id
                                                    ORDER BY cs_in.id ASC
                                                    LIMIT 1
                                                 )
          WHERE
            su.id='{$subset_id}'
          ORDER BY ca.topps_card_id ASC, sp.panel_code ASC";
$res = mysql_query($query);

$res_data_queue = mysql_query("SELECT
                        dq.*,
                        ca.topps_card_id,
                        CONCAT(cs.first_name, ' ', cs.last_name) AS name,
                        su.name AS subset_name,
                        sp.panel_code AS card_panel_code,
                        detc.column_name,
                        det.name AS entry_type_name,
                        us.username
                    FROM data_queue dq
                    INNER JOIN card_subjects cs ON dq.card_subject_id = cs.id
                    INNER JOIN card_panels cp ON cs.card_panel_id = cp.id
                    INNER JOIN cards ca ON cp.card_id = ca.id
                    INNER JOIN subsets su ON su.id = ca.subset_id
                    INNER JOIN subset_panels sp ON sp.id = cp.subset_panel_id
                    INNER JOIN data_entry_type_columns detc ON dq.data_entry_type_column_id = detc.id
                    INNER JOIN data_entry_types det ON detc.data_entry_type_id = det.id
                    LEFT JOIN users us ON dq.user_id = us.id
                    WHERE
                        dq.processing_date IS NULL
                        AND su.id='{$subset_id}'");

$queued = Array();

while($row = mysql_fetch_assoc($res_data_queue)) {
    $queued["{$row['topps_card_id']}-{$row['card_panel_code']}-{$row['card_panel_side']}"][] = $row;
}

$res_anno = mysql_query("SELECT
                            anq.*,
                            u.username
                        FROM annotation_queue anq
                        INNER JOIN projects pr ON anq.project_code = pr.code
                        INNER JOIN components co ON pr.id = co.project_id
                        INNER JOIN subsets su ON co.id = su.component_id
                        INNER JOIN cards ca ON su.id = ca.subset_id
                                            AND ca.topps_card_id = anq.topps_card_id
                        LEFT JOIN users u ON anq.user_id = u.id
                        WHERE
                            anq.has_flowed='0'
                            AND su.id='{$subset_id}'");

while($row = mysql_fetch_assoc($res_anno)) {
    $row['column_name'] = 'Annotation';
    $row['changed_to'] = $row['annotation'];
    $row['entry_type_name'] = 'Annotation Module';
    $row['changed_from'] = '';
    $row['username'] = $row['username'];
    $queued["{$row['topps_card_id']}-{$row['card_panel_code']}-{$row['card_panel_side']}"][] = $row;
}

function cname_format($val) {
    $val = str_replace('_', ' ', $val);
    $val = ucwords($val);
    return $val;
}

if(isset($_REQUEST['csv'])) {
    makeCSV($queued, $res);
}

    function makeCSV($queued, $res) {

        $i = 0; $array = Array();
        $array[$i]["CPS"] = 'CPS';
        $array[$i]["Name"] = 'Name';
        $array[$i]["Locked?"] = 'Locked?';
        $array[$i]["Changed Info"] = 'Field Name';
        $array[$i]["New Value"] = 'New Value';
        $array[$i]["Previous Value"] = 'Previous Value';
        $array[$i]["Reason"] = 'Reason';
        $array[$i]["Modification Date"] = 'Modification Date';
        $array[$i]["User"] = 'User';
        $i++;

        while($row = mysql_fetch_assoc($res)) {
            foreach(Array('F', 'B') as $side) {
                $cps_str = "{$row['topps_card_id']}-{$row['panel_code']}-{$side}";
                $side_disp = ($side == 'F') ? 'front': 'back';

                if($row["production_lock_{$side_disp}"] == '1') {
                    $locked_desig = 'locked';
                } else {
                    $locked_desig = 'unlocked';
                }

                $array[$i]["CPS"] = $cps_str;
                $array[$i]["Name"] = $row['full_name'];
                $array[$i]["Locked?"] = $locked_desig;

                if(array_key_exists($cps_str, $queued)) {
                    foreach($queued[$cps_str] as $locked_data_row) {
                        $changed_to = json_decode($locked_data_row['changed_to'], true);
                        if($changed_to) {
                            foreach($changed_to as $ct) {
                                $array[$i]["CPS"] = $cps_str;
                                $array[$i]["Name"] = $row['full_name'];
                                $array[$i]["Locked?"] = $locked_desig;
                                $array[$i]["Changed Info"] = cname_format($locked_data_row['column_name']);
                                $array[$i]["New Value"] = $ct['changed_to'];
                                $array[$i]["Previous Value"] = $ct['changed_from'];
                                $array[$i]["Modification Date"] = date("m-d-Y g:i A", strtotime($locked_data_row['date_added']));
                                $array[$i]["User"] = $locked_data_row['username'];
                                $array[$i]["Reason"] = $locked_data_row['entry_type_name'];
                                $i++;
                            }
                        } else {
                            $array[$i]["CPS"] = $cps_str;
                            $array[$i]["Name"] = $row['full_name'];
                            $array[$i]["Locked?"] = $locked_desig;
                            $array[$i]["Changed Info"] = cname_format($locked_data_row['column_name']);
                            $array[$i]["New Value"] = $locked_data_row['changed_to'];
                            $array[$i]["Previous Value"] = $locked_data_row['changed_from'];
                            $array[$i]["Modification Date"] = date("m-d-Y g:i A", strtotime($locked_data_row['date_added']));
                            $array[$i]["User"] = $locked_data_row['username'];
                            $array[$i]["Reason"] = $locked_data_row['entry_type_name'];
                            $i++;
                        }
                    }
                }
            }
            $i++;
        }

        exportToFile($array);
    }

    function exportToFile($array) {

        $csvName = date("Ymd-gi");
        $file_str = "../ProofReviewCenter/exported_locks/PANEL-LOCKS-{$csvName}.csv";
        $fp = fopen($file_str, 'w');

        foreach ($array as $fields) {
            fputcsv($fp, $fields);
        }

        fclose($fp);

		header('Content-type: application/pdf');
		header("Content-Disposition: attachment; filename=\"{$file_str}\"");
        readfile($file_str);
        exit();
    }

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF :: Panel Locks</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.pack.js"></script>
		<script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>
        <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css" media="screen" />
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <style type="text/css">
            .lock_button {
                text-decoration: none;
            }
            .lock_button:hover {
                text-decoration: underline;
            }
            .panel-side {
                padding: 10px;
            }
            .cps-head {
                font-weight: 600;
            }
            .left15 {
                margin-left: 15px;
            }
            .locked-list {
                margin-top: 10px;
            }
            .locked-list tr td {
                padding: 4px;
            }
            .locked-list thead tr td {
                font-weight: 900;
                color: black;
                background-color: #c0c0c0;
            }
            .left25 {
                margin-left: 25px;
            }
            h3 {
                display: inline;
            }
            table {
                margin-bottom: 0px;
            }
        </style>
	</head>
<body>
<div id="contatiner">
    <?php include('../includes/header.php'); ?>
    <div id="content">
        <div id="main_content">
            <h3><?php echo "{$subset['project_code']} :: {$subset['name']}"; ?></h3>

            <select id="filter_side" class="left25">
                <option value="">Side</option>
                <option value="front">Front</option>
                <option value="back">Back</option>
            </select>

            <select id="filter_locked" class="left25">
                <option value="">Status</option>
                <option selected value="pending_data">Queued Data Updates</option>
                <option value="locked">Locked</option>
                <option value="unlocked">Unlocked</option>
            </select>

            <a href='panel_locker.php?csv=1&subset_id=<?php echo $subset_id; ?>' style='float: right; color: #067EBD'>CSV</a>
            <br/><br/>
            <?php
                $i = 0;
                while($row = mysql_fetch_assoc($res)) {
                    foreach(Array('F', 'B') as $side) {

                        $active_status = ($row['active'] == '0') ? "<span style='color: red; margin-left: 15px;'>INACTIVE</span>": '';
                        $cps_str = "{$row['topps_card_id']}-{$row['panel_code']}-{$side}";
                        $side_disp = ($side == 'F') ? 'front': 'back';
                        if($row["production_lock_{$side_disp}"] == '1') {
                            $locked_desig = 'locked';
                        } else {
                            $locked_desig = 'unlocked';
                        }

                        if(array_key_exists($cps_str, $queued)) {
                            $keys_exist = true;
                            $pending_data = 'pending_data';
                        } else {
                            $keys_exist = false;
                            $pending_data = '';
                        }

                        echo "<div id=\"{$cps_str}\" class=\"panel-side {$locked_desig} {$side_disp} {$pending_data}\">";
                            echo "<div class='cps-head'>";
                                echo "{$cps_str} $active_status";

                                if($current_user['is_rex_user']) {
                                    if($row["production_lock_{$side_disp}"] == '1') {
                                        echo "<a class='lock_button unlock_cps left15' id='locker_unlock_{$row['panel_id']}_{$side}' href=\"javascript:;\">Unlock</a> ";
                                    } else {
                                        echo "<a class='lock_button lock_cps left15' id='locker_lock_{$row['panel_id']}_{$side}' href=\"javascript:;\">Lock</a> ";
                                    }
                                }

                                echo "<span class='left15'>{$row['full_name']}</span>";
                            echo "</div>";

                            if($keys_exist) {
                                echo "<table class='locked-list left15'>";
                                    echo "<thead><tr><td>Field Name</td><td>New Value</td><td>Previous Value</td><td>Reason</td> <td>Modification Date</td> <td>User</td></tr></thead>";
                                    foreach($queued[$cps_str] as $locked_data_row) {
                                        // some of the locks are stored as json because of how images are handled
                                        // if json use it, else just treat it like a string
                                        $changed_to = json_decode($locked_data_row['changed_to'], true);
                                        $locked_data_row['date_added'] = date("m-d-Y g:i A", strtotime($locked_data_row['date_added']));
                                            $locked_data_row['entry_type_name'] = ($locked_data_row['entry_type_name'] == 'Subject List' || $locked_data_row['entry_type_name'] == 'Online Subject List') ? $locked_data_row['entry_type_name'] . ' Update': $locked_data_row['entry_type_name'];
                                            if($changed_to && is_array($changed_to)) {
                                                foreach($changed_to as $ct) {
                                                    echo "<tr><td>" . cname_format($locked_data_row['column_name']) . "</td> <td>{$ct['changed_to']}</td> <td>{$ct['changed_from']}</td> <td>{$locked_data_row['entry_type_name']}</td> <td>{$locked_data_row['date_added']}</td> <td>{$locked_data_row['username']}</td></tr>";
                                                }
                                            } else {
                                                $changed_to = $locked_data_row['changed_to'];
                                                echo "<tr><td>" . cname_format($locked_data_row['column_name']) . "</td> <td>{$changed_to}</td> <td>{$locked_data_row['changed_from']}</td> <td>{$locked_data_row['entry_type_name']}</td><td>{$locked_data_row['date_added']}</td><td>{$locked_data_row['username']}</td></tr>";
                                            }
                                    }
                                echo "</table>";
                            }
                        echo "</div>";
                    }
                    $i++;
                }
            ?>
        </div>
    </div>
<script type="text/javascript ">
    (function(){
        var side = '';
        var locker = 'pending_data';

        filter();

        function filter() {
            $('.panel-side').each(function() {
                $(this).show();

                if(side && !$(this).hasClass(side)) {
                    $(this).hide();
                }

                if(locker && !$(this).hasClass(locker)) {
                    $(this).hide();
                }
            });
        }

        $('#filter_side').change(function() {
            side = $(this).val();
            filter();
        });

        $('#filter_locked').change(function() {
            locker = $(this).val();
            filter();
        });

        $('.lock_cps').live('click', function() {
            var idarr = $(this).attr('id').split('_');
            var panel_id = idarr[2];
            var side = idarr[3];
            send_locker_req(panel_id, side, 'lock_id');
            $(this).removeClass('lock_cps');
            $(this).addClass('unlock_cps');
            $(this).text('Unlock');
        });

        $('.unlock_cps').live('click', function() {
            var idarr = $(this).attr('id').split('_');
            var panel_id = idarr[2];
            var side = idarr[3];
            send_locker_req(panel_id, side, 'unlock_id');
            $(this).removeClass('unlock_cps');
            $(this).addClass('lock_cps');
            $(this).text('Lock');
        });

        function send_locker_req(panel_id, side, locker) {
            var req_str = 'locker=1&'+locker+'='+panel_id+'&side='+side;
            $.ajax({
                type: "POST",
                url: "class.ProductionLocks.php",
                data: req_str,
                dataType: "text",
                success: function(data) {
                    console.log(data);
                }
             });
        }

        if(window.location.hash) {
            if(window.location.hash && $(''+window.location.hash+'').length == 0) {
                var splt = window.location.hash.split("-");
                if(splt[2] == 'F') {
                    splt[2] = 'B';
                } else {
                    splt[2] = 'F';
                }
                window.location.hash = splt.join('-');
            }
        }
    }())
</script>
<?php include('../includes/footer.php'); ?>