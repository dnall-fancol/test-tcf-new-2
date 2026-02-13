<%@ control language="C#" autoeventwireup="true" inherits="UserControls_RecipientsSection, App_Web_recipientssection.ascx.6bb32623" %>

<div id="DetectingTablesDiv" class="LoadingDiv" style="display:none;">
    Detecting Recipient Tables, please wait...
</div>

<div id="RecipientsDiv">
    <input type="hidden" id="hfShowRecipientsCount" value="<%= ShowRecipientsCount %>" />
    <input type="hidden" id="hfSelectedRecipientTables" runat="server" class="hfSelectedRecipientTables" />
    <div class="RecipientsContent" id="pnlTablesNum" style="padding-left:10px;">
        <span id="lblTablesNum" class="formtext"></span>
    </div>
    <div class="form-prompt RecipientsContent" style="padding-top:10px;">
        <span id="contSelectTitle" class="form-prompt">Select the Recipient Tables to adapt for the Web:</span>
        <a class="HelpButton" target="_blank" href="<%=XMPieDashboard.OnlineHelp.Instance.GetHelpFilePathBySectionID("017")%>"></a>
    </div>
    <input type="hidden" id="hfPlanID" value="<%= PlanID %>" />
    <input type="hidden" id="hfDataSourceID" value="<%= DataSourceID %>" />
    <div style="padding-top:10px; padding-left:30px;" class="RecipientsContent">
        <div>
			<span id="aSelectAll" class="WebWizardLink" >Select All</span>
			<span id="aUnSelectAll" class="WebWizardLink" >Unselect</span>
        </div>
        <div style="padding-top:5px;">
		    <table id="tblRecipientTables" class="WebWizardTable" cellspacing="1" cellpadding="2" border="1" rules="all">
		    </table>
        </div>
    </div>
    <div id="BillingNoteDiv" runat="server" style="padding-top:20px;" class="blackformtext RecipientsContent" visible="false">
        <b>Note: </b>Billing is based on the number of recipients hosted on uProduce.<br />
        Select only Recipient Tables that will be used in this Campaign. 
        <a href="<%=XMPieDashboard.OnlineHelp.Instance.GetHelpFilePathBySectionID("023")%>" class="HelpItemLink WebWizardLink">Read more...</a>
    </div>
</div> 

<script language="javascript" type="text/javascript" src="../Scripts/UserControlsJS/RecipientsSection.min.js?BuildNum=<!-- #include virtual='/XmpieDashboard/BuildNumber.txt' -->"></script>

<script type="text/javascript" language="javascript">
$(document).ready(function()
{   
    RecipientsSection_InitControls(<%= PlanID %>, <%= DataSourceID %>, '<%= CampaignName %>');
    RecipientsSection_InitEvents();
});
</script>