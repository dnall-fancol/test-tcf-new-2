var hide_tcf_headers_listeners = [];

$(document).ready(function()
{
    $('#header').append (
        '<img title="Hide headers and footer" src="../images/icons/collapse_line.png" id="hide_tcf_headers"/>'
    );
    $('#hide_tcf_headers').click(function()
    {
        var that_hide_headers = $(this);
        that_hide_headers.remove();
        $('#header').hide();
        $('#top_nav').hide();
        $('#footer').remove();

        for(var i=0;i<hide_tcf_headers_listeners.length;i++) {
            hide_tcf_headers_listeners[i]();
        }
    });
});