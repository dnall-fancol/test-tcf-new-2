var show_dm_images_for_subset = function(subset_id, id_to_hold_images, show_image_as_achor_text) {
    var that = this;
    this.subset_id = subset_id;
    show_image_as_achor_text = typeof show_image_as_achor_text !== 'undefined' ? show_image_as_achor_text : false;

    jQuery.ajax({
        type: "POST",
        url: "../ProofReviewCenter/class.DesignMaster.php",
        data: "get_latest_documents_for_subset="+subset_id,
        dataType: "json",
        success: function(dms) {
	
            var image_dm_lightbox_wrapper = jQuery('#image_dm_lightbox_wrapper_'+subset_id);

            if(image_dm_lightbox_wrapper && image_dm_lightbox_wrapper.length > 0) {
                image_dm_lightbox_wrapper.empty();
            } else if(id_to_hold_images) {
                jQuery('#'+id_to_hold_images).append('<div class="image_dm_lightbox_wrap" id="image_dm_lightbox_wrapper_'+subset_id+'"></div>');
            } else {
                jQuery('body').append('<div id="dmsubset_holder_'+subset_id+'" />')
                jQuery('#dmsubset_holder_'+subset_id+'').append('<div class="image_dm_lightbox_wrap" id="image_dm_lightbox_wrapper_'+subset_id+'"></div>');
            }

            jQuery.each(dms, function() {
                jQuery.each(this.pages, function() {
                    if(this.image) {
                        var achor_text = '';
                        var image_location = that.get_image_location(this.image);
                        if(show_image_as_achor_text) {
                            achor_text = '<img style="max-width: 150px; margin-right: 15px;" src="'+image_location+'"/>';
                        }
                        jQuery('#image_dm_lightbox_wrapper_'+subset_id).append('<a class="grouped_elements_'+subset_id+'" rel="group_'+subset_id+'" href="'+image_location+'">'+achor_text+'</a>');
                    }
                });
            });

            jQuery("a.grouped_elements_"+subset_id).fancybox({'type' : 'image'});
            that.display_lightbox();
        }
    });
};

show_dm_images_for_subset.prototype.get_image_location = function(image) {
    return '../ProofReviewCenter/'+image;
};

show_dm_images_for_subset.prototype.display_lightbox = function() {
    if(jQuery("a.grouped_elements_"+this.subset_id).length ==0) {
        alert('No design masters for this subset can be found.');
        return;
    } else {
        jQuery("a.grouped_elements_"+this.subset_id).first().click();
    }
};

jQuery('.show_lightbox_dm_images').live('click', function() {
    var that_dm_click = jQuery(this);
    if(that_dm_click.hasClass('panelVarConfPage')) return;

    if(that_dm_click.hasClass('show_lightbox_dm_images_disabled'))
        return;

    var show_image_as_achor_text = false;

    if(typeof page_name_title !== 'undefined' && (page_name_title == 'DashSubsetDetails' || page_name_title == 'SubsetImagesInfo' || page_name_title == 'DataRepoReport')) {
        var subset_id = that_dm_click.attr('id').split('_').pop();
        var id_to_hold_images = 'dmsubset_holder_'+subset_id;
    } else if(typeof page_name_title !== 'undefined' && page_name_title == 'dm_list') {
        var subset_id = that_dm_click.attr('id').split('_').pop();
        var id_to_hold_images = 'subset_'+subset_id;
        show_image_as_achor_text = true;
    }  else {
        var subset_id = that_dm_click.parent().parent().attr('id').split('_').pop();
        var id_to_hold_images = 'subset_'+subset_id;
    }

    var show_dm = new show_dm_images_for_subset(subset_id, id_to_hold_images, show_image_as_achor_text);
});