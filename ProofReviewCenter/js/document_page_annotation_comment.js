function document_page_annotation_comment() {
    this.id = 0;
    this.dt_added = 0;
    this.comment = "";
    this.user_id = 0;
    this.user_name = "";
    this.document_page_annotation_id = 0;
    this.dt_added_str = "";

    this.save = function() {
        var this_string = encodeURIComponent(JSON.stringify(this));
        var that = this;

        $.ajax({
            type: "POST",
            url: "../includes/class.DocumentPageAnnotationComment.php",
            data: "create_comment="+this_string,
            dataType: "text",
            async: false,
            success: function(data) {
                that.id = data.id;
                //console.log(data);
            }
        });
    }

    this.delete_ = function() {
        $.ajax({
            type: "POST",
            url: "../includes/class.DocumentPageAnnotationComment.php",
            data: "delete_comment="+this.id,
            dataType: "text",
            success: function(data) { }
        });
    }
}
