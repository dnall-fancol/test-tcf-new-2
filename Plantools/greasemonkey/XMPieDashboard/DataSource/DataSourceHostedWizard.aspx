<%@ page language="C#" masterpagefile="~/DashboardNoHeaderMaster.master" autoeventwireup="true" inherits="DataSource_DataSourceHostedWizard, App_Web_datasourcehostedwizard.aspx.82cb3b16" stylesheettheme="Default" %>

<%@ Register Src="~/UserControls/RecipientsSection.ascx" TagName="RecipientsSection" TagPrefix="xmpie" %>
<%@ Register Src="~/UserControls/RURLSection.ascx" TagName="RURLSection" TagPrefix="xmpie" %>
<%@ Register Src="~/UserControls/SummarySection.ascx" TagName="SummarySection" TagPrefix="xmpie" %>
<%@ Register Src="~/UIControls/MessageBar.ascx" TagName="MessageBar" TagPrefix="xmpie" %>

<asp:Content ID="Content1" ContentPlaceHolderID="MainContentPlaceHolder" Runat="Server">
<div id="pnlContent" class="WebWizardMainDiv">
    <div id="LoadingDiv" class="WebWizardLoadingDiv">Loading...</div>
    <input type="hidden" id="hfRefreshUrl" class="hfRefreshUrl" runat="server" />
    <input type="hidden" id="hfParentLocation" class="hfParentLocation" runat="server" />
    <input type="hidden" id="hfRefreshParentWindow" value="1" />
    <div id="tabs" class="WebWizardTabs" style="display:none;">
        <ul>
            <li><a href="#recipientsTab"><span id="lblFirstTabName">
                <img src="../App_Themes/Default/Images/Recipients.png" alt="Recipients"/></span></a></li>
            <li id="liRurlTab"><a href="#rurlTab"><span>
                <img src="../App_Themes/Default/Images/RURL.png" alt="RURL"/></span></a></li>
            <li><a href="#processingTab"><span>
                <img src="../App_Themes/Default/Images/Processing.png" alt="Processing"/></span></a></li>
            <li><a href="#doneTab"><span>
                <img src="../App_Themes/Default/Images/Done.png" alt="Done"/></span></a></li>
            <li style="display:none;"><img id="imgTabsRightEnd" width="160" height="30" alt="" src="../Images/tabs_right_end.jpg"  /></li>
        </ul>
        <xmpie:MessageBar ID="ucMessageBar" runat="server" />
        <div id="recipientsTab">
            <div>
                <div><h3><span id="lblFirstTabHeader">Adapt Data Source for the Web: Recipients Data Source</span></h3></div>
                <div id="RecipientsContentDiv">
                    <xmpie:RecipientsSection ID="ucRecipientsSection" runat="server" />
                </div>
            </div>
            <div id="ErrorDiv" style="display:none;"></div>
        </div>
        <div id="rurlTab">
            <div id="pnlRURLContent">
                <div><h3>Adapt Data Source for the Web: RURL</h3></div>
                <xmpie:RURLSection ID="ucRURLSection" runat="server" />
            </div>
        </div>
        <div id="processingTab">
            <div id="pnlProcessingContent">
                <div><h3 id="ProcessingStatusText">Adapt Data Source for the Web: Processing</h3></div>
                <div>
                    <span>Adapting </span>
                    <asp:Label ID="lblDataSourceName" runat="server" CssClass="BoldFont"></asp:Label>
                    <span> for the Web, please wait...</span>
                </div>
                <div class="WebWizardProcessingImageDiv"></div>
                <div>
                    <span>
                        Note that a large Data Sources and/or a slow connection speed could 
                        increase this processing time. In this case, please be patient. 
                        Processing could take a few minutes. 
                    </span>
                </div>
            </div>
        </div>
        <div id="doneTab">
            <div id="pnlDoneContent">
                <div><h3>Adapt Data Source for the Web: Done</h3></div>
				<div>You've completed the Adapt Data Source for the Web wizard.</div>
				<div>To create a personalized web site, continue to the <a id="lnkRURL" href="#" target="_blank" class="WebWizardLink">XMPie RURL Wizard</a>.
					 <a class="HelpButton" target="_blank" href="<%=XMPieDashboard.OnlineHelp.Instance.GetHelpFilePathBySectionID("017")%>"></a>
				</div>
                <div id="pnlSummaryContent"></div>
            </div>
        </div>
        <div id="pnlButtons" class="WebWizardButtonsDiv">
            <input type="button" id="btnCancel" value="Cancel" class="WizardButton" style="height:21px;" />
            <input type="button" id="btnPrevious" value="Previous" class="WizardButton" style="height:21px; margin-left:5px;" />
            <input type="button" id="btnNext" value="Next" class="WizardBlueButton" style="height:21px; margin-left:5px;" />
            <input type="button" id="btnFinish" value="Finish" class="WizardBlueButton" style="height:21px; margin-left:5px;" />
        </div>
    </div>
</div>

<script src="/XMPieDashboard/Handlers/LoadScripts.ashx?Scripts=PagesJS/DataSourceHostedWizard.min%2cWebWizardsCommon.min&BuildNum=<!-- #include virtual='/XmpieDashboard/BuildNumber.txt' -->" language="javascript" type="text/javascript"></script>

<script type="text/javascript" language="javascript">
$(document).ready(function()
{
    $("#LoadingDiv").show();
    WebWizard_BlockRefreshAndEnterKeys();
    DataSourceHostedWizard_InitControls();
    WebWizards_InitEvents();
    DataSourceHostedWizard_InitEvents(<%= PlanID %>, "<%= IsHostExisting %>");
    //WebWizard_RefreshByHash();
    $("#LoadingDiv").hide();
    $("#tabs").fadeIn();
});
</script>
</asp:Content>

