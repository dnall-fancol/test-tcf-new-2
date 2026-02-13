<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.ParallelCardInspectionRejectionReasons.php');

$projectsT = new Projects();

if(!empty($_GET['projectId'])) {
	$project = $projectsT->fetchById($_GET['projectId']);
} else if(!empty($_GET['projectCode'])) {
	$project = $projectsT->fetchByCode($_GET['projectCode']);
} else {
	$project = null;
}

$rejectionReasonsT = new ParallelCardInspectionRejectionReasons();
$allRejectionReasons = $rejectionReasonsT->fetchAllOrdered();
$allProjects = $projectsT->fetchActiveAndNotShipped('code');
?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
        "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>TCF :: Parallels Rejection Reason Categorizer</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../script/tablesorter-2.17.3/css/theme.default.css"/>
        <style type="text/css">
            h5 { margin-bottom: 5px; }
            label { margin-right: 5px; }
            #spinner_wrap { display: none; }
        </style>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
    <div id="content">
        <div id="main_content">
            <div style="margin-bottom: 20px;">
                <form action="" method="get">
                    <select name="projectId" id="projectId" style="margin-right: 10px;">
                        <option value="">Projects</option>
                        <?php
                            foreach($allProjects as $allProject) {
                                $sel = ($allProject->id == $project->id) ? 'selected="selected"' : '';
                                echo "<option {$sel} value='{$allProject->id}'>{$allProject->code}</option>";
                            }
                        ?>
                    </select>
                    <input type="submit" name="submit" value="Submit" />
                </form>
            </div>
            <?php if($project) { ?>
                <div style="margin-bottom: 3px;">
                    <label>Keyword Search</label>
                    <input style="width: 200px;" type="text" id="keyword_search" placeholder="Type + hit enter" />
                    <span id="spinner_wrap"><img style="width: 16px;" src="../images/spinner.gif"/></span>
                </div>
                <div style="margin-bottom: 5px;">
                    <label>Category Assignment</label>
                    <select id="category_setter">
                        <?php
                        foreach ($allRejectionReasons as $rejectionReason_) {
                            if ($rejectionReason_->name != 'Uncategorized') {
                                echo "<option value='{$rejectionReason_->id}'>{$rejectionReason_->name}</option>";
                            }
                        }
                        ?>
                    </select>
                    <button id="assigned_selected_to_cat">Assign Selected</button>
                </div>
                <div>
                    <table style="width: auto;" id="reasons_table" class="tablesorter">
                        <thead>
                        <tr>
                            <th><input id="check_all" type="checkbox"/></th>
                            <th>Note</th>
                        </tr>
                        </thead>
                        <tbody id="reasons_list"></tbody>
                    </table>
                </div>
            <?php } ?>
        </div>
    </div>
    <script src="//ajax.googleapis.com/ajax/libs/jquery/1.10.2/jquery.min.js"></script>
    <script src="../script/tablesorter-2.17.3/js/jquery.tablesorter.min.js"></script>
    <script src="../script/tablesorter-2.17.3/js/jquery.tablesorter.widgets.min.js"></script>
<?php if($project) { ?>
    <script type="text/javascript">
        var project_id = <?php echo $project->id ?>;

        $(document).ready(function () {
            var $reasons_table = $('#reasons_table');

            $reasons_table.tablesorter({
                headers: {
                    0: { sorter: false }
                }
            });

            var $category_setter = $('#category_setter');
            var $reasons_list = $('#reasons_list');
            var $keyword_search = $('#keyword_search');
            var $assigned_selected_to_cat = $('#assigned_selected_to_cat');
            var $check_all = $('#check_all');
            var $spinner_wrap = $('#spinner_wrap');

            $assigned_selected_to_cat.click(function (e) {
                e.preventDefault();
                var $that_button = $(this);
                $that_button.prop('disabled', true);
                var selected = $('input.reason_chk:checked');
                var reason_id = $category_setter.val();
                var reason_name = $category_setter.find("option:selected").text();
                var errors = [];
                var keyword = $.trim($keyword_search.val());

                if (!reason_name || reason_name == 'Uncategorized') {
                    errors.push('Please select a category first.');
                }

                var selected_note_ids = [];

                selected.each(function () {
                    var $that_input = $(this);
                    var $row = $that_input.closest('tr');
                    selected_note_ids.push($row.attr('id').split('_').pop());
                });

                if (selected_note_ids.length < 1) {
                    errors.push('Please select at least one note.');
                }

                if (!keyword) {
                    errors.push('The keyword cannot be found.');
                }

                if (errors.length > 0) {
                    $that_button.prop('disabled', false);
                    alert(errors.join('\n'));
                    return false;
                }

                $.post(
                    'parallelsRejectionReasonCategorizerHelper.php',
                    {
                        set_category_for_reasons: selected_note_ids,
                        reason_id: reason_id,
                        keyword: keyword
                    },
                    function () {
                        selected.closest('tr').remove();
                        $that_button.prop('disabled', false);
                        $check_all.prop('checked', false);
                        $reasons_table.trigger('update');
                    }
                );

                return false;
            });

            $check_all.change(function () {
                if ($(this).is(':checked')) {
                    $('.reason_chk').prop('checked', true);
                } else {
                    $('.reason_chk').prop('checked', false);
                }
            });

            $keyword_search.keypress(function (e) {
                if (e.which == 13) {
                    var $that_input = $(this);
                    var keyword = $.trim($that_input.val());
                    get_reason_list(keyword);
                }
            });

            $keyword_search.change(function (e) {
                enable_disable_inputs_after_keyword_enter();
            });

            function add_row_to_reason_list(row) {
                var $row = $('<tr id="rrnid_' + row.reason_note_id + '"/>');
                $row.append('<td><input type="checkbox" class="reason_chk" /></td>');
                $row.append('<td>' + row.reason_note_note + '</td>');
                $reasons_list.append($row);
            }

            function get_reason_list(keyword) {
                $spinner_wrap.show();
                $.getJSON(
                    'parallelsRejectionReasonCategorizerHelper.php',
                    {
                        get_reason_list: 1,
                        project_id: project_id,
                        keyword: keyword
                    },
                    function (results) {
                        $reasons_list.empty();
                        $.each(results.data, function () {
                            add_row_to_reason_list(this);
                        });
                        enable_disable_inputs_after_keyword_enter();
                        $check_all.prop('checked', false);
                        $reasons_table.trigger('update');
                        $spinner_wrap.hide();
                    }
                );
            }

            function enable_disable_inputs_after_keyword_enter() {
                var to_do = true;

                if ($keyword_search.val()) {
                    to_do = false;
                }

                $category_setter.prop('disabled', to_do);
                $assigned_selected_to_cat.prop('disabled', to_do);
                $check_all.prop('disabled', to_do);
                $('input.reason_chk').prop('disabled', to_do);
            }

            get_reason_list(null);
        });
    </script>
<?php } ?>
<?php include('../includes/footer.php'); ?>