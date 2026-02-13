<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.LicensingBlacklistSubjects.php');
require_once('../includes/class.Projects.php');

$licensingBlistT = new LicensingBlacklistSubjects();

if(isset($_GET['get_project_exclusions']))
{
    $exT = new LicensingBlacklistSubjectProjectExclusions();
    $projectExclusions = $exT->fetchByLicensingBlacklistSubjectId($_GET['get_project_exclusions']);
    $exclusionsArr = array();
    foreach($projectExclusions as $prEx) {
        $exclusionsArr[] = $prEx->toArray();
    }
    echo json_encode($exclusionsArr);
    exit();
}
else if(isset($_POST['create_project_exclusion']))
{
    $sub = $licensingBlistT->fetchById($_POST['id']);
    $newEx = $sub->addProjectExclusion($_POST['project_id'], $User->id);
    echo json_encode($newEx->toArray());
    exit();
}
else if(isset($_POST['delete_project_exclusion']))
{
    $exT = new LicensingBlacklistSubjectProjectExclusions();
    if($ex = $exT->fetchByLicensingBlacklistSubjectIdAndProjectId($_POST['subject_id'], $_POST['project_id'])) {
        $ex->delete();
    }
    exit();
}
else if(isset($_POST['update_block_property']))
{
    $sub = $licensingBlistT->fetchById($_POST['id']);
    $sub[$_POST['prop']] = $_POST['newVal'];
    $sub->save();
}
else if(isset($_POST['create']))
{
    if(!$licensingBlistT->fetchByName($_POST['first_name'], $_POST['last_name']))
    {
        $newId = $licensingBlistT->insert(
            array(
                'first_name' => $_POST['first_name'],
                'last_name' =>$_POST['last_name'],
                'block_autos' =>$_POST['block_autos'],
                'block_relics' =>$_POST['block_relics'],
                'block_all' =>$_POST['block_all'],
                'created_by' => $User->id
            )
        );
        $newSub = $licensingBlistT->fetchById($newId);
        echo json_encode($newSub->toArray());
    }
    else
    {
        echo json_encode(array('error' => 1, 'message' => "Subject {$_POST['first_name']} {$_POST['last_name']} already exists on the blacklist"));
    }
    exit();
}
else if(isset($_POST['delete']))
{
    $delSub = $licensingBlistT->fetchById($_POST['delete']);
    if($delSub) $delSub->delete();
    exit();
}
else if(isset($_GET['find']))
{
    $entries = $licensingBlistT->findByName($_GET['first_name'], $_GET['last_name']);
}
else
{
    $entries = $licensingBlistT->fetchStartPage();
}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>TCF :: Licensing Blacklist</title>
    <link rel="stylesheet" type="text/css" href="../css/styles.css"/>
    <link rel="stylesheet" type="text/css" href="//code.jquery.com/ui/1.10.4/themes/smoothness/jquery-ui.css"/>
    <style type="text/css">
        table tbody tr td img { width: 13px; }
        #subjects { float: left; width: 550px; }
        form label { display: inline; margin-right: 5px; }
        form input[type="text"] { margin-right: 12px; }
        #main_content { width: 98%; }
        #forms_wrap { width: 300px; float: right; text-align: center; }
        #forms_wrap h5 { padding-bottom: 0; margin-bottom: 5px; }
        #create_subject_wrap { margin-top: 25px; }
        form input[type="submit"] { margin-top: 10px; }
        table thead tr th { font-size: 11px; }
        #project_exclusions { display: none; }
    </style>
</head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<div id="content">
    <div id="main_content">
        <div id="forms_wrap">
            <div>
                <form method="get" action="">
                    <h5>Search Subjects</h5>

                    <div>
                        <label>First</label>
                        <input type="text" name="first_name" value="<?php if(isset($_GET['first_name'])) echo $_GET['first_name']; ?>"/>
                    </div>

                    <div>
                        <label>Last</label>
                        <input type="text" name="last_name" value="<?php if(isset($_GET['last_name'])) echo $_GET['last_name']; ?>"/>
                    </div>

                    <div>
                        <input name="find" type="submit" value="Search"/>
                    </div>
                </form>
            </div>
            <div id="create_subject_wrap">
                <form id="create_subject" method="post" action="">
                    <h5>Add Subject</h5>

                    <div>
                        <label>First</label>
                        <input type="text" id="first_name"/>
                    </div>

                    <div>
                        <label>Last</label>
                        <input type="text" id="last_name"/>
                    </div>

                    <div>
                        <input type="checkbox" id="block_autos"/>
                        <label>Autos</label>

                        <input type="checkbox" id="block_relics"/>
                        <label>Relics</label>

                        <input type="checkbox" id="block_all"/>
                        <label>All</label>
                    </div>

                    <div>
                        <input type="submit" value="Add"/>
                    </div>
                </form>
            </div>
        </div>
        <div id="subjects">
            <h5>Blacklisted Subjects</h5>
            <table>
                <thead>
                <tr>
                    <th>First Name</th>
                    <th>Last Name</th>
                    <th>Autos</th>
                    <th>Relics</th>
                    <th>All</th>
                    <th>Excluded</th>
                    <th>User</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                <?php
                foreach($entries as $lbSubject) {
                    echo '<tr class="blacklisted-subject" id="lbsub_'.$lbSubject->id.'">';
                    echo '<td>'.$lbSubject->first_name.'</td>';
                    echo '<td>'.$lbSubject->last_name.'</td>';
                    echo '<td>'.$lbSubject->checkboxDisplayProp('block_autos').'</td>';
                    echo '<td>'.$lbSubject->checkboxDisplayProp('block_relics').'</td>';
                    echo '<td>'.$lbSubject->checkboxDisplayProp('block_all').'</td>';
                    echo '<td><a title="View and add exclusions" href="javascript:void(0);" class="view-edit-exclusions">'.count($lbSubject->getProjectExclusions()).' projects</a></td>';
                    echo '<td>'.$lbSubject->getCreatedBy()->getFirstInitialLastName().'</td>';
                    echo '<td><a title="Remove subject" class="remove-subject" href="javascript:void(0);"><img src="../images/red_x.png"/></a></td>';
                    echo '</tr>';
                }
                ?>
                </tbody>
            </table>
        </div>
    </div>
    <div id="project_exclusions" title="Exclusions">
        <span class="project_exclusions_id" style="display: none;" id="prexid_"></span>
        <div>
            <h5>Exclude a project</h5>
            <select id="project_exclusion_project_selector">
                <option value="">Select a project</option>
                <?php
                $projectsT = new Projects();
                foreach($projectsT->fetchActiveAndNotShipped('code') as $projectEx) {
                    echo '<option value="'.$projectEx->id.'">'.$projectEx->code.'</option>';
                }
                ?>
            </select>
        </div>

        <div>
            <h5>Current Exclusions</h5>
            <table>
                <thead>
                <tr>
                    <th>Project</th>
                    <th></th>
                </tr>
                </thead>
                <tbody id="current_exclusions"></tbody>
            </table>
        </div>
    </div>
</div>
</div>
<script src="//code.jquery.com/jquery-1.10.2.js"></script>
<script src="//code.jquery.com/ui/1.10.4/jquery-ui.js"></script>
<script type="text/javascript">
    $(document).ready(function() {
        $('#create_subject').submit(function(e) {
            e.preventDefault();
            var first_name = $.trim($('#first_name').val());
            var last_name = $.trim($('#last_name').val());

            var block_all = 0;
            var block_autos = 0;
            var block_relics = 0;

            if($('#block_all').is(':checked')) {
                block_all = 1;
            } else {
                if($('#block_autos').is(':checked')) {
                    block_autos = 1;
                }
                if($('#block_relics').is(':checked')) {
                    block_relics = 1;
                }
            }

            if(!first_name && !last_name) {
                alert('Provide either a first or last name.');
                return false;
            }

            if(block_all === 0 && block_autos === 0 && block_relics === 0) {
                alert('Please select at least one subset type to block');
                return false;
            }

            var bl = {
                create: 1,
                first_name: first_name,
                last_name: last_name,
                block_all: block_all,
                block_autos: block_autos,
                block_relics: block_relics
            };

            $.post('licensingBlacklist.php', bl, function(subject) {
                if(subject.hasOwnProperty('error') && subject.error === 1) {
                    alert(subject.message);
                    return false;
                } else {
                    window.location = "licensingBlacklist.php";
                }
            }, 'json');

            return false;
        });

        $('#block_all').change(function() {
            if($(this).is(':checked')) {
                $('#block_autos').prop('checked', false);
                $('#block_relics').prop('checked', false);
            }
        });

        $('#block_autos, #block_relics').change(function() {
            if($(this).is(':checked')) {
                $('#block_all').prop('checked', false);
            }
        });

        $("#project_exclusions").dialog({
            autoOpen: false
        });

        $("a.view-edit-exclusions").click(function(e) {
            e.preventDefault();
            var currentEx = $('#current_exclusions');
            currentEx.empty();
            $("#project_exclusion_project_selector")[0].selectedIndex = 0;
            var blSubId = $(this).closest('tr').attr('id').split('_').pop();
            $('#project_exclusions').find('.project_exclusions_id').attr('id', 'prexid_'+blSubId);

            $.getJSON('licensingBlacklist.php?get_project_exclusions='+blSubId, function(exclusions) {
                $.each(exclusions, function() {
                    addExclusionToTbody(this, currentEx);
                });
                wireDeleteProjectExclusionUp();
            });

            $("#project_exclusions").dialog("open");

            return false;
        });

        $('#project_exclusion_project_selector').change(function() {
            var that = $(this);
            var projectId = that.val();
            if(projectId) {
                var subId = $('#project_exclusions').find('.project_exclusions_id').attr('id').split('_').pop();
                $.post(
                    'licensingBlacklist.php',
                    { create_project_exclusion : 1, id : subId, project_id : projectId},
                    function(newExclusion) {
                        addExclusionToTbody(newExclusion, $('#current_exclusions'));
                        wireDeleteProjectExclusionUp();
                    },
                    'json'
                );
                $("#project_exclusion_project_selector")[0].selectedIndex = 0;
            }
        });

        $('.updateSubjectBlock').change(function() {
            var that = $(this);
            var newChecked = (that.is(':checked')) ? 1 : 0;
            var idSplit = that.attr('id').split('_')
            var subId = idSplit.pop();
            var prop = 'block_'+idSplit.pop();

            if(newChecked === 0 &&
                !$('#updateSubjectBlockid_block_all_'+subId).is(':checked') &&
                !$('#updateSubjectBlockid_block_relics_'+subId).is(':checked') &&
                !$('#updateSubjectBlockid_block_autos_'+subId).is(':checked')) {
                alert('At least one block must be enabled. Press the red x if you want to remove the subject from the blacklist.');
                that.prop('checked', true);
                return;
            }

            $.post(
                'licensingBlacklist.php',
                { update_block_property : 1, id : subId, prop : prop, newVal : newChecked }
            );
        });

        $('tr.blacklisted-subject')
            .off('click', 'a.remove-subject', removeSubject)
            .on('click', 'a.remove-subject', removeSubject);
    });

    function wireDeleteProjectExclusionUp() {
        $('.delete_project_exclusion').click(function() {
            var that = $(this);
            var row = that.closest('tr');
            var rowIdSplit = row.attr('id').split('_');
            var projectId = rowIdSplit.pop();
            var subId = rowIdSplit.pop();

            $.post(
                'licensingBlacklist.php',
                { delete_project_exclusion: 1, subject_id : subId, project_id : projectId },
                function() {
                    row.remove();
                    updateNumProjectsExcluded(subId);
                }
            )
        });
    }

    function updateNumProjectsExcluded(subId) {
        var subRow = $('#lbsub_'+subId);
        var countWrap = subRow.find('.view-edit-exclusions');

        $.getJSON('licensingBlacklist.php?get_project_exclusions='+subId, function(exclusions) {
            countWrap.text(exclusions.length+' projects');
        });
    }

    function addExclusionToTbody(exclusion, tBody) {
        var row = $('<tr id="projectex_'+exclusion.licensing_blacklist_subject_id+'_'+exclusion.project_id+'"/>');
        row.append($('<td/>').append(exclusion.project.code));
        row.append($('<td/>').append('<a title="Delete project exclusion" class="delete_project_exclusion" href="javascript:void(0);"><img src="../images/red_x.png"/></a>'));
        tBody.append(row);
        updateNumProjectsExcluded(exclusion.licensing_blacklist_subject_id);
    }

    function removeSubject(e) {
        e.preventDefault();
        var subjectEle = $(this).closest('tr');
        var subjectId = subjectEle.attr('id').split('_').pop();

        $.post('licensingBlacklist.php', { delete: subjectId });
        subjectEle.remove();
    }
</script>
</body>
</html>