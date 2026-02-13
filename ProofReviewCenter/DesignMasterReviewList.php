<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.DocumentTypes.php');
require_once('../includes/class.Projects.php');
require_once('../ProofReviewCenter/class.DesignMaster.php');

$documentTypesT = new DocumentTypes();
$projectsT = new Projects();

$allDocumentTypes = $documentTypesT->fetchAll();

$document_type_id = 1;

if(!empty($_GET['document_type_id'])) {
    $document_type_id = $_GET['document_type_id'];
}

$documentType = $documentTypesT->fetchById($document_type_id);

if(!$documentType) {
    throw new Exception('Unable to locate document type.');
}

$allProjectsList = $projectsT->fetchWithDocuments($documentType->id);

$users_with_assignment = array();
$force_filters = null;

if(isset($_REQUEST['force_filter_project']))
    $force_filters['project_code'] = $_REQUEST['force_filter_project'];

if(isset($_REQUEST['force_filter_assigned']))
    $force_filters['assigned'] = $_REQUEST['force_filter_assigned'];
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
		<title><?php echo $documentType->name; ?> List</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/jquery.tablesorter.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../ObjectManagementTools/ui/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="css/dm_disp.css"/>
        <script type="text/javascript" src="../ProofReviewCenter/js/dm_shared.js"></script>
        <style type="text/css">
            #filter_published { display: none; }
            #filter_subset { max-width: 160px; }
            #assign_proof_to { margin-left: 0px !important; }
            #bottom_settings { float: right; }
            #bottom_stats { float: left; }
            #dm_assign_spin { width: 16px; }
            .status_img { width: 14px; }
            tr.dm_row td select { padding: 1px; max-width: 110px; }
            #content, #contatiner { width: 1060px !important; }
            #top_nav_main { width: 1100px; }
            div.top-row { margin-bottom: 15px; border-bottom: 1px solid black; padding-bottom: 4px; }
            div.top-row h4 { display: inline; border-bottom: none; }
            #create_dm_selector { float: right; }
            select { padding: 2px; }
        </style>
	</head>
<body>
 <div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <div id="design_masters_wrapper">
                <div class="top-row">
                    <h4><?php echo $documentType->name; ?> List</h4>

                    <select id="create_dm_selector">
                        <option value="">Create</option>

                        <?php foreach($allDocumentTypes as $allDocumentType_) { ?>
                            <option value="<?php echo $allDocumentType_->id; ?>">Create <?php echo $allDocumentType_->name; ?></option>
                        <?php } ?>
                    </select>
                </div>

                <div>
                    <select id="filter_documenttypeid" class="dm_filter" style="margin-left: 0px;">
                        <option value="0">Document Type</option>
                        <?php
                        foreach($allDocumentTypes as $documentType_) {
                            $sel = '';

                            if($documentType_->id === $documentType->id) {
                                $sel = 'selected="selected"';
                            }

                            echo "<option {$sel} value=\"{$documentType_['id']}\">{$documentType_['name']}</option>";
                        }
                        ?>
                    </select>

                    <select id="filter_dmproject">
                        <option value="">Project</option>
                    </select>

                    <select id="filter_subset">
                        <option value="">Subset</option>
                    </select>

                    <select id="filter_returned" class="dm_filter">
                        <option value="0">No Return Preference</option>
                        <option selected="selected" value="not_returned">Not Returned</option>
                        <option value="returned">Returned</option>
                    </select>

                    <select id="filter_published" class="dm_filter">
                        <option value="0">No Publish Preference</option>
                        <option selected="selected" value="published">Published</option>
                        <option value="not_published">Not Published</option>
                    </select>

                    <select id="filter_downloaded" class="dm_filter">
                        <option selected="selected" value="0">No DL Preference</option>
                        <option value="downloaded">Downloaded</option>
                        <option value="not_downloaded">Not Downloaded</option>
                    </select>

                    <select id="filter_assigned" class="dm_filter">
                        <option selected="selected" value="0">No Asgn Preference</option>
                        <option value="assigned">Assigned</option>
                        <option value="not_assigned">Not Assigned</option>
                    </select>
                </div>

                <div>
                    <table cellpadding="0" cellspacing="0" id="design_masters_list">
                        <thead>
                        <tr>
                            <th width='20'><input id="select_all_viewable" type="checkbox"/></th>
                            <th>Name</th>
                            <th width='20' title="Round">R</th>
                            <th width='35' title="Published date">Pub</th>
                            <th width='35' title="File uploaded by">Up By</th>
                            <th width='35' title="File downloaded by">DL By</th>
                            <th width='35' title="File download date">DL Date</th>
                            <th width='35' title="File assigned to">Assignment</th>
                            <th width='35' title="Assigned date">Asgn</th>
                            <th width='20' title="Approval status">App</th>
                            <th>Subsets</th>
                        </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>

                <div id="bottom_stats">
                    <label>Total Design Masters: <span id="bottom_stats_total_design_masters"></span></label>
                </div>

                <div id="bottom_settings">
                    <label>Bulk Routing: </label>
                    <?php
                    echo "<select id='assign_unassigned_viewable_to'>
                            <option value='0'>Route to:</option>";
                                $usersWithProofRole = $Login->getAllUsersForDMSelect();
                                while($proofUserRow = mysql_fetch_assoc($usersWithProofRole)) {
                                    echo "<option value='{$proofUserRow['user_id']}'>{$proofUserRow['first_name']} {$proofUserRow['last_name']}</option>";
                                }
                    echo "</select>";
                    ?>
                </div>
            </div>
        </div>
</div>
<script type="text/javascript">
    var users_with_assignment = <?php sort($users_with_assignment); echo json_encode($users_with_assignment); ?>;
    var force_filters = <?php echo json_encode($force_filters); ?>;
    var document_type_id = <?php echo $documentType->id; ?>;
    var all_projects_list = <?php echo json_encode($allProjectsList->toArray()); ?>;

    $('#assign_proof_to').live('change', function() {
        change_assignment_shared($(this).parent().parent().attr('id').split('_').pop(), $(this).val(), '', document_type_id);
    });

    $('#assign_unassigned_viewable_to').change(function() {
        $(this).after('<img src="../images/spinner.gif" id="dm_assign_spin"/>');
        var dms = '';
        var selected_dms = $('.dm_chk:visible:checked');
        if(selected_dms.length == 0) {
            alert('Please select Design Masters to bulk route.');
            $(this).val(0);
            $('#dm_assign_spin').remove();
            return;
        }

        selected_dms.each(function() {
            var dm_id = $(this).parent().parent().attr('id').split('_').pop();
            dms += dm_id+',';
        });

        $.ajax({
            type: "POST",
            url: "../ProofReviewCenter/class.DesignMaster.php",
            data: "change_assignment_bulk="+dms+"&new_assignment_id="+$(this).val(),
            dataType: "text",
            success: function() {
                window.location = "DesignMasterReviewList.php?document_type_id="+document_type_id;
            }
        });
    });

    function add_users_to_assignment_select() {
        var filter_assigned = $('#filter_assigned');

        $.each(users_with_assignment, function(k,v) {
            if(k && v && k != 0)
                filter_assigned.append('<option value="'+k+'">'+v+'</option>');
        });
    }

    $("#select_all_viewable").change(function() {
        if($(this).is(':checked'))
            $('.dm_chk:visible').attr('checked', 'checked');
        else
            $('.dm_chk:visible').attr('checked', '');
    });

    $('#create_dm_selector').change(function() {
        var typeId = $(this).val();

        if(typeId) {
            window.location = "DesignMasterPSCreatorBulk.php?document_type_id=" + typeId;
        }
    });
</script>
<script type="text/javascript" src="js/dm_disp.js?v=10"></script>
<?php include('../includes/footer.php'); ?>