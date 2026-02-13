tpl = {

    // Hash of preloaded templates for the app
    templates:{},

    // Recursively pre-load all the templates for the app.
    // This implementation should be changed in a production environment. All the template files should be
    // concatenated in a single file.
    loadTemplates:function (names, callback) {

        var that = this;

        var loadTemplate = function (index) {
            var name = names[index];
         //   console.log('Loading template: ' + name);
            $.get('/XMPieDashboard/Monitoring/tpl/' + name + '.htm', function (data) {
                that.templates[name] = data;
                index++;
                if (index < names.length) {
                    loadTemplate(index);
                } else {
                    callback();
                }
            });
        }

        loadTemplate(0);
    },

    // Get template by name from hash of preloaded templates
    get:function (name) {
        return this.templates[name];
    }

};

function simple_tooltip(target_items, name)
{
    $(target_items).each(function (i)
    {
        $("body").append("<div class='" + name + "' id='" + name + i + "'><p>" + $(this).attr('title') + "</p></div>");
        var my_tooltip = $("#" + name + i);

        if ($(this).attr("title") != "")
        { // checks if there is a title

            $(this).removeAttr("title").mouseover(function ()
            {
                my_tooltip.css({ opacity: 0.8, display: "none" }).stop(true, true).delay(1000).fadeIn();
            }).mousemove(function (kmouse)
            {
                my_tooltip.css({ left: 30, top: kmouse.pageY-35 });
            }).mouseout(function ()
            {
                my_tooltip.stop(true, true).hide('fast');
            });

        }
    });
}


function SetDisplayParams(monitorToolID, elementName, displayState)
{
    var displayData = { 'elementName': elementName, 'displayState': displayState };
    // check monitor tool status
    $.ajax({
        type: "POST",
        url: "/xmpiedashboard/Monitoring/tools/XMPieMonitorWM.aspx/DoAction",
        data: "{'monitorToolID':'" + monitorToolID + "', 'action': 'displayData', 'privateData': '" + JSON.stringify(displayData) + "'}",
        contentType: "application/json; charset=utf-8",
        dataType: "json",
        success: function (msg)
        {

        },
        error: function (xhr)
        {
            //   alert(xhr.responseText);
        }
    });
}

