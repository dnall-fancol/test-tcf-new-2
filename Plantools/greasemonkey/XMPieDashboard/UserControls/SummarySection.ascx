<%@ control language="C#" autoeventwireup="true" inherits="UserControls_SummarySection, App_Web_summarysection.ascx.6bb32623" %>

<div id="pnlContent">
    <div id="pnlCreateWebSite">
        <input type="button" id="btnSummaryRestartAdapting" value="Restart Adapting" class="WizardButtonLarge" style="height:21px;" onmouseover="changeButton(this, 'WizardButtonLargeOver')" onmouseout="changeButton(this, 'WizardButtonLarge')" />
        <span id="lblSummary"></span>
    </div>
    <div style="padding-top:15px;" id="pnlSummaryChanges"><span id="lblSummaryChanges" class="large-form-prompt"></span></div>
    <div>
        <a id="aSave" href="javascript:void(0);" class="WebWizardLink">Save</a>
        <a id="aPrint" href="javascript:void(0);" class="WebWizardLink">Print</a>
    </div>
    <div id="SummaryContentDiv" runat="server" style="line-height:20px;">
    </div>
</div>

<script type="text/javascript" language="javascript" src="../Scripts/UserControlsJS/SummarySection.min.js?BuildNum=<!-- #include virtual='/XmpieDashboard/BuildNumber.txt' -->"></script>

<script type="text/javascript" language="javascript">
$(document).ready(function()
{   
    SummarySection_InitControls(<%= JsonSummary %>, '<%= ObjectName %>', '<%= SupportCreateWebSite %>');
    SummarySection_InitEvents("<%= RURLWizardUrl %>", '<%= SummaryContentDiv.ClientID %>');
    RefreshParentPageFromPopUp($(".hfRefreshUrl").val(), $(".hfParentLocation").val());


	var RURLWizardUrl = "<%= RURLWizardUrl %>";
	if(RURLWizardUrl== null || RURLWizardUrl =="" || RURLWizardUrl.indexOf("%RurlWizardServerName%")>0)
		$("#lnkRURL").closest("div").hide(); //Hide link and title if no RURL link or server name
	else
		$("#lnkRURL").attr("href",RURLWizardUrl);
});
</script>