<%@ page language="C#" autoeventwireup="true" inherits="Monitoring_MonitorTool, App_Web_monitortool.aspx.3ede07aa" masterpagefile="~/DashboardMasterN.master" stylesheettheme="Default" culture="auto:en-US" uiculture="auto:en-US" %>

<%@ Register Src="../UIControls/ListButtons.ascx" TagName="ListButtons" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>
<asp:Content ID="Content1" ContentPlaceHolderID="HeadPlaceHolder" runat="Server">
    <script src="/XMPieDashboard/Scripts/jQuery/jquery-1.7.2.min.js" type="text/javascript"></script>
    <script src="/XMPieDashboard/Scripts/jQuery/UI/jquery-ui-1.8.20.min.js" type="text/javascript"></script>
    <script src="/XMPieDashboard/Scripts/jQuery/jQuery.tmpl.min.js" type="text/javascript"></script>
    <script src="js/utils.js" type="text/javascript"></script>
    <link href="/XMPieDashboard/Styles/jQueryUI_1.8.20/jquery.ui.all.css" rel="stylesheet"
        type="text/css" />
    <link href="/XMPieDashboard/App_Themes/Default/MonitorTool.css" rel="stylesheet"
        type="text/css" />
    <script type="text/javascript">
        var UserID = -1;
        function SetStatus(toolID, stat)
        {
            $("#HeaderStatus" + toolID).removeClass('toolStatus1 toolStatus2 toolStatus3').addClass('toolStatus' + stat);
            RefreshMonitorStatus();
        }

        function ReportError()
        {
            window.location = '/XMPieDashboard/Login.aspx';
        }

        $(function ()
        {

            $("#AddToolButton").click(function (event)
            {
                event.preventDefault();
                $("#AddPortletDialogContent").empty();
                $.ajax({
                    type: "POST",
                    url: "/xmpiedashboard/Monitoring/MonitorToolsWM.aspx/GetMonitorToolTypeList",
                    data: "{'userID':'" + UserID + "'}",
                    contentType: "application/json; charset=utf-8",
                    dataType: "json",
                    success: function (msg)
                    {
                        if (msg.d != null)
                        {
                            //  var mtType = jQuery.parseJSON(msg.d);
                            var mtType = msg.d;
                            $.tmpl(tpl.get('MonitorToolType'), mtType).appendTo("#AddPortletDialogContent");

                            $(".AddToolButton").click(function (event)
                            {
                                debugger;
                                event.preventDefault();
                                var mttID = $(this).attr('data-toolID');
                                $.ajax({
                                    type: "POST",
                                    url: "/xmpiedashboard/Monitoring/MonitorToolsWM.aspx/AddNewMonitorTool",
                                    data: "{'userID':'" + UserID + "','monitorToolTypeID':'" + mttID + "','monitorToolPrivateParams':'" + $("#PrivateParams" + mttID).val() + "'}",
                                    contentType: "application/json; charset=utf-8",
                                    dataType: "json",
                                    success: function (msg)
                                    {
                                        var mtType = msg.d;
                                        var newPortlet = $.tmpl(tpl.get('portlet'), mtType);
                                        newPortlet.appendTo(".column:nth-child(1)");
                                        UpdatePortlet(newPortlet);
                                    },
                                    error: function (xhr)
                                    {
                                        //     alert(xhr.responseText);
                                    }
                                });
                            });
                        }
                    },
                    error: function (xhr)
                    {
                        //   alert(xhr.responseText);
                    }
                });
                $("#AddPortletDialog").show().draggable({
                    containment: 'window',
                    scroll: false,
                    handle: '#AddPortletDialogHeader'
                });
            });


            $("#AddPortletDialogHeaderCloseButton").click(function ()
            {
                $("#AddPortletDialog").hide();
            });

            tpl.loadTemplates(['portlet', 'MonitorToolType'], function ()
            {
                $.ajax({
                    type: "POST",
                    url: "/xmpiedashboard/Monitoring/MonitorToolsWM.aspx/GetMonitorToolList",
                    data: "{'userID':'" + UserID + "'}",
                    contentType: "application/json; charset=utf-8",
                    dataType: "json",
                    success: function (msg)
                    {
                        if (msg.d != null)
                        {
                            var portlet = msg.d;
                            var col;
                            var portletCol = new Array();
                            for (var i = 0; i < portlet.length; i++)
                            {
                                col = portlet[i].Column - 1;
                                if (portletCol[col] == null)
                                    portletCol[col] = new Array();
                                portletCol[col].push(portlet[i]);
                            }

                            for (var col = 0; col < portletCol.length; col++)
                            {
                                if (portletCol[col] != null)
                                    $.tmpl(tpl.get('portlet'), portletCol[col]).appendTo(".column:nth-child(" + eval(col + 1) + ")");
                            }

                            UpdatePortlets();
                        }
                    },
                    error: function (xhr)
                    {
                        //    alert(xhr.responseText);
                    }
                });
            });
        });
        function SetMonitorToolPosition(monitorToolID, newColumn, newRow, displayState, displayPrivateParams)
        {

            $.ajax({
                type: "POST",
                url: "/xmpiedashboard/Monitoring/MonitorToolsWM.aspx/GUISetMonitorToolPosition",
                data: "{'userID': " + UserID + ",'monitorToolID': " + monitorToolID + ",'newColumn': " + newColumn + ",'newRow': " + newRow + ", 'displayState': " + displayState + ",'displayPrivateParams': '" + displayPrivateParams + "'}",
                contentType: "application/json; charset=utf-8",
                dataType: "json",
                success: function (msg)
                {
                    if (msg.d != null)
                    {
                    }

                },
                error: function (xhr)
                {
                    //     alert(xhr.responseText);
                }
            });
        }

        function UpdatePortlet(newPortlet)
        {
            newPortlet.addClass("ui-widget ui-widget-content ui-helper-clearfix ui-corner-all")
			.find(".portlet-header")
				.addClass("ui-widget-header ui-corner-all")
				.prepend("<span class='ui-icon ui-icon-minusthick plusminus'></span>")
				.end()
			.find(".portlet-content");

            $(".portlet-header .ui-icon.plusminus", newPortlet).click(function ()
            {
                $(this).toggleClass("ui-icon-minusthick").toggleClass("ui-icon-plusthick");
                $(this).parents(".portlet:first").find(".portlet-content").toggle();
            });
            if ($("#HiddenFieldSupport").val() == "1")
                $(".MonitorToolAdvanced").show();
            else
                $(".MonitorToolAdvanced").hide();
            $(".RemoveTool", newPortlet).click(function ()
            {
                var mttID = $(this).attr('data-toolID');
                alert('remove ' + mttID);
                var curPortlet = $(this).parents(".portlet:first");
                $.ajax({
                    type: "POST",
                    url: "/xmpiedashboard/Monitoring/MonitorToolsWM.aspx/RemoveMonitorTool",
                    data: "{'userID':'" + UserID + "','monitorToolID':'" + mttID + "'}",
                    contentType: "application/json; charset=utf-8",
                    dataType: "json",
                    success: function (msg)
                    {
                        curPortlet.remove();

                    },
                    error: function (xhr)
                    {
                        //    alert(xhr.responseText);
                    }
                });

            });
        }

        function UpdatePortlets()
        {
            $(".column").sortable({
                connectWith: ".column",
                receive: function (event, ui)
                {
                    var col = $(this).closest(".column").index();
                    var displayState = -1;
                    var displayPrivateParams = "";
                    SetMonitorToolPosition(ui.item.attr('data-id'), col + 1, ui.item.index() + 1, displayState, displayPrivateParams);
                }
            });
            if ($("#HiddenFieldSupport").val() == "1")
                $(".MonitorToolAdvanced").show();
            else
                $(".MonitorToolAdvanced").hide();
            $(".portlet").addClass("ui-widget ui-widget-content ui-helper-clearfix ui-corner-all")
			.find(".portlet-header")
				.addClass("ui-widget-header ui-corner-all")
				.prepend("<span class='ui-icon ui-icon-minusthick plusminus'></span>")
				.end()
			.find(".portlet-content");

            $(".portlet-header .ui-icon.plusminus").click(function ()
            {
                $(this).toggleClass("ui-icon-minusthick").toggleClass("ui-icon-plusthick");
                $(this).parents(".portlet:first").find(".portlet-content").toggle();

                var displayState;
                var displayPrivateParams = "";
                if ($(this).hasClass('ui-icon-plusthick'))
                    displayState = 0;
                else
                    displayState = 1;
                var monitorToolID = $(this).parents(".portlet:first").attr('data-id');
                SetMonitorToolPosition(monitorToolID, -1, -1, displayState, displayPrivateParams);
            });
            $(".portlet-displayState_0 .ui-icon.plusminus").each(function ()
            {
                $(this).trigger('click');
                $(this).removeClass('portlet-displayState_0');
            });
            $(".RemoveTool").unbind('click');
            $(".RemoveTool").click(function ()
            {
                var mttID = $(this).attr('data-toolID');
                alert('remove ' + mttID);
                var curPortlet = $(this).parents(".portlet:first");
                $.ajax({
                    type: "POST",
                    url: "/xmpiedashboard/Monitoring/MonitorToolsWM.aspx/RemoveMonitorTool",
                    data: "{'userID':'" + UserID + "','monitorToolID':'" + mttID + "'}",
                    contentType: "application/json; charset=utf-8",
                    dataType: "json",
                    success: function (msg)
                    {
                        curPortlet.remove();

                    },
                    error: function (xhr)
                    {
                        //    alert(xhr.responseText);
                    }
                });
                $(this).removeClass('portlet-displayState_1');
                $(".column").disableSelection();
            });
        }
    </script>
</asp:Content>
<asp:Content ID="Content2" ContentPlaceHolderID="MainContentPlaceHolder" runat="Server">
    <xmpie:TopBlueDiv ID="TopBlueDiv1" runat="server" />
    <asp:HiddenField ID="HiddenFieldSupport" ClientIDMode="Static" runat="server" />
    <div id="ListButtons" class="ButtonsDiv">
        <table border="0" cellspacing="0" cellpadding="0" width="100%">
            <tr>
                <td style="text-align: left">
                    <table border="0" cellspacing="0" cellpadding="2">
                        <tr>
                            <td id="AddToolTD" runat="server" class="MonitorToolAdvanced">
                                <asp:Button ID="AddToolButton" runat="server" ClientIDMode="Static" Text="Add" CssClass="Button"
                                    Height="21px" onmouseover="changeButton(this, 'ButtonOver')" onmouseout="changeButton(this, 'Button')"
                                    meta:resourcekey="AddButtonResource" />
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    </div>
    <xmpie:StatusBar ID="StatusBar1" runat="server" />
    <div class="monitorMain" id="GridDiv">
        <div class="column">
        </div>
        <div class="column">
        </div>
        <div class="column">
        </div>
    </div>
    <!-- End Main Monitor  -->
    <div id="AddPortletDialog">
        <div id="AddPortletDialogHeader">
            Add Widget<div id="AddPortletDialogHeaderCloseButton">
                X</div>
        </div>
        <div id="AddPortletDialogContent">
        </div>
    </div>
</asp:Content>
<asp:Content ID="Content3" ContentPlaceHolderID="cphFooter" runat="Server">
</asp:Content>
