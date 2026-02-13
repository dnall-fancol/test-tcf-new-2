$(document).ready(function() {

	$(".subscribe").live("click", function() {
		
		var sub_button_obj = this;
		var id_arr = $(this).attr('id').split("_");
		var category_type = id_arr[0];
		var subscription_type = id_arr[1];
		var category_id = id_arr[2];
        			
		$.ajax({
            type: "POST",
            url: "../Messaging/class.miscMessagingFunctions.php",
            dataType: "html",
            data: "subscribe_category=" + category_type + "&sub_or_unsub=" + subscription_type + "&category_id=" + category_id + "",
            success: function() {
                
                if(subscription_type == 'subscribe')
					$(sub_button_obj).find("img:first").attr("src", '../Messaging/images/on_star.png').parent().attr("id", category_type + '_unsubscribe_' + category_id + '').attr("title", 'Unsubscribe').end();
				else if(subscription_type == 'unsubscribe')
					$(sub_button_obj).find("img:first").attr("src", '../Messaging/images/off_star.gif').parent().attr("id", category_type + '_subscribe_' + category_id + '').attr("title", 'Subscribe').end();
            }
        });
	});
});