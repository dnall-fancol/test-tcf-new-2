<?php

require_once('../login/loginChecker.php');
require_once('class.ProductionLocks.php');
require_once('class.Projects.php');

$user_res = mysql_query("select * from users where id='{$_SESSION['Login']['UserID']}'");
$current_user = mysql_fetch_assoc($user_res);

if(stripos($current_user['company'], 'rex') !== false) {
    $current_user['is_rex_user'] = true;
} else {
    $current_user['is_rex_user'] = false;
}

$projectsTable = new Projects();
$projects = $projectsTable->fetchActive('code');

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
            .proj {
                margin: 30px 0px;
            }
            .proj-head {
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
            a {
                color: #067EBD;
                text-decoration: none;
            }
            a:hover {
                border-bottom: 1px solid #067EBD;
            }
            .Some_Locked {
                color: #c0d506;
            }
            .None_Locked {
                color: green;
            }
            .All_Locked {
                color: red;
            }
        </style>
	</head>
<body>
<div id="contatiner">
    <?php include('../includes/header.php'); ?>
    <div id="content">
        <div id="main_content">
        <select id="filter_project">
            <option value="">Project</option>
        <?php
            foreach($projects as $project) {
                echo "<option value=\"{$project['id']}\">{$project['code']}</option>";
            }
        ?>
        </select>
        <select id="filter_locker">
            <option value="">Lock Filter</option>
            <option value="with_locks">With Locks</option>
            <option value="without_locks">Without Locks</option>
        </select>
        <?php
            foreach($projects as $project) {
                $prod_lock_info = ProductionLocks::get_project_lock_info($project['id']);
                if(count($prod_lock_info) == 0 ) { continue; }
                echo "<div class='proj' id='proj_{$project['id']}'>";
                    echo "<div class='proj-head'>";
                        echo "<h4>{$project['code']}</h4>";
                    echo "</div>";
                    echo "<table>";
                    echo "<thead>";
                        echo "<tr>
                            <th>Subset</th>
                            <th width='160'>FR Lock Status</th>
                            <th width='160'>BK Lock Status</th>
                        </tr>";
                    echo "</thead>";
                    echo "<tbody>";
                    foreach($prod_lock_info as $sub_id => $sub) {

                        if($sub['has_locks']) {
                            $has_locks = 'has_locks';
                        } else {
                            $has_locks = '';
                        }

                        echo "<tr class='subset {$has_locks}' id='subset_{$sub_id}'>";
                            echo "<td><a alt='View Lock Details' title='View Lock Details' href='panel_locker.php?subset_id={$sub_id}'>{$sub['info']['name']}</a></td>";
                            echo "<td width='160'><span class='status_F {$sub['front_status_disp']}'>{$sub['front_status']}</span> ";
                                if($sub['info']['has_multiple_panels']) {
                                    foreach($sub['info']['panels'] as $pan_code) {
                                        echo "<br/><a href='javascript:;' id='panel_{$sub_id}_{$pan_code}_F_lock' class='lock_panel_fr'>Lock {$pan_code}</a>
                                              <a href='javascript:;'  id='panel_{$sub_id}_{$pan_code}_F_unlock' class='unlock_panel_fr'>Unlock {$pan_code}</a>";
                                    }

                                    echo "<br/><a href='javascript:;' class='lock_all_fr'>Lock All</a>
                                          <a href='javascript:;' class='unlock_all_fr'>Unlock All</a>";
                                } else {
                                    echo "<a href='javascript:;' class='lock_all_fr'>Lock</a>
                                          <a href='javascript:;' class='unlock_all_fr'>Unlock</a>";
                                }
                            echo "</td>";
                            echo "<td width='160'><span class='status_B {$sub['back_status_disp']}'>{$sub['back_status']}</span> ";
                                if($sub['info']['has_multiple_panels']) {
                                    foreach($sub['info']['panels'] as $pan_code) {
                                        echo "<br/><a href='javascript:;' id='panel_{$sub_id}_{$pan_code}_b_lock' class='lock_panel_bk'>Lock {$pan_code}</a>
                                              <a href='javascript:;' id='panel_{$sub_id}_{$pan_code}_b_unlock'  class='unlock_panel_bk'>Unlock {$pan_code}</a>";
                                    }
                                    echo "<br/><a href='javascript:;' class='lock_all_bk'>Lock All</a>
                                          <a href='javascript:;' class='unlock_all_bk'>Unlock All</a>";
                                } else {
                                    echo "<a href='javascript:;' class='lock_all_bk'>Lock</a>
                                          <a href='javascript:;' class='unlock_all_bk'>Unlock</a>";
                                }
                            echo "</td>";
                        echo "</tr>";
                    }
                    echo "</tbody>";
                    echo "</table>";
                echo "</div>";
            }
        ?>
        </div>
    </div>
<script type="text/javascript">
    (function(){
        var locker = '', proj_in_arr, proj_in, filtered_proj_id = '';

        $('#filter_project').change(function() {
            filtered_proj_id = $(this).val();
            filter();
        });

        $('#filter_locker').change(function() {
            locker = $(this).val();
            filter();
        });

        function filter() {
            $('.proj').each(function() {
                $(this).show();
                if(filtered_proj_id != '') {
                    proj_in_arr = $(this).attr('id').split('_');
                    proj_in = proj_in_arr[1]
                    if(proj_in != filtered_proj_id) {
                       $(this).hide();
                    }
                }

                $(this).find('.subset').each(function() {
                    $(this).show();
                    if(locker != '') {
                        if(locker == 'with_locks') {
                            if(!$(this).hasClass('has_locks')) {
                                $(this).hide();
                            }
                        } else if(locker == 'without_locks') {
                            if($(this).hasClass('has_locks')) {
                                $(this).hide();
                            }
                        }
                    }
                });

                if($(this).find('.subset:visible').length == 0) {
                    $(this).hide();
                }
            });
        }

        $('.lock_panel_fr').live('click', function() {
            var spec_panel_code = get_pan_code_from_id($(this).attr('id'));
            var subarr = $(this).parent().parent().attr('id').split('_');
            var subset = subarr[1];
            $(this).parent().parent().addClass('has_locks');
            subset_level_locker(subset, 'F', '1', spec_panel_code);
        });

        $('.lock_panel_bk').live('click', function() {
            var spec_panel_code = get_pan_code_from_id($(this).attr('id'));
            var subarr = $(this).parent().parent().attr('id').split('_');
            var subset = subarr[1];
            $(this).parent().parent().addClass('has_locks');
            subset_level_locker(subset, 'B', '1', spec_panel_code);
        });

        $('.unlock_panel_fr').live('click', function() {
            var spec_panel_code = get_pan_code_from_id($(this).attr('id'));
            var subarr = $(this).parent().parent().attr('id').split('_');
            var subset = subarr[1];
            $(this).parent().parent().removeClass('has_locks');
            subset_level_locker(subset, 'F', '0', spec_panel_code);
        });

        $('.unlock_panel_bk').live('click', function() {
            var spec_panel_code = get_pan_code_from_id($(this).attr('id'));
            var subarr = $(this).parent().parent().attr('id').split('_');
            var subset = subarr[1];
            $(this).parent().parent().removeClass('has_locks');
            subset_level_locker(subset, 'B', '0', spec_panel_code);
        });

        function get_pan_code_from_id(str) {
            var arr = str.split('_');
            return arr[2];
        }

        $('.lock_all_fr').live('click', function() {
            var subarr = $(this).parent().parent().attr('id').split('_');
            var subset = subarr[1];
            $(this).parent().parent().addClass('has_locks');
            subset_level_locker(subset, 'F', '1', false);
        });

        $('.lock_all_bk').live('click', function() {
            var subarr = $(this).parent().parent().attr('id').split('_');
            var subset = subarr[1];
            $(this).parent().parent().addClass('has_locks');
            subset_level_locker(subset, 'B', '1', false);
        });

        $('.unlock_all_fr').live('click', function() {
            var subarr = $(this).parent().parent().attr('id').split('_');
            var subset = subarr[1];
            $(this).parent().parent().removeClass('has_locks');
            subset_level_locker(subset, 'F', '0', false);
        });

        $('.unlock_all_bk').live('click', function() {
            var subarr = $(this).parent().parent().attr('id').split('_');
            var subset = subarr[1];
            $(this).parent().parent().removeClass('has_locks');
            subset_level_locker(subset, 'B', '0', false);
        });

        function subset_level_locker(subset_id, side, lock_type_int, spec_panel_code) {
            var req_str = 'lock_all_in_subset='+subset_id+'&lock_type_int='+lock_type_int+'&side='+side;
            if(spec_panel_code) {
                req_str = req_str+"&specific_panel_code="+spec_panel_code;
            }
            $.ajax({
                type: "POST",
                url: "class.ProductionLocks.php",
                data: req_str,
                dataType: "json",
                success: function(data) {
                    //console.log(data);
                    if(spec_panel_code) {
                        if(side == 'F') {
                            var side_disp = 'front_status';
                            var side_disp_sp = 'front_status_disp';
                        } else {
                            var side_disp = 'back_status';
                            var side_disp_sp = 'back_status_disp';
                        }
                        $('#subset_'+subset_id).find('.status_'+side).replaceWith("<span class='status_"+side+" "+data[subset_id][side_disp_sp]+"'>"+data[subset_id][side_disp]+"</span>");
                    } else {
                        if(lock_type_int == 1) {
                            $('#subset_'+subset_id).find('.status_'+side).replaceWith("<span class='status_"+side+" All_Locked'>All Locked</span>");
                        } else {
                            $('#subset_'+subset_id).find('.status_'+side).replaceWith("<span class='status_"+side+" None_Locked'>None Locked</span>");
                        }
                    }
                }
             });
        }
    }())
</script>
<?php include('../includes/footer.php'); ?>