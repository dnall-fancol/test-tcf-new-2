function card_panel_side_annotation() {
    this.add_comments = function() {
        var that = this;
        $.each(this.comments, function(k,v) {
            that.comments[k] = $.extend({}, new card_panel_side_annotation_comment(), v);
        });
    }

    this.add_comment = function(new_com) {
        var new_ = $.extend({}, new card_panel_side_annotation_comment(), new_com);
        this.comments.push(new_);
        return new_;
    }

    this.add_stets = function() {
        var that = this;
        $.each(this.stet_notes, function(k,v) {
            that.stet_notes[k] = $.extend({}, new card_panel_side_annotation_stet(), v);
        });
    }

    this.add_stet = function(new_com) {
        var new_ = $.extend({}, new card_panel_side_annotation_stet(), new_com);
        this.stet_notes.push(new_);
        return new_;
    }

    this.update_annotation_with_details_with_category = function(category_id, category_name) {
        this.category_id = category_id;
        var $anno_with_details = $('<div>'+this.annotation_with_details+'</div>');
        $anno_with_details.find('.anno_category').text(category_name);
        this.annotation_with_details = $anno_with_details.html();
    };

    this.update_annotation_with_details_with_master = function(isMaster) {
        this.is_master = isMaster;
        var $anno_with_details = $('<div>'+this.annotation_with_details+'</div>');
        $anno_with_details.find('.is_master_anno').remove()
        let $annoCat = $anno_with_details.find('.anno_category')

        if (isMaster) {
            $(`<b class="is_master_anno with_spacer">MASTER</b>`).insertBefore($annoCat)
        }

        this.annotation_with_details = $anno_with_details.html();
    };

    this.get_row = function() {
        var row_classes = "";

        if(this.status == 'closed')
            row_classes += " closed";

        if(this.category_id)
            row_classes += " categoryid_"+this.category_id;

        if(this.template_id)
            row_classes += " templateid_"+this.template_id;

        //DEV
        var img_pu = this.annotation_with_details.split("</span>");
        img_pu = img_pu[5].split("'display:none'>");

        if( typeof img_pu[1] === 'undefined' || img_pu[1]==''){
            var annotation = $('<li id="annotation_'+this.id+'" class="annotation'+row_classes+' pu_d_none"><input type="checkbox" class="annotation_chk" /></li>')
                                    .append('<span class="anno_prefix_notifiers">'+this.get_notifiers()+'</span>')
                                    .append(this.annotation_with_details);
        }else{
            var annotation = $('<li id="annotation_'+this.id+'" class="annotation'+row_classes+'"><input type="checkbox" class="annotation_chk" /></li>')
                                    .append('<span class="anno_prefix_notifiers">'+this.get_notifiers()+'</span>')
                                    .append(this.annotation_with_details);
        }

        var comment_div = $('<ol class="comments"></ol>');

        $.each(this.comments, function() {
            comment_div.append(this.get_row());
        });

        var stet_div = $('<ol class="stet_notes"></ol>');

        $.each(this.stet_notes, function() {
            stet_div.append(this.get_row());
        });

        annotation.append(comment_div);
        annotation.append(stet_div);

        if(!parseInt(this.do_not_print)) {
            annotation.removeClass('anno-dnp');
        }
        else {
            annotation.addClass('anno-dnp');
        }

        return annotation;
    }

    this.get_row_thread = function() {
        var annotation = $('<div id="annotation_for_comment_thread_'+this.id+'" class="annotation_for_comment_thread"></div>')
                                .append(this.annotation_with_details);

        var comment_div = $('<ol class="comments_for_comment_thread"></ol>');

        $.each(this.comments, function() {
            comment_div.append(this.get_row_thread());
        });

        annotation.append(comment_div);
        return annotation;
    }

    this.get_notifiers = function() {
        var notifiers = "";
        notifiers += this.get_comment_notifier();
        return notifiers;
    }

    this.get_comment_notifier = function() {
        if(this.has_non_system_comments === true) {
            var num_coms = this.comments.length;
            var com_str = '';
            if(num_coms > 0)
                com_str = num_coms+' comments. ';

            return '<img class="popup_comment_thread" title="'+com_str+'Click to show." src="../images/comment.png"/>';
        }  else {
            return '';
        }
    }
}