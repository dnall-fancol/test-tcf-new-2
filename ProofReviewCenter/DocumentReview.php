<?php
require_once('../login/loginChecker.php');
require_once('../Messaging/class.userPreferences.php');

$user_preferences = new MessagingUserPreferences($User->id);

if(!isset($_GET['document_id']) || !is_numeric($_GET['document_id']))
    die('Error: No document specified.');

$document_id = mysql_real_escape_string($_GET['document_id']);

$document = Document::load($document_id);
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
<meta http-equiv="Pragma" content="no-cache">
<meta http-equiv="Expires" content="0">
<title>Document Review Center</title>
<link href="../css/styles.css" rel="stylesheet" media="all" type="text/css" />
<script src="js/jquery-1.4.2.min.js"></script>
<script type="text/javascript" src="../script/moment.min.js"></script>
<script type="text/javascript" src="js/fancybox/jquery.fancybox-1.3.1.pack.js"></script>
<script type="text/javascript" src="js/fancybox/jquery.easing-1.3.pack.js"></script>
<script type="text/javascript" src="../ProofReviewCenter/js/document.js"></script>
<script type="text/javascript" src="../ProofReviewCenter/js/document_page.js"></script>
<script type="text/javascript" src="../ProofReviewCenter/js/document_page_annotation.js"></script>
    <script type="text/javascript" src="../ProofReviewCenter/js/document_page_annotation_comment.js"></script>
<script type="text/javascript" src="../ProofReviewCenter/js/document_page_category.js"></script>
<script type="text/javascript" src="../ProofReviewCenter/js/document_common.js"></script>
<script type="text/javascript" src="../ProofReviewCenter/js/dm_shared.js"></script>
<script type="text/javascript" src="../script/json2.js"></script>
<link rel="stylesheet" href="js/fancybox/jquery.fancybox-1.3.1.css" type="text/css" media="screen" />
<link rel="stylesheet" href="css/doc_review.css" type="text/css" media="screen" />
<style type="text/css">
    .attach_subset_to_page { max-width: 210px; }
    #back_to_dm_list_button img { width: 16px; vertical-align: middle; margin-bottom: 5px; margin-left: 10px; }
</style>
</head>
<body>
<div id="contatiner">
    <?php include('../includes/header.php'); ?>
    <?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="proof_top_info">
            <h2 class="document_heading" id="document_name"></h2>
            <h2 class="document_heading" id="document_round"></h2>
            <h2 class="document_heading" id="document_published">This proof is not published</h2>
            <select id="assign_proof_to">
                <option value="0">Route to:</option>
                <option value="24">Kevin Rio</option>
                <?php
                    $usersWithProofRole = $Login->getAllUsersForDMSelect();
                    while($proofUserRow = mysql_fetch_assoc($usersWithProofRole)) {
                        if($proofUserRow['user_id'] != $UserID) {
                            echo "<option value='{$proofUserRow['user_id']}'>{$proofUserRow['first_name']} {$proofUserRow['last_name']}</option>";
                        }
                    }
                ?>
            </select>
            <a title='View DM list for this project' id='back_to_dm_list_button' href='DesignMasterReviewList.php?force_filter_project=' href='javascript:;'><img src='../images/arrow-left.png'/></a>
            <span id="download_document_wrapper"><a class="button2" href="javascript:;" id="download_document">Download Document</a></span>
        </div>
        <div id="main_content">

            <div id="overall_options">

                <a class="select_specified button2" id="select_all" href="javascript:;" title="">Select All</a>
                <a class="select_specified button2" id="select_none" href="javascript:;" title="">Select None</a>
                <a class="select_specified button2" id="select_pending" href="javascript:;" title="">Select Pending</a>
                <a class="select_specified button2" id="select_approved" href="javascript:;" title="">Select Approved</a>
                <a class="select_specified button2" id="select_rejected" href="javascript:;" title="">Select Rejected</a>

                <hr class="proof_side" />

                <a class="action_specified approve_selected_button button2" id="action_A" href="javascript:;" title="">Approve Selected</a>
                <a class="action_specified button2" id="action_R" href="javascript:;" title="">Reject Selected</a>
                <a class="action_specified button2" id="action_P" href="javascript:;" title="">Pending Selected</a>

                <hr class="proof_side" />

                <?php if($document->get_document_type_name() === 'Solicitation' || $document->get_document_type_name() === 'Packaging') { ?>
                    <a href="javascript:;" class="button2" id="return_to_rex">Return Proofset</a>
                <?php } else { ?>
                    <a href="javascript:;" class="button2" id="return_to_rex">Return to Rex</a>
                <?php } ?>
                <form style="display: none;" id="upload_returned_file" name="upload_dm" action="../ProofReviewCenter/class.DesignMaster.php" method="post" enctype="multipart/form-data">
                    <b>The <?php echo $document->get_document_type_name(); ?> has been returned.</b><br/><br/>
                    If necessary, you can reattach the <?php echo $document->get_document_type_name(); ?> here.
                    <input type="file" name="file" id="returned_file" />
                    <br />
                    <input id="return_document_to_rex" type="hidden" name="return_document_to_rex" />
                    <input class="submit" id="submit_return_to_rex_file" type="submit" name="submit" value="Upload" />
                </form>
            </div>

            <div id="table_res">
                <div id="rowsContainer"></div>
            </div>
            <ul id="return_errors"></ul>
            <?php
            if(stripos($User->company, 'rex') !== false) {
                echo "<a id='unpublish_button' class='button2' href='javascript:;'>Unpublish</a>";
                echo "<a id='republish_button' class='button2' href='javascript:;'>Republish</a>";
            }
            ?>
            <div id="previous_versions" style="margin-left: 120px;"></div>
        </div>
    </div>
<script type="text/javascript">
    var doc_ = {};
    var user = {'id': <?php echo $User->id; ?>, 'username': '<?php echo $User->username; ?>'};
    var user_preferences = <?php echo json_encode($user_preferences); ?>;
    var is_rex_user = false;

    $(document).ready(function() {
        doc_ = new doc();
        doc_.load_document_from_dm(<?php echo $document_id; ?>);
        $('#document_name').html(doc_.uploaded_name);
        $('#document_round').html('Round: '+doc_.version);
        var back_to_dm_list_button = $('#back_to_dm_list_button');
        back_to_dm_list_button.attr('href', back_to_dm_list_button.attr('href')+doc_.project.code);

        $.each(doc_.pages, function() {
            $('#rowsContainer').append(this.get_review_row());
        });

        if(doc_.returned == 1) {
            if(doc_.returned_name)
                var ret_txt = "Download returned file <a href='design_master_return_uploads/"+doc_.returned_name+"'>here</a>.";
            else
                var ret_txt = "It was not returned with a file.";

            $('#return_to_rex').replaceWith('<?php echo $document->get_document_type_name(); ?> was returned on '+doc_.format_dt(doc_.dt_returned)+'.<br/><br/>'+ret_txt);
            show_address_boxes();
        }

        if(doc_.published == 0){
            $('#document_published').css({'display': 'inline', 'margin-left': '25px'});
            $('#unpublish_button').hide();
            $('#republish_button').show();
        } else {
            $('#unpublish_button').show();
            $('#republish_button').hide();
        }

        $("#assign_proof_to option[value="+doc_.assigned_to+"]").attr("selected","selected");

        if(doc_.downloaded_by != 0 && doc_.downloaded_by != user.id && doc_.uploaded_by != user.id) {
            $('#download_document_wrapper').fadeOut(function() {
                $(this).append('<span style="margin-left: 10px;">Downloaded by '+doc_.downloaded_by_user.username+'</span>').fadeIn();
            });
        }

        <?php if($User->is_rex_user()) { ?>
        $('#return_to_rex').hide();
        is_rex_user = true;
        $.ajax({
            type: "POST",
            url: "../includes/projectPickerSelects.php",
            data: "getSubsetsFromProject=1&prefix_component=1&projectId="+doc_.project.id,
            dataType: "text",
            cache: true,
            success: function(r) {
                var subset_page_select_ = $('<select class="attach_subset_to_page"></select>');
                subset_page_select_.append('<option value="0">Subsets</option>');
                subset_page_select_.append(r);
                $('.categories_holder').each(function() {
                    var sel = subset_page_select_.clone();
                    $(this).append(sel);
                    var cat = this;
                    $(sel).find('option').each(function() {
                        if($(cat).find('#subsetlink_'+$(this).val()).length)
                            $(this).remove();
                    });
                });
                make_returned_not_editable();
            }
        });
        <?php } else { echo "is_rex_user = false;"; echo "make_returned_not_editable();"; } ?>
        if(parseInt(doc_.version) > 1) {
            var previousVersions = doc_.load_previous_versions();
            var prevVersionsWrap = $('#previous_versions');
            $.each(previousVersions, function() {
                var rowsContainer = $('<div/>');
                rowsContainer.append('<h6>Pages from round '+this.version);
                $.each(this.pages, function() {
                    rowsContainer.append(this.get_review_row(false));
                });
                prevVersionsWrap.append(rowsContainer);
            });
        }
        $("a.image_displays").fancybox();
    });

    function make_returned_not_editable() {
        if(doc_.returned == 1) {
            if(is_rex_user === false) {
                $('.action_specified').hide();
                $('.add_comment').hide();
            } else {
                $('.action_specified').not('.approve_selected_button').hide();
            }
            $('.attach_subset_to_page').hide();
            $('.new_annotation').hide();
            $('.add_annotation_button').hide();
            $('.star_annotation').hide();
            $('.delete_annotation').remove();
            $('.proof_side').first().remove();
            $('.status_display').removeClass('status_display').addClass('status_display_replacer');
            //$('.address_annotation').hide();
        }
    }

    $('#unpublish_button').click(function() {
        $.ajax({
            type: "POST",
            url: "class.DesignMaster.php",
            data: "unpublish="+doc_.id,
            dataType: "text",
            success: function(data) {
                window.location = window.location;
            }
        });
    });

    $('#republish_button').click(function() {
        $.ajax({
            type: "POST",
            url: "class.DesignMaster.php",
            data: "republish="+doc_.id,
            dataType: "text",
            success: function(data) {
                window.location = window.location;
            }
        });
    });

    $('.attach_subset_to_page').live('change', function() {
        var page_id = $(this).parent().parent().attr('id').split('_').pop();
        var subset_id = $(this).val();
        if(!subset_id || !page_id) {
            return;
        }
        var that = this;
        var subset_name = $(this).find('option:selected').text();
        $.ajax({
            type: "POST",
            url: "class.DesignMaster.php",
            data: "attach_subset_to_page="+page_id+"&attach_subset_to_page_="+subset_id,
            dataType: "text",
            success: function(data) {
                $(that).before('<span class="individual_category" id="categoryid_'+data+'"><a title="View Subset Details" target="_blank" href="../Dashboard/DashSubsetDetails.php?subsetId='+subset_id+'">'+subset_name+'</a></span>');
                $(that).find('option:selected').remove();
                $(that).val(0);
            }
        });
    });

    $('#download_document').live('click', function() {
        window.open("_download_document.php?document_id="+doc_.id, "Download Document");
    });

    $('.individual_annotation').live('mouseover mouseout', function(event) {
        if (event.type == 'mouseover') {
            $(this).find('.delete_annotation').show();
        } else {
            $(this).find('.delete_annotation').hide();
        }
    });

    $('.delete_annotation').live('click', function() {
        var annotation_element = $(this).parent();
        var page_element = annotation_element.parent().parent().parent();

        if(window.confirm("Are you sure you want to delete this annotation?")) {
            var page = doc_.find_page(page_element.attr('id').split('_').pop());
            page.delete_annotation_by_id(annotation_element.attr('id').split('_').pop());

            annotation_element.slideUp(function() {
                $(this).remove();
            });
        }
    });

    $('.star_annotation').live('click', function() {
        var annotation_element = $(this).parent();
        var page_element = annotation_element.parent().parent().parent();

        var page = doc_.find_page(page_element.attr('id').split('_').pop());
        var annotation = page.find_annotation(annotation_element.attr('id').split('_').pop());
        annotation.toggle_star();
        annotation.save();

        $(this).children('img').attr('src', annotation.get_star_image());
    });

    $('#assign_proof_to').live('change', function() {
        var new_assignment = $(this).val();
        if(doc_.assigned_to == new_assignment) { return; }
        doc_.change_assignment(new_assignment);
    });

    $('.add_annotation_button').live('click', function() {
        var input_element = $(this).parent().children('.new_annotation');
        var page_element = $(this).parent().parent().parent();
        var page = doc_.find_page(page_element.attr('id').split('_').pop());
        page.add_annotation(input_element.val(), user);
        $(page_element).replaceWith(page.get_review_row());
    });

    $('.new_annotation').live('click', function() {
        if($(this).val().indexOf('Add an annotation to page') !== -1) {
            $(this).val('');
        }
    });

    $('#return_to_rex').live('click', function() {
        $('#return_to_rex').fadeOut();
        $('#return_errors').empty();
        doc_.check_if_returnable();
        if(doc_.return_errors.length > 0) {
            $('#return_to_rex').fadeIn();
            $.each(doc_.return_errors, function() {
                $('#return_errors').append('<li>'+this+'</li>');
            });
            $("html, body").animate({ scrollTop: $(document).height()+500 }, 1000);
        } else {
            doc_.return_to_rex();
            $('#return_to_rex').hide();
            $('#table_res').slideUp();
            $('#return_document_to_rex').val(doc_.id);
            $('#upload_returned_file').fadeIn();
        }
    });

    $('#upload_returned_file').submit(function() {
        var file = $('#returned_file').val();

        if(!file || $.trim(file) == "") {
            alert('This document cannot be returned until the design is attached.');
            return false;
        }
    });

    function change_page_status(page_id, change_to, page_row_object, change_type, ajax_async) {
        ajax_async = typeof ajax_async !== 'undefined' ? ajax_async : true;
        var page = doc_.find_page(page_id);

        if(change_type == 'direct') {
            page.status = change_to;
        } else if(change_type == 'circular') {
            if(page.status == 'P') {
                page.status = 'A';
            } else if(page.status == 'A') {
                page.status = 'R';
            } else if(page.status == 'R') {
                page.status = 'P';
            }
        }

        page.save(ajax_async);
        $(page_row_object).replaceWith(page.get_review_row());
    }

    $('.status_display').live('click', function() {
        var page_row_object = $(this).parent().parent();
        var page_id = page_row_object.attr('id').split('_').pop();
        change_page_status(page_id, '', page_row_object, 'circular');
    });

    $('.action_specified').live('click', function() {
        var type = $(this).attr('id').split('_').pop();
        var redirect_after_update = false;
        if(user_preferences && user_preferences.dm_review_redirect_to_list_after_approve_selected == 1) {
            redirect_after_update = true;
        }
        var changeStatusAsyncType = true;
        if(redirect_after_update) {
            changeStatusAsyncType = false;
        }

        $('#rowsContainer .page').each(function() {
            if(!$(this).find('.page_checker').is(':checked')) { return; }
            var page_id = $(this).attr('id').split('_').pop();
            change_page_status(page_id, type, this, 'direct', changeStatusAsyncType);
        });

        if(type === 'A')
        {
            if(doc_.returned == 1)
                make_returned_not_editable();

            if(redirect_after_update) {
                window.location = "../ProofReviewCenter/DesignMasterReviewList.php?document_type_id="+doc_.document_type_id;
            }
        }
    });

    $('.add_comment').live('click', function() {
        var anno_id = $(this).parent().attr('id').split('_').pop();
        var html_for_comm = $('<div id="comm_wrap"></div>');
        html_for_comm.append('<input style="width: 250px;" type="text" class="new_com_txt"><a id="addcomto_'+anno_id+'" class="add_com_ button2" style="margin-left: 75px;" href="javascript:;">Add Comment</a>');

        $.fancybox(
            html_for_comm.html(),
            {
                'autoDimensions'	: false,
                'width'         	: 260,
                'height'        	: 55
            }
        );
    });

    function show_address_boxes() {
        $('.address_annotation').css({display: 'inline'});
    }

    $('.add_com_').live('click', function() {
        var anno_id = $(this).attr('id').split('_').pop();
        var page_element = $('#annotationid_'+anno_id).parent().parent().parent();
        var page_id = page_element.attr('id').split('_').pop();
        var comment_txt = $(this).parent().find('.new_com_txt').val();

        var page = doc_.find_page(page_id);
        var annotation = page.find_annotation(anno_id);
        annotation.add_comment(comment_txt, user);
        annotation.save();
        $(page_element).replaceWith(page.get_review_row());
        if(doc_.returned == 1)
        {
            show_address_boxes();
            make_returned_not_editable();
        }

        $.fancybox.close();
    });

    $('.address_annotation').live('click', function() {
        var anno_element = $(this).parent();
        var anno_id = anno_element.attr('id').split('_').pop();
        var page_element = anno_element.parent().parent().parent();
        var page_id = page_element.attr('id').split('_').pop();

        if($(this).is(':checked')) {
            var checked = true;
            anno_element.addClass('addressed');
        } else {
            var checked = false;
            anno_element.removeClass('addressed');
        }

        var page = doc_.find_page(page_id);
        var annotation = page.find_annotation(anno_id);
        annotation.addressed = (checked) ? 1 : 0;
        annotation.save();
    });

    $('.select_specified').live('click', function() {
        var select_type = $(this).attr('id').split('_').pop();
        $('#rowsContainer .page').each(function() {
            var page_checker = $(this).find('.page_checker');
            page_checker.attr('checked', false);

            if(select_type == 'all')
                page_checker.attr('checked', true);
            else if(select_type == 'pending' && $(this).hasClass('P'))
                page_checker.attr('checked', true);
            else if(select_type == 'approved' && $(this).hasClass('A'))
                page_checker.attr('checked', true);
            else if(select_type == 'rejected' && $(this).hasClass('R'))
                page_checker.attr('checked', true);
        });
    });
</script>
<?php include('../includes/footer.php'); ?>