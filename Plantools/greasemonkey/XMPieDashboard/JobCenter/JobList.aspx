<%@ page language="C#" autoeventwireup="true" inherits="JobCenter_JobList, App_Web_joblist.aspx.8f9e57d2" masterpagefile="~/DashboardMaster.master" stylesheettheme="Default" enablesessionstate="ReadOnly" culture="auto:en-US" uiculture="auto:en-US" %>
    
<%@ MasterType VirtualPath="~/DashboardMaster.master" %>

<%@ Register Assembly="RadSplitter.Net2" Namespace="Telerik.WebControls" TagPrefix="radspl" %>
<%@ Register Assembly="RadAjax.Net2" Namespace="Telerik.WebControls" TagPrefix="radA" %>
<%@ Register Src="JobDetails.ascx" TagName="JobDetails" TagPrefix="uc4" %>
<%@ Register Src="../UIControls/ListButtons.ascx" TagName="ListButtons" TagPrefix="uc1" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="uc2" %>
<%@ Register Src="JobFilters.ascx" TagName="JobFilters" TagPrefix="uc3" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>

<asp:content ID="ListContent" contentplaceholderid="MainContentPlaceHolder" runat="server">
<div id="GridDiv">
    <radspl:RadSplitter ID="JobCenterSplitter" runat="server" Skin="WebBlue" 
            Orientation="Vertical" OnClientLoaded="LoadJobFilterPane()" 
            Height="97%" Width="100%" EnableClientDebug="false">
        <radspl:RadPane ID="JobFiltersPane" runat="server" Width="180px" Scrolling="Both"
            Height="100%" PersistScrollPosition="false" OnClientPaneCollapsed="JobFilterPaneCollapsed"
            OnClientPaneExpanded="JobFilterPaneExpanded" OnClientPaneResized="SaveJobFiltersResizeDelta">
            <uc3:JobFilters ID="JobFilters1" runat="server" />
        </radspl:RadPane>
        <radspl:RadSplitBar ID="JobFilterSplitBar" runat="server" CollapseMode="Forward" />
        <radspl:RadPane ID="RadPane2" runat="server" Scrolling="None" Height="100%" CssClass="JobListPane">
            <radspl:RadSplitter ID="JobListSplitter" runat="server" Skin="WebBlue" Orientation="Horizontal"
                OnClientLoaded="LoadJobDetailsPanel()" EnableClientDebug="false" Height="100%"
                Width="100%">
                <radspl:RadPane ID="JobListPane1" runat="server" Height="47px" Scrolling="None" CssClass="JobListPane"
                    Locked="true">
                    <uc2:TopBlueDiv ID="JobTopBlueDiv" runat="server" />
                    <div runat="server" id="ListButtonsDiv">
                        <uc1:ListButtons ID="ListButtons1" runat="server" />
                    </div>
                    <div style="border-bottom: 4px; height: 4px;">
                    </div>
                </radspl:RadPane>
                <radspl:RadPane ID="JobListPane2" runat="server" Height="100%" Scrolling="Both">
                    <div runat="server" id="StatusBarDiv">
                        <xmpie:StatusBar ID="StatusBar1" runat="server" />
                    </div>
                    <iframe frameborder="0" id="DownloadJob" name="DownloadJob" height="0" width="0"
                        style="display: none;"></iframe>
                    <asp:GridView ID="JobGridView" runat="server" AutoGenerateColumns="False" DataKeyNames="JobID"
                        PageSize="20" AllowSorting="True" AllowPaging="True" OnRowDataBound="JobGridView_RowDataBound"
                        OnDataBound="JobGridView_DataBound" OnSorted="JobGridView_Sorted" OnSorting="JobGridView_Sorting">
                        <Columns>
                            <asp:TemplateField>
                                <HeaderTemplate>
                                </HeaderTemplate>
                                <ItemTemplate>
                                    <asp:CheckBox ID="SelectBox" runat="server" meta:resourcekey="SelectBoxResource1">
                                    </asp:CheckBox>
                                </ItemTemplate>
                            </asp:TemplateField>
                            <asp:TemplateField>
                                <HeaderTemplate>
                                </HeaderTemplate>
                                <ItemTemplate>
                                    <asp:ImageButton ID="MessagesImageButton" runat="server" Width="16" Height="16" Style="vertical-align: middle">
                                    </asp:ImageButton>
                                    <asp:Label ID="MaxMessageSeverityLabel" runat="server" Text='<%# Eval("maxMessageSeverity") %>'
                                        Visible="false"></asp:Label>
                                </ItemTemplate>
                            </asp:TemplateField>
                            <asp:TemplateField SortExpression="Name" HeaderStyle-CssClass="NameHeader">
                                <HeaderTemplate>
                                    <asp:ImageButton ID="Imagebutton1" runat="server" Height='<%# GetSortHeight("Name") %>'
                                        Width='<%# GetSortWidth("Name") %>' ImageAlign="bottom" ImageUrl='<%# GetSortImage("Name") %>'
                                        CommandName="sort" CommandArgument="Name" meta:resourcekey="Imagebutton1Resource1">
                                    </asp:ImageButton><asp:LinkButton ID="Linkbutton1" runat="server" CommandName="sort"
                                        CommandArgument="Name" meta:resourcekey="columnNameHeader">Name</asp:LinkButton>
                                </HeaderTemplate>
                                <ItemTemplate>
                                    <asp:LinkButton ID="JobNameLinkButton" runat="server" CommandName="SelectJob" CommandArgument='<%# Eval("JobID") %>'
                                        Text='<%# XMPieDashboard.Utils.GetCroppedText(Server.HtmlEncode(Convert.ToString(Eval("Name"))), 25) %>'
                                        ToolTip='<%# Server.HtmlDecode(XMPieDashboard.Utils.GetToolTipForCroppedText(Convert.ToString(Eval("Name")), 25)) %>'
                                        OnClick="JobNameLinkButton_Click"></asp:LinkButton>
                                    <asp:HiddenField ID="JobNameHiddenField" runat="server" Value='<%# Eval("Name") %>' />
                                </ItemTemplate>
                            </asp:TemplateField>
                            <asp:TemplateField SortExpression="JobID">
                                <HeaderTemplate>
                                    <asp:ImageButton ID="Imagebutton2" runat="server" Height='<%# GetSortHeight("JobID") %>'
                                        Width='<%# GetSortWidth("JobID") %>' ImageUrl='<%# GetSortImage("JobID") %>'
                                        CommandName="sort" CommandArgument="JobID" meta:resourcekey="Imagebutton2Resource1">
                                    </asp:ImageButton><asp:LinkButton ID="Linkbutton2" runat="server" CommandName="sort"
                                        CommandArgument="JobID" meta:resourcekey="columnIDHeader" Text="ID"></asp:LinkButton>
                                </HeaderTemplate>
                                <ItemTemplate>
                                    <asp:Label ID="JobIDLabel" runat="server" Text='<%# Eval("JobID") %>'></asp:Label>
                                </ItemTemplate>
                            </asp:TemplateField>
                            <asp:TemplateField SortExpression="UserName">
                                <HeaderTemplate>
                                    <asp:ImageButton ID="UserNameImagebutton" runat="server" Height='<%# GetSortHeight("UserName") %>'
                                        Width='<%# GetSortWidth("UserName") %>' ImageUrl='<%# GetSortImage("UserName") %>'
                                        CommandName="sort" CommandArgument="UserName"></asp:ImageButton><asp:LinkButton ID="UserNameLinkbutton"
                                            runat="server" CommandName="sort" CommandArgument="UserName" meta:resourcekey="UserNameHeader"
                                            Text="User"></asp:LinkButton>
                                </HeaderTemplate>
                                <ItemTemplate>
                                    <asp:Label ID="UserNameLabel" runat="server" Text='<%#  Server.HtmlEncode(Convert.ToString(Eval("UserName"))) %>'></asp:Label>
                                </ItemTemplate>
                            </asp:TemplateField>
                            <asp:TemplateField SortExpression="Status" meta:resourcekey="TemplateFieldResource7">
                                <HeaderTemplate>
                                    <asp:ImageButton ID="Imagebutton7" runat="server" CommandName="sort" CommandArgument="Status"
                                        Height='<%# GetSortHeight("Status") %>' Width='<%# GetSortWidth("Status") %>'
                                        ImageUrl='<%# GetSortImage("Status") %>' meta:resourcekey="Imagebutton7Resource1">
                                    </asp:ImageButton><asp:LinkButton ID="Linkbutton7" runat="server" CommandName="sort"
                                        CommandArgument="Status" meta:resourcekey="Linkbutton3Resource1">Status</asp:LinkButton>
                                </HeaderTemplate>
                                <ItemTemplate>
                                    <asp:ImageButton ID="StatusImage" runat="server" Width="24" Height="22" ImageUrl='<%# Eval("StatusGif") %>' ToolTip='<%# Eval("Status") %>'
                                        Style="vertical-align: middle" />
                                    <asp:Label ID="StatusIDLabel" runat="server" Text='<%# Eval("StatusID") %>' Visible="false"></asp:Label>
                                    <asp:Label ID="StatusLabel" runat="server" Text='<%# Eval("Status") %>' meta:resourcekey="Label1Resource1" Visible="false"></asp:Label>
                                </ItemTemplate>
                            </asp:TemplateField>
                            <asp:TemplateField SortExpression="JobAndOutputType" meta:resourcekey="TemplateFieldResource4">
                                <HeaderTemplate>
                                    <asp:ImageButton ID="Imagebutton5" runat="server" CommandName="sort" CommandArgument="JobAndOutputType"
                                        Height='<%# GetSortHeight("JobAndOutputType") %>' Width='<%# GetSortWidth("JobAndOutputType") %>'
                                        ImageUrl='<%# GetSortImage("JobAndOutputType") %>' meta:resourcekey="Imagebutton5Resource1">
                                    </asp:ImageButton><asp:LinkButton ID="Linkbutton3" runat="server" CommandName="sort"
                                        CommandArgument="JobAndOutputType" meta:resourcekey="Linkbutton3Resource1">Type</asp:LinkButton>
                                </HeaderTemplate>
                                <ItemTemplate>
                                    <asp:Label ID="TypeIDLabel" runat="server" Text='<%# Eval("TypeID") %>' Visible="false"></asp:Label>
                                    <asp:Label ID="Label3" runat="server" Text='<%# Eval("JobAndOutputType") %>' meta:resourcekey="Label1Resource1"></asp:Label>
                                </ItemTemplate>
                            </asp:TemplateField>
                            <asp:TemplateField SortExpression="ProductionStartTime" meta:resourcekey="TemplateFieldResource5">
                                <HeaderTemplate>
                                    <asp:ImageButton ID="Imagebutton3" runat="server" CommandName="sort" CommandArgument="ProductionStartTime"
                                        Height='<%# GetSortHeight("ProductionStartTime") %>' Width='<%# GetSortWidth("ProductionStartTime") %>'
                                        ImageUrl='<%# GetSortImage("ProductionStartTime") %>' meta:resourcekey="Imagebutton3Resource1">
                                    </asp:ImageButton><asp:LinkButton ID="Linkbutton4" runat="server" CommandName="sort"
                                        CommandArgument="ProductionStartTime" meta:resourcekey="Linkbutton4Resource1">Started</asp:LinkButton>
                                </HeaderTemplate>
                                <ItemTemplate>
                                    <asp:Label ID="Label5" runat="server" Text='<%# Eval("ProductionStartTime") %>' meta:resourcekey="Label5Resource1"></asp:Label>
                                </ItemTemplate>
                            </asp:TemplateField>
                            <asp:TemplateField>
                                <ItemTemplate>
                                    <asp:ImageButton ID="CampaignLinkImageButton" runat="server" Width="24" Style="vertical-align: middle"
                                        ImageUrl="/XmpieDashboard/images/JobCenter/campaignlink.gif" CommandArgument='<%# Eval("JobID") %>'
                                        OnClick="CampaignLinkImageButton_Click" />
                                </ItemTemplate>
                            </asp:TemplateField>
                        </Columns>
                        <EmptyDataRowStyle HorizontalAlign="Center" Height="50" VerticalAlign="Bottom"/>
                        <PagerTemplate>
                        </PagerTemplate>
                    </asp:GridView>
                </radspl:RadPane>
                <radspl:RadSplitBar ID="JobDetailsSplitbar" runat="server" CollapseMode="Backward" />
                <radspl:RadPane ID="JobDetailsPane" runat="server" Height="100%" Scrolling="Both"
                    PersistScrollPosition="false" OnClientPaneCollapsed="JobDetailsPaneCollapsed"
                    OnClientPaneExpanded="JobDetailsPaneExpanded" OnClientPaneResized="SaveJobDetailsResizeDelta">
                    <div runat="server" id="JobDetailsDiv">
                        <uc4:JobDetails ID="JobDetails1" runat="server" />
                    </div>
                </radspl:RadPane>
        </radspl:RadSplitter>
        </radspl:RadPane>
    </radspl:RadSplitter>
                                
<radA:RadAjaxTimer ID="RadAjaxTimer1" runat="server" AutoStart="false" OnTick="RadAjaxTimer1_Tick" />
<radA:RadAjaxManager UseEmbeddedScripts="true" ID="RadAjaxManager1" runat="server">
<ClientEvents OnRequestSent="setTimeout('LoadingTransparentDiv()',0);" OnResponseEnd="RemoveWaitingDiv();" />
<AjaxSettings>
    <radA:AjaxSetting AjaxControlID="JobGridView">
        <UpdatedControls>
            <radA:AjaxUpdatedControl ControlID="RadAjaxTimer1"></radA:AjaxUpdatedControl>
            <radA:AjaxUpdatedControl ControlID="ListButtonsDiv"></radA:AjaxUpdatedControl>
            <radA:AjaxUpdatedControl ControlID="JobGridView"></radA:AjaxUpdatedControl>
            <radA:AjaxUpdatedControl ControlID="JobDetailsDiv"></radA:AjaxUpdatedControl>
            <radA:AjaxUpdatedControl ControlID="StatusBarDiv"></radA:AjaxUpdatedControl>
        </UpdatedControls>
    </radA:AjaxSetting>
    <radA:AjaxSetting AjaxControlID="ListButtonsDiv">
        <UpdatedControls>
            <radA:AjaxUpdatedControl ControlID="RadAjaxTimer1"></radA:AjaxUpdatedControl>
            <radA:AjaxUpdatedControl ControlID="ListButtonsDiv"></radA:AjaxUpdatedControl>
            <radA:AjaxUpdatedControl ControlID="JobGridView"></radA:AjaxUpdatedControl>
            <radA:AjaxUpdatedControl ControlID="JobDetailsDiv"></radA:AjaxUpdatedControl>
            <radA:AjaxUpdatedControl ControlID="StatusBarDiv"></radA:AjaxUpdatedControl>
        </UpdatedControls>
    </radA:AjaxSetting>
    <radA:AjaxSetting AjaxControlID="RadAjaxTimer1">
        <UpdatedControls>
            <radA:AjaxUpdatedControl ControlID="RadAjaxTimer1"></radA:AjaxUpdatedControl>
            <radA:AjaxUpdatedControl ControlID="ListButtonsDiv"></radA:AjaxUpdatedControl>
            <radA:AjaxUpdatedControl ControlID="JobGridView"></radA:AjaxUpdatedControl>
            <radA:AjaxUpdatedControl ControlID="JobDetailsDiv"></radA:AjaxUpdatedControl>
            <radA:AjaxUpdatedControl ControlID="StatusBarDiv"></radA:AjaxUpdatedControl>
        </UpdatedControls>
    </radA:AjaxSetting>
</AjaxSettings>
</radA:RadAjaxManager>
</div>

<script language="javascript" type="text/javascript">
$(document).ready(function() 
{
    $("#innerContainer div.innerBox").css("border-width", "0");
    
    $(".SmallHelpItem").mouseover(function() {
        $(this).removeClass("SmallHelpButton");
        $(this).addClass("SmallHelpButtonOver");
        return false;
    });

    $(".SmallHelpItem").mouseout(function() {
        $(this).removeClass("SmallHelpButtonOver");
        $(this).addClass("SmallHelpButton");
        return false;
    });
});

var nav = window.Event ? true : false; 
var isIE = navigator.userAgent.toLowerCase().indexOf("msie") > -1;  

if (nav && isIE) 
{ 
    window.captureEvents(Event.KEYDOWN);
    window.addEventListener('keydown', NetscapeEventHandler_KeyDown, false);
} 
else 
{ 
    document.onkeydown = MicrosoftEventHandler_KeyDown; 
} 

function SaveJobFiltersResizeDelta(event, eventArgs)
{
    SetCookie("JobFilterWidth_" + '<% = Session["UserID"] %>', eventArgs.newWidth * 1, getFutureDate(90))
}

function SaveJobDetailsResizeDelta(event, eventArgs)
{
    SetCookie("JobDetailsHeight_" + '<% = Session["UserID"] %>', eventArgs.newHeight * 1, getFutureDate(90));
}

function JobFilterPaneExpanded(event, eventArgs)
{
    SetCookie("JobFilterExpanded_" + '<% = Session["UserID"] %>', 1, getFutureDate(90))
}

function JobFilterPaneCollapsed(event, eventArgs)
{
    SetCookie("JobFilterExpanded_" + '<% = Session["UserID"] %>', 0, getFutureDate(90))
}

function JobDetailsPaneExpanded(event, eventArgs)
{
    SetCookie("JobDetailsExpanded_" + '<% = Session["UserID"] %>', 1, getFutureDate(90))
}

function JobDetailsPaneCollapsed(event, eventArgs)
{
    SetCookie("JobDetailsExpanded_" + '<% = Session["UserID"] %>', 0, getFutureDate(90))
}

function LoadJobFilterPane()
{
    if ('<%=Page.IsPostBack %>' == "False")
    {    
        var isFilterExpanded = GetCookie("JobFilterExpanded_" + '<% = Session["UserID"] %>');
        if (isFilterExpanded != null)
            ExpandCollapsPanel(isFilterExpanded, <%= JobCenterSplitter.ClientID %>, '<%= JobFiltersPane.ClientID %>', RadSplitterNamespace.RAD_SPLITTER_DIRECTION.Forward);
    }
}

function LoadJobDetailsPanel()
{
    if ('<%=Page.IsPostBack %>' == "False")
    {
        var isDetailsExpanded = GetCookie("JobDetailsExpanded_" + '<% = Session["UserID"] %>');
        if (isDetailsExpanded != null)
            ExpandCollapsPanel(isDetailsExpanded, <%= JobListSplitter.ClientID %>, '<%= JobDetailsPane.ClientID %>', RadSplitterNamespace.RAD_SPLITTER_DIRECTION.Forward);
    }
}

function ExpandCollapsPanel(inExpand, inSplitter, inPanelName, inDirection)
{
    var currentPane = inSplitter.GetPaneById(inPanelName);
    if (inExpand == 1)
        currentPane.Expand(currentPane); 
    else
        currentPane.Collapse(inDirection);     
}
</script>
</asp:content>                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                              