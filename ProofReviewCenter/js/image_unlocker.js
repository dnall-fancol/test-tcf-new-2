var ImageUnlocker = (function() {
    function ImageUnlocker(options) {
        options = $.extend({
            cardPanelId: null,
            cardPanelSide: null,
            anchor: null,
            proofSetPageId: null
        }, options);

        if(!options.cardPanelId) {
            throw 'No card panel id provided';
        }

        if(!options.proofSetPageId) {
            throw 'No proof set page id provided';
        }

        if(options.cardPanelSide != 'F' && options.cardPanelSide != 'B') {
            throw 'No card panel side provided';
        }

        this.cardPanelId = options.cardPanelId;
        this.cardPanelSide = options.cardPanelSide;
        this.anchor = options.anchor;
        this.proofSetPageId = options.proofSetPageId;
    }

    ImageUnlocker.prototype.initPopup = function() {
        var that = this;
        this.getData(function(data) {
            var images = data.images;
            var $popupTemplate = $('<div id="image_unlocker_popup"><div id="image_unlocker_top_menu"><p>Unlock images for CPS: '+data.topps_card_id+'-'+data.card_panel_code+'-'+data.card_panel_side+'<img id="image_unlocker_modal_close" src="../images/grey-close.png"/></p></div></div>');
            $popupTemplate.append('<div id="image_unlocker_warnings"><p><b>WARNING:</b></p><p>Please make sure that you are absolutely certain that you intend to unlock the images that you select. You will not be able to return this proof set until all unlocked images have been locked again.</p><p>Images may be unlocked from this view, but cannot be locked from here. In order to lock them again, even if unlocked in error, then you must view and save the image in Cropster.</p></div>');
            var $popupTemplateImages = $('<div id="image_unlocker_images" class="clearfixit" />');
            $.each(images, function() {
                var $imageTemplate = that.buildImageTemplate(this);
                $popupTemplateImages.append($imageTemplate);
            });
            $popupTemplate.append($popupTemplateImages);
            $popupTemplate.append('<div id="image_unlocker_bottom_menu"><button id="image_unlocker_cancel">Cancel</button><button disabled="disabled" id="image_unlocker_unlock_selected">Unlock Selected Images</button></div>')

            $.fancybox(
                $('<div/>').append($popupTemplate).html(),
                {
                    'autoDimensions'	: false,
                    'width'         	: 650,
                    'height'        	: 500,
                    'modal'             : true,
                    'onComplete'        : function() {
                        that.setupPopupHandlers();
                    }
                }
            );
        });
    };

    ImageUnlocker.prototype.setupPopupHandlers = function() {
        var that = this;

        $('.image_unlocker_unlock_chk').change(function() {
            if($(this).is(':checked')) {
                $('#image_unlocker_unlock_selected').attr('disabled', '');
            } else {
                if($('.image_unlocker_unlock_chk:checked:visible:enabled').length > 0) {
                    $('#image_unlocker_unlock_selected').attr('disabled', '');
                } else {
                    $('#image_unlocker_unlock_selected').attr('disabled', 'disabled');
                }
            }
        });

        $('#image_unlocker_cancel, #image_unlocker_modal_close').click(function(e) {
            e.preventDefault();
            $.fancybox.close();
            return false;
        });

        $('#image_unlocker_unlock_selected').click(function(e) {
            e.preventDefault();
            var $that_button = $(this);
            var imageIds = [];
            var imageInfos = [];
            var possible_checkboxes = $('.image_unlocker_unlock_chk:visible:enabled');
            var possible_checked_checkboxes = $('.image_unlocker_unlock_chk:checked:visible:enabled');

            possible_checked_checkboxes.each(function() {
                var $that_chk = $(this);
                var $image_wrap = $that_chk.closest('.image_unlocker_popup_image');
                var image_id = $image_wrap.attr('data-image-id');
                var image_name = $image_wrap.attr('data-image-name');
                var image_card_subject_id = $image_wrap.attr('data-image-card-subject-id');
                imageIds.push(image_id);
                imageInfos.push({
                    image_name: image_name,
                    card_subject_id: image_card_subject_id
                });
            });

            if(imageIds.length == 0) {
                alert('Please select at least one image to unlock.');
            } else {
                $that_button.attr('disabled', 'disabled');

                that.unlockImages(imageIds, function(res) {
                    $.fancybox.close();

                    if(possible_checkboxes.length === possible_checked_checkboxes.length) {
                        that.anchor.replaceWith($("<a href='javascript:;' title='Unlock Images' class='unlockImages' data-card-panel-id='"+that.cardPanelId+"' data-card-panel-side='"+that.cardPanelSide+"'><img src='../images/picture-red.png' /></a>"));
                    }

                    $.each(imageInfos, function() {
                        var annoText = 'Image re-cropped: '+this.image_name;
                        sendAnnotation(that.proofSetPageId, annoText, "", "", "", this.card_subject_id, 61, 0, 0, 1);
                    });
                });
            }
            return false;
        });
    };

    ImageUnlocker.prototype.buildImageTemplate = function(image) {
        var $imageTemplate = $('<div class="image_unlocker_popup_image" data-image-id="'+image.id+'" data-image-name="'+image.image_name+'" data-image-card-subject-id="'+image.card_subject_id+'"/>');
        $imageTemplate.append('<div><img class="image_unlocker_img" src="'+image.image_src+'" /></div>');
        $imageTemplate.append('<div><p class="image_unlocker_image_image_name">'+image.image_name+'</p></div>');
        $imageTemplate.append('<div><p class="image_unlocker_image_subject_name">'+image.card_subject_name+'</p></div>');
        if(image.locked_for_retouching == 1) {
            $imageTemplate.append('<div><input class="image_unlocker_unlock_chk" type="checkbox" /><p class="image_unlocker_unlock_text">Unlock</p></div>');
        } else {
            $imageTemplate.append('<div><input class="image_unlocker_unlock_chk" disabled="disabled" checked="checked" type="checkbox" /><p class="image_unlocker_unlock_text">Unlocked</p></div>');
        }
        return $imageTemplate;
    };

    ImageUnlocker.prototype.getData = function(cb) {
        $.getJSON(
            '../ProofReviewCenter/_image_unlocker_helper.php',
            {
                get_data: 1,
                card_panel_id: this.cardPanelId,
                card_panel_side: this.cardPanelSide
            },
            cb
        );
    };

    ImageUnlocker.prototype.unlockImages = function(imageIds, cb) {
        $.post(
            '../ProofReviewCenter/_image_unlocker_helper.php',
            {
                unlock_images: imageIds
            },
            cb,
            'json'
        );
    };

    return ImageUnlocker;
}());