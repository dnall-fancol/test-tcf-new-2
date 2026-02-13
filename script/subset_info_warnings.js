function show_loading_modal() {
    var popup_html = $('<div/>')
            .append('<img style="width: 16px;" id="prc_loading" src="../images/spinner.gif"/>')
            .append("&nbsp;&nbsp;<b>Saving...</b>");

    $.fancybox(
        popup_html.html(),
        {
            'autoDimensions'	: false,
            'width'         	: 175,
            'height'        	: 45,
            'modal'             : true
        }
    );
}
