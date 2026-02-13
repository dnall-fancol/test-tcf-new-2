var refresh_licensor_enabled = true;

var licensor_refresher = function(licensor_image_name, img_tag, refresh_img_tag) {
    this.licensor_image_name = licensor_image_name;
    this.refresh(img_tag, refresh_img_tag);
}

licensor_refresher.prototype.refresh = function(img_tag, refresh_img_tag) {
    var img_obj = $(refresh_img_tag).find('#fancybox-refresh-ico');
    var refresh_image_url = img_obj.css('background-image');
    img_obj.css('background-image', 'url(../images/spinner.gif)');

    $.ajax({
        type: "POST",
        url: "../Dashboard/class.LicensorRefresher.php",
        data: "ajax=1&refresh_image="+this.licensor_image_name,
        dataType: "text",
        success: function(data) {
            //console.log(data);
            if(img_tag) {
                var d_ = new Date();
                var previous_tag_src = img_tag.attr('src');
                img_tag.attr('src', previous_tag_src+'?'+d_.getTime());

                if(typeof show_date_on_licensor !== 'undefined') {
                    show_date_on_licensor(previous_tag_src);
                }
            }

            img_obj.css('background-image', refresh_image_url);
        }
    });
}

$('.licensor_refresher').live('click', function() {
    var that = $(this);
    var image_name_ = that.attr('id').split('_');
    image_name_.shift();
    image_name_ = image_name_.join("_");
    var refresher = new licensor_refresher(image_name_);
});