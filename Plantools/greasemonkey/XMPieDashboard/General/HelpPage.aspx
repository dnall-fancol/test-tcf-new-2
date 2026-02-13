<%@ page language="C#" masterpagefile="~/DashboardNoHeaderMaster.master" autoeventwireup="true" inherits="General_HelpPage, App_Web_helppage.aspx.2ec53b15" stylesheettheme="Default" %>

<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>

<asp:Content ID="Content1" ContentPlaceHolderID="MainContentPlaceHolder" Runat="Server">
<div style="width:400px; height:300px; overflow:auto;">
    <div id="TitleDiv" class="HelpPageTitleMainDiv">
        <div class="HelpPageTitleTextDiv">
            <div>Help</div>
            <div style="clear:both; padding-top:10px;">
                <asp:Label ID="lblTitle" runat="server" style="font-size:12pt;"></asp:Label>
            </div>
        </div>
        <div style="float:right;">
            <div style="float:left; padding-top:5px;">
                <img src="/XMPieDashboard/Images/help_window_icon.jpg" alt="" width="42" height="44" />
            </div>
            <div class="HelpPageTitleCloseButtonDiv">
                <a id="aCloseButton" href="javascript:void(0);">
                    <img src="/XMPieDashboard/Images/close-button.gif" alt="" style="border:0 none;" />
                </a>
            </div>
        </div>
    </div>
    <div id="ContentDiv" style="padding:10px;">
        <asp:Label ID="lblContent" runat="server" CssClass="formtext"></asp:Label>
    </div> 
</div>  

<script type="text/javascript">
$(document).ready(function()
{
    $("#aCloseButton").click(function()
        {
            window.parent.jQuery("#pnlHelp").dialog('close');
        });
});
</script>
</asp:Content>

