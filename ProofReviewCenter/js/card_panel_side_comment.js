function card_panel_side_comment() {
    this.get_row = function() {
        var cps_com = $('<li id="cpscomment_'+this.id+'" class="cps_comment"></li>')
            .append(this.details)
            .append('<img src="../images/delete.png" class="delete_cps_comment" title="Delete this CPS comment">');

        return cps_com;
    }
}