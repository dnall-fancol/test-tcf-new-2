<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');

if(!isset($_GET['projectId'])) throw new Exception('projectId not provided.');
$projectsT = new Projects();
$project = $projectsT->fetchById($_GET['projectId']);
if(!$project) throw new Exception('project not found.');

$usersT = new Users();
$designers = $usersT->getUsersByRoleName('Designer');
?>
    <!DOCTYPE html
        PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
        <title>Designer: Project Details Dashboard</title>
        <script src="//code.jquery.com/jquery-1.9.1.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/flick/jquery-ui-1.10.2.custom.min.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/designer_view.css"/>
        <script src="../script/jquery-ui-1.10.2.custom.min.js"></script>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <h5>Designer: Project Details View</h5>
            <div id="top-left-filters">
                <span>
                    <a href="DesignerMainView.php" title="Back to main list">
                        <img src="../images/arrow-left.png"/>
                    </a>
                </span>
            </div>
            <div id="top-right-filters">
                <span>
                    <img title="Hide hidden notes" src="../images/accept-note.png" id="hide-hidden-notes" />
                    <img title="Show hidden notes" src="../images/delete-note.png" id="show-hidden-notes" />
                </span>
            </div>
            <table id="main_table" class="tableWithFloatingHeader">
                <thead>
                <tr>
                    <th>Component</th>
                    <th>Subset</th>
                    <th>Card</th>
                    <th>Designers</th>
                    <th>RD1</th>
                    <th>RD2</th>
                    <th>RD3</th>
                    <th>RD4</th>
                    <th>App</th>
                    <th>EDR</th>
                    <th>
                        DM
                        <a title="Upload DM" target="_blank" href="../ProofReviewCenter/DesignMasterPSCreatorBulk.php">
                            <img class="table-header-image" src="../images/light-blue-plus.png"/>
                        </a>
                    </th>
                    <th>Notes</th>
                </tr>
                </thead>
                <tbody id="main_table_body"></tbody>
            </table>
        </div>
    </div>

    <div id="add_note_dialog" title="Add a Note">
        <form>
            <fieldset>
                <label for="note">Note</label>
                <textarea class="text ui-widget-content ui-corner-all" name="note"></textarea>
                <input type="hidden" name="subsetId" value=""/>
                <input type="hidden" name="requestUserId" value=""/>
                <input type="hidden" name="method" value="addNote"/>
            </fieldset>
        </form>
    </div>

    <div id="add_designer_dialog" title="Add a Designer">
        <form>
            <fieldset>
                <label for="note">Designer</label>
                <select name="user_id">
                    <?php
                    foreach($designers as $designer)
                    {
                        echo '<option value="'.$designer->id.'">'.$designer->getFirstInitialLastName().'</option>';
                    }
                    ?>
                </select>
                <input type="hidden" name="subsetId" value=""/>
                <input type="hidden" name="requestUserId" value=""/>
                <input type="hidden" name="method" value="addDesigner"/>
            </fieldset>
        </form>
    </div>

    <div id="hide_note_dialog" title="Hide this note?">
        <p>
            <span class="ui-icon ui-icon-alert" style="float: left; margin: 0 7px 20px 0;"></span>
            Are you sure you want to hide this note?
        </p>
        <form>
            <input type="hidden" name="method" value="hideNote"/>
            <input type="hidden" name="requestUserId" value=""/>
            <input type="hidden" name="id" value=""/>
        </form>
    </div>

    <div id="rd_dialog" title="RD Column Information">
        <div>
            <h5>Create new date</h5>

            <form id="create_new_date_rd">
                <fieldset>
                    <label for="estimate">Date Estimate</label>
                    <input type="text" name="estimate" id="rd_create_estimate" class="text ui-widget-content ui-corner-all" readonly="readonly" tabindex="-1" />
                    <input type="hidden" name="method" value="createRD"/>
                    <input type="hidden" name="subset_id" value=""/>
                    <input type="hidden" name="requestUserId" value=""/>
                    <input type="hidden" name="round" value=""/>

                    <button type="submit" class="ui-button ui-widget ui-state-default ui-corner-all ui-button-text-only"
                            role="button" aria-disabled="false">
                        <span class="ui-button-text">Create Date</span>
                    </button>
                </fieldset>
            </form>
        </div>
        <hr/>
        <div id="rd_dialog_mark_complete_wrap">
            <h5>Mark date complete</h5>

            <button id="rd_dialog_mark_complete_button" type="button" class="ui-button ui-widget ui-state-default ui-corner-all ui-button-text-only floating-form-button"
                    role="button" aria-disabled="false">
                <span class="ui-button-text">Mark <span id="mark_date_complete_date"></span> Complete</span>
            </button>
        </div>
    </div>

    <script type="text/javascript">
        var user = <?php echo json_encode($User->toArray()); ?>;
        var handler = 'DesignerProjectDetailsViewHandler.php';

        function getTableData() {
            $.get(
                'DesignerProjectDetailsViewHandler.php',
                {
                    method: 'viewTable',
                    requestUserId: user.id,
                    projectId: <?php echo $project->id; ?>
                },
                function(rows) {
                    mainTableBody.empty().append(rows);
                    $("#hide-hidden-notes").trigger('click');
                }
            );
        }

        $('#main_table_body').on("click", ".add_note_subset", function() {
            var thatClick = $(this);
            var thatRow = thatClick.closest('tr');
            var subsetId = thatRow.attr('id').split('_').pop();
            var addNoteDialog = $("#add_note_dialog");
            var form = addNoteDialog.find('form');
            form.find('input[name=subsetId]').val(subsetId);
            form.find('textarea[name=note]').val('');
            form.find('input[name=requestUserId]').val(user.id);
            addNoteDialog.dialog("open");
        });

        $('#main_table_body').on("click", ".col_rd", function() {
            lastUpdatedRDCol = $(this);
            var subset_id = lastUpdatedRDCol.closest('tr').attr('id').split('_').pop();
            var rdCreateForm = $("#create_new_date_rd");
            rdCreateForm.find('input[name=subset_id]').val(subset_id);
            rdCreateForm.find('input[name=requestUserId]').val(user.id);
            rdCreateForm.find('input[name=estimate]').val('');
            var colRound = 1;
            for(;colRound<5;colRound++) {
                if(lastUpdatedRDCol.hasClass('col_rd_'+colRound)) {
                    break;
                }
            }
            rdCreateForm.find('input[name=round]').val(colRound);
            if(!lastUpdatedRDCol.attr('id')) {
                $('#rd_dialog_mark_complete_wrap').hide();
            } else {
                $('#mark_date_complete_date').text(lastUpdatedRDCol.text());
                $('#rd_dialog_mark_complete_wrap').show();
            }
            $('#rd_dialog').dialog("open");
        });

        $("#add_designer_dialog").dialog({
            autoOpen: false,
            modal: true,
            buttons: {
                "Add Designer": function() {
                    var addDesignerDialog = $("#add_designer_dialog");
                    var form = addDesignerDialog.find('form');
                    $(this).dialog("close");
                    $.post(handler, form.serialize(), function(row) {
                        replaceRow(row);
                    });
                }
            }
        });

        $('#main_table_body').on("click", ".add_designer", function() {
            var thatClick = $(this);
            var thatRow = thatClick.closest('tr');
            var subsetId = thatRow.attr('id').split('_').pop();
            var addDesignerDialog = $("#add_designer_dialog");
            var form = addDesignerDialog.find('form');
            form.find('input[name=subsetId]').val(subsetId);
            form.find('input[name=requestUserId]').val(user.id);
            addDesignerDialog.dialog("open");
        });

        $('#main_table_body').on("change", ".col_app_checkbox", function() {
            var thatClick = $(this);
            var thatRow = thatClick.closest('tr');
            var subsetId = thatRow.attr('id').split('_').pop();
            var flag = (thatClick.is(':checked')) ? 1 : 0;
            setFlag(flag, 'App', subsetId);
        });

        $('#main_table_body').on("change", ".col_edr_checkbox", function() {
            var thatClick = $(this);
            var thatRow = thatClick.closest('tr');
            var subsetId = thatRow.attr('id').split('_').pop();
            var flag = (thatClick.is(':checked')) ? 1 : 0;
            setFlag(flag, 'EDR', subsetId);
        });

        function setFlag(val, typeName, subsetId) {
            $.post(handler, { subset_id: subsetId, type_name: typeName, flag: val, method: 'setFlag', requestUserId: user.id }, function(row) {
                replaceRow(row);
            });
        }
    </script>
    <script src="../script/designer-view-common.js"></script>
<?php include('../includes/footer.php'); ?>