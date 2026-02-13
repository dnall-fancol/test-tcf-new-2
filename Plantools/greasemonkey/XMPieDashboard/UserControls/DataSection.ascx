<%@ control language="C#" autoeventwireup="true" inherits="UserControls_DataSection, App_Web_datasection.ascx.6bb32623" %>

<%@ Register Src="~/UIControls/RecipientTable.ascx" TagName="RecipientTable" TagPrefix="xmpie" %> 

<div id="DetectingTablesDiv" class="LoadingDiv" style="display:none;">
    Detecting Recipient Tables, please wait...
</div>

<div id="DataDiv">
    <div>
        <span class="form-prompt">Select the Recipients Data Source and Recipient Tables to adapt for the Web:</span>
        <a class="HelpButton" target="_blank" href="<%=XMPieDashboard.OnlineHelp.Instance.GetHelpFilePathBySectionID("012")%>"></a>
    </div>
    <div id="pnlSimplified" style="display: none">
        <div class="WebWizardSubSection">
            <div>
                <span class="formtext" style="width: 200px; display: block; float: left;" rel="inlinestyleisevil">
                    Recipients Data Source Name:</span> <span id="simpleDataSourceName">Recipients DataSource</span>
            </div>
            <div class="RecipientsCount">
                <span class="formtext" style="width: 200px; display: block; float: left;">No. of recipients:</span>
                <span id="simpleDataRecipientCount">150,500 </span>
            </div>
        </div>
    </div>
    <div id="pnlRecipientList" class="WebWizardSection">
	<div class="formtext">Recipient Table</div>
        <div class="WebWizardSubSection">
            <div class="formtext">Recipients Data Source:</div>
            <div style="padding-top:5px;">
                <asp:DropDownList ID="ddlRecipientDataSource" runat="server" CssClass="ddlRecipientDataSource"></asp:DropDownList>
                <input type="hidden" id="hfSelectedRecipientTables" runat="server" class="hfSelectedRecipientTables" value="" />
                <div id="pnlDataAdvancedSettings" class="DestroyDialogPanel">
                    <iframe id="iframeDataAdvancedSettings" frameborder='0' width="100%" height="100%" scrolling="auto" style="display:none;"></iframe>
                </div>
                <div id="pnlRecipientDataSourceError" class="ErrorMessage" style="display:none;"></div>
            </div>
        </div>
        <div class="WebWizardSubSection" style="padding-top:20px;">
            <input type="hidden" id="hfPlanID" value="<%= PlanID %>" />
            <div class="formtext" id="lblRecipientTableTitle">
                Recipient Table<span class="RecipientsCount"> (No. of recipients)</span>:</div>
            <div style="padding-top:5px;">
                <xmpie:RecipientTable ID="ucRecipientTable" runat="server" />    
            </div>
            <div id="CreditMessagesDiv" class="ErrorMessage" style="margin-top:5px; display:none;">
                <div id="NotInitDiv" style="display:none;">
                    Port creation failed since the RURL Usage service has not been initiated.<br />
                    Please register for this service. Port creation is disabled at this time.
                </div>
                <div id="PeriodicErrorDiv" style="display:none;">
                    <div>Selecting data source failed since RURL periodic payment is overdue.</div>
                    <div>Please pay periodic charge and via Next button. Creating new sites is disabled at this time.</div>
                    <div><input type="button" id="btnPayPeriodic" value="Pay periodic charge" style="margin-top:10px;" class="CreditWideButton" onmouseover="changeButton(this, 'CreditWideButtonOver')" onmouseout="changeButton(this, 'CreditWideButton')" /></div>
                </div>
                <div id="OverageErrorDiv" style="display:none;">
                    <div>
                        Selecting data source failed since there are not enough RURL Credits to complete this operation.
                        <a id="aSeeCreditsDetails" class="WebWizardLink" href="javascript:void(0);" style="padding-left:5px;">See details</a>
                    </div>
                    <div>Buy additional RURL Credits (using button below) or tear-down unneeded sites and retry.</div>
                    <div><input type="button" id="btnBuyAdditional" value="Buy additional RURL Credits" style="margin-top:10px;" class="CreditWideButton" onmouseover="changeButton(this, 'CreditWideButtonOver')" onmouseout="changeButton(this, 'CreditWideButton')" /></div>
                </div>
            </div>
        </div>
    </div>
    <div id="pnlAdditionalDataSources" class="WebWizardSection" runat="server" style="clear:both;">
        <span class="form-prompt">Additional Data Sources</span>
        <div class="WebWizardSubSection">
            <asp:datalist id="dlSchema" runat="server" GridLines="Both" CssClass="WebWizardTable">
                <HeaderTemplate>Data Source</HeaderTemplate>
                <HeaderStyle CssClass="WebWizardTableHeader" />
		        <ItemTemplate>
		            <table border="0" cellspacing="1" cellpadding="0">
		                <tr>
		                    <td id="SchemaNameTD" runat="Server">
                                <asp:Label id="lblSchemaName" runat="server" CssClass="formtext"></asp:Label>
                            </td>
                            <td style="padding-left:5px;">
                                <asp:DropDownList ID="ddlDataSource" runat="server" CssClass="ddlAdditionalDataSources"></asp:DropDownList>
                            </td>
                        </tr>
                    </table>
		        </ItemTemplate>
		        <ItemStyle CssClass="WebWizardTableRow" />
		        <AlternatingItemStyle CssClass="WebWizardTableAlternativeRow" />
	        </asp:datalist>
	        <div id="pnlAdditionalDataSourcesError" class="ErrorMessage" style="display:none;"></div>
        </div>
    </div>
    <div id="BillingNoteDiv" runat="server" class="WebWizardSection" visible="false">
        <b>Note: </b>Billing is based on the number of recipients hosted on uProduce.<br />
        Select only Recipient Tables that will be used in this Campaign. 
        <a href="<%=XMPieDashboard.OnlineHelp.Instance.GetHelpFilePathBySectionID("023")%>" class="HelpItemLink WebWizardLink">Read more...</a>
    </div>
</div>

<div id="CreditMessageDiv" class="DestroyDialogPanel">
    <iframe id="iframeCreditMessage" frameborder='0' width="100%" height="100%" scrolling="auto" style="display:none;"></iframe>
</div>
<input type="hidden" id="hfValidateCredit" value="1" />
<input type="hidden" id="hfIsXMS" value="0" runat="server" class="hfIsXMS" />
<input type="hidden" id="hfCreditDialogOverageErrorHeight" runat="server" class="hfCreditDialogOverageErrorHeight" />
<input type="hidden" id="hfCreditDialogOverageWarningHeight" runat="server" class="hfCreditDialogOverageWarningHeight" />
<input type="hidden" id="hfCreditDialogWidth" runat="server" class="hfCreditDialogWidth" />

<script type="text/javascript" language="javascript" src="../Scripts/UserControlsJS/DataSection.min.js?BuildNum=<!-- #include virtual='/XmpieDashboard/BuildNumber.txt' -->"></script>

<script type="text/javascript" language="javascript">
$(document).ready(function()
{
    DataSection_InitControls(<%= PlanID %>, '<%= CampaignName %>');
    DataSection_InitEvents(<%= PlanID %>);
});
</script>