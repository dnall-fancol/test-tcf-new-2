<%@ page language="C#" autoeventwireup="true" inherits="Monitoring_MonitorCustom, App_Web_monitorcustom.aspx.3ede07aa" masterpagefile="~/DashboardMasterN.master" stylesheettheme="Default" culture="auto:en-US" uiculture="auto:en-US" %>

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
</asp:Content>
<asp:Content ID="Content2" ContentPlaceHolderID="MainContentPlaceHolder" runat="Server">
    <xmpie:TopBlueDiv ID="TopBlueDiv1" runat="server" />
    <div id="ListButtons" class="ButtonsDiv">
        <table border="0" cellspacing="0" cellpadding="0" width="100%">
            <tr>
                <td style="text-align: left">
                    <table border="0" cellspacing="0" cellpadding="2">
                        <tr>
                            <td id="AddToolTD" runat="server">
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
    <div class="customMain">
        <iframe class="monitorIframe" src="<%=CustomSrc %>"></iframe>
    </div>
</asp:Content>
<asp:Content ID="Content3" ContentPlaceHolderID="cphFooter" runat="Server">
</asp:Content>
