<%@ page language="C#" masterpagefile="~/DashboardNoHeaderMaster.master" autoeventwireup="true" inherits="Campaign_CampaignWebReadyWizard, App_Web_campaignwebreadywizard.aspx.c1567390" stylesheettheme="Default" %>
    
<%@ Register Src="~/UserControls/DataSection.ascx" TagName="DataSection" TagPrefix="xmpie" %>
<%@ Register Src="~/UserControls/RURLSection.ascx" TagName="RURLSection" TagPrefix="xmpie" %>
<%@ Register Src="~/UserControls/TrackingSection.ascx" TagName="TrackingSection" TagPrefix="xmpie" %>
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
            <li id="DataListItem" ><a href="#dataTab"><span id="lblFirstTabName">
                <img src="../App_Themes/Default/Images/Recipients.png" alt="Recipients" /></span></a></li>
            <li id="RurlListItem"><a href="#rurlTab"><span>
                <img src="../App_Themes/Default/Images/RURL.png" alt="RURL"/></span></a></li>
            <li id="TrackingListItem"><a href="#trackingTab"><span>
                <img src="../App_Themes/Default/Images/tracking.png" alt="Tracking"/></span></a></li>
            <li id="ProcessingListItem"><a href="#processingTab"><span>
                <img src="../App_Themes/Default/Images/Processing.png" alt="Processing"/></span></a></li>
            <li id="DoneListItem"><a href="#doneTab"><span>
                <img src="../App_Themes/Default/Images/Done.png" alt="Done"/></span></a></li>
            <li style="display:none;"><img id="imgTabsRightEnd" width="155" height="30" alt="" src="../Images/tabs_right_end.jpg" /></li>
        </ul>
        <xmpie:MessageBar ID="ucMessageBar" runat="server" />
        <div id="dataTab">
            <div>
                <div><h3><span id="lblFirstTabHeader">Adapt Campaign for the Web: Recipients Data Source</span></h3></div>
                <div id="DataContentDiv">
                    <xmpie:DataSection ID="ucDataSection" runat="server" />
                </div>
            </div>
            <div id="ErrorDiv" style="display:none;"></div>
        </div>
        <div id="rurlTab" style="padding:0.5em 1.4em;">
            <div id="pnlRURLContent">
                <div><h3>Adapt Campaign for the Web: RURL</h3></div>
                <xmpie:RURLSection ID="ucRURLSection" runat="server" />
            </div>
        </div>
        <div id="trackingTab">
            <div id="pnlTrackingContent">
                <div><h3>Adapt Campaign for the Web: Tracking</h3></div>
                <xmpie:TrackingSection ID="ucTrackingSection" runat="server" />
            </div>
        </div>
        <div id="processingTab">
            <div id="pnlProcessingContent">
                <div><h3 id="ProcessingStatusText">Adapt Campaign for the Web: Processing</h3></div>
                <div>
                    <span>Adapting </span>
                    <asp:Label ID="lblCampaignName" runat="server" CssClass="BoldFont"></asp:Label>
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
                <div><h3><span id="lblDoneAdapt">Adapt Campaign for the Web: Done</span></h3></div>
				<div>You've completed the Adapt Campaign for the Web wizard.</div>
				<div>To create a personalized web site, continue to the <a id="lnkRURL" href="#" target="_blank" class="WebWizardLink">XMPie RURL Wizard</a>.
					 <a class="HelpButton" target="_blank" href="<%=XMPieDashboard.OnlineHelp.Instance.GetHelpFilePathBySectionID("017")%>"></a>
				</div>
                <div id="pnlSummaryContent"></div>
            </div>
        </div>
        <div id="pnlButtons" class="WebWizardButtonsDiv">
            <input type="button" id="btnCancel" value="Cancel" class="WizardButton" style="height:21px;" />
            <input type="button" id="btnPrevious" value="Previous" class="WizardButton" style="height:21px; margin-left:5px;" />
            <input type="button" id="btnNext" value="Next" class="WizardBlueButton ChangeCreditButton" style="height:21px; margin-left:5px;" />
            <input type="button" id="btnFinish" value="Finish" class="WizardBlueButton" style="height:21px; margin-left:5px;" />
            <input type="button" id="btnRestartAdapting" value="Restart Adapting" class="WizardButtonLarge" style="height:21px; margin-left:5px;" />
        </div>
    </div>
</div>

<script src="/XMPieDashboard/Handlers/LoadScripts.ashx?Scripts=PagesJS/CampaignWebReadyWizard.min%2cWebWizardsCommon.min&BuildNum=<!-- #include virtual='/XmpieDashboard/BuildNumber.txt' -->" language="javascript" type="text/javascript"></script>
    
<script type="text/javascript" language="javascript">
$(document).ready(function()
{
    $("#LoadingDiv").show();
    WebWizard_BlockRefreshAndEnterKeys();
    CampaignWebReadyWizard_InitControls();
    WebWizards_InitEvents();
    CampaignWebReadyWizard_InitEvents(<%= PlanID %>, <%= CampaignID %>, "<%= ActivateTrackingCheckBoxClientID %>", "<%= IsAdaptExisting %>");
    //WebWizard_RefreshByHash();
    $("#LoadingDiv").hide();
    $("#tabs").fadeIn();
});
</script>
</asp:Content>



