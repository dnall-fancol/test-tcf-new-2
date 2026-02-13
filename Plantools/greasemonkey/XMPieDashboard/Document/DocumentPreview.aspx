<%@ page title="" language="C#" masterpagefile="~/DashboardNoHeaderMaster.master" autoeventwireup="true" inherits="Document_DocumentPreview, App_Web_documentpreview.aspx.49b3123a" stylesheettheme="Default" culture="auto:en-US" uiculture="auto:en-US" %>

<%@ MasterType VirtualPath="~/DashboardNoHeaderMaster.master" %>

<asp:Content ID="Content1" ContentPlaceHolderID="MainContentPlaceHolder" Runat="Server">
<div class="PreviewEmailDocumentDiv">
    <!-- Preview Email Document Title Bar --> 
    <div class="TitleBar">
        <div id="divDocument" class="TitleBarSubDiv">
            <span>Document: </span>
            <asp:Label ID="lblDocumentName" runat="server" class="TitleBarInput"></asp:Label>
        </div>
        <div class="TitleBarSeparator"></div>
        <div id="divPort" class="TitleBarSubDiv">
            <span>Port: </span>
             <asp:Label ID="lblPortName" runat="server" class="TitleBarInput"></asp:Label>
            <asp:DropDownList ID="ddlPort" runat="server" class="TitleBarInput">
            </asp:DropDownList>
        </div>
        <div class="TitleBarSeparator"></div>
        <div id="divRecipients" class="TitleBarSubDiv">
            <span>Recipient: </span>
            <span class="TitleBarInput">
                <a id="aFirstRecipient" class="TitleBarLink"><img alt="First" src="/XMPieDashboard/Images/first.gif" width="16" height="16" class="TitleBarImage" /></a>
                <a id="aPreviousRecipient" class="TitleBarLink"><img alt="Previous" src="/XMPieDashboard/Images/prev.gif" width="16" height="16" class="TitleBarImage" /></a>
                <input type="text" id="txtSelectedRecipient" value="1" class="TitleBarSelectedRecipient" />
                <span>/</span>
                <asp:Label ID="lblRecipientsNumber" runat="server"></asp:Label>
                <a id="aNextRecipient" class="TitleBarLink"><img alt="Next" src="/XMPieDashboard/Images/next.gif" width="16" height="16" class="TitleBarImage" /></a>
                <a id="aLastRecipient" class="TitleBarLink"><img alt="Last" src="/XMPieDashboard/Images/last.gif" width="16" height="16" class="TitleBarImage" /></a>
                <a id="aRefreshPreview" class="TitleBarLink"><img alt="Refresh" src="/XMPieDashboard/Images/refresh_small.png" width="16" height="16" class="TitleBarImage TitleBarRefreshButton" /></a>
            </span>
        </div>
    </div>

    <div class="TitleBarBottomLine"></div>

    <!-- Preview Email Document Content --> 
    <div id="divPreviewEmailDocumentBody" style="width:100%; height:100%;">
        <iframe id="iframePreviewEmailDocument" frameborder="0"></iframe>
        <div id="PreviewLoadingDiv" class="LoadingDiv">Loading...</div>
    </div>

    <div id="divLinksWarning" style="display:none;">
        <div class="TitleBarBottomLine"></div>
        <div id="divLinksWarningText">Links may not function properly. Send a test email to verify links functionality.</div>
    </div>
</div>

<input type="hidden" id="hfEmailDocumentPreviewURL" value="" runat="server" />
<input type="hidden" id="hfSelectedRecipientNum" value="1" />
<input type="hidden" id="hfDocumentContent" value="" runat="server" />
<input type="hidden" id="hfAccountName" value="<%= AccountName %>" />
<input type="hidden" id="hfCampaignName" value="<%= CampaignName %>" />

<script type="text/javascript" src="../Scripts/PagesJS/DocumentPreview.min.js?BuildNum=<!-- #include virtual='/XmpieDashboard/BuildNumber.txt' -->"></script>

<script language="javascript" type="text/javascript">
$(document).ready(function() 
{
    DocumentPreview_InitControls();
    DocumentPreview_InitEvents();
});
</script>
</asp:Content>
