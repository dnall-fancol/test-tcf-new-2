<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.ImageBillingSnapshots.php');

$imageBillingSnapshotsClass = new ImageBillingSnapshots();

if(isset($_POST['set_snapshot_name'])) {
    $snapshot_ = $imageBillingSnapshotsClass->fetchById($_POST['set_snapshot_name']);
    $snapshot_->name = trim($_POST['new_name']);
    $snapshot_->save();
    exit();
}

$projectsClass = new Projects();
$subsetsClass = new Subsets();

$snapshot = null;
$project = null;
$project_id = null;
$from_archive = null;
$project_snapshots = null;
$compare_to_snapshots = null;
$is_new_snapshot = false;
$selectable_subsets = null;

if(isset($_GET['project_id']) && !empty($_GET['project_id']) && is_numeric($_GET['project_id'])) {
    $project_id = $_GET['project_id'];
    $project = $projectsClass->fetchById($project_id);
    $from_archive = (isset($_GET['from_archive']) && !empty($_GET['from_archive'])) ? true : false;

    if(isset($_GET['take_snapshot'])) {
        $is_new_snapshot = true;
        $snapshot = $imageBillingSnapshotsClass->take_snapshot($project_id, $User->id, $from_archive);
    } else if(isset($_GET['view_snapshot']) && !empty($_GET['view_snapshot']) && is_numeric($_GET['view_snapshot'])) {
        $snapshot = $imageBillingSnapshotsClass->fetchById($_GET['view_snapshot']);
    }

    if(isset($_GET['compare_to_snapshots'])) {
        $compare_to_snapshots_ = explode(',', $_GET['compare_to_snapshots']);
        foreach($compare_to_snapshots_ as $snapshot_id_) {
            $snapshot_id_ = trim($snapshot_id_);
            $comp_snap = $imageBillingSnapshotsClass->fetchById($snapshot_id_);
            if($comp_snap) $compare_to_snapshots[$comp_snap->id] = $comp_snap;
        }
    }

    $project_snapshots = $imageBillingSnapshotsClass->fetchByProjectId($project_id);
} else {
    throw new Exception('Error: No project provided.');
}

if(isset($_POST) && isset($_POST['add_snapshot_note'])) {
    $snapshotNotesT = new ImageBillingSnapshotNotes();
    $newNote = array(
        'image_billing_snapshot_id' => $_POST['add_snapshot_note']['image_billing_snapshot_id'],
        'user_id' => $User->id,
        'note' => $_POST['add_snapshot_note']['note']
    );
    $snapshotNotesT->insert($newNote);
}

function displayVal($arr, $prop) {
    return (isset($arr[$prop])) ? $arr[$prop] : '';
}

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF :: Billing Snapshots</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <style type="text/css">
            #project_snapshots, .left35 { margin-left: 35px; }
            .left25 { margin-left: 25px; }
            table thead tr th { font-size: 11px; }
            .content_header_text { font-size: smaller; margin-left: 35px; }
            #compare_to_link { text-decoration: none; color: #067EBD !important; float: right; }
            #compare_to_link:hover { text-decoration: underline; color: #2D9AD3; }
            .button2 { padding: 1px 2px !important; }
            #compare_to_chk_wrapper {
                display: none;
                width: auto;
                height: auto;
                padding: 10px 20px;
                box-shadow: 0 0 8px 2px #888;
                z-index: 12;
                background-color: #f5f5f5;
                float: right;
                margin-bottom: 15px;
            }
            .is_main_snap td { background-color: #c9edfe }
            .snapshot_subset_row, #subsets_table { display: none; }
            #subset_filter { margin-bottom: 20px; }
            #new_snap_name, #new_snap_name_submit { display: inline; }
            #new_snap_info { margin-bottom: 15px; }

            .note-user, .note-date { font-size: smaller; font-weight: 900; margin-right: 5px; }
        </style>
	</head>
<body>
 <div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
<div id="content">
    <div id="main_content" class="fullwidth">
        <h5>
            Billing Snapshots
            <?php
            if($project) {
                echo "<span class='content_header_text'>{$project->code}</span>";
            }
            ?>
            <select id="project_snapshots">
                <?php
                if($project_snapshots) {
                    if(!$snapshot) echo '<option value="">View a snapshot</option>';
                    foreach($project_snapshots as $project_snapshot) {
                        $selected = '';
                        if($snapshot && $snapshot->id == $project_snapshot->id)
                            $selected = "selected='selected'";

                        echo "<option {$selected} value='{$project_snapshot->id}'>{$project_snapshot->name_disp}</option>";
                    }
                }
                ?>
            </select>
            <?php if(count($project_snapshots) > 1) echo "<a class='content_header_text' id='compare_to_link' href='javascript:;'>Compare To</a>"; ?>


        </h5>

        <?php if($snapshot) { ?>
        <div id="compare_to_chk_wrapper">
            <?php
            foreach($project_snapshots as $comp_snap) {
                if($comp_snap->id == $snapshot->id) continue;
                $selected = '';
                if(isset($compare_to_snapshots[$comp_snap->id]))
                    $selected = "checked='checked'";

                echo "<input {$selected} type='checkbox' class='compare_to_possibility' value='{$comp_snap->id}'/> {$comp_snap->name_disp} <br/>";
            }
            ?>
            <a href='javascript:;' class='button2' id='compare_to_snapshots_submit'>Compare</a>
        </div>
        <?php } ?>

        <?php
        if($is_new_snapshot) {
            echo "<div id='new_snap_info'>";
                echo "<span class='' style='color: red;'>New snapshot created</span>";
                echo "
                    <span class='left25' id='name_snapshot_wrap'>
                        <span>Rename this snapshot:</span>
                        <input type='text' maxlength='254' id='new_snap_name' value=''/>
                        <a href='javascript:;' class='button2 left25' id='new_snap_name_submit'>Rename</a>
                    </span>
                ";
            echo "</div>";
        }
        ?>

        <?php if($snapshot) { ?>
            <table>
                <thead>
                    <tr>
                        <th>Snapshot</th>

                        <th>L4</th>
                        <th>L3</th>
                        <th>L2</th>
                        <th>L1</th>

                        <th>SILO</th>

                        <th>PUs</th>
                        <th>Effects</th>
                        <th>PIPs</th>

                        <th>Comps</th>
                        <th>Forms</th>
                        <th>Imposed Proof Sets</th>

                        <th>CT Simple</th>
                        <th>CT Complex</th>
                        <th>CT Variations</th>
                        <th>CT Manual</th>

                        <th>Sticker Hours</th>

                        <th>PU Card FR</th>
                        <th>PU Card BK</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    function display_project_snapshot_row($snapshot, $project_id, $is_main_snap = false) {
                        $classes = '';
                        if($is_main_snap)
                            $classes .= 'is_main_snap ';

                        if(!isset($snapshot->snapshot_decoded['current_budget_numbers']['plate_sticker_hours'])) {
                            $snapshot->snapshot_decoded['current_budget_numbers']['plate_sticker_hours'] = '';
                        }

                        echo "
                            <tr class='{$classes}'>
                                <td>{$snapshot->name_disp}</td>

                                <td>{$snapshot->snapshot_decoded[$project_id]['level4']}</td>
                                <td>{$snapshot->snapshot_decoded[$project_id]['level3']}</td>
                                <td>{$snapshot->snapshot_decoded[$project_id]['level2']}</td>
                                <td>{$snapshot->snapshot_decoded[$project_id]['level1']}</td>

                                <td>".displayVal($snapshot->snapshot_decoded[$project_id], 'num_rt_silo')."</td>

                                <td>{$snapshot->snapshot_decoded[$project_id]['pickups']}</td>
                                <td>{$snapshot->snapshot_decoded[$project_id]['effects']}</td>
                                <td>{$snapshot->snapshot_decoded[$project_id]['num_pip']}</td>

                                <td>{$snapshot->snapshot_decoded['current_budget_numbers']['current_compositions']}</td>
                                <td>{$snapshot->snapshot_decoded['current_budget_numbers']['current_forms']}</td>
                                <td>{$snapshot->snapshot_decoded['current_budget_numbers']['current_imposed']}</td>

                                <td>{$snapshot->snapshot_decoded['current_budget_numbers']['num_templates_simple']}</td>
                                <td>{$snapshot->snapshot_decoded['current_budget_numbers']['num_templates_complex']}</td>
                                <td>{$snapshot->snapshot_decoded['current_budget_numbers']['num_templates_variations']}</td>
                                <td>{$snapshot->snapshot_decoded['current_budget_numbers']['num_templates_manual']}</td>

                                <td>{$snapshot->snapshot_decoded['current_budget_numbers']['plate_sticker_hours']}</td>

                                <td>".displayVal($snapshot->snapshot_decoded['current_budget_numbers'], 'num_pickup_card_fronts')."</td>
                                <td>".displayVal($snapshot->snapshot_decoded['current_budget_numbers'], 'num_pickup_card_backs')."</td>
                            </tr>
                        ";
                    }
                    display_project_snapshot_row($snapshot, $project_id, true);
                    if($compare_to_snapshots) {
                        foreach($compare_to_snapshots as $comp_snap_) {
                            display_project_snapshot_row($comp_snap_, $project_id);
                        }
                    }
                    ?>
                </tbody>
            </table>

            <select id="subset_filter"></select>

            <table id='subsets_table'>
                <thead>
                    <tr>
                        <th>Snapshot</th>

                        <th>L4</th>
                        <th>L3</th>
                        <th>L2</th>
                        <th>L1</th>

                        <th>SILO</th>

                        <th>PUs</th>
                        <th>Effects</th>
                        <th>PIPs</th>

                        <th>Comps</th>

                        <th>CT Simple</th>
                        <th>CT Complex</th>
                        <th>CT Variations</th>
                        <th>CT Manual</th>

                        <th>Sticker Hours</th>

                        <th>PU Card FR</th>
                        <th>PU Card BK</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    function display_subset_snapshot_row($snapshot, $project_id, &$selectable_subsets, $subsetsClass, $is_main_snap = false) {
                        foreach($snapshot->snapshot_decoded[$project_id]['subsets'] as $subset_id => $subset_records) {
                            $classes = '';

                            if($is_main_snap)
                                $classes .= 'is_main_snap ';

                            $classes .= "subsetid_{$subset_id} ";
                            $classes .= "snapshotid_{$snapshot->id} ";

                            echo "
                                <tr class='{$classes} snapshot_subset_row' id='snapsubrow_{$snapshot->id}_{$subset_id}</tr>}'>
                                    <td>{$snapshot->name_disp}</td>

                                    <td>{$subset_records['level4']}</td>
                                    <td>{$subset_records['level3']}</td>
                                    <td>{$subset_records['level2']}</td>
                                    <td>{$subset_records['level1']}</td>

                                    <td>".displayVal($subset_records, 'num_rt_silo')."</td>

                                    <td>{$subset_records['pickups']}</td>
                                    <td>{$subset_records['effects']}</td>
                                    <td>{$subset_records['num_pip']}</td>
                            ";
                            if(isset($snapshot->snapshot_decoded['current_budget_numbers']['subset_numbers'][$subset_id])) {
                                if(!isset($snapshot->snapshot_decoded['current_budget_numbers']['subset_numbers'][$subset_id]['plate_sticker_hours'])) {
                                    $snapshot->snapshot_decoded['current_budget_numbers']['subset_numbers'][$subset_id]['plate_sticker_hours'] = '';
                                }
                                echo "
                                    <td>{$snapshot->snapshot_decoded['current_budget_numbers']['subset_numbers'][$subset_id]['current_compositions']}</td>

                                    <td>{$snapshot->snapshot_decoded['current_budget_numbers']['subset_numbers'][$subset_id]['num_templates_simple']}</td>
                                    <td>{$snapshot->snapshot_decoded['current_budget_numbers']['subset_numbers'][$subset_id]['num_templates_complex']}</td>
                                    <td>{$snapshot->snapshot_decoded['current_budget_numbers']['subset_numbers'][$subset_id]['num_templates_variations']}</td>
                                    <td>{$snapshot->snapshot_decoded['current_budget_numbers']['subset_numbers'][$subset_id]['num_templates_manual']}</td>

                                    <td>{$snapshot->snapshot_decoded['current_budget_numbers']['subset_numbers'][$subset_id]['plate_sticker_hours']}</td>

                                    <td>".displayVal($snapshot->snapshot_decoded['current_budget_numbers']['subset_numbers'][$subset_id], 'num_pickup_card_fronts')."</td>
                                    <td>".displayVal($snapshot->snapshot_decoded['current_budget_numbers']['subset_numbers'][$subset_id], 'num_pickup_card_backs')."</td>
                                ";
                            } else {
                                echo "
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                ";
                            }
                            echo "
                                </tr>
                            ";

                            if(!isset($selectable_subsets[$subset_id])) {
                                if($subset_id == 'Uncategorized') {
                                    $selectable_subsets[$subset_id] = array('id' => 'Uncategorized', 'name' => 'Uncategorized');
                                } else {
                                    $sub_ = $subsetsClass->fetchById($subset_id);
                                    if($sub_) $selectable_subsets[$subset_id] = $sub_;
                                }
                            }
                        }
                    }

                    display_subset_snapshot_row($snapshot, $project_id, $selectable_subsets, $subsetsClass, true);
                    if($compare_to_snapshots) {
                        foreach($compare_to_snapshots as $comp_snap_) {
                            display_subset_snapshot_row($comp_snap_, $project_id, $selectable_subsets, $subsetsClass);
                        }
                    }
                    if($selectable_subsets) {
                        $selectable_subsets_temp = '';
                        foreach($selectable_subsets as $subset_o_) {
                            $selectable_subsets_temp .= "<option value='{$subset_o_['id']}'>{$subset_o_['name']}</option>";
                        }
                        $selectable_subsets = $selectable_subsets_temp;
                    }
                    ?>
                </tbody>
            </table>
            <div>
                <b>Snapshot Notes</b>
                <ul>
                <?php
                foreach($snapshot->getNotes() as $note) {
                    echo "<li><span class='note-user'>{$note->user->getFirstInitialLastName()}</span><span class='note-date'>{$note->created_at_disp}</span>{$note->note}</li>";
                }
                ?>
                </ul>
                <div>
                    <form action="billingViewSnapshots.php?project_id=<?php echo $snapshot->project_id; ?>&view_snapshot=<?php echo $snapshot->id; ?>" method="post">
                        <textarea name="add_snapshot_note[note]"></textarea>
                        <input type="hidden" name="add_snapshot_note[image_billing_snapshot_id]" value="<?php echo $snapshot->id; ?>"/>
                        <br/>
                        <input type="submit" value="Add Note"/>
                    </form>
                </div>
            </div>
        <?php } ?>
    </div>
</div>
<script type="text/javascript">
    var from_archive = <?php echo ($from_archive) ? "true" : "false"; ?>;
    var project_id = <?php echo ($project_id) ? $project_id : "null"; ?>;
    var snapshot_id = <?php echo ($snapshot && $snapshot->id) ? $snapshot->id : "null"; ?>;
    var selectable_subsets = <?php echo json_encode($selectable_subsets); ?>;

    $(document).ready(function() {
        if(selectable_subsets) {
            var subset_filter = $('#subset_filter');
            subset_filter.empty();
            subset_filter.append('<option value="">Subsets</option>');
            subset_filter.append(selectable_subsets);

            var opts = subset_filter.find('option');
            var selected = subset_filter.val();

            opts.sort(function(a,b) {
                if (a.text > b.text) return 1;
                else if (a.text < b.text) return -1;
                else return 0
            })

            subset_filter.empty().append( opts );
            subset_filter.val(selected);
        }
    });

    function get_change_location(snapshot_id_, project_ids) {
        snapshot_id_ = snapshot_id_ || snapshot_id;
        project_ids = project_ids || null;

        var arch = '';
        if(from_archive)
            arch = '&from_archive=1';

        var projids = '';
        if(project_ids)
            projids = '&compare_to_snapshots='+project_ids;

        window.location = "billingViewSnapshots.php?view_snapshot="+snapshot_id_+'&project_id='+project_id+arch+projids;
    }

    $('#project_snapshots').change(function() {
        var that = $(this);
        var snapshot_id_ = that.val();
        if(!snapshot_id_) return;
        get_change_location(snapshot_id_);
    });

    $('#compare_to_link').click(function() {
        var that_button = $(this);
        var that_filters_wrap = $('#compare_to_chk_wrapper');

        if(that_filters_wrap.is(':visible')) {
            that_filters_wrap.fadeOut();
            return;
        }

        that_filters_wrap.fadeIn();
    });

    $('#compare_to_snapshots_submit').click(function() {
        var project_ids = '';
        $('.compare_to_possibility:visible:checked').each(function() {
            project_ids += $(this).val()+',';
        });
        project_ids = project_ids.substring(0, project_ids.length-1);
        get_change_location(null, project_ids);
    });

    $('#subset_filter').change(function() {
        var that = $(this);
        var subset_id = that.val();
        var subset_snapshot_rows = $('.snapshot_subset_row');
        var subsets_table = $('#subsets_table');
        subset_snapshot_rows.hide();

        if(subset_id) {
            subset_snapshot_rows.filter('.subsetid_'+subset_id).show();
            subsets_table.show();
        } else {
            subsets_table.hide();
        }
    });

    $('#new_snap_name_submit').click(function() {
        var new_name = $('#new_snap_name').val();
        new_name = encodeURIComponent($.trim(new_name));
        $(this).parent().hide();

        $.ajax({
            type: "POST",
            url: "billingViewSnapshots.php",
            data: "set_snapshot_name="+snapshot_id+"&new_name="+new_name,
            success: function() {
                get_change_location();
            }
        });
    });
</script>
<?php include('../includes/footer.php'); ?>