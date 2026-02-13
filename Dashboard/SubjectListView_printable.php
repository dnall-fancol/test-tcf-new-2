<?php
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');
require_once('../login/loginChecker.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.Components.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.SubjectLists.php');
require_once('../includes/class.ColumnAliasMapping.php');
require_once('../includes/class.SubsetPanelOptions.php');
require_once('../includes/class.CardPanelOptions.php');
require_once('../includes/class.CardPanelOptionGetters.php');

$show_by = 'subset';

if(isset($_GET['project_id']) && !empty($_GET['project_id'])
    && isset($_GET['board']) && !empty($_GET['board'])) {
    $project_id = $_GET['project_id'];
    $board = $_GET['board'];
    $show_by = 'board';
}

$projectsTable = new Projects();
$subsetsTable = new Subsets();
$componentsTable = new Components();
$subjectListsTable = new SubjectLists();

$subsetPanelOptionsClass = new SubsetPanelOptions();
$cardPanelOptionLists = new CardPanelOptionLists();

if($show_by == 'subset') {
    $subsetRow = $subsetsTable->fetchById($_GET['subsetId']);
    $componentRow = $componentsTable->fetchById($subsetRow['component_id']);
    $column_maps = ColumnAliasMapping::fetch_all_maps_by_group_ident('subset', $_GET['subsetId']);
    $projectId = $projectsTable->getProjectIdBySubsetid($_GET['subsetId']);
    $required_columns_options = $subsetPanelOptionsClass->getColumnsForOSLE($subsetRow['id']);
} else {
    $projectId = $project_id;
    $required_columns_options = null;

    if($show_by == 'board')
        $column_maps = ColumnAliasMapping::fetch_all_maps_by_group_ident('board', $project_id . '_' . $board);
}

$projectRow = $projectsTable->fetchById($projectId);
$is_multi = false;

$has_an_alias = false;
$board_sort = '';

if(isset($_GET['sort_by_board']) && !empty($_GET['sort_by_board']))
    $board_sort = ' cp.board ASC,';

$to_select = "ca.topps_card_id,
                sp.panel_code,
                cs.subject_number AS `Sub`,
                cs.plate_number AS `Plate`,
                cs.card_number,
                cs.first_name,
                cs.last_name,
                cs.team,
                cs.position,
                su.name AS 'Subset Name',
                cs.card_title,
                cs.form,
                cp.orientation,
                ca.active AS inactive,
                cp.board,
                cs.legal,
                cs.rex_var_1,
                cs.rex_var_2,
                cs.rex_var_3,
                cs.rex_var_4,
                cs.rex_var_5,
                cs.rex_var_6,
                cs.rex_var_7,
                cs.rex_var_8,
                cs.rex_var_9,
                cs.rex_var_10,
                cs.rex_var_11,
                cs.rex_var_12,
                cs.rex_var_13,
                cs.rex_var_14,
                cs.rex_var_15,
                cs.rex_var_16,
                cs.rex_var_17,
                cs.rex_var_18,
                cs.rex_var_19,
                cs.rex_var_20,
                cs.rex_var_21,
                cs.rex_var_22,
                cs.rex_var_23,
                cs.rex_var_24,
                cs.rex_var_25,
                cs.alternate,
                cs.exclude_from_checklist,
                cs.pickup_image_front,
                cs.pickup_image_back,
                cs.pickup_variable_front,
                cs.pickup_variable_back,
                cs.pickup_card_front,
                cs.pickup_card_back,
                cs.do_not_compose,
                cs.total_card_quantity,
                cs.sell_sheet_image,
                cs.box_image,
                cs.id AS card_subject_id,
                oh.column_name AS locked_column_name,
                oh.changed_to AS locked_column_changed_to,
                cp.logo_position_front,
                cp.logo_position_back,
                cp.frame_override_front,
                cp.frame_override_back";

if($show_by == 'subset') {
    $extra_join = '';
    $where = "su.id={$subsetRow['id']}";
} else {
    $where = "co.project_id={$projectId}
              AND cp.board={$board}";
    $extra_join = "INNER JOIN components co ON su.component_id = co.id";
}
mysql_set_charset('utf8');

$getSubjectsRes = mysql_query("
					SELECT
					    {$to_select}
					FROM subsets su
					INNER JOIN cards ca ON su.id = ca.subset_id
					INNER JOIN card_panels cp ON ca.id = cp.card_id
					INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
					INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
					{$extra_join}
					LEFT JOIN osle_history oh ON cs.id = oh.subject_id
									          AND oh.sync_date IS NULL
					WHERE
					    {$where}
                    ORDER BY ca.active DESC,{$board_sort} su.name, ca.topps_card_id, sp.panel_code, cs.subject_number, cs.plate_number");

$to_print_out = array();
$has_values = array();
$active_cards_total_arr = array();

$panel_all_default = true;
$subject_all_default = true;
$plate_all_default = true;
$orientation_all_default = true;
$subsets_in_request = array();

while($subject = mysql_fetch_assoc($getSubjectsRes)) {
    $subsets_in_request[$subject['Subset Name']] = true;

    if(empty($subject['inactive']))
        $subject['inactive'] = 'X';

    if($subject['inactive'] == 1){
        $active_cards_total_arr[$subject['topps_card_id']] = true;
        $subject['inactive'] = '';
    }

    if($subject['Sub'] != 1 || $subject['panel_code'] != 'A')
        $is_multi = true;

    if(!isset($to_print_out[$subject['card_subject_id']]))
        $to_print_out[$subject['card_subject_id']] = $subject;

    if(!empty($subject['locked_column_name']))
        $to_print_out[$subject['card_subject_id']][$subject['locked_column_name']] = $subject['locked_column_changed_to'];

    unset($to_print_out[$subject['card_subject_id']]['locked_column_name']);
    unset($to_print_out[$subject['card_subject_id']]['locked_column_changed_to']);
    unset($to_print_out[$subject['card_subject_id']]['card_subject_id']);

    if($show_by === 'subset') {
        unset($to_print_out[$subject['card_subject_id']]['Subset Name']);
    }

    foreach($subject as $column_k => $column_v) {
        $column_v = trim($column_v);
        if(!empty($column_v)) {
            $has_values[$column_k] = true;
        } else if(!isset($has_values[$column_k])) {
            $has_values[$column_k] = false;
        }
    }

    if($subject['Sub'] != '1') $subject_all_default = false;
    if($subject['panel_code'] != 'A') $panel_all_default = false;
    if($subject['Plate'] != '1') $plate_all_default = false;
    if($subject['orientation'] != 'V') $orientation_all_default = false;
}

$total_active_cards = count($active_cards_total_arr);

$resGetSLRes = mysql_query("SELECT id, list_version FROM subject_lists WHERE project_id={$projectId} AND completed_upload=1 ORDER BY id DESC LIMIT 1");
$SLRow = mysql_fetch_assoc($resGetSLRes);
if(!$SLRow) $SLRow = array('list_version'=>'0');

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>SL View Printable</title>
        <link rel="stylesheet" type="text/css" href="../css/styles.css"/>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/jquery.tablesorter.min.js"></script>
        <script type="text/javascript" src="../script/table_to_csv.js"></script>
        <style type="text/css">
        html, body { background: white none; table-layout: auto; }
        #printable_ th { font-size: 10px; padding-top: 4px; padding-bottom: 4px; }
        #printable_ .inner_header_row { font-size: 10px; padding-top: 4px; padding-bottom: 4px; font-weight: 600; background-color: ##EFEFEF; }
        #batch_wrapper { margin: 10px; }
        .batch_anno { display: block; margin-bottom: 5px; }
        .b_cps { display: inline; margin-left: 20px; }
        h2 { font-size: 12px; margin-top: 5px; margin-bottom: 5px; }
        #printable_ { border-collapse:collapse !important; }
        #printable_ td { padding: 1px 5px; }
        #osle_printable_csv { margin-left: 25px; margin-top: 4px; width: 12px; }
        #osle_printable_csv:hover { cursor: pointer; }
        .alias_input { display: none; width: 210px; }
        tbody tr:first-child td { background-color: #eef8fe; height: 23px; }
        .alias_tr_wrapper { display: none; }
        #show_column_notes, #hide_column_notes { display: none; float: right; margin-right: 15px; }
        #sort_normal, #sort_by_board, #hide_unchecked_wrap { float: right; margin-right: 15px; }
        .inactive_grey, .inactive_grey td { background-color: #ededed; }
        </style>
	</head>
<body>
<?php
    echo "<b>Project:</b> {$projectRow['code']} &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;";

    if($show_by == 'subset') {
        echo "<b>Component:</b> {$componentRow['name']} &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
              <b>Subset:</b> {$subsetRow['name']} &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;";
    } else {
        echo "<b>Board:</b> {$board} &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;";
        echo "<b>Subsets:</b> ";
        $subs_sr = '';

        foreach($subsets_in_request as $k_sr=>$v_sr)
            $subs_sr .= "{$k_sr}, ";

        $subs_sr = substr($subs_sr, 0, -2);
        echo $subs_sr;
        echo "&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;";
    }

    echo "<b>Version:</b> {$SLRow['list_version']} &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
          <b>Total Active Cards:</b> {$total_active_cards} &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;";

    $coordinator = $projectRow->get_coordinator();
    if($coordinator) {
        echo "<b>Coordinator:</b> {$coordinator->getFirstInitialLastName()} &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;";
    }

    if($show_by == 'subset') {
        echo "<img id='osle_printable_csv' src='../images/blue-down-arrow.png' title='Export to csv'/>";

        if(empty($board_sort))
            echo "<a href='SubjectListView_printable.php?subsetId={$subsetRow['id']}&sort_by_board=1' id='sort_by_board'>Sort by board</a> ";
        else
            echo "<a href='SubjectListView_printable.php?subsetId={$subsetRow['id']}' id='sort_normal'>Sort normal</a> ";
    }

    if($show_by == 'subset' || $show_by == 'board') {
        echo "<a href='javascript:;' id='show_column_notes'>Show column notes</a> ";
        echo "<a href='javascript:;' id='hide_column_notes'>Hide column notes</a> ";
    }

    echo "<span id='hide_unchecked_wrap'></span>";

    echo "<br/>";

    echo "<table id='printable_'>";
        echo "<thead>";
            foreach($to_print_out AS $subject) {
                echo "<tr>";
                    foreach($subject as $subject_column_key => $subject_column_val) {
                        if($subject_column_key != 'inactive'
                            && $subject_column_key != 'pickup_image_front'
                            && $subject_column_key != 'pickup_variable_back'
                            && !$has_values[$subject_column_key])
                            continue;

                        if(($subject_column_key == 'Sub' && $subject_all_default)
                            || ($subject_column_key == 'panel_code' && $panel_all_default)
                            || ($subject_column_key == 'Plate' && $plate_all_default)
                            || $subject_column_key == 'logo_position_front'
                            || $subject_column_key == 'logo_position_back'
                            /*|| $subject_column_key == 'frame_override_front'
                            || $subject_column_key == 'frame_override_back'*/)
                            continue;

                        echo "<th class='{$subject_column_key}'>{$subject_column_key}</th>";
                    }

                    if($required_columns_options) {
                        foreach($required_columns_options as $required_column_option) {
                            $id_c = "option_col_{$required_column_option['card_panel_option_id']}_{$required_column_option['side']}";
                            $opts_side_str = ($required_column_option['side'] == 'F') ? 'Front' : 'Back';
                            echo "<th class='{$id_c}'>{$required_column_option['subset_panel_option']} {$opts_side_str}</th>";
                        }
                    }
                echo "</tr>";
                break;
            }
        echo "</thead>";
        echo "<tbody>";
            $isub = 0;
            $first_clone = array_shift($to_print_out);
            array_unshift($to_print_out, $first_clone, $first_clone);

            foreach($to_print_out as $subject) {
                if(!$subject) continue;
                $row_class = '';

                if(!empty($subject['inactive']))
                    $row_class .= 'inactive_grey';

                if($isub == 0)
                    echo "<tr class='alias_tr_wrapper {$row_class}'>";
                else
                    echo "<tr class='{$row_class}'>";

                    foreach($subject as $subject_column_key => $subject_column_val) {
                        if($subject_column_key != 'inactive'
                            && $subject_column_key != 'pickup_image_front'
                            && $subject_column_key != 'pickup_variable_back'
                            && !$has_values[$subject_column_key])
                            continue;

                        if(($subject_column_key == 'Sub' && $subject_all_default)
                            || ($subject_column_key == 'panel_code' && $panel_all_default)
                            || ($subject_column_key == 'Plate' && $plate_all_default)
                            || $subject_column_key == 'logo_position_front'
                            || $subject_column_key == 'logo_position_back'
                            /*|| $subject_column_key == 'frame_override_front'
                            || $subject_column_key == 'frame_override_back'*/)
                            continue;

                        if($orientation_all_default && $subject_column_key == 'orientation')
                            $subject_column_val = '';

                        if($isub == 0 && ($show_by == 'subset' || $show_by == 'board')) {
                            $map = ColumnAliasMapping::get_alias_for_col_arr($column_maps, $subject_column_key);

                            if($map) {
                                $alias = $map->alias;
                                $alias_input_id = " id='aliascolid_{$map->entry_type_column_id}'";
                                $has_an_alias = true;
                            }
                            else {
                                $alias = '';
                                $sub_k = $subject_column_key;

                                if($sub_k == 'Sub')
                                    $sub_k = 'subject_number';
                                else if($sub_k == 'Plate')
                                    $sub_k = 'plate_number';

                                $detc = DataEntryTypeColumn::fetch_by_column_name($sub_k);

                                if($detc)
                                    $alias_input_id = " id='aliascolid_{$detc->id}'";
                                else
                                    $alias_input_id = null;
                            }

                            if($alias_input_id)
                                $alias_val = "<input class='alias_input'{$alias_input_id} value='{$alias}' /><span class='alias_txt'>{$alias}</span>";
                            else
                                $alias_val = '';

                            echo "<td class='{$subject_column_key} alias_td_wrapper'>{$alias_val} </td>";
                        } else{
                            echo "<td class='{$subject_column_key}'>{$subject_column_val}</td>";
                        }
                    }

                    if($required_columns_options) {
                        foreach($required_columns_options as $required_column_option) {
                            if($isub != 0) {
                                $side_disp_ = ($required_column_option['side'] == 'F') ? 'front' : 'back';
                                $label_cp_node_val = '';
                                $current_cp_node_val = $subject["{$required_column_option['card_panel_option']->node_name}_{$side_disp_}"];

                                if(!empty($current_cp_node_val)) {
                                    if($required_column_option['card_panel_option']->node_name == 'logo_position') {
                                        $cp_options_list = $cardPanelOptionLists->fetchByCardPanelOptionIdAndValue($required_column_option['card_panel_option']->id, $current_cp_node_val);
                                        if($cp_options_list) {
                                            $label_cp_node_val = $cp_options_list->label;
                                        }
                                    } else {
                                        $label_cp_node_val = $current_cp_node_val;
                                    }
                                }

                                echo "<td class='{$required_column_option['card_panel_option']->node_name}_{$side_disp_}'>{$label_cp_node_val}</td>";
                            } else {
                                echo "<td class='option_col_{$required_column_option['card_panel_option']->node_name}_{$required_column_option['side']}'></td>";
                            }
                        }
                    }
                echo "</tr>";
                $isub++;
            }
        echo "</tbody>";
    echo "</table>";
?>
<script type="text/javascript">
    var is_multi = <?php echo ($is_multi) ? 'true' : 'false'; ?>;
    var subset_id = <?php echo ($show_by == 'subset') ? $subsetRow['id'] : 0; ?>;
    var board_num = <?php echo ($show_by == 'board') ? $board : 0; ?>;
    var project_id = <?php echo $projectId; ?>;
    var has_an_alias = <?php echo ($has_an_alias) ? 'true' : 'false'; ?>;
    var all_logo_position_front_empty, all_logo_position_back_empty;
    var all_frame_override_front_empty, all_frame_override_back_empty;

    $('table').delegate('.alias_td_wrapper', 'click', function() {
        $(this).find('.alias_txt').hide();
        $(this).find('.alias_input').css({display: 'inline'}).focus();
    });

    $('table').delegate('.alias_input', 'keypress', function(e) {
        if(e.keyCode == 13)
            $(this).blur();
    });

    $('table').delegate('.alias_input', 'blur', function() {
        var column_id = $(this).attr('id').split('_').pop();
        var new_alias = $(this).val();

        if(board_num != 0) {
            var show_by_ = 'board';
            var show_ident_ = project_id + '_' + board_num;
        } else {
            var show_by_ = 'subset';
            var show_ident_ = subset_id;
        }

        save_alias(show_ident_, column_id, new_alias, show_by_);
        var alias_td_wrapper = $(this).parent();
        var alias_txt = alias_td_wrapper.find('.alias_txt');

        alias_txt.text(new_alias);
        $(this).hide();
        alias_txt.show();
    });

    function save_alias(subset_id, column_id, new_alias, group_type) {
        new_alias = encodeURIComponent(new_alias);

        $.ajax({
            type: "POST",
            url: "../includes/class.ColumnAliasMapping.php",
            data: "save_alias=1&subset_id="+subset_id+"&entry_type_column_id="+column_id+"&alias="+new_alias+"&group_type="+group_type,
            dataType: "text",
            success: function(data) {
                //console.log(data);
            }
        });
    }

    $('#show_column_notes').click(function() {
        $('#show_column_notes').hide();
        show_alias_tr_wrapper();
        $('#hide_column_notes').show();
    });

    $('#hide_column_notes').click(function() {
        $('#show_column_notes').show();
        $('.alias_tr_wrapper').hide();
        $('#hide_column_notes').hide();
    });

    function show_alias_tr_wrapper() {
        $('.alias_tr_wrapper').show();
        $('.alias_tr_wrapper').find('td').each(function() {
            var that_td = $(this);
            var classList = that_td.attr('class');

            if(classList.indexOf('option_col') != -1) {
                if(that_td.hasClass('option_col_logo_position_B') && all_logo_position_back_empty)
                    that_td.hide();
                else if(that_td.hasClass('option_col_logo_position_F') && all_logo_position_front_empty)
                    that_td.hide();
                else if(that_td.hasClass('option_col_frame_override_B') && all_frame_override_back_empty)
                    that_td.hide();
                else if(that_td.hasClass('option_col_frame_override_F') && all_frame_override_front_empty)
                    that_td.hide();
            }
        });
    }

    $(document).ready(function() {
        all_logo_position_front_empty = true;
        all_logo_position_back_empty = true;
        all_frame_override_front_empty = true;
        all_frame_override_back_empty = true;

        $('.logo_position_back').each(function() {
            if($.trim($(this).text()) != '')
                all_logo_position_back_empty = false;
        });

        $('.logo_position_front').each(function() {
            if($.trim($(this).text()) != '')
                all_logo_position_front_empty = false;
        });

        $('.frame_override_front').each(function() {
            if($.trim($(this).text()) != '')
                all_frame_override_front_empty = false;
        });

        $('.frame_override_back').each(function() {
            if($.trim($(this).text()) != '')
                all_frame_override_back_empty = false;
        });

        if(all_logo_position_back_empty)
            $('.logo_position_back').hide();

        if(all_logo_position_front_empty)
            $('.logo_position_front').hide();

        if(all_frame_override_back_empty)
            $('.frame_override_back').hide();

        if(all_frame_override_front_empty)
            $('.frame_override_front').hide();

        $('#printable_').find('thead tr th').each(function() {
            var that_th = $(this);
            var that_th_id = that_th.attr('id');
            var that_th_text = that_th.text();

            var classList = that_th.attr('class');

            if(classList.indexOf('option_col') != -1) {
                if(that_th.hasClass('option_col_2_B') && all_logo_position_back_empty)
                    that_th.hide();
                else if(that_th.hasClass('option_col_2_F') && all_logo_position_front_empty)
                    that_th.hide();
                else if(that_th.hasClass('option_col_3_B') && all_frame_override_back_empty)
                    that_th.hide();
                else if(that_th.hasClass('option_col_3_F') && all_frame_override_front_empty)
                    that_th.hide();
            }
            else if(that_th_text == 'card_number')
                that_th.text('Card #');
            else if(that_th_text == 'topps_card_id')
                that_th.text('');
            else if(that_th_text == 'panel_code')
                that_th.text('Pan');
            else if(that_th_text == 'first_name')
                that_th.text('First');
            else if(that_th_text == 'last_name')
                that_th.text('Last');
            else if(that_th_text == 'team')
                that_th.text('Team');
            else if(that_th_text == 'position')
                that_th.text('Pos');
            else if(that_th_text == 'card_title')
                that_th.text('Title');
            else if(that_th_text == 'form')
                that_th.text('Form');
            else if(that_th_text == 'orientation')
                that_th.text('Orien');
            else if(that_th_text == 'board')
                that_th.text('Brd');
            else if(that_th_text == 'inactive')
                that_th.text('Inactive');
            else if(that_th_text == 'legal')
                that_th.text('Legal');
            else if(that_th_text == 'rex_var_1')
                that_th.text('Var1');
            else if(that_th_text == 'rex_var_2')
                that_th.text('Var2');
            else if(that_th_text == 'rex_var_3')
                that_th.text('Var3');
            else if(that_th_text == 'rex_var_4')
                that_th.text('Var4');
            else if(that_th_text == 'rex_var_5')
                that_th.text('Var5');
            else if(that_th_text == 'rex_var_6')
                that_th.text('Var6');
            else if(that_th_text == 'rex_var_7')
                that_th.text('Var7');
            else if(that_th_text == 'rex_var_8')
                that_th.text('Var8');
            else if(that_th_text == 'rex_var_9')
                that_th.text('Var9');
            else if(that_th_text == 'rex_var_10')
                that_th.text('Var10');
            else if(that_th_text == 'rex_var_11')
                that_th.text('Var11');
            else if(that_th_text == 'rex_var_12')
                that_th.text('Var12');
            else if(that_th_text == 'rex_var_13')
                that_th.text('Var13');
            else if(that_th_text == 'rex_var_14')
                that_th.text('Var14');
            else if(that_th_text == 'rex_var_15')
                that_th.text('Var15');
            else if(that_th_text == 'rex_var_16')
                that_th.text('Var16');
            else if(that_th_text == 'rex_var_17')
                that_th.text('Var17');
            else if(that_th_text == 'rex_var_18')
                that_th.text('Var18');
            else if(that_th_text == 'rex_var_19')
                that_th.text('Var19');
            else if(that_th_text == 'rex_var_20')
                that_th.text('Var20');
            else if(that_th_text == 'rex_var_21')
                that_th.text('Var21');
            else if(that_th_text == 'rex_var_22')
                that_th.text('Var22');
            else if(that_th_text == 'rex_var_23')
                that_th.text('Var23');
            else if(that_th_text == 'rex_var_24')
                that_th.text('Var24');
            else if(that_th_text == 'rex_var_25')
                that_th.text('Var25');
            else if(that_th_text == 'alternate')
                that_th.text('Alt');
            else if(that_th_text == 'exclude_from_checklist')
                that_th.text('Ex Chk');
            else if(that_th_text == 'pickup_image_front')
                that_th.text('PU Img F');
            else if(that_th_text == 'pickup_image_back')
                that_th.text('PU Img B');
            else if(that_th_text == 'pickup_variable_front')
                that_th.text('PU Var F');
            else if(that_th_text == 'pickup_variable_back')
                that_th.text('PU Var B');
            else if(that_th_text == 'pickup_card_front')
                that_th.text('PU Card F');
            else if(that_th_text == 'pickup_card_back')
                that_th.text('PU Card B');
            else if(that_th_text == 'do_not_compose')
                that_th.text('DNC');
            else if(that_th_text == 'total_card_quantity')
                that_th.text('Total Quant');
            else if(that_th_text == 'sell_sheet_image')
                that_th.text('Sell Sheet Image');
            else if(that_th_text == 'box_image')
                that_th.text('Box Image');
        });

        if(has_an_alias) {
            show_alias_tr_wrapper();
            $('#show_column_notes').hide();
            $('#hide_column_notes').show();
        } else {
            $('#show_column_notes').show();
            $('#hide_column_notes').hide();
        }

        if(is_multi) set_borders();
    });

    $('.topps_card_id').live('click', function(e) {
        if (e.shiftKey) {
            if($('.filter_cards_wrap').length > 0) return;
            $('#printable_').find('tbody tr').prepend (
                $('<td class="filter_cards_wrap"><input type="checkbox" class="filter_cards_chk"/></td>')
            );
            $('#printable_').find('thead tr').prepend (
                $('<th class="filter_cards_wrap"></th>')
            );
            $('#hide_unchecked_wrap').empty().append("<a href='javascript:;' id='filter_selected_cards'>Hide Unchecked</a>");
        }
    });

    $('#filter_selected_cards').live('click', function() {
        $('.filter_cards_chk').not(':checked').closest('tr').hide();
        $(this).remove();
        $('.filter_cards_wrap').remove();
        set_borders();
    });

    function set_borders() {
        var cps_str = "";
        var last_cps_str = "";

        $('#printable_ tbody tr:visible').not('.alias_tr_wrapper').each(function() {
            var row = $(this);
            cps_str = row.find('.topps_card_id').text();

            if(cps_str != last_cps_str) {
                row.css({'border-top': '2px solid #666'});
            } else {
                row.css({'border-top': '0px solid #666'});
            }

            last_cps_str = cps_str;
        });
    }

    <?php if($show_by == 'subset') { ?>
    $('#osle_printable_csv').click(function() {
        table_to_csv($('#printable_'), "<?php echo $subsetRow['id']; ?>", "OSLEOutput");
    });
    <?php } ?>
</script>
</body>
</html>