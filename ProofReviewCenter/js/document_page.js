function document_page() {
    this.id = 0;
    this.document_id = 0;
    this.status = 'P';
    this.guid = '';
    this.categories = [];
    this.image = '';
    this.page_number = 0;
    this.cumulus_record_id = 0
    this.annotations = [];
    this.possible_panel_config = null;

    this.status_images = {
        'P': "../images/yellow_ex.png",
        'A': "../images/green_check.gif",
        'R': "../images/red_x.png"
    };

    this.choose_status_image_display = function() {
        return this.status_images[this.status];
    }

    this.add_selected_category = function(category_id) {
        var cat = new document_page_category();
        cat.category_id = category_id;
        this.categories.push(cat);
    }

    this.remove_selected_category = function(category_id) {
        $.each(this.categories, function(k,v) {
            if(v.category_id == category_id) {
                this.categories.remove(k);
                return false;
            }
        });
    }

    this.remove_all_selected_categories = function() {
        this.categories.length = 0;
    }

    this.add_annotation = function(annotation, user) {
        var new_anno = new document_page_annotation();
        new_anno.annotation = annotation;
        new_anno.user_id = user.id;
        new_anno.user_name = user.username;
        new_anno.document_page_id = this.id;
        new_anno.star = 0;

        var currentTime = new Date();
        var month = currentTime.getMonth() + 1;
        var day = currentTime.getDate();
        var year = currentTime.getFullYear();

        var hours = currentTime.getHours();
        var minutes = currentTime.getMinutes();

        if (minutes < 10){
            minutes = "0" + minutes;
        }

        if(hours > 11){
            var slot = "PM";
        } else {
            var slot = "AM";
        }

        if(hours > 12)
            hours = hours - 12;

        new_anno.dt_created = month + "-" + day + "-" + year + " " + hours + ":" + minutes + " " + slot;

        new_anno.save();
        this.annotations.push(new_anno);
    }

    this.delete_annotation_by_id = function(anno_id) {
        var that = this;

        $.each(this.annotations, function(k,v) {
            if(v.id == anno_id) {
                v.delete_();
                that.annotations.remove(k);
                return false;
            }
        });
    }

    this.find_annotation = function(anno_id) {
        var annotation = false;

        $.each(this.annotations, function() {
            if(this.id == anno_id) {
                annotation = this;
                return false;
            }
        });

        return annotation;
    }

    this.get_review_row = function(editable) {
        editable = typeof editable !== 'undefined' ? editable : true;
        var row = $('<div class="page '+this.status+'" id="pageid_'+this.id+'"></div>');

        var action_td = $('<div class="action_wrapper"></div>');

        if(editable === true) {
            action_td.append('<input class="page_checker" type="checkbox"/>');
            action_td.append('<img class="status_display" src="'+this.choose_status_image_display()+'"/>');
        } else {
            action_td.append('<img class="status_display_replacer" src="'+this.choose_status_image_display()+'"/>');
        }

        action_td.append('<span class="page_number_display">'+this.page_number+'</span>');

        row.append(action_td);
        row.append('<div class="image_wrapper"><a class="image_displays" rel="main_displays" href="'+this.image+'"><img class="image_display" src="'+this.image+'"/></a></div>');

        var annotations_td = $('<div class="annotations_wrapper"></div>');
        var annotations_holder = $('<div class="annotations_holder"></div>');
        var new_annotations_wrapper = $('<div class="new_annotations_wrapper"><textarea class="new_annotation">Add an annotation to page '+this.page_number+'</textarea> <img class="add_annotation_button" src="../ProofReviewCenter/img/add.png"/></div>');

        $.each(this.annotations, function() {
            var addressed_selected = (this.addressed == 1) ? 'checked="checked"' : '';
            var anno_extra_class = '';
            if(this.addressed == 1)
                anno_extra_class += ' addressed';
            var new_anno = $('<div class="individual_annotation'+anno_extra_class+'" id="annotationid_'+this.id+'"/>');
            new_anno.append('<span class="annotation_description"><span class="anno_username">'+this.user_name+'</span> <span class="anno_created">'+this.dt_created+'</span></span>');
            new_anno.append('<span class="annotation_text">'+this.annotation+'</span>');
            if(editable === true) {
                new_anno.append('<input title="Address this annotation" type="checkbox" '+addressed_selected+' class="address_annotation">' +
                    '<span title="Star Annotation" class="star_annotation"><img src="'+this.get_star_image()+'"/></span>' +
                    '<span title="Add Comment" class="add_comment"><img style="width: 8px;" src="../ProofReviewCenter/img/add.png"/></span>' +
                    '<span title="Delete Annotation" class="delete_annotation"><img src="../images/delete.png"/></span>');
            }

            var comments_holder = $('<div class="comments_holder"></div>');
            $.each(this.comments, function() {
                comments_holder.append('<div class="individual_comment" id="commentid_'+this.id+'"><span class="annotation_description"><span class="anno_username">'+this.user_name+'</span> <span class="anno_created">'+this.dt_added_str+'</span></span><span class="comment_text">'+this.comment+'</span></div>');
            });
            new_anno.append(comments_holder);
            annotations_holder.append(new_anno);
        });

        annotations_td.append(annotations_holder);

        if(editable === true) {
            annotations_td.append(new_annotations_wrapper);

            var categories_holder = $('<div class="categories_holder"></div>');
            $.each(this.categories, function() {
                categories_holder.append('<span class="individual_category" id="categoryid_'+this.id+'"><a id="subsetlink_'+this.subset.id+'" title="View Subset Details" target="_blank" href="../Dashboard/DashSubsetDetails.php?subsetId='+this.subset.id+'">'+this.subset.name+'</a></span>');
            });
        }

        row.append(annotations_td);

        if(editable === true) {
            row.append(categories_holder);
        }

        return row;
    }

    this.set_properties = function(arr) {
        var that = this;

        this.id = arr.id;
        this.cumulus_record_id = arr.cumulus_record_id;
        this.document_id = arr.document_id;
        this.page_number = arr.page_number;
        this.image = arr.image;
        this.status = arr.status;

        $.each(arr.categories, function() {
            var new_cat = new document_page_category();
            new_cat.id = this.id
            new_cat.document_page_id = this.document_page_id;
            new_cat.category_id = this.category_id;
            new_cat.subset = this.subset;
            that.categories.push(this);
        });

        $.each(arr.annotations, function() {
            var anno = new document_page_annotation();
            anno.id = this.id
            anno.dt_created = this.dt_created;
            anno.annotation = this.annotation;
            anno.user_id = this.user_id;
            anno.star = this.star;
            anno.user_name = this.user_name;
            anno.document_page_id = this.document_page_id;
            anno.addressed = this.addressed;

            $.each(this.comments, function() {
                var comm = new document_page_annotation_comment();
                comm.id = this.id;
                comm.user_id = this.user_id;
                comm.user_name = this.user_name;
                comm.dt_added = this.dt_added;
                comm.comment = this.comment;
                comm.document_page_annotation_id = this.document_page_annotation_id;
                comm.dt_added_str = this.dt_added_str;
                anno.comments.push(comm);
            });

            that.annotations.push(anno);
        });
    }

    this.save = function(ajax_async) {
        ajax_async = typeof ajax_async !== 'undefined' ? ajax_async : true;
        var this_string = encodeURIComponent(JSON.stringify(this));

        $.ajax({
            type: "POST",
            url: "../includes/class.DocumentPage.php",
            data: "update_page="+this_string,
            dataType: "text",
            async: ajax_async,
            success: function(data) {

            }
        });
    }
}