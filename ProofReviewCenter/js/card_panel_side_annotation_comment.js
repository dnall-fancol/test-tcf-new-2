function card_panel_side_annotation_comment() {
    this.get_row = function() {
        var li = $('<li id="comment_'+this.id+'" class="comment '+this.get_system_com_show()+'">'+this.comment_with_details+'</li>');
        if(!this.is_system && typeof userID !== 'undefined' && userID == this.user_id) {
            li.append('<img src="../images/delete.png" class="delete_annotation_comment" title="Delete this comment"/>');
        }
        return li;
    }

    this.get_row_thread = function() {
        return '<li id="comment_for_thread_'+this.id+'" class="comment_for_thread '+this.get_system_com_show()+'">'+this.comment_with_details+'</li>';
    }

    this.get_system_com_show = function() {
        return (this.is_system) ? 'system_comment' : '';
    }
}