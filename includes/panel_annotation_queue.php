<?php

require_once('../login/loginChecker.php');
require_once('class.ProductionLocks.php');
require_once('class.ProofSets.php');
require_once('../ProofReviewCenter/class.CardPanelSide.php');
require_once('../ProofReviewCenter/class.MiscProof.php');

$proofSetsTable = new ProofSets();

$subset_id = mysql_real_escape_string($_REQUEST['subset_id']);
$sub_res = mysql_query("SELECT su.*, pr.code AS project_code, pr.id AS project_id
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

$query = "SELECT
            cp.id AS panel_id,
            sp.panel_code,
            ca.topps_card_id,
            su.name AS subset_name,
            cp.production_lock_back,
            ca.active,
            cp.production_lock_front,
            CONCAT(cs.first_name, ' ', cs.last_name) AS full_name,
            cp.board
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
          WHERE su.id='{$subset_id}'
          ORDER BY ca.topps_card_id ASC, sp.panel_code ASC";
$res = mysql_query($query);

$queued = Array();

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

    if(empty($row['username']))
        $row['username'] = 'System';
    else
        $row['username'] = $row['username'];

    $queued["{$row['topps_card_id']}-{$row['card_panel_code']}-{$row['card_panel_side']}"][] = $row;
}

function cname_format($val) {
    $val = str_replace('_', ' ', $val);
    $val = ucwords($val);
    return $val;
}

if(isset($_REQUEST['create_instant'])) {
    require_once('../includes/class.ProofSets.php');
    create_instant_ps_from_anno_queue($_REQUEST['create_instant'], $subset_id, $current_user);
}

function create_instant_ps_from_anno_queue($str, $subset_id, $current_user) {
    $arr = explode('-', $str);
    $row = array('project_code' => $arr[0], 'topps_card_id' => $arr[1], 'card_panel_code' => $arr[2], 'card_panel_side' => $arr[3]);
    $proofSetsTable = new ProofSets();
    $res_a = mysql_query("SELECT * FROM annotation_queue
                          WHERE
                            project_code='{$row['project_code']}'
                            AND topps_card_id='{$row['topps_card_id']}'
                            AND card_panel_code='{$row['card_panel_code']}'
                            AND card_panel_side='{$row['card_panel_side']}'
                            AND has_flowed=0");

    $proofed_by = $proofSetsTable->get_proofed_by(array('project_code' => $row['project_code'], 'topps_card_id' => $row['topps_card_id'],
                                                        'card_panel_code' => $row['card_panel_code'], 'card_panel_side' => $row['card_panel_side']));

    $proof_ver = $proofSetsTable->get_latest_proof_version_for_group($row['project_code'], $row['card_panel_code'], $row['card_panel_side'],
                        $proofed_by['by'], $proofed_by['ident']);

    $robot_round_letter = $proofSetsTable->get_next_robot_letter_for_group($row['project_code'], $row['card_panel_code'], $row['card_panel_side'],
                        $proofed_by['by'], $proofed_by['ident']);

    $cps_version = $proofSetsTable->get_latest_cps_version($row, $proofed_by);

    $proof_set_type = ($proofed_by['by'] == 'board') ? '2': '1';
    $cp_side_display = ($row['card_panel_side'] == 'F' || $row['card_panel_side'] == 'FR') ? 'FR': 'BK';


    $ident_disp_no_sp = str_replace(' ', '_', $proofed_by['ident_disp']);
    $unq_fn_grp = "{$row['project_code']}_{$ident_disp_no_sp}_{$cp_side_display}_R{$proof_ver}{$robot_round_letter}.pdf";

    $queued_robot_proof_sets = array();
    $queued_robot_proof_sets[$unq_fn_grp]['proof_version'] = $proof_ver;
    $queued_robot_proof_sets[$unq_fn_grp]['proof_set_type'] = $proof_set_type;
    $queued_robot_proof_sets[$unq_fn_grp]['robot_round_letter'] = $robot_round_letter;
    $unq_cps_str = "{$row['topps_card_id']}_{$row['card_panel_code']}_{$row['card_panel_side']}";
    $queued_robot_proof_sets[$unq_fn_grp]['pages'][$unq_cps_str]['cps_version'] = $cps_version;
    $queued_robot_proof_sets[$unq_fn_grp]['pages'][$unq_cps_str]['project_code'] = $row['project_code'];
    $queued_robot_proof_sets[$unq_fn_grp]['pages'][$unq_cps_str]['topps_card_id'] = $row['topps_card_id'];
    $queued_robot_proof_sets[$unq_fn_grp]['pages'][$unq_cps_str]['card_panel_code'] = $row['card_panel_code'];
    $queued_robot_proof_sets[$unq_fn_grp]['pages'][$unq_cps_str]['card_panel_side'] = $row['card_panel_side'];
    $queued_robot_proof_sets[$unq_fn_grp]['pages'][$unq_cps_str]['status_to_change_to'] = 'R';

    while($row_a = mysql_fetch_assoc($res_a)) {
        $queued_robot_proof_sets[$unq_fn_grp]['pages'][$unq_cps_str]['annotations'][] = $row_a['annotation'];
        $user_id = $row_a['user_id'];
        mysql_query("UPDATE annotation_queue SET has_flowed=1, flowed_by_user_id={$current_user['id']}, flowed_date=NOW() WHERE id={$row_a['id']}");
    }

    $proofSetsTable->robot_proof_sets($queued_robot_proof_sets, $user_id);
    header("Location: panel_annotation_queue.php?subset_id={$subset_id}");
}

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF :: Annotation Queue</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.pack.js"></script>
		<script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>
        <script type="text/javascript" src="../script/json2.js"></script>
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
            .menu_item {
                text-decoration: none;
                color: #2D9AD3;
            }
            .menu_item:hover {
                text-decoration: underline;
            }
            h3 a { color: #2D9AD3; }
            h3 a:hover { text-decoration: none; }
            .flow_anno_to_last_impo, .board_disp { margin-left: 10px !important; }
            .flow_anno_to_last_impo:hover { cursor: pointer; }
            .STET { opacity: .3; }
            .view_licensor { margin-left: 10px; }
            .disp_status { margin-left: 10px; margin-right: 10px; }
            .show_open_annotations { color: #2D9AD3; }
            .show_open_annotations:hover { cursor: pointer; text-decoration: underline; }
            .popup_cps_disp { font-weight: 900; margin-bottom: 10px; }
        </style>
	</head>
<body>
<div id="contatiner">
    <?php include('../includes/header.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <h3><?php echo "<a title='Project Details' href='../Dashboard/DashProjectDetails.php?projectId={$subset['project_id']}'>{$subset['project_code']}</a> :: <a title='Subset Details' href='../Dashboard/DashSubsetDetails.php?subsetId={$subset['id']}'>{$subset['name']}"; ?></a></h3>

            <select id="filter_side" class="left25">
                <option value="">Side</option>
                <option value="front">Front</option>
                <option value="back">Back</option>
            </select>

            <img style='display: none' src='../images/spinner.gif' id='loading_spinner'/>

            <div style="margin-left: 15px; float: right;">
                <a class='menu_item' href='javascript:;' id='instant_checked'>Create Instant PS From Selected</a> <br/>
                <?php if($User['id'] == 24 || $User['id'] == 12) { ?>
                <a class='menu_item' href='javascript:;' id='anno_checked'>Delete Selected Annotations</a> <br/>
                <?php } ?>
                <a class='menu_item' href='javascript:;' id='stet_checked'>STET Selected Annotations</a> <br/>
            </div>

            <div style="margin-right: 30px; float: right;">
                <a class='menu_item' href='javascript:;' id='select_all_instant'>Select All Cards</a> <br/>
                <a class='menu_item' href='javascript:;' id='select_all_anno'>Select All Annotations</a> <br/>
            </div>

            <br/><br/>
            <?php
                $i = 0;
                while($row = mysql_fetch_assoc($res)) {
                    foreach(Array('F', 'B') as $side) {
                        $cps_str = "{$row['topps_card_id']}-{$row['panel_code']}-{$side}";
                        $licensor_eye = '';
                        $side_disp = ($side == 'F') ? 'front': 'back';
                        $active_status = ($row['active'] == '0') ? "<span style='color: red; margin-left: 15px;'>INACTIVE</span>": '';
                        $last_cps_proof_page = $proofSetsTable->get_latest_cps(array('project_code' => $subset['project_code'],
                                                                                     'topps_card_id' => $row['topps_card_id'],
                                                                                     'card_panel_code' => $row['panel_code'],
                                                                                     'card_panel_side' => $side));

                        if(!empty($last_cps_proof_page['imposition_id'])) {
                            $flow_to_impo_link = "<img src='../images/grid2.png' title='Send annotations to last imposition' class='flow_anno_to_last_impo' id='impops_{$cps_str}_{$last_cps_proof_page['proof_set_id']}'/>";
                        } else {
                            $flow_to_impo_link = "";
                        }

                        if(array_key_exists($cps_str, $queued)) {
                            $keys_exist = true;
                            $pending_data = 'pending_data';
                            //<a style='margin-left: 15px;' href='panel_annotation_queue.php?subset_id={$subset_id}&create_instant={$subset['project_code']}-{$cps_str}'>Instant Proofset</a>
                            $res_panel_id = mysql_query("SELECT id FROM proof_set_pages WHERE card_panel_id={$row['panel_id']} AND card_panel_side='{$side}' AND is_blank=0");
                            if($row['active'] == '0')
                                $create_instant = "";
                            else if(mysql_num_rows($res_panel_id))
                                $create_instant = "<input type='checkbox' checked='checked' class='create_instant_chk'/>";
                            else
                                $create_instant = "NEVER PROOFED";
                        } else {
                            $keys_exist = false;
                            $pending_data = '';
                            $create_instant = '';
                        }

                        if(!empty($row['board'])) {
                            $res_alias = mysql_query("SELECT alias FROM board_status WHERE project_id={$subset['project_id']} AND board={$row['board']} AND alias IS NOT NULL");
                            $alias_r = mysql_fetch_assoc($res_alias);
                            if($alias_r && !empty($alias_r['alias'])) {
                                $board_disp = "{$alias_r['alias']} (Board {$row['board']})";
                            } else {
                                $board_disp = "Board {$row['board']}";
                            }
                            $annoCenterLink = "../ProofReviewCenter/AnnotationCenter.php?preload=1&project_id={$subset['project_id']}&component_id={$subset['component_id']}&group_type=board&group_type_unique={$row['board']}";
                            $board_str = "<span class='board_disp'><a href='{$annoCenterLink}' target='_blank'>{$board_disp}</a></span>";
                        } else {
                            $board_str = "";
                        }

                        $cps_ = CardPanelSide::get_card_panel_side($row['panel_id'], $side);

                        echo "<div id=\"{$cps_str}\" class=\"panel-side {$side_disp} {$pending_data}\">";
                            echo "<div class='cps-head'>";

                                if($pending_data) {
                                    if($cps_) {
                                        $cpDispLic = ($cps_->card_panel_code == 'A') ? '' : $cps_->card_panel_code;
                                        $sideTwo = ($side == 'F') ? 'FR' : 'BK';
                                        $licensor_eye = "<a class=\"view_licensor\" href=\"../Dashboard/ShowLicensor.php?name={$subset['project_code']}_{$cps_->topps_card_id}{$cpDispLic}_{$sideTwo}\"><img title=\"View licensor\" width=\"12\" height=\"12\" src=\"../images/eye2.png\"></a>";
                                    }
                                }
                                if($cps_->status == 'R') {
                                    $status_title = 'View open annotations';
                                    $status_class = 'show_open_annotations';
                                } else {
                                    $status_title = 'Current CF status';
                                    $status_class = '';
                                }

                                echo "{$cps_str} {$licensor_eye} <span id='cpsinfoshow_{$cps_->card_panel_id}_{$cps_->card_panel_side}' title='{$status_title}' class='disp_status {$status_class}'>{$cps_->status_str}</span> {$active_status} {$create_instant} {$board_str}";

                                echo "<span class='left15'>{$row['full_name']}</span> {$flow_to_impo_link}";
                            echo "</div>";

                            if($keys_exist) {
                                echo "<table class='locked-list left15'>";
                                    echo "<thead><tr><td></td><td>Field Name</td><td>New Value</td><td>Previous Value</td><td>Reason</td> <td>Modification Date</td> <td>User</td> </tr></thead>";
                                    foreach($queued[$cps_str] as $locked_data_row) {
                                        // some of the locks are stored as json because of how images are handled
                                        // if json use it, else just treat it like a string
                                        $changed_to = json_decode($locked_data_row['changed_to'], true);
                                        $locked_data_row['date_added'] = date("m-d-Y g:i A", strtotime($locked_data_row['date_added']));
                                            $locked_data_row['entry_type_name'] = ($locked_data_row['entry_type_name'] == 'Subject List' || $locked_data_row['entry_type_name'] == 'Online Subject List') ? $locked_data_row['entry_type_name'] . ' Update': $locked_data_row['entry_type_name'];
                                            $anno_sel_chk = "<input class='anno_sel_checkbox' type='checkbox' id='annoqid_{$locked_data_row['id']}'/>";
                                            $row_classes = "";
                                            $stetted_notifier = "";

                                            if(!empty($locked_data_row['is_stetted'])) {
                                                $row_classes .= " STET";
                                                $stetted_notifier = " <b>STETTED</b>";
                                            }

                                            if($changed_to && is_array($changed_to)) {
                                                foreach($changed_to as $ct) {
                                                    echo "<tr class='{$row_classes}'><td>{$anno_sel_chk}</td><td>" . cname_format($locked_data_row['column_name']) . "</td> <td>{$ct['changed_to']}{$stetted_notifier}</td> <td>{$ct['changed_from']}</td> <td>{$locked_data_row['entry_type_name']}</td> <td>{$locked_data_row['date_added']}</td> <td>{$locked_data_row['username']}</td></tr>";
                                                }
                                            } else {
                                                $changed_to = $locked_data_row['changed_to'];
                                                echo "<tr class='{$row_classes}'><td>{$anno_sel_chk}</td><td>" . cname_format($locked_data_row['column_name']) . "</td> <td>{$changed_to}{$stetted_notifier}</td> <td>{$locked_data_row['changed_from']}</td> <td>{$locked_data_row['entry_type_name']}</td><td>{$locked_data_row['date_added']}</td><td>{$locked_data_row['username']}</td></tr>";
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
        var project_code = '<?php echo "{$subset['project_code']}"; ?>';
        var subset_id = '<?php echo "{$subset['id']}"; ?>';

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

        function hide_options() {
            $('#anno_checked').hide();
            $('#instant_checked').hide();
            $('#loading_spinner').show();
            $('#stet_checked').hide();
        }

        function show_options() {
            $('#anno_checked').show();
            $('#instant_checked').show();
            $('#stet_checked').show();
            $('#loading_spinner').hide();
        }

        $('#filter_side').change(function() {
            side = $(this).val();
            filter();
        });

        $('#select_all_instant').click(function() {
             $('.create_instant_chk:visible').each(function() {
                $(this).attr('checked', true);
             });
        });

        $('#select_all_anno').click(function() {
             $('.anno_sel_checkbox:visible').each(function() {
                $(this).attr('checked', true);
             });
        });

        $("#instant_checked").click(function() {
            hide_options();

            var checked = $('.create_instant_chk:checked:visible');

            if(!$(checked).length) {
                alert('Error: No card panel sides selected');
                show_options();
                return;
            }

            var cps_arr = [];

            $(checked).each(function() {
                var cps_arr_ = $(this).parent().parent().attr('id').split('-');
                cps_arr.push({'project_code': project_code,
                              'topps_card_id': cps_arr_[0],
                              'card_panel_code': cps_arr_[1],
                              'card_panel_side': cps_arr_[2],
                              'subset_id': subset_id});
            });

            var query_str = JSON.stringify(cps_arr);

            $.ajax({
                type: "POST",
                url: "../ProofReviewCenter/class.MiscProof.php",
                data: "create_robot_from_cps_list="+query_str,
                dataType: "text",
                success: function(data) {
                    window.location = window.location;
                }
            });
        });

        $("#stet_checked").click(function() {
            hide_options();

            var checked = $('.anno_sel_checkbox:checked:visible');

            if(!$(checked).length) {
                alert('Error: No annotations selected');
                show_options();
                return;
            }

            var anno_q_id_arr = [];

            $(checked).each(function() {
                anno_q_id_arr.push($(this).attr('id').split('_').pop());
            });

            var query_str = JSON.stringify(anno_q_id_arr);

            $.ajax({
                type: "POST",
                url: "../ProofReviewCenter/class.MiscProof.php",
                data: "stet_annos_in_queue="+query_str+'&user_id=<?php echo $User->id; ?>',
                dataType: "text",
                success: function(data) {
                    window.location = window.location;
                }
            });
        });

        $('.flow_anno_to_last_impo').live('click', function() {
            var cps_str_arr = $(this).parent().parent().attr('id').split('-');
            var topps_card_id = cps_str_arr[0];
            var card_panel_code = cps_str_arr[1];
            var card_panel_side = cps_str_arr[2];
            var proof_set_id = $(this).attr('id').split('_').pop();
            var that = this;

            $.ajax({
                type: "POST",
                url: "../ProofReviewCenter/class.MiscProof.php",
                data: "flow_anno_to_last_impo=1&project_code="+project_code+"&proof_set_id="+proof_set_id+"&topps_card_id="+topps_card_id+"&card_panel_code="+card_panel_code+"&card_panel_side="+card_panel_side,
                dataType: "json",
                success: function(data) {
                    $(that).parent().parent().fadeOut(function() {
                        $(this).remove();
                    });
                }
            });
        });

        $("#anno_checked").click(function() {
            hide_options();

            var checked = $('.anno_sel_checkbox:checked:visible');

            if(!$(checked).length) {
                alert('Error: No annotations selected');
                return;
            }

            var anno_arr = [];

            $(checked).each(function() {
                var anno_id = $(this).attr('id').split('_').pop();
                anno_arr.push(anno_id);
            });

            var query_str = JSON.stringify(anno_arr);

            $.ajax({
                type: "POST",
                url: "../ProofReviewCenter/class.MiscProof.php",
                data: "delete_annotations_from_queue="+query_str,
                dataType: "text",
                success: function(data) {
                    window.location = window.location;
                }
            });
        });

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
    }());

    $(".show_open_annotations").live('click', function() {
        var that = $(this);
        if(that.text() != 'Rejected') return;

        var info_arr = that.attr('id').split('_');

        var card_panel_side = info_arr.pop();
        var card_panel_id = info_arr.pop();
        var cps_display_str = that.parent().parent().attr('id');

        $.ajax({
            type: "POST",
            url: "../ProofReviewCenter/class.MiscProof.php",
            data: "get_annotations_for_cps=1&card_panel_id="+card_panel_id+"&card_panel_side="+card_panel_side,
            dataType: "json",
            success: function(cps) {
                if(cps.has_open_annotations) {

                    var popup_html = $('<div/>');
                    var ul_html = $('<ul/>');
                    popup_html.append('<div class="popup_cps_disp">'+cps_display_str+'</div>');

                    $.each(cps.annotations, function() {
                        if(this.status == 'open') {
                            ul_html.append('<li>'+this.annotation_with_details+'</li>');
                        }
                    });

                    popup_html.append(ul_html);

                    $.fancybox(
                        popup_html.html(),
                        {
                            'autoDimensions'	: false,
                            'width'         	: 500,
                            'height'        	: 150
                        }
                    );
                } else {
                    alert('Error. Cannot load annotations for CPS.');
                }
            }
        });
    });
</script>
<script src="../script/view_licensor_popup.js"></script>
<?php include('../includes/footer.php'); ?>