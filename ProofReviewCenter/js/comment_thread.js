$('.popup_comment_thread').live('click', function() {

    if(current_page_name && current_page_name == 'annotation_center')
        var anno_id_ = $(this).parent().parent().attr('id').split('_').pop();
    else
        var anno_id_ = $(this).parent().attr('id').split('_').pop();

    $.ajax({
        type: "POST",
        url: "class.CardPanelSideAnnotation.php",
        data: "get_annotation="+anno_id_,
        dataType: "json",
        success: function(data) {
            var anno_obj = $.extend({}, new card_panel_side_annotation(), data);
            anno_obj.add_comments();
            var html_for_comment_thread_wrapper = $('<div class="comments_thread_wrapper" id="comments_thread_wrapper"/>');
            var html_for_comment_thread_inner = $('<div class="comments_thread_wrapper" id="comments_thread_inner_'+anno_id_+'"/>');
            html_for_comment_thread_inner.append(anno_obj.get_row_thread());
            html_for_comment_thread_inner.append('<textarea id="comment_text_for_thread"></textarea>');
            html_for_comment_thread_inner.append('<a id="add_comment_for_thread" class="button2" href="javascript:;">Add Comment</a>');
            html_for_comment_thread_wrapper.append(html_for_comment_thread_inner);

            $.fancybox(
                html_for_comment_thread_wrapper.html(),
                {
                    'autoDimensions'	: false,
                    'width'         	: 750,
                    'height'        	: 400
                }
            );
        }
    });
});

$('#add_comment_for_thread').live('click', function() {
    var comment_txt = $('#comment_text_for_thread').val();

    if($.trim(comment_txt) == "") {
        alert('Please provide a comment');
        return;
    }

    var anno_holder = $(this).parent();
    var anno_id_ = anno_holder.attr('id').split('_').pop();
    comment_txt = encodeURIComponent(comment_txt);

    $.ajax({
        type: "POST",
        url: "class.MiscProof.php",
        data: "add_comment="+anno_id_+"&user_id="+userID+"&comment_text="+comment_txt,
        dataType: "json",
        success: function(data) {
            if(current_page_name) {
                if(current_page_name == 'annotation_center') {
                    refresh_after_dependent_add_single(data, 'comment');
                } else if(current_page_name == 'topps_review') {
                    $('#addcomtoanno_'+anno_id_).find('.faded_comment_thread_box').removeClass('faded_comment_thread_box').attr('title', 'Click to show comment');
                    $('#verifyannoid_'+anno_id_).find('.faded_comment_thread_box').removeClass('faded_comment_thread_box').attr('title', 'Click to show comment');
                    reload_proof();
                }
            }

            var new_com = $.extend({}, new card_panel_side_annotation_comment(), data);
            $('#comments_thread_inner_'+anno_id_+' .comments_for_comment_thread').append(new_com.get_row_thread());
        }
    });
});

//DEV

function PUScript(image_name, card_panel_id){
    
    var addImage = [];
    var sting_image = '';

    var card_panel = $('#'+card_panel_id+' > span.source_info').html();
    var card_panel_array = card_panel.split("</span>,");
    $.each(card_panel_array, function (index, value) {
        addImage.push(image_name + (index+1));
        if(card_panel_array.length == (index+1)){            
            sting_image = sting_image+image_name + (index+1);
        }else{
            sting_image = sting_image+image_name + (index+1)+', ';
        }
        if(index == 0){
            card_panel = '<li class="annotation"><input type="checkbox" class="annotation_chk">'+'<b class="image_name">'+ image_name + (index+1) +'</b><span class="anno_category R" style="text-transform: uppercase; margin-left: 10px;">'+$('#'+card_panel_id+' > span.cps_proof_status').html()+':</span> '+value+'</li>';
        }else{
            card_panel = card_panel+'<li class="annotation"><input type="checkbox" class="annotation_chk">'+'<b class="image_name">'+image_name + (index+1) +'</b> <span class="anno_category R" style="text-transform: uppercase; margin-left: 10px;">'+$('#'+card_panel_id+' > span.cps_proof_status').html()+':</span> Source Images: '+value+'</li>';
        }   
        
    });
    if(addImage.length > 1){
        card_panel = card_panel+'<li class="annotation"><input type="checkbox" class="annotation_chk">'+'<b class="image_name">'+sting_image +'</b> <span class="anno_category R" style="text-transform: uppercase; margin-left: 10px;">'+$('#'+card_panel_id+' > span.cps_proof_status').html()+':</span>'+$('#'+card_panel_id+' > span.source_info').html()+'</li>';
    }

    var html_for_pu_wrapper = $('<div class="pu_wrapper" id="pu_wrapper"/>');
    var html_for_pu_inner = $('<div class="pu_wrapper" id="pu_wrapper_inner_'+image_name+'" style="height: 90%;"/>');
    html_for_pu_inner.append('<h3>Confirm Add in Queue</h3>');
    html_for_pu_inner.append('<p>Are you sure you want to add the image from the pickup Queue?</p><br/>');
    html_for_pu_inner.append('<ol class="pu_script_'+image_name+'">'+card_panel+$('#'+card_panel_id+' .annotations').html()+'</ol>');
    html_for_pu_inner.append('<div style="margin-top: 20px;"><label class="main_label" style="margin-right: 5px;">Images:</label><input id="pu_image" name="pu_image" style="margin-right: 10px;"/><label class="main_label" style="margin-right: 5px;">Source Images:</label><input id="source_image" name="source_image" style="margin-right: 10px;"/> <label class="main_label" style="margin-right: 5px;">Method</label><select class="image_filter_input" style="margin-right: 10px;" id="method_select"><option value="">Method</option><option value="PU:RM">PU:RM</option><option value="PU:CROP">PU:PIP</option><option value="PU:SE">PU:SE</option></select></div>');
    html_for_pu_inner.append('<div style="margin-top: 20px; text-align: center;"><label class="main_label" style="margin-right: 5px;">Image Names:</label><input id="record_names" name="record_names" style="margin-right: 10px; width: 300px;"/></div>');
    html_for_pu_inner.append('<a class="button2" onclick="copyPu()" style="position: absolute; bottom: 0px; right: 110px; padding: 5px 15px;">Copy</a><a class="button2" onclick="addPUScript()" style="position: absolute; bottom: 0px; right: 0px; padding: 5px 15px;">Add in Queue</a>');
    html_for_pu_wrapper.append(html_for_pu_inner);

    $.fancybox(
        html_for_pu_wrapper.html(),
        {
            'autoDimensions'	: false,
            'width'         	: 750,
            'height'        	: 300,
            'onComplete': function(){
                // append the handler on the top-left corner of fancybox
                 $("#fancybox-wrap").append("<image id='handler' src='../images/drag_drop.png'/>");
                // set the handler using the handler's element ID
                 $("#fancybox-wrap").setHandler('handler');
              },
              'onClosed'		: function() {
                $("#fancybox-wrap #handler").remove();
              }
        }
    );
    
    $('.pu_wrapper ol.pu_script_'+image_name+' > li .annotation_chk').each(function(index, value) {
        console.log($(this).next('b.image_name').length);
        if($(this).next('b.image_name').length < 1) {
            $(this).after('<b class="image_name">'+ sting_image +'</b>');
        }
      });
    
    $("#fancybox-wrap").easydrag();
}
//DEV1

function CorrectedRound(anno_id, type){
    
    // console.log(anno_id);
    var table = "'"+type+"'";

    var html_for_pu_wrapper = $('<div class="pu_wrapper_r" id="pu_wrapper_r"/>');
    var html_for_pu_inner = $('<div class="pu_wrapper_r" style="height: 90%;"/>');
    html_for_pu_inner.append('<h3>Confirm</h3>');
    html_for_pu_inner.append('<p>Are you sure you want to select the annotation for this round?</p><br/>');
    if(type=='proof_set_page_annotations'){
        html_for_pu_inner.append('<ol class="pu_script_">'+$('#annotation_'+anno_id).html()+'</ol>');
    }else{
        html_for_pu_inner.append('<ol class="pu_script_">'+$('#cpscomment_'+anno_id).html()+'</ol>');
    }
    html_for_pu_inner.append('<a class="button2" onclick="SaveRound('+anno_id+', '+table+')" style="position: absolute; bottom: 0px; right: 0px; padding: 5px 15px;">Check Round</a>');
    html_for_pu_wrapper.append(html_for_pu_inner);

    $.fancybox(
        html_for_pu_wrapper.html(),
        {
            'autoDimensions'	: false,
            'width'         	: 550,
            'height'        	: 150,
            'onComplete': function(){
                // append the handler on the top-left corner of fancybox
                 $("#fancybox-wrap").append("<image id='handler' src='../images/drag_drop.png'/>");
                // set the handler using the handler's element ID
                 $("#fancybox-wrap").setHandler('handler');
              },
              'onClosed'		: function() {
                $("#fancybox-wrap #handler").remove();
              }
        }
    );
}

$('.pu_wrapper .annotation_chk').live('click', function() {    
    var img_pu = '';
    $(this).siblings(".image_pu_name").each(function(){
        if(img_pu.length == 0){
            img_pu = $(this).text().slice(0, 14);
        }else{
            img_pu = img_pu+', '+$(this).text().slice(0, 14);
        }
    });

    var img_name = $(this).parent().find('.image_name').html();
    $(".pu_wrapper input:checkbox").removeAttr("checked");
    $(this).attr("checked", "checked");
    
    var img = $(this).parent().find('.image_pu_name').html() ;
    if(img.slice(14, 16)=='**'){
        $('.pu_wrapper #method_select').val('PU:SE');
    }else if(img.slice(14, 16)=='*'){
        $('.pu_wrapper #method_select').val('PU:RM');
    }else{
        $('.pu_wrapper #method_select').val('PU:CROP');
    }
    $('.pu_wrapper #source_image').val(img_pu);
    $('.pu_wrapper #pu_image').val(img_name);
    $('.pu_wrapper #record_names').val(img_name.replace(',', ' || ')+' || '+img_pu.replace(',', ' || '));
});

function addPUScript() { 
    if($('.pu_wrapper #method_select').val() == ''){
        swal({
                title: "Error!",
                text: "Please Select Method.",
                type: "error",
                timer: 3000,
                showConfirmButton: false
                }, function(){
                    swal.close(); 
            });
    }else{        
        
        var method =  $('.pu_wrapper #method_select').val();
        var image_checked = [];
        var targets = [];
        
        
        image_checked = $('.pu_wrapper #source_image').val().split(', ');
        targets = $('.pu_wrapper #pu_image').val().split(', ');
        $.each(targets, function (index, value) {
            targets[index]= targets[index]+'='+image_checked[index];
        });
        
        $.ajax({
            type: "GET",
            async: true,
            url: "../Dashboard/_actionPUQueue.php",
            data: "function=insert&method="+method+"&targets="+targets,
            dataType: "text",
            success: function(msg) {
                console.log(msg);
                $('.alert-message').removeClass('d-none');
                $('.alert-message').html('<center><font color="#FF0000"><big><strong>'+msg+'/'+image_checked.length+' Images was Add from '+method+' <a href="http://192.168.14.200:9955/queue/queue.jsp?ps=" target="_blank">Queue</a></strong></big></font></center>');
                $.fancybox.close();                                 
            }
        });
    }
}

//DEV
function copyPu() { 

    var copies = '';
    copies = $(".pu_wrapper #record_names").val();
    const el = document.createElement('textarea');
    el.value = copies;
    el.setAttribute('readonly', '');
    el.style.fontSize='8px';
    el.style.position = 'absolute';
    el.style.left = '-9999px';
    document.body.appendChild(el);
    el.select();
    document.execCommand('copy');
    document.body.removeChild(el);

}
// DEV


function addPUMultiScript() {
    if($('.pu_wrapper #method_select').val() == ''){
        swal({
                title: "Error!",
                text: "Please Select Method.",
                type: "error",
                timer: 3000,
                showConfirmButton: false
                }, function(){
                    swal.close(); 
            });
    }else{        
        
        var image_checked = [];
        var targets = [];
        
        
        // image_checked = $('.pu_wrapper #source_image').val().split(', ');
        var image_checked = $('.img_pus');
        image_checked.each(function (index, value) {
            // console.log( $(this).children('div').children('.pu_image').val());

            var this_ = $(this);
            // console.log(this_.children('.pu_image'));
            // // console.log(this_.children('.pu_image').val());
            // // console.log(this_.children('.source_image')).val();
            // // console.log(this_.children('.method_select').val());
            // console.log(index);
            // console.log(value);
            targets[index]= this_.children('div').children('.pu_image').val()+'='+this_.children('div').children('.source_image').val()+'-'+this_.children('div').children('.method_select').val();
           
            // console.log(targets);
        // targets = $('.img_pus #pu_image').val();
        // $.each(targets, function (index, value) {
            
        //     var method =  $('.pu_wrapper #method_select').val();
        //     targets[index]= targets[index]+'='+image_checked[index];
        });
        
        // console.log(targets);
        $.ajax({
            type: "GET",
            async: true,
            url: "../Dashboard/_actionPUQueue.php",
            data: "function=jobjacket&targets="+targets,
            dataType: "text",
            success: function(msg) {
                console.log(msg);
                $('.alert-message').removeClass('d-none');
                $('.alert-message').html('<center><font color="#FF0000"><big><strong>'+msg+'/'+image_checked.length+' Images was Add in <a href="http://192.168.14.200:9955/queue/queue.jsp?ps=" target="_blank">Queue</a></strong></big></font></center>');
                $.fancybox.close();                                 
            }
        });
    }
}

function SaveRound(anno_id, type) {
    $.ajax({
        type: "POST",
        url: "_correctedRound.php",
        data: {
            anno_id: anno_id,
            type : type
        },
        dataType: "text",
        success: function (res) {
            $('.alert-message').removeClass('d-none');
            $('.alert-message').html('<center><font color="#FF0000"><big><strong>Succefuly</strong></big></font></center>');

            var s_id = '';
            if (type == 'proof_set_page_annotations') {
                s_id = 'annotation_';
            } else {
                s_id = 'cpscomment_';
            }
            var el = document.getElementById(s_id + anno_id).parentElement.parentElement;
            var classes = $('#' + s_id + anno_id + ' .corrected_round i').attr("class");

            if (classes == 'fa fa-square') {
                $('#' + s_id + anno_id + ' .corrected_round i').removeClass('fa-square');
                $('#' + s_id + anno_id + ' .corrected_round i').addClass('fa-check');
                $('#' + s_id + anno_id + ' .corrected_round').removeClass('txt_red');
                $('#' + s_id + anno_id + ' .corrected_round').addClass('txt_green');
                $('#' + el.id + ' #' + s_id + anno_id + ' .anno_notifiers').append('<span class="notifier">Corrected</span>');
            } else {
                $('#' + s_id + anno_id + ' .corrected_round i').removeClass('fa-check');
                $('#' + s_id + anno_id + ' .corrected_round i').addClass('fa-square');
                $('#' + s_id + anno_id + ' .corrected_round').removeClass('txt_green');
                $('#' + s_id + anno_id + ' .corrected_round').addClass('txt_red');
                $('#' + el.id + ' #' + s_id + anno_id + ' .anno_notifiers .notifier').remove();
            }

            $.fancybox.close();
        }
    });
}