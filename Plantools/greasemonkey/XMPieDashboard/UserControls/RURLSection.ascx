<%@ control language="C#" autoeventwireup="true" inherits="UserControls_RURLSection, App_Web_rurlsection.ascx.6bb32623" %>

<%@ Register Src="~/UIControls/InsertFields.ascx" TagName="InsertFields" TagPrefix="xmpie" %> 
<%@ Register Assembly="XMPWebCustomControls" Namespace="XMPWebCustomControls" TagPrefix="xmp" %>

<input type="hidden" id="hfDisplayRURLBaseAddress" value="<%= DisplayRURLBaseAddress %>" />
<div id="pnlContent">
    <div>
        <span class="form-prompt">Define the Response URL (RURL) for this Campaign:</span>
    </div>
    <div id="pnlRURLBaseAddress" class="WebWizardSection" runat="server" style="clear:both;">
        <span class="form-prompt">Site domain:</span>
        <a class="HelpButton" target="_blank" href="<%=XMPieDashboard.OnlineHelp.Instance.GetHelpFilePathBySectionID("013")%>"></a>
        <div style="padding:5px 0 0 20px;">
            http://<asp:TextBox ID="txtRURLBaseAddress" runat="server" style="width:350px;" CssClass="txtRURLBaseAddress"></asp:TextBox>
            <div id="pnlBaseAddressValidation" class="ErrorMessage" style="display:none;"></div>
        </div>
        <div style="padding:5px 0 0 20px;" class="GrayText">
			<div style="float:left;margin-right:10px;">Examples:</div>
			<div style="float:left;">www.myDomain.com<br />www.myDomain.com/myFolder</div>
        </div>
    </div>
	<div id="pnlRecipientKeyPlacement" class="WebWizardSection" runat="server" style="clear:both;padding-top:10px;">
        <div class="form-prompt">Recipient Key Placement: 
			<a class="HelpButton" target="_blank" href="<%=XMPieDashboard.OnlineHelp.Instance.GetHelpFilePathBySectionID("024")%>"></a>
		</div>

        <%--<a class="HelpItemLink HelpButton" rel="WCW006"></a>--%>
        <div style="clear:both; padding:10px 0 0 20px;">
            <div style="float:left;">
                <asp:RadioButton ID="rbRecipientKeyPlacementEnd" CssClass="rbRecipientKeyPlacement rbRecipientKeyPlacementEnd" Checked="true" runat="server" GroupName="rbRecipentKeyPlacement" />
            </div>
            <div style="float:left;">
                <span>
                    After the site domain<br />
                    <span class="GrayText">http://www.myDomain.com/<b>{{XMPieRecipientKey}}</b></span>
                </span>
            </div>
        </div>
		<div style="clear:both; padding:10px 0 0 20px;">
            <div style="float:left;">
                <asp:RadioButton ID="rbRecipientKeyPlacementBeginning" CssClass="rbRecipientKeyPlacement rbRecipientKeyPlacementBeginning" runat="server" GroupName="rbRecipentKeyPlacement" />
            </div>
            <div style="float:left;">
                <span>
                    Before the site domain<br />
                    <span class="GrayText">http://<b>{{XMPieRecipientKey}}</b>.myDomain.com</span>
                </span>
            </div>
        </div>
    </div>
    <div style="float:left; width:455px; clear:both;">
        <div class="WebWizardSection">
            <div>
                <div style="float:left;">
                    <span class="form-prompt" style="padding:0;">Recipient Key Format:</span>
                    <a class="HelpButton" target="_blank" href="<%=XMPieDashboard.OnlineHelp.Instance.GetHelpFilePathBySectionID("018")%>"></a>
                </div> 
                <div style="float:right;">
                    <a id="aRURLAdvancedSettings" href="javascript:void(0);" class="WebWizardLink">Advanced Settings</a>
                    <span id="lblInsertExpressionToolTip" style="display:none;">
                        <xmp:InfoPopup runat="server" Text="The INSERT expression is already defined in the Plan file. Make sure that the Recipient Key Format is compatible with the INSERT Expression. You can open the Advanced Settings link to view or modify the INSERT Expression that is currently defined in the Plan." 
                            ButtonImageUrl="../Images/warning_small_icon.gif"></xmp:InfoPopup>
                    </span>
                    <div id="pnlRURLAdvancedSettings" class="DestroyDialogPanel">
                        <iframe id="iframeRURLAdvancedSettings" src="/XMPieDashboard/Dialogs/RURLAdvancedSettings.aspx?PlanID=<%= PlanID %>" frameborder='0' width="100%" height="100%" scrolling="auto" style="display:none;"></iframe>
                    </div>
                </div>
                <input type="hidden" id="hfNumericSuffixDigits" runat="server" class="hfNumericSuffixDigits" />
                <input type="hidden" id="hfSuffixSeparator" runat="server" class="hfSuffixSeparator" />
                <input type="hidden" id="hfModifyInsertExpression" runat="server" class="hfModifyInsertExpression" />
                <input type="hidden" id="hfRURLAdvancedSettingsSaved" runat="server" class="hfRURLAdvancedSettingsSaved" value="0" />
            </div>
            <div style="padding:2px 0 0 20px; clear:both;">
                <asp:TextBox ID="txtRecipientKeyFormat" runat="server" style="width:400px;" CssClass="txtRecipientKeyFormat"></asp:TextBox>
                <div id="pnlRecipientKeyFormatValidation" class="ErrorMessage" style="display:none;"></div>
            </div>
            <div style="padding:5px 0 0 20px;">
                <span style="float:left;" class="GrayText">Examples:</span>
                <div style="float:left; padding-left:5px;">
                <span>[[FirstName]].[[LastName]]<br />[[Email]]</span>
                </div>
            </div>
        </div>
    </div>
    <div style="float:right;margin-top:25px;">
        <xmpie:InsertFields ID="ucInsertFields" runat="server" />
    </div>
    <div id="pnlSampleRURL" style="clear:both;">
        <div style="padding:0 0 5px 19px">
            <span class="form-prompt">Sample Resulting RURL:</span>
            <a class="HelpButton" target="_blank" href="<%=XMPieDashboard.OnlineHelp.Instance.GetHelpFilePathBySectionID("015")%>"></a>
        </div>
        <div class="RURLSampleDiv">
            <span id="lblRURLSample">http://www.sampleDomain.com/sampleRecipientKey.232</span>   
        </div>
    </div>
    <div style="padding:5px 0 0 28px; font-weight:bold; font-size:8pt;">The domain name and Recipient Key in the final RURL may vary</div>
</div>

<script type="text/javascript" language="javascript" src="../Scripts/UserControlsJS/RURLSection.min.js?BuildNum=<!-- #include virtual='/XmpieDashboard/BuildNumber.txt' -->"></script>

<script type="text/javascript">
$(document).ready(function()
{
    RURLSection_InitControls("<%= IsEmptyExpression %>");
    RURLSection_InitEvents(<%= PlanID %>);
});
</script>
            
