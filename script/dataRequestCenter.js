String.prototype.count=function(match) { 
	//return (this.length - this.replace(new RegExp(s1,"g"), '').length) / s1.length;
	var res = this.match(new RegExp(match,"g"));
	if (res==null) { return 0; }
	return res.length;
}

$.fn.hasScrollBar = function() {
        return this.get(0).scrollHeight > this.height();
}

$.fn.scrollTo = function( target, options, callback ){
  if(typeof options == 'function' && arguments.length == 2){ callback = options; options = target; }
  var settings = $.extend({
    scrollTarget  : target,
    offsetTop     : 50,
    duration      : 500,
    easing        : 'swing'
  }, options);
  return this.each(function(){
    var scrollPane = $(this);
    var scrollTarget = (typeof settings.scrollTarget == "number") ? settings.scrollTarget : $(settings.scrollTarget);
    var scrollY = (typeof scrollTarget == "number") ? scrollTarget : scrollTarget.offset().top + scrollPane.scrollTop() - parseInt(settings.offsetTop);
    scrollPane.animate({scrollTop : scrollY }, parseInt(settings.duration), settings.easing, function(){
      if (typeof callback == 'function') { callback.call(this); }
    });
  });
}

function trim (str, charlist) 
{
    str += '';
    
    if (!charlist) {
         whitespace = " \n\r\t\f\x0b\xa0\u2000\u2001\u2002\u2003\u2004\u2005\u2006\u2007\u2008\u2009\u200a\u200b\u2028\u2029\u3000";
    } else {
        // preg_quote custom list
        charlist += '';
        whitespace = charlist.replace(/([\[\]\(\)\.\?\/\*\{\}\+\$\^\:])/g, '$1');    }
    
    l = str.length;
    for (i = 0; i < l; i++) {
        if (whitespace.indexOf(str.charAt(i)) === -1) {            str = str.substring(i);
            break;
        }
    }
        l = str.length;
    for (i = l - 1; i >= 0; i--) {
        if (whitespace.indexOf(str.charAt(i)) === -1) {
            str = str.substring(0, i + 1);
            break;        }
    }
    
    return whitespace.indexOf(str.charAt(0)) === -1 ? str : '';
}

function loadSubsetList(){
	var id1 = document.getElementById('projectNewTicket').value;
	document.getElementById('newTicketCardsList').innerHTML = '';
	$('.add_cards_header').css({'padding-right':'2px'});
	var loadUrl = 'http://toppscardfactory.rex3.com/datatools/requestHandler.php?fetch=subsetMultiSelect&id='+id1;
	jQuery.get(  
		loadUrl,  
		{language: "php", version: 5},  
		function(responseText){
			createSubsetSelectList(responseText);
		},  
		"text"  
	);
}

function createSubsetSelectList(responseText){
	var response = trim(unescape(responseText));
	if(response != ""){
		var split_response = response.split("|");
		var html_text = "<select class='subclass' name='subsetIds' id='subset' onchange='loadSubsetCards(\"\");' style='max-width:300px'><option value=''>Select Subset</option>";
		for(var i=0; i < split_response.length; i++)
		{
			var split_name = split_response[i].split("~");
			html_text += "<option value='"+split_name[0]+"'";
			if(selected_subset == split_name[0])
			{
				html_text += " selected";
			}
			html_text += ">"+split_name[1]+"</option>";
		}
		html_text += "</select>"
		document.getElementById('divSubsetMultiSelect').innerHTML = html_text;
	}
}

function loadSubsetCards(subset){
	
	var desDiv = 'manageTicketCardsList';
	
	if(subset==''){
		var subset = $('#subset').val();
		desDiv = 'newTicketCardsList';
	}
	
	var loadUrl = 'http://toppscardfactory.rex3.com/datatools/dataTicketRequestHandler.php?fetch=getSubsetCards';
		loadUrl += '&subset_id='+subset;
	jQuery.get(  
		loadUrl,  
		{language: "php", version: 5},  
		function(responseText){
			createCardSelectList(responseText,desDiv);
		},  
		"text"  
	);
}

var eventLength = 0;
function createCardSelectList(responseText,desDiv){
	var response = trim(unescape(responseText));
	if(response != ""){
		var split_response = response.split("|");
		var html_text = "";
		
		for(var i=0; i < split_response.length; i++)
		{
			var split_ids = split_response[i].split("~");
			
			html_text += '<tr class="subset_card" tc_id="'+split_ids[1]+'" card_id="'+split_ids[0]+'">'
			html_text += '<td class="tc_id_checkbox_label">'+split_ids[1]+'</td>';
			html_text += '<td class="stats_checkbox "><input tc_id="'+split_ids[1]+'" type="checkbox" class="request_stats" value="1"></td>';
			html_text += '<td class="vitals_checkbox "><input tc_id="'+split_ids[1]+'" type="checkbox" class="request_vitals" value="1"></td>';
			html_text += '<td class="text_checkbox "><input tc_id="'+split_ids[1]+'" type="checkbox" class="request_text" value="1"></td>';
			html_text += '</tr>';
			eventLength++;
		}
		//document.getElementById(desDiv).innerHTML = html_text;
		$("#"+desDiv).html(html_text);
		
		var listContainer = $('#'+desDiv).parent().parent().parent();
		
		if(listContainer.hasScrollBar() == true){
			$('.add_cards_header').css({'padding-right':'18px'});
		}else{
			$('.add_cards_header').css({'padding-right':'2px'});
		}
		$('.add_all_row').css({'display':'table-row'});
	}else{
		var subset = $('#subset').val();

		var messageText = "No cards found for this subset.";

		if(subset == ''){
			messageText = "Please select a subset.";
		}


		document.getElementById(desDiv).innerHTML = '<tr><td>'+messageText+'</td></tr>';
		$('.add_all_row').css({'display':'none'});
		$('.add_cards_header').css({'padding-right':'2px'});
	}
}

function checkActiveAttachments(ticket_id,attachedFiles){
	$(".remove_attachment").each(function(index){
		var searchName = $(this).attr('fileName');
		var currentFile = $(this);
		var fNameIndex = attachedFiles.indexOf(unescape(searchName));
		
		if(currentFile.attr('ticket_id')!=ticket_id){
			if (fNameIndex > -1) {
				attachedFiles.splice(fNameIndex, 1);
				currentFile.parent().remove();
			}
		}
	});
}

function clearAllAttachments(attachedFiles){
	$(".remove_attachment").each(function(index){
		var currentFile = $(this);
		currentFile.parent().remove();
	});
}

function deleteTicket(ticket_id){
	var loadUrl = 'http://toppscardfactory.rex3.com/datatools/dataTicketRequestHandler.php?fetch=deleteTicket';
		loadUrl += '&ticket_id='+ticket_id;
	
	jQuery.get(  
		loadUrl,  
		{language: "php", version: 5},  
		function(responseText){
			if(trim(responseText)=='true'){
				if($('#ticket_'+ticket_id).parent().children('.onecolumn').length ==1){
					$('#ticket_'+ticket_id).parent().parent().animate({'height':'0px',opacity:0},400,function(){$('#ticket_'+ticket_id).parent().parent().remove();});//.remove();//fadeOut(500).css({'display':'none'}).remove();
				}else{
					$('#ticket_'+ticket_id).animate({'height':'0px',opacity:0},400,function(){$('#ticket_'+ticket_id).remove();});//.remove();//fadeOut(500).css({'display':'none'}).remove();
				}
				/*********
					check if container is close if it is delete if it isnt close it then delete
				
				prompt - are you sure?****************/
			}
		},  
		"text"  
	).fail(function(event){
		alert('An error occured');
		console.log('Error - Delete Ticket - JS line70');
	});
	

}

function setTicketStatus(ticket_id,ticket_status){
	
	var priority_level = $('#priority_'+ticket_id).attr('priority', icon);
	
	var icon='';
	var tooltip='';
	if(ticket_status=="C"){
		icon = '../images/priority-green16.png';
		tooltip='Requirments Met - Ticket Closed';
	}else
	if(priority_level==1){
		icon = '../images/priority-red16.png';
		tooltip='High Priority';
	}else
	if(priority_level==2){
		icon = '../images/priority-yellow16.png';
		tooltip='Medium Priority';
	}else{
		icon = '../images/priority-white16.png';
		tooltip='Normal Priority';
	}

	var loadUrl = 'http://toppscardfactory.rex3.com/datatools/dataTicketRequestHandler.php?fetch=setTicketStatus';
		loadUrl += '&ticket_id='+ticket_id;
		loadUrl += '&ticket_status='+ticket_status;
	
	jQuery.get(  
		loadUrl,  
		{language: "php", version: 5},  
		function(responseText){
			if(trim(responseText)=='true'){
				$('#priority_'+ticket_id).attr('src', icon);
				if(ticket_status=="C"){
					$('#priority_'+ticket_id).parent().addClass('ticket_closed');
					$('#priority_'+ticket_id).parent().removeClass('ticket_pending');
					$('#priority_'+ticket_id).attr('title', tooltip);
				}else
				if(ticket_status=="P"){
					$('#priority_'+ticket_id).parent().removeClass('ticket_closed');
					$('#priority_'+ticket_id).parent().addClass('ticket_pending');
					$('#priority_'+ticket_id).attr('title', tooltip);
				}else{
					$('#priority_'+ticket_id).parent().removeClass('ticket_closed');
					$('#priority_'+ticket_id).parent().removeClass('ticket_pending');
					$('#priority_'+ticket_id).attr('title', tooltip);				
				}
			}
		},  
		"text"  
	).fail(function(event){
		alert('An error occured');
		console.log('Error - Set Ticket Status - JS line70');
	});
}

function setTicketPriority(ticket_id,priority_level){
	
	var icon='';
	var tooltip='';
	if(priority_level==1){
		icon = '../images/priority-red16.png';
		tooltip='High Priority';
	}else
	if(priority_level==2){
		icon = '../images/priority-yellow16.png';
		tooltip='Medium Priority';
	}else{
		icon = '../images/priority-white16.png';
		tooltip='Normal Priority';
	}
		
	var loadUrl = 'http://toppscardfactory.rex3.com/datatools/dataTicketRequestHandler.php?fetch=setTicketPriority';
		loadUrl += '&ticket_id='+ticket_id;
		loadUrl += '&priority_level='+priority_level;
	
	jQuery.get(  
		loadUrl,  
		{language: "php", version: 5},  
		function(responseText){
			if(trim(responseText)=='true'){
				$('#priority_'+ticket_id).attr('src', icon);
				$('#priority_'+ticket_id).attr('priority', priority_level);
				$('#priority_'+ticket_id).attr('title', tooltip);
			}
		},  
		"text"  
	).fail(function(event){
		alert('An error occured');
		console.log('Error - Set Ticket Priority - JS line70');
	});
}

function addMessageToView(responseText){
	var response = trim(unescape(responseText));
	if(response != ""){
		var message = $.parseJSON(response);
		var attachments = $.parseJSON(message.attachments)
		var attachmentHtml = '';

		if(attachments != null){
			if(attachments.length > 1){
				attachmentHtml+= '<div class="attachment_list" align="right" style="display:inline;float:right;" >';
				attachmentHtml+= '<ul><li><a title="Download All" style="display:inline-block" target="_blank" href="../UploadedFiles/DataRequestCenterAttachments/';
				attachmentHtml+= 'dlMessageAttachment.php?tid='+message.ticket_id+'&mid='+message.id+'&allfiles=true">';
				attachmentHtml+= '<img style="height:14px;width:14px;" src="../images/download.png"></a>';
				attachmentHtml+= '<img style="height:16px;width:16px;cursor:default" src="../images/attachment.png">'+attachments.length+' Attachments<ul>';
				for(var i=0; i < attachments.length; i++){
					attachmentHtml+='<li><a class="attachment_link" target="_blank" href="../UploadedFiles/DataRequestCenterAttachments/';
					attachmentHtml+= 'dlMessageAttachment.php?tid='+message.ticket_id+'&mid='+message.id+'&filename='+escape(attachments[i])+'">';
					attachmentHtml+= attachments[i];
					attachmentHtml+='</a></li>';
				}
				attachmentHtml+=		'</ul></li></ul></div>';
			}else{
				attachmentHtml+= '<div align="right" style="display:inline;float:right" >';
				attachmentHtml+= '<a class="attachment_link" target="_blank" href="../UploadedFiles/DataRequestCenterAttachments/';
				attachmentHtml+= 'dlMessageAttachment.php?tid='+message.ticket_id+'&mid='+message.id+'&filename='+escape(attachments[0])+'">';
				attachmentHtml+= '<img style="height:16px;width:16px;" src="../images/attachment.png">';
				attachmentHtml+= 'Attachment: <span>'+attachments[0]+'</span>';
				attachmentHtml+= '</a>';
				attachmentHtml+= '</div>';
			}
		}
		var messageRowClass = 'even_table_row';
		var message_header='';
		var header_icon='';
		if(message.type=="xml_url_submitted"){
			messageRowClass += ' xml_supplied_row';
			message_header='MISSING DATA FOUND ON XML SERVER';
			header_icon='requirement_met_div';
		}else
		if(message.type=="data_supplied"){
			messageRowClass += ' data_supplied_row';
			message_header='MISSING DATA SUPPLIED: <span>Data is pending review</span>';
			header_icon='pending_review_div';
		}
		
		if(message.type == "xml_url_submitted"
		|| message.type == "data_supplied"){
			var html = 	"<tr message_id='"+message.id+"' class='"+messageRowClass+"'><td class='panel_code'>"+message.posted_by+" <span>@ "+message.dt_posted+"</span>";
				html+=	"&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;";
				html+=	message_header;
				html+=	"<div class='"+header_icon+"'>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</div><br/>";
				html+=	"<div class='ticket_message' align='left'><pre>"+message.message+"</pre></div></td></tr>";
		}else{
			var html = 	"<tr message_id='"+message.id+"' class='"+messageRowClass+"'><td class='panel_code'>"+message.posted_by+" <span>@ "+message.dt_posted+"</span>";
				html +=	attachmentHtml+'<br/>';
				html +=	'<div class="ticket_message" align="left"><pre>'+message.message+'</pre></div></td></tr>';
		}
		
		var message_container = $("#ticket_messages_"+message.ticket_id);
		message_container.append(html);

		var message_div = message_container.parent().parent();
		message_div.animate({opacity:0},100);
		
		if(Number(message_container.parent().height())<380
		|| Number(message_container.parent().parent().height())<380){
			
			var height_increase = message_container.children(".even_table_row:last-child").height();
			var diff = 380 - Number(message_container.parent().height());
			diff = diff - Number(height_increase);
			
			if(diff>0){
				//message_container.parent().parent().animate({'height':(380 - diff)+"px"},500);
				message_div.animate({opacity: 1,'height':(380 - diff)+"px"},800);
				message_container.parent().parent().parent().animate({'height':(380 - diff)+"px"},500);
			}else{
				//message_container.parent().parent().animate({'height':'380px'});
				message_div.animate({opacity: 1,'height': "380px"},800).addClass('mouse_in_disable_pscroll');
				message_container.parent().parent().parent().animate({'height':'380px'});
			}
			//message_div.animate({opacity: 1}, 800) ;	
		}else{
			message_div.animate({
				opacity: 1,
				scrollTop: message_div[0].scrollHeight
			}, 600) ;			
		}
		$(".nano").nanoScroller();
	}
}

function setCardListChecks(responseText,ticket_id){
	var response = trim(unescape(responseText));
	console.log(response);
	if(response != ""
	&& response != "false"){
	
		response = $.parseJSON(response);
		var cardsSupplied = response.dataFound;
		var manualReview = response.reviewFile;
		
		if(cardsSupplied.length>0){
			$('#cards_missing_data_'+ticket_id+' > tbody > tr > td > input:checked').each(function(index){
				$(this).removeAttr('checked');
			}); 
			
			for(var i=0; i < cardsSupplied.length; i++){
				var tc_id = cardsSupplied[i].tc_id;
				if(cardsSupplied[i].hasOwnProperty('stats')){
					$('#cards_missing_data_'+ticket_id+' > tbody > tr > td > input[tc_id="'+tc_id+'"][var_type="stats"]')
					.attr('checked','checked')
					.attr('via','xmlfile');
				}
				if(cardsSupplied[i].hasOwnProperty('vitals')){
					$('#cards_missing_data_'+ticket_id+' > tbody > tr > td > input[tc_id="'+tc_id+'"][var_type="vitals"]')
					.attr('checked','checked')
					.attr('via','xmlfile');
				}
			}
			$('.set_to_supplied_btn[ticket_id="'+ticket_id+'"]').click();
		}else{
			alert('None of the cards that require data were found');
		}
		
		if(manualReview.length>0){
			var displayMessage='The following files were found but cannot be searched.\n';
			displayMessage+='They will be reviewed manually.\n';
			
			for(var i=0; i < manualReview.length; i++){
				displayMessage+= "\t-- "+manualReview[i]+"\n";
			}
			
			var loadUrl = 'http://toppscardfactory.rex3.com/datatools/dataTicketRequestHandler.php?fetch=addMessageToTicket';
			loadUrl += '&ticket_id='+ticket_id;
			loadUrl += '&user_id='+user_id;
			loadUrl += '&message_type='+'data_supplied';
			loadUrl += '&message='+escape(displayMessage);
			jQuery.get(  
				loadUrl,  
				{language: "php", version: 5},  
				function(responseText){
					addMessageToView(responseText);
				},  
				"text"  
			).fail(function(event){
					alert('An error occured');
					console.log('Error - Add Message to Ticket - Manual Review HANDLE - JS line164');
			});
		}
	}else{
		alert('URL Not Valid');
	}
	
}
/*
function fetchNewTicketRequirementList(){
	var data_required = { 
				stats: 	[],
				vitals: [],
				text: 	[]
				};
	$('.request_stats').each(function(index){
		if($(this).attr('checked')==true){
			data_required['stats'].push($(this).attr('tc_id'));
		}
	});
	$('.request_vitals').each(function(index){
		if($(this).attr('checked')==true){
			data_required['vitals'].push($(this).attr('tc_id'));
		}
	});
	$('.request_text').each(function(index){
		if($(this).attr('checked')==true){
			data_required['text'].push($(this).attr('tc_id'));
		}
	});
	return JSON.stringify(data_required);
}
*/

function fetchNewTicketRequirementList(){
	var data_required = { 
				cards: 	[]
				};
	$('.subset_card').each(function(index){
		var cardReq		= new Array();
		var statsReq	= 0;
		var vitalsReq	= 0;
		var textReq		= 0;
		var statsCheck	= $(this).find('.request_stats');
		var vitalsCheck	= $(this).find('.request_vitals');
		var textCheck	= $(this).find('.request_text');
		var tc_id		= $(this).attr('tc_id');
		var card_id		= $(this).attr('card_id');

		if($(statsCheck).attr('checked')==true){
			statsReq = 1;
		}
		if($(vitalsCheck).attr('checked')==true){
			vitalsReq = 1;
		}
		if($(textCheck).attr('checked')==true){
			textReq = 1;
		}
		
		if(statsReq == 1		//2
		||vitalsReq == 1		//3
		||textReq	== 1){		//4
			cardReq[0]=tc_id;
			cardReq[1]=card_id;
			cardReq[2]=statsReq;
			cardReq[3]=vitalsReq;
			cardReq[4]=textReq;
			data_required['cards'].push(cardReq);
		}
	});
	return JSON.stringify(data_required);
}


function newTicketToggleRows(){
	var checkboxes = $('.request_stats,.request_vitals,.request_text');
	$(checkboxes).each(function(index){
		var row = $(this).parent().parent();
				
			if($(row).find(':checked').length>0){
				$(row).addClass('highlight_row');
				//console.log($(row).find(':checked'));
			}else{
				$(row).removeClass('highlight_row');
			}
	});
}	

function refreshContainers(){
	$(".ticket_message > pre").each(function(e){
		$(this).css({'max-width':((Number($(this).parent()
												 .parent()
												 .parent()
												 .parent()
												 .parent()
												 .parent()
												 .parent().width())-65)+'px')});
	});

	$(".reply_div > textarea").each(function(e){
		$(this).css({'max-width':((Number($(this).parent().width())-55)+'px')});
	});
}


function getTicketCardList(ticket_id){
	var stats_req = [];
	$('input[var="stats_fulfilled_'+ticket_id+'"]:not(:disabled)').each(function(){
		stats_req.push($(this).attr('tc_id'));
	});
	var vitals_req = [];
	$('input[var="vitals_fulfilled_'+ticket_id+'"]:not(:disabled)').each(function(){
		vitals_req.push($(this).attr('tc_id'));
	});
	var text_req = [];
	$('input[var="text_fulfilled_'+ticket_id+'"]:not(:disabled)').each(function(){
		text_req.push($(this).attr('tc_id'));
	});
	
	
	var stats_pend = [];
	$('input[var="stats_fulfilled_'+ticket_id+'"]').parent().filter('.pending_review').each(function(){
		stats_pend.push($(this).find('input').attr('tc_id'));
	});
	var vitals_pend = [];
	$('input[var="vitals_fulfilled_'+ticket_id+'"]').parent().filter('.pending_review').each(function(){
		vitals_pend.push($(this).find('input').attr('tc_id'));
	});
	var text_pend = [];
	$('input[var="text_fulfilled_'+ticket_id+'"]').parent().filter('.pending_review').each(function(){
		text_pend.push($(this).find('input').attr('tc_id'));
	});
	
	
	var stats_met = [];
	$('input[var="stats_fulfilled_'+ticket_id+'"]').parent().filter('.requirement_met').each(function(){
		stats_met.push($(this).find('input').attr('tc_id'));
	});
	var vitals_met = [];
	$('input[var="vitals_fulfilled_'+ticket_id+'"]').parent().filter('.requirement_met').each(function(){
		vitals_met.push($(this).find('input').attr('tc_id'));
	});
	var text_met = [];
	$('input[var="text_fulfilled_'+ticket_id+'"]').parent().filter('.requirement_met').each(function(){
		text_met.push($(this).find('input').attr('tc_id'));
	});
	

	var eventCount = 0 ;
	$('#manageTicketCardsList').bind("DOMNodeInserted",function(event){
		
		eventCount++;
		console.log('bound');
		if(eventLength==eventCount){
			console.log('count reached');
			$('#manageTicketCardsList').find('.subset_card').each(function(){
				var tc_id = $(this).attr('tc_id');
				if(stats_req.indexOf(tc_id)!=-1){
					var check = $(this).find('td > .request_stats');
					$(check).attr('checked','checked');
				}
				if(vitals_req.indexOf(tc_id)!=-1){
					var check = $(this).find('td > .request_vitals');
					$(check).attr('checked','checked');
				}
				if(text_req.indexOf(tc_id)!=-1){
					var check = $(this).find('td > .request_text');
					$(check).attr('checked','checked');
				}

				if(stats_pend.indexOf(tc_id)!=-1){
					var check = $(this).find('td > .request_stats');
					$(check).attr('checked','checked');
					$(check).parent().addClass('pending_review').addClass('chg_status');
				}
				if(vitals_pend.indexOf(tc_id)!=-1){
					var check = $(this).find('td > .request_vitals');
					$(check).attr('checked','checked');
					$(check).parent().addClass('pending_review').addClass('chg_status');
				}
				if(text_pend.indexOf(tc_id)!=-1){
					var check = $(this).find('td > .request_text');
					$(check).attr('checked','checked');
					$(check).parent().addClass('pending_review').addClass('chg_status');
				}
				
				
				if(stats_met.indexOf(tc_id)!=-1){
					var check = $(this).find('td > .request_stats');
					$(check).attr('checked','checked');
					$(check).parent().addClass('requirement_met').addClass('chg_status');
				}
				if(vitals_met.indexOf(tc_id)!=-1){
					var check = $(this).find('td > .request_vitals');
					$(check).attr('checked','checked');
					$(check).parent().addClass('requirement_met').addClass('chg_status');
				}
				if(text_met.indexOf(tc_id)!=-1){
					var check = $(this).find('td > .request_text');
					$(check).attr('checked','checked');
					$(check).parent().addClass('requirement_met').addClass('chg_status');
				}
			});
			newTicketToggleRows();
		}
		
	});
	
}



/******************************* Doc ready **********************************************************************************************************/

jQuery(document).ready(function($)
{
	
	loadSubsetList();

	$( "#projectNewTicket" ).change(function() {
		loadSubsetList();
	});
	
	/************************UI*****************************/
	$('.toggle').live('click', function() {
        var container_content = $(this).parent().parent().children(".content");
        if (container_content.is('.content')) {
			if (container_content.is('.closed')) {
				container_content.slideDown();
				container_content.removeClass("closed");
				
				$(this).attr('src','/images/collapse_arrow16.png');
				$(this).attr('style',"cursor:url('/images/arrow-up20.png')6.5 1, auto !important;");
				$(window).trigger('resize');
			} else {
				container_content.slideUp();
				container_content.addClass("closed");
				$(this).attr('src','/images/expand_arrow16.png');
				$(this).attr('style',"cursor:url('/images/arrow-down20.png')6.5 1, auto !important;");
			}
			//refreshContainers();
		}
				/************if height of message div is 0 THEN trigger resize**************/
    });
	
	/***************************************close all********************************/
	$('.toggle').each(function(index){
		$(this).click();
	});
	
	
	if(ticketFocus!=''){
		if($("#ticket_"+ticketFocus).length>0){
			$("#ticket_"+ticketFocus).parent().parent().children('.header').children('.toggle').click();
			$("#ticket_"+ticketFocus).find('.toggle').click();
			//$('html, body').animate({ scrollTop: Number($("#ticket_"+ticketFocus).offset().top)+370 }, 5000);
			
			$('html, body').animate({ scrollTop: $("#ticket_"+ticketFocus).offset().top}, 2500);
			//$('html, body').scrollTo("#ticket_"+ticketFocus);
			//console.log($("#ticket_"+ticketFocus).offset().top);
		}else{
			alert('Ticket no longer exists');
		}
	}
	
	$(".nano").nanoScroller();

	$(".message_container > div").each(function(index){
		var message_container = $(this).parent();
		var ticket_id = message_container.attr('ticket_id');
		
		if(Number(message_container.height())<380){
			$("#card_list_"+ticket_id).css({'max-height':((Number(message_container.parent().height())-50)+'px')});
		}
		
		if(Number($(this).height())>378){
			$(this).addClass('mouse_in_disable_pscroll');
		}
	});
	
	$(".card_list > div").each(function(index){
		if($(this).hasScrollBar()==true){
			$(this).parent().addClass('mouse_in_disable_pscroll');
		}else{
			if(Number($(this).parent().height())<30){
				$(this).parent().removeClass('has-scrollbar');
				$(this).css({'right':'0px'});
			}
			$(".nano").nanoScroller(); //reinitialize the scroll bar to adjust it to the new height;
		}
	});
	
	/******************old
	if(Number($(".message_container").height())<380){
		$(".card_list").css({'max-height':((Number($(".left_ticket_column").height())-50)+'px')});
	}*/
	
	/******************old
	if($(".card_list > div").hasScrollBar()==true){
		$(".card_list").addClass('mouse_in_disable_pscroll');
	}else{
		if(Number($(".card_list").height())<30){
			$(".card_list").removeClass('has-scrollbar');
			$(".card_list > div").css({'right':'0px'});
		}
	}*/
	
	$(".reply_div > textarea").css({'max-width':((Number($(".reply_div").width())-55)+'px')});
	
	$( ".mouse_in_disable_pscroll" ).mouseover(function() {
		$('html, body').css({
			'overflow':'hidden',
		});
		$('body').css({
			'margin-right':'16px'
		});		
	}).mouseout(function() {
		$('html, body').css({
			'overflow': 'auto',
		});
		$('body').css({
			'margin-right':'0px'
		});	
	});
	
	$(".ticket_message > pre").css({'max-width':((Number($(".message_container").width())-65)+'px')});
	$( window ).resize(function() {
		  //$(".reply_div > textarea").css({'max-width':((Number($(".reply_div").width())-55)+'px')});
		  //$(".ticket_message > pre").css({'max-width':((Number($(".message_container").width())-65)+'px')});
			refreshContainers();
		  
		  //console.log($(".reply_div"));
	});

	if(user_type!='Rex'){
		$("#newticket_div").css({'display':'none'});
	}
	
	
/*************************
	CONTEXT MENUS
*************************/
	if(selected_project.length>1
	&& ticketsSet == true){
		var contextMenu = $(".jqxMenu").jqxMenu({ 	width: '175px', 
													height: '116px', /*29px per row*/
													autoOpenPopup: false, 
													mode: 'popup', 
													enableHover: true, 
													autoCloseInterval:100,
													theme: "" });

		$(".ticket_context").bind('click',function(event) {
			var ticket_id = $(this).attr('ticket_id');
			var scrollTop = $(window).scrollTop();
			var scrollLeft = $(window).scrollLeft();
			var menu = $('div[menu_id="context_'+ticket_id+'"]');
			$(menu).jqxMenu('open', parseInt(event.clientX) + 5 + scrollLeft, parseInt(event.clientY) + 5 + scrollTop);
		});
		
		if(user_type!='Rex'){
			$(".jqx-item[option='delete_ticket']").css({'opacity' : '0.30'});
			$(".jqx-item[status='C']").css({'opacity' : '0.30'});
			$(".manage_ticket_cards").css('display','none');
		}
		$(".jqx-item").bind('click',function(event) {
			var button = $(this);
			
			if(button.hasClass('jqx-fill-state-hover')){
				var option = $(this).attr('option');
				switch(option){
					case 'set_priority':
						if($('#priority_'+ticket_id).attr('src')!='http://toppscardfactory.rex3.com/images/priority-green16.png'){
						
						/*************************cant change priority when ticket is closed ****** temporary fix ****************/
						
							var ticket_id = $(this).attr('ticket_id');
							var priority_level = $(this).attr('priority');
							setTicketPriority(ticket_id,priority_level);
						}else{
							alert("Priority Can't Be Changed.\nTicket is Closed");
						}
					break;
					case 'change_status':
						var ticket_id = $(this).attr('ticket_id');
						var ticket_status = $(this).attr('status');
						if(user_type=='Rex'){
							setTicketStatus(ticket_id,ticket_status);
						}
					break;
					case 'notify_users':
					  //execute code block 2
					break;
					case 'delete_ticket':
						var r=confirm("Are you sure you want to delete this ticket?\n\nThis cannot be undone.");
						if (r==true){
							if(user_type=='Rex'){
								var ticket_id = $(this).attr('ticket_id');
								deleteTicket(ticket_id);
							}else{
								return false;
							}
						}
					break;
				}
			}
		});
	}
		
	/******************
		BIND FUNCTIONS
	**********************/
	
	var attachedFiles = [];
	$('.add_attachment').live('change', function(){ 
		var input = $(this);
		var ticket_id = $(this).attr('ticket_id');
		var fileName = $(this)[0].files[0].name;
		
		checkActiveAttachments(ticket_id,attachedFiles);
		
		var fNameIndex = attachedFiles.indexOf(unescape(fileName));
		if (fNameIndex > -1) {
			alert('This file is already attached');
		}else{
			var formData = new FormData();
				formData.append('fetch', 'storeAttachmentInTemp');
				formData.append('file', input[0].files[0]);
				formData.append('ticket_id', ticket_id);
			
			var spinner = input.parent().parent().children(".attLoading");
			spinner.css({'display':'inline-block'});
			
			var loadUrl = 'http://toppscardfactory.rex3.com/datatools/dataTicketRequestHandler.php';
			jQuery.ajax({
				url: loadUrl,
				type: 'POST',
				cache: false,
				contentType: false,
				processData: false,
				data: formData,
				success: function(responseText){
					if(responseText!=0){
						var attachmentHTML = '<div class="attached_file" ticket_id="'+ticket_id+'">';
							attachmentHTML+= '<img class="remove_attachment" ticket_id="'+ticket_id+'"';
							attachmentHTML+= ' filename="'+escape(fileName)+'" style="height:14px;width:14px;padding-right:4px" src="../images/red_x.png">';
							attachmentHTML+= '<span >'+fileName+'</span>';
							attachmentHTML+= '</div>';
						var replyDiv = input.parent().parent();
						replyDiv.append(attachmentHTML);
						spinner.css({'display':'none'});
						attachedFiles.push(fileName);
						console.log(attachedFiles);
					}else{
						alert('File could not be uploaded');
						spinner.css({'display':'none'});
						console.log(responseText);
					}
				},
				error: function(jqXHR, textStatus, errorThrown){
					console.log("A JS error has occurred.");
				}
			}); 
		}
	});
	
	$(".remove_attachment").live('click',function(event) {
		var removeIcon = $(this);
		var ticket_id = $(this).attr('ticket_id');
		var fileName = $(this).attr('fileName');
		var loadUrl = 'http://toppscardfactory.rex3.com/datatools/dataTicketRequestHandler.php?fetch=removeAttachmentFromTemp';
			loadUrl += '&ticket_id='+ticket_id;
			loadUrl += '&fileName='+fileName;
	
		jQuery.get(  
			loadUrl,  
			{language: "php", version: 5},  
			function(responseText){
				//console.log(responseText);
				//console.log(attachedFiles);
				var fNameIndex = attachedFiles.indexOf(unescape(fileName));
				if (fNameIndex > -1) {
					attachedFiles.splice(fNameIndex, 1);
				}
				//console.log(attachedFiles);
				if(trim(responseText)=='1'){
					 removeIcon.parent().remove();
				}
			},  
			"text"  
		).fail(function(event){
			alert('An error occured');
			console.log('Error - Set Ticket Priority - JS line70');
		});
	});
	
	$('.reply_btn').bind('click',function(event){
		var ticket_id = $('#'+event.target.id).attr('ticket_id');
		var textarea = $("textarea[ticket_id='"+ticket_id+"']");
		var reply_message = textarea.val();

		if(reply_message.length>0){
			var loadUrl = 'http://toppscardfactory.rex3.com/datatools/dataTicketRequestHandler.php?fetch=addMessageToTicket';
				loadUrl += '&ticket_id='+ticket_id;
				loadUrl += '&user_id='+user_id;
				loadUrl += '&message='+escape(reply_message);
			if(attachedFiles.length>0){
				loadUrl += '&attachments='+escape(JSON.stringify(attachedFiles));
			}
			
			jQuery.get(  
				loadUrl,  
				{language: "php", version: 5},  
				function(responseText){
				console.log(unescape(responseText));
					addMessageToView(responseText);
					attachedFiles = [];
					clearAllAttachments();
					textarea.val('');
				},  
				"text"  
			).fail(function(event){
					alert('An error occured');
					console.log('Error - Add Message to Ticket - Reply HANDLE - JS line311');
			});
		}else{
			alert('Cannot Reply with Empty Comment');
		}
	});
	
	$('.add_all_to_ticket').change(function(event){
		var variable = $(this).attr('var');
		if($(this).attr('checked')){
			$('.request_'+variable).each(function(index){
				$(this).attr('checked','true');
			});
		}else{
			$('.request_'+variable).each(function(index){
				$(this).removeAttr('checked');
			});
		}
		newTicketToggleRows();
	});
	
	$('.stats_all_fulfilled,.vitals_all_fulfilled,.text_all_fulfilled').change(function(event){
		var check_all = event.target;
		var ticket_id = $(check_all).attr('ticket_id');
		var variable = '';
		
		if($(check_all).hasClass("stats_all_fulfilled")){
			variable = 'stats';
		}else if($(check_all).hasClass("vitals_all_fulfilled")){
			variable = 'vitals';
		}else{
			variable = 'text';
		}
		
		var checkboxes = $("input[var='"+variable+"_fulfilled_"+ticket_id+"']");
		
		if($(this).attr('checked')){
			$(checkboxes).each(function(index){
				if($(this).attr('disabled')!= true){
					if($(this).parent(".requirement_met,.pending_review").length<1){
						$(this).attr('checked','checked');
					}
				}
			});
		}else{
			$(checkboxes).each(function(index){
				$(this).removeAttr('checked');
			});
		}
	});
	
	$('.set_to_supplied_btn').bind('click',function(event){
		var ticket_id = $(event.target).attr('ticket_id');
		var checkboxes = $('#cards_missing_data_'+ticket_id+' > tbody > tr > td > input:checked'); 
		var fromXml = false;
		var data_supplied = { 
				stats: 	[],
				vitals: [],
				text: 	[]
				};

		for(var i=0; i < checkboxes.length; i++){
			var tc_id = $(checkboxes[i]).attr('tc_id');
			var var_type = $(checkboxes[i]).attr('var_type');

			if($(checkboxes[i]).attr('disabled')!= true){
				if($(checkboxes[i]).parent(".requirement_met,.pending_review").length<1){
					
					data_supplied[var_type].push(tc_id);
					$(checkboxes[i]).removeAttr('checked');
					$(checkboxes[i]).attr('disabled','disabled');
					
					var suppliedVia = $(checkboxes[i]).attr('via');
					if(suppliedVia == 'xmlfile'){
						fromXml = 'true';
						$(checkboxes[i]).parent().addClass('requirement_met');
					}else{
						$(checkboxes[i]).parent().addClass('pending_review');
					}
				}
			}
		}
		
		$('.stats_all_fulfilled,.vitals_all_fulfilled,.text_all_fulfilled').removeAttr('checked');
		
		var data_supplied_json = JSON.stringify(data_supplied);
		var loadUrl = 'http://toppscardfactory.rex3.com/datatools/dataTicketRequestHandler.php?fetch=updateCardRequirements';
			loadUrl += '&ticket_id='+ticket_id;
			loadUrl += '&user_id='+user_id;
			loadUrl += '&fromxml='+fromXml;
			loadUrl += '&json='+escape(data_supplied_json);
			jQuery.get(  
				loadUrl,  
				{language: "php", version: 5},  
				function(responseText){
					addMessageToView(responseText);
				},  
				"text"  
			).fail(function(event){
					alert('An error occured');
					console.log('Error - Update Card Requirements - Set to Supplied HANDLE - JS line399');
			});
		
	});
	
	$('.xml_submit_btn').bind('click',function(event){
		var ticket_id = $(event.target).parent().attr('ticket_id');
		var xml_url = trim($('#xml_input_'+ticket_id).val()); 
		var isFile = false;
		var project_code = $('#projCodeLabel').text();
		
		if(xml_url.length>0){
			var xml_btn = $(this);
			$(this).parent().fadeOut(400).addClass('processing_url').fadeIn(400);
		
			var split_url = xml_url.split(".");
			var posFileExt = split_url[split_url.length-1];
			
			if(posFileExt.toUpperCase() == 'DOC'
			|| posFileExt.toUpperCase() == 'DOCX'
			|| posFileExt.toUpperCase() == 'TXT'){
				isFile = true;
			}else{
				posFileExt = '';
			}
			/*var data_required = { 
							'stats': 	[],
							'vitals': []
							};
			var cards_stats = $('#cards_missing_data_'+ticket_id+' > tbody > tr > td > input[var_type="stats"]'); 
			var cards_vitals = $('#cards_missing_data_'+ticket_id+' > tbody > tr > td > input[var_type="vitals"]');
			
			cards_stats.each(function(index){
				if($(cards_stats[index]).attr('disabled') == false){
					var tc_id = $(cards_stats[index]).attr('tc_id')
					data_required['stats'].push(tc_id);
				}
			});
			
			cards_vitals.each(function(index){
				if($(cards_vitals[index]).attr('disabled') == false){
					var tc_id = $(cards_vitals[index]).attr('tc_id')
					data_required['vitals'].push(tc_id);
				}
			});	*/
			var loadUrl = 'http://toppscardfactory.rex3.com/datatools/dataTicketRequestHandler.php?fetch=checkXMLUrl';
				loadUrl += '&ticket_id='+ticket_id;
				loadUrl += '&user_id='+user_id;
				loadUrl += '&project_code='+project_code;
				loadUrl += '&isfile='+isFile;
				loadUrl += '&url='+escape(xml_url);
				jQuery.get(  
					loadUrl,  
					{language: "php", version: 5},  
					function(responseText){
						setCardListChecks(responseText,ticket_id);
						xml_btn.parent().fadeOut(400).removeClass('processing_url').fadeIn(100);
						$('#xml_input_'+ticket_id).val('');
					},  
					"text"  
				).fail(function(event){
					alert('An error occured');
					console.log('Error - Submit XML url - check XML Url HANDLE - JS line463');
					console.log(xml_url);
					xml_btn.parent().fadeOut(400).removeClass('processing_url').fadeIn(100);
					$('#xml_input_'+ticket_id).val('');
				});	
		}
	});	
	
	
	$(".add_ticket").fancybox({
        'scrolling'			: 'no',
		'disableNavButtons'	: true,
        'titleShow'			: false,
        'autoDimensions'	: false,
        'width'				: '90%',
        'height' 			: '90%',
    });
	
	$(".add_ticket").bind('click',function(event){
		loadSubsetCards('')
    });
	
	$('.save_ticket_btn').bind('click',function(event){
		var subset 	= $('#subset').val();
		var project = $('#projectNewTicket').val();
		var title 	= $('.title_input').val();
		var priority= $('#newticket_priority').val();
		var message = $('.message_input').val();
		var cards	= fetchNewTicketRequirementList();
		//console.log(cards);
		if(subset	!= ""
		&& project	!= ""
		&& title	!= ""
		&& message	!= ""){
			var loadUrl = 'http://toppscardfactory.rex3.com/datatools/dataTicketRequestHandler.php?fetch=createNewTicket';
				loadUrl += '&user_id='+user_id;
				loadUrl += '&project_id='+project;
				loadUrl += '&subset_id='+subset;
				loadUrl += '&title='+escape(title);
				loadUrl += '&priority='+priority;
				loadUrl += '&message='+escape(message);
				loadUrl += '&missing_data='+escape(cards);
				jQuery.get(  
					loadUrl,  
					{language: "php", version: 5},  
					function(responseText){
						if(trim(responseText)!=''){
							console.log('back from sever');
							$('#fancybox-close').click();
							var focusedUrl = '../ObjectManagementTools/datarequestcenter.php?project='+project+'&focus='+responseText;
							document.location.href = focusedUrl;
						}
					},  
					"text"  
				).fail(function(event){
					alert('An error occured');
					console.log('Problem submiting get for new ticket');
				});
		}
	});
	
	$('#fancybox-close').bind('click',function(event){
		$('.clear_checks').click();
		$('.title_input').val('');
		$('.message_input').val('');
		$('.dataset_input').val('');
		$('.via_cardlist_input').val('');
		$('#newNorm').attr('selected','selected');
		$('#newMed').removeAttr('selected');
		$('#newHigh').removeAttr('selected');
		$('#dataset_done').css({'display':'none'});
		$('#missingCount').css({'display':'none'});
		$('#missingRepoCount').css({'display':'none'});
	});


	$('.dataset_submit').bind('click',function(event){
		var dataSetId = $('.dataset_input').val();
		var statThres = $('.stats_thres').val();
		var subset = $('#subset').val();
		
		if(statThres==''){
			statThres=0;
		}
		$('#dataset_done').css({'display':'none'});
		$('#missingCount').css({'display':'none'});
		$('.dataSetLoading').css({'display':'inline-block'});
			
		var loadUrl = 'http://toppscardfactory.rex3.com/datatools/getMissingDataFromDataSet.php?';
			loadUrl += 'datasetid='+dataSetId;
			loadUrl += '&threshold='+statThres;
			loadUrl += '&subset='+subset;
			jQuery.get(  
				loadUrl,  
				{language: "php", version: 5},  
				function(responseText){
					if(trim(responseText)=='null'){
						alert('This dataset does not have Stats_Line_Count defined\n Cannot check text to stats threshold.');
						$('.dataSetLoading').css({'display':'none'});
					}else
					if(trim(responseText)=='mismatch'){
						alert('This dataset does not match the currently selected subset.');
						$('.dataSetLoading').css({'display':'none'});
					}else
					if(trim(responseText)!=''){
						var response = trim(unescape(responseText));
							response = $.parseJSON(response);
						var statsCount = 0;
						for(var tc_id in response['Stats']){
							$('.request_stats[tc_id="'+tc_id+'"]').attr('checked','checked');
							statsCount++;
						}
						var vitalsCount = 0;
						for(var tc_id in response['Vitals']){
							$('.request_vitals[tc_id="'+tc_id+'"]').attr('checked','checked');
							vitalsCount++;
						}
						var textCount = 0;
						for(var tc_id in response['Text']){
							$('.request_text[tc_id="'+tc_id+'"]').attr('checked','checked');
							textCount++;
						}
						var html = 'Missing Data- Stats:<b>'+statsCount+'</b> Vitals:<b>'+vitalsCount+'</b> Text:<b>'+textCount+'</b>';
						
						$('#missingCount').html(html);
						$('.dataSetLoading').css({'display':'none'});
						$('#dataset_done').css({'display':'inline-block'});
						$('#missingCount').css({'display':'inline-block'});
						newTicketToggleRows();
					}
				},  
				"text"  
			).fail(function(event){
				alert('An error occured');
				console.log('Problem parsing dataset');
			});
	});
	
	$('.clear_checks').bind('click',function(event){
		$('.request_stats,.request_vitals,.request_text,.add_all_to_ticket').each(function(index){
			if($(this).attr('checked')==true){
				$(this).removeAttr('checked');
			}
		});
		newTicketToggleRows();
	});

	$('.request_stats,.request_vitals,.request_text').live('click', function(event){
			var row = $(this).parent().parent();
				
			if($(row).find(':checked').length>0){
				$(row).addClass('highlight_row');
				//console.log($(row).find(':checked'));
			}else{
				$(row).removeClass('highlight_row');
			}
	});
	
	
	$('#get_card_missing_text_repo').bind('click',function(event){
		var project = $('#projectNewTicket').val();
		var subset = $('#subset').val();
		var exclude_param = $('#exclude_text_input').val();
		
		$('.repoSetLoading').css({'display':'inline-block'});
		
		if(subset != ''
		&& project != ''){
			var loadUrl = 'http://toppscardfactory.rex3.com/DataRepository/dataRepositoryReportJson.php?';
				jQuery.get(  
					loadUrl,  
					{language	: "php",
					 version	: 5,
					 subset		: subset,
					 project	: project,
					 type		: 1,		//text
					 sort_by	: 'cardid',
					 btnSubmit	: 'Show Status',},  
					function(responseText){
						
						var response = $.parseJSON(trim(unescape(responseText)));
						
						if(response.hasOwnProperty('cards')){
							var cards = response.cards;
							console.log($.parseJSON(trim(unescape(responseText))));
							
							$('.subset_card').each(function(index){
								var tc_id = $(this).attr('tc_id');
								
								if(!cards.hasOwnProperty(tc_id)){
									//console.log(cards[tc_id]);
									var check = $(this).find('td > .request_text');
									//console.log(check);
									$(check).attr('checked','checked');
								}
								
							});
						}else{
							$('.subset_card').each(function(index){
									var check = $(this).find('td > .request_text');
									$(check).attr('checked','checked');
							});
						}
						
						var textCount = response.no_data.length;
						var html = 'Missing Data- Text:<b>'+textCount+'</b>';
						
						$('#missingRepoCount').html(html);
						$('.repoSetLoading').css({'display':'none'});
						$('#missingRepoCount').css({'display':'inline-block'});
						newTicketToggleRows();
						
						/*
						if(trim(responseText)=='null'){
							alert('This dataset does not have Stats_Line_Count defined\n Cannot check text to stats threshold.');
							$('.dataSetLoading').css({'display':'none'});
						}else
						if(trim(responseText)=='mismatch'){
							alert('This dataset does not match the currently selected subset.');
							$('.dataSetLoading').css({'display':'none'});
						}else
						if(trim(responseText)!=''){
							var response = trim(unescape(responseText));
								response = $.parseJSON(response);
							var statsCount = 0;
							for(var tc_id in response['Stats']){
								$('.request_stats[tc_id="'+tc_id+'"]').attr('checked','checked');
								statsCount++;
							}
							var vitalsCount = 0;
							for(var tc_id in response['Vitals']){
								$('.request_vitals[tc_id="'+tc_id+'"]').attr('checked','checked');
								vitalsCount++;
							}
							var textCount = 0;
							for(var tc_id in response['Text']){
								$('.request_text[tc_id="'+tc_id+'"]').attr('checked','checked');
								textCount++;
							}
							var html = 'Missing Data- Stats:<b>'+statsCount+'</b> Vitals:<b>'+vitalsCount+'</b> Text:<b>'+textCount+'</b>';
							
							$('#missingCount').html(html);
							
							$('.dataSetLoading').css({'display':'none'});
							$('#dataset_done').css({'display':'inline-block'});
							$('#missingCount').css({'display':'inline-block'});
							newTicketToggleRows();
						}
						*/
					},  
					"text"  
				).fail(function(event){
					alert('An error occured');
					console.log('Problem getting info from repo');
				});
		}else{
			alert('No subset selected.');
		}
	
	});
	
	
	$('#set_stats_bylist,#set_vitals_bylist,#set_text_bylist').bind('click',function(event){
		var var_type = $(this).attr('var');
		var cardList = $('.via_cardlist_input').val();
		cardList = cardList.match(/\d{4}/g);
		
		for(var i=0; i < cardList.length; i++){
			var id = cardList[i];
			var card_row = $('.subset_card[tc_id="'+id+'"]');
			var check = $(card_row).find('td > .request_'+var_type);
			$(check).attr('checked','checked');
		}
		console.log(cardList);
		newTicketToggleRows();
	});
	
	
	
	
	$('.get_requirement_list').bind('click',function(event){
		var ticket_id = $(this).attr('ticket_id');
		var checkboxes = $('#cards_missing_data_'+ticket_id+' > tbody > tr > td > input:not(:disabled)'); 
		var data_required = { 
				stats: 	[],
				vitals: [],
				text: 	[]
				};

		for(var i=0; i < checkboxes.length; i++){
			var tc_id = $(checkboxes[i]).attr('tc_id');
			var var_type = $(checkboxes[i]).attr('var_type');

			if($(checkboxes[i]).attr('disabled')!= true){
				if($(checkboxes[i]).parent(".requirement_met,.pending_review").length<1){
					data_required[var_type].push(tc_id);
				}
			}
		}
		
		var list_display = '';
		
		if(data_required.stats.length>0){
			list_display += "Stats:\n";
			for(var i=0; i < data_required.stats.length; i++){
				if(i==data_required.stats.length-1){
					list_display += data_required.stats[i] +"\n\n";
				}else{
					list_display += data_required.stats[i] +", ";
				}
			}
		}
		if(data_required.vitals.length>0){
			list_display += "Vitals:\n";
			for(var i=0; i < data_required.vitals.length; i++){
				if(i==data_required.vitals.length-1){
					list_display += data_required.vitals[i] +"\n\n";
				}else{
					list_display += data_required.vitals[i] +", ";
				}
			}
		}
		if(data_required.text.length>0){
			list_display += "Text:\n";
			for(var i=0; i < data_required.text.length; i++){
				if(i==data_required.text.length-1){
					list_display += data_required.text[i] +"\n\n";
				}else{
					list_display += data_required.text[i] +", ";
				}
			}
		}
		
		$('#card_requirement_list_container').html('<textarea id="req_list">'+list_display+'</textarea>');
		$(".show_req_cont").click();
		
	});
	
	$(".show_req_cont").fancybox({
		'scrolling'		: 'no',
		'titleShow'		: false,
		'autoDimensions': false,
		'width' : '60%',
		'height' : '60%',
	});

	//manage_ticket_cards
	
	$(".manage_ticket_requirements").fancybox({
		'scrolling'		: 'no',
		'titleShow'		: false,
		'autoDimensions': false,
		'width' : '30%',
		'height' : '90%',
	});
	
	$('.manage_ticket_cards').bind('click',function(event){
		eventLength = 0;
		
		var subsetId = $(this).parent().parent().parent()
							.parent().parent().parent()
							.parent().parent().parent().attr('sub_id');
		var ticketId = $(this).parent().parent().parent()
							.parent().parent().parent()
							.parent().attr('ticket_id');		

							loadSubsetCards(subsetId);
		$(".manage_ticket_requirements").click();
		getTicketCardList(ticketId);
	
	});
	
	
	$('.chg_status input').click(function(evt){
		evt.stopPropagation();
		console.log('event stop');
	});
	
	
	$('.requirement_met > input').bind('change',function(event){
		
		console.log('click');
		
		//var prevStatus = 'pending_review';
		
	//	if($(this).hasClass('requirement_met')){
		//	prevStatus = 'requirement_met';
		//}
	
		//$(this).removeClass(prevStatus);
	
	});
	

	
	
});