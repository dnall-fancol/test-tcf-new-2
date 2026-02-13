function add_comment(anno_id, comment_text) {
    $.ajax({
       type: "POST",
       url: "class.MiscProof.php",
       data: "add_comment=" + anno_id + "&comment_text=" + comment_text + "&user_id="+userID,
       dataType: "text",
       success: function(msg) {
           trigger_show_comments = true;
           reload_proof();
       }
    });
}

$(document).ready(function() {

    $("#select_all").click(function() {
         $(".page_chk").not(':disabled').attr('checked', true);
    });

    $("#select_none").click(function() {

         $(".page_chk").not(':disabled').attr('checked', false);
    });

    $("#select_undecided").click(function() {

         $('.page_chk').not(':disabled').each(function() {
            if($(this).parent().parent().children().children("img").attr("src") == "../images/"+image_pending)
            {
                $(this).attr('checked', true);
            }
            else
            {
                $(this).attr('checked', false);
            }
         });
    });

    $("#select_annotated").click(function() {
         $('.page_chk').not(':disabled').each(function() {
            if($(this).parent().parent().find(".anno_wrap").not('.STET').length
                || $(this).parent().parent().find('.notverified').length)
                $(this).attr('checked', true);
            else
                $(this).attr('checked', false);
         });
    });

    $("#hide_selected").click(function() {
         $('.page_chk:checked').parent().parent().empty();
    });

    $("#show_selected").click(function() {

         $('.page_chk:not(:checked)').parent().parent().empty();
         $('.not-in-proof').each(function() {
            $(this).empty();
        });
    });

    $("#showRequestBox").live("click", function() {

        var that_button = $(this);
        var proofSetId = proofSetIdMain;
        var that_button_title = that_button.attr('title');
        if(!that_button_title) that_button_title = '"Enter a request';

        AttentionBox.showMessage(that_button_title,
        {
            modal  : true,
            buttons :
            [
                { caption : "Cancel", cancel: true },
                { caption : "Save" }
            ],
            inputs :
            [
                {caption: "Request", value: "", required: true}
            ],
            callback: function(action, inputs)
            {
                if (action != "CANCELLED")
                {
                    var request = inputs[0].value;
                    add_additional_request(proofSetId, request, true);
                }
             }
        });

    });

    $("#undoGlobalAnnotations").live("click", function() {
        $.ajax({
              type: "POST",
              url: "class.ProofReview.php",
              data: "undoGlobalAnnotations=1&annotationsJsonArr=" + annotationsToUndo + "",
              dataType: "text",
              success: function() {

              $('#confirm_global_annotation').empty().append("Last global annotation reset.");
              reload_proof();

              }
        });
    });

    $("#approve_selected").click(function() {

        var selectedIDArr = '';
        var i = 0;
        var selectedStatusImageArr = [];
        $('.page_chk:checked').each(function() {
            if (i == 0) delim = '';
            else delim = ',';
            var parent_parent = $(this).parent().parent();
            selectedIDArr = parent_parent.attr('id') + delim + selectedIDArr;
            selectedStatusImageArr[i] = parent_parent.children().children(".image").attr("src");
            parent_parent.children().children(".image").attr("src", "../images/"+image_accept);
            i++;
        });

        if(is_licensor) {
            var data_str = "approve=1&approvedIDs=" + selectedIDArr + "&approveSelected=1&licensor_override=1";
        } else {
            var data_str = "approve=1&approvedIDs=" + selectedIDArr + "&approveSelected=1";
        }

        show_loading_modal("Approving...");

         $.ajax({
               type: "POST",
               url: "class.ProofReview.php",
               data: data_str,
               dataType: "html",
               success: function(msg) {
                if(msg == "Please delete annotations before approving.") {
                    var iterator = 0;
                    $('.page_chk:checked').each(function() {
                       $(this).parent().parent().children().children(".image").attr("src", selectedStatusImageArr[iterator]);
                       if(is_licensor) {
                           $(this).parent().parent().children().children(".image").attr("title", "");
                       }
                       iterator++;
                    });
                }
                if(!is_licensor && $.trim(msg) != "Updates have been applied.") {
                    AttentionBox.showMessage(msg,
                    {
                        modal : true
                    });
                }

                hide_loading_modal();
               }
         });
    });

    $("#reject_selected").click(function() {

        var selectedIDArr = '';
        var i = 0;
        $('.page_chk:checked').each(function() {
           if (i == 0) delim = '';
           else delim = ',';
           var parent_parent = $(this).parent().parent();
           selectedIDArr = parent_parent.attr('id') + delim + selectedIDArr;
           parent_parent.children().children(".image").attr("src", "../images/"+image_reject);
           if(is_licensor) {
               parent_parent.children().children(".image").attr("title", "");
           }
           parent_parent.children().children(".page_chk:checked").removeClass("undecided");
           i++;
        });

        show_loading_modal("Rejecting...");

         $.ajax({
               type: "POST",
               url: "class.ProofReview.php",
               data: "reject=1&rejectedIDs=" + selectedIDArr + "",
               dataType: "html",
               success: function(msg) {
                if(!is_licensor && $.trim(msg) != "Updates have been applied.") {
                    AttentionBox.showMessage(msg,
                    {
                        modal : true
                    });
                }

                hide_loading_modal();
               }
         });
    });

    $("#pending_selected").click(function() {

        var selectedIDArr = '';
        var i = 0;
        $('.page_chk:checked').each(function() {
           if (i == 0) delim = '';
           else delim = ',';
           var parent_parent = $(this).parent().parent();
           selectedIDArr = parent_parent.attr('id') + delim + selectedIDArr;
           parent_parent.children().children(".image").attr("src", "../images/"+image_pending);
            if(is_licensor) {
                parent_parent.children().children(".image").attr("title", "");
            }
           parent_parent.children().children(".page_chk:checked").addClass("undecided");
           i++;
        });

        show_loading_modal("Loading...");

         $.ajax({
               type: "POST",
               url: "class.ProofReview.php",
               data: "pending=1&pendingIDs=" + selectedIDArr + "",
               dataType: "html",
               success: function(msg) {
                if(!is_licensor && $.trim(msg) != "Updates have been applied.") {
                    AttentionBox.showMessage(msg,
                    {
                        modal : true
                    });
                }

                hide_loading_modal();
               }
         });
    });

	$("#stet").click(function() {
        if($('.annotation_select_box:checked').size() == 0) { alert("Please select annotations to STET."); return; }
	    var i = 0;
	    var globalAnnotation = $('textarea#stet_text').val();
		var userReviewingProofSet = $("#userReviewingProofSet").text();

	    if(globalAnnotation == "" || globalAnnotation == "The stet have been saved.") {

	            AttentionBox.showMessage("Please enter stet in the text field.",
	            {
	                modal : true
	            });

	    } else {
				var annotationsToStet = [];

				$('.annotation_select_box:checked').each(function() {
				   	var annotationId = $(this).attr('id').split('_').pop();
	            	addStetNote(annotationId, globalAnnotation);
	            });
	     }
	});
});

function show_loading_modal(message) {
    var loading_message = message || "Loading...";

    var popup_html = $('<div/>')
            .append('<img style="width: 16px;" id="prc_loading" src="../images/spinner.gif"/>')
            .append("&nbsp;&nbsp;<b>"+loading_message+"</b>");

    $.fancybox(
        popup_html.html(),
        {
            'autoDimensions'	: false,
            'width'         	: 175,
            'height'        	: 45,
            'modal'             : true,
            'transitionIn'		: 'none',
            'transitionOut'		: 'none',
        }
    );
}

function hide_loading_modal() {
    setTimeout(function() {
        $.fancybox.close();
    }, 350);
}