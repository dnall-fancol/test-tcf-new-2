function document_page_annotation() {
    this.id = 0;
    this.dt_created = 0;
    this.annotation = "";
    this.user_id = 0;
    this.star = 0;
    this.user_name = "";
    this.document_page_id = 0;
    this.addressed = 0;
    this.comments = [];

    this.save = function() {
        var this_string = encodeURIComponent(JSON.stringify(this));
        var that = this;

        $.ajax({
            type: "POST",
            url: "../includes/class.DocumentPageAnnotation.php",
            data: "update_annotation="+this_string,
            dataType: "json",
            async: false,
            success: function(data) {
                that.id = data.id;
            }
        });
    }

    this.add_comment = function(comment_text, user) {
        var comm = new document_page_annotation_comment();
        comm.user_id = user.id;
        comm.comment = comment_text;
        comm.document_page_annotation_id = this.id;
        comm.user_name = user.username;

        var currentTime = new Date();
        var month = currentTime.getMonth() + 1;
        var day = currentTime.getDate();

        var hours = currentTime.getHours();
        var minutes = currentTime.getMinutes();

        if (minutes < 10){
            minutes = "0" + minutes;
        }

        if(hours > 11){
            var slot = "pm";
        } else {
            var slot = "am";
        }

        if(hours > 12)
            hours = hours - 12;

        comm.dt_added_str = month + "-" + day + " " + hours + ":" + minutes+slot;

        comm.save();
        this.comments.push(comm);
    }

    this.get_star_image = function() {
        if(this.star == 1)
            return "../Messaging/images/on_star.png";
        else
            return "../Messaging/images/off_star.gif";
    }

    this.star_display_style = function() {
        if(this.star == 1)
            return "style='display: inline;'";
        else
            return "";
    }

    this.toggle_star = function() {
        if(this.star == 1)
            this.star = 0;
        else
            this.star = 1;
    }

    this.delete_ = function() {
        var this_string = encodeURIComponent(JSON.stringify(this));

        $.ajax({
            type: "POST",
            url: "../includes/class.DocumentPageAnnotation.php",
            data: "delete_annotation="+this_string,
            dataType: "text",
            success: function(data) {

            }
        });
    }
}
