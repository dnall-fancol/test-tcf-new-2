function card_panel_side_annotation_stet() {
    this.get_row = function() {
        return '<li id="stetnote_'+this.id+'" class="stet_note">'+this.note_with_details+'</li>';
    }

    this.get_row_thread = function() {
        return '<li id="stet_note_for_thread_'+this.id+'" class="stet_note_for_thread">'+this.note_with_details+'</li>';
    }
}