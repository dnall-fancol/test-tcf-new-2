<%@ page language="C#" autoeventwireup="true" inherits="Monitoring_tools_XMPieServers, App_Web_xmpietoolsample.aspx.1b5413a3" %>

<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head runat="server">
    <title></title>
    <link href="/XMPieDashboard/Styles/jQueryUI_1.8.20/jquery.ui.all.css" rel="stylesheet"
        type="text/css" />
    <link href="/xmpiedashboard/App_Themes/Default/MonitorTool.css" rel="stylesheet"
        type="text/css" />
    <script src="/XMPieDashboard/Scripts/jQuery/jquery-1.7.2.min.js" type="text/javascript"></script>
    <script src="/XMPieDashboard/Scripts/jQuery/UI/jquery-ui-1.8.20.min.js" type="text/javascript"></script>
    <script type="text/javascript">
        $(function ()
        {
            $(".toolHeader .ui-icon").click(function ()
            {
                $(this).toggleClass("ui-icon-minusthick").toggleClass("ui-icon-plusthick");
                $(this).parents(".toolSection:first").find(".toolContent").toggle();
            });
        });
    </script>
</head>
<body>
    <form id="form1" runat="server">
    <div class="toolDiv">
   
    <div class="toolSection">
        <div class="toolHeader">
            <div class="toolStatus0">
            </div>
            <span class="toolHeaderSpan">header 1</span> <span class="ui-icon ui-icon-minusthick">
            </span>
        </div>
        <div class="toolContent">
            section section section section section section section section section section
            section section section section section section section section section section
        </div>
    </div>
    <div class="toolSection">
        <div class="toolHeader">
            <div class="toolStatus2">
            </div>
            <span class="toolHeaderSpantoolHeaderSpan">header 2</span> <span class="ui-icon ui-icon-minusthick">
            </span>
        </div>
        <div class="toolContent">
            section section section section section section section section section section
            section section section section section section section section section section
            section section section section section section section section section section
            section section section section section section section section section section
            section section section section section section section section section section
            section section section section section section section section section section
        </div>
        </div>
    </div>
      <div class="toolSection">
        <div class="toolHeader">
            <div class="toolStatus3">
            </div>
            <span class="toolHeaderSpantoolHeaderSpan">header 3</span> <span class="ui-icon ui-icon-minusthick">
            </span>
        </div>
        <div class="toolContent">
            section section section section section section section section section section
            section section section section section section section section section section
            section section section section section section section section section section
            section section section section section section section section section section
            section section section section section section section section section section
            section section section section section section section section section section
        </div>
        </div>
    </div>
    </form>
</body>
</html>
