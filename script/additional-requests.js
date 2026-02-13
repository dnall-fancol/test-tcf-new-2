function add_additional_request(proofSetId, request, edit_ui) {
    edit_ui = edit_ui || null;

    $.ajax({
        type: "POST",
        url: "class.ProofReview.php",
        data: "request=1&proofId=" + proofSetId + "&requestText=" + request + "",
        dataType: "json",
        success: function(msg) {
            if(edit_ui) {
                var list_i = $("<li>"+msg.request_with_details+"</li>");
                $('#requestsList').append(list_i);
                if(msg.proof_set_id == proofSetId) {
                    list_i.find('.additional_request_checkbox').hide();
                }
                list_i.find('.additional_request').append("<img src='../images/red_x.png' class='delete_add_request' title='Delete request'/>");
                $("#additionalRequestsListings").show();
            }
        }
    });
}

$(".additional_request_checkbox").live("change", function() {
    var that_checkbox = $(this);

    if(that_checkbox.hasClass('from_anno_center')) {
        var from_anno_center = true;
        var request_id = that_checkbox.closest('tr').attr("id").split("_").pop();
    } else {
        var from_anno_center = false;
        var request_id = that_checkbox.parent().attr("id").split("_").pop();
    }

    $.ajax({
        type: "POST",
        url: "class.ProofReview.php",
        data: "addressRequest="+request_id,
        dataType: "text",
        success: function() {
            var req = $("#additionalRequest_" + request_id);
            req.hide();

            if(!from_anno_center)
                req.parent('li').remove();

            if($('.additional_request:visible').length == 0)
                $("#additionalRequestsListings").hide();
        }
    });
});

$('.delete_add_request').live('click', function() {
    var that = $(this);
    var req_row = that.parent('.additional_request');
    var that_request_id = req_row.attr('id').split('_').pop();

    var c = confirm('Are you sure you want to delete this imposition annotation?');

    if(c) {
        $.ajax({
            type: "POST",
            url: "class.ProofReview.php",
            data: "deleteRequest="+that_request_id,
            dataType: "text",
            success: function() {
                var li_par = req_row.closest('li');
                if(li_par.length > 0) li_par.remove();
                req_row.remove();
            }
        });
    }
});