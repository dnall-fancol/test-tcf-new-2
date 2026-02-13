<%@ page language="C#" masterpagefile="~/DashboardWithLeftDivMaster.master" autoeventwireup="true" inherits="EmailMarketing_EmailMarketingEdit, App_Web_emailmarketingedit.aspx.9a67a2de" stylesheettheme="Default" culture="auto:en-US" uiculture="auto:en-US" %>
 
 <%@ MasterType VirtualPath="~/DashboardWithLeftDivMaster.master" %>

<%@ Register Src="../Campaign/CampaignComponents.ascx" TagName="CampaignComponents" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/EditButtons.ascx" TagName="EditButtons" TagPrefix="xmpie" %>
<%@ Register Src="../Production/ProductionRecipient.ascx" TagName="ProductionRecipient"
    TagPrefix="xmpie" %>
<%@ Register Src="../Production/ProductionEmailHeader.ascx" TagName="ProductionEmailHeader"
    TagPrefix="xmpie" %>
<%@ Register Src="../Production/ProductionEmailBody.ascx" TagName="ProductionEmailBody"
    TagPrefix="xmpie" %>
<%@ Register Src="../Production/ProductionEmailProvider.ascx" TagName="ProductionEmailProvider"
    TagPrefix="xmpie" %>
<%@ Register Src="../Production/ProductionTracking.ascx" TagName="ProductionTracking"
    TagPrefix="xmpie" %>

<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/ValidationSum.ascx" TagName="ValidationSum" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/RecipientTableNotMatchToPlanMessage.ascx" TagName="RecipientTableNotMatchToPlanMessage" TagPrefix="xmpie" %>

<asp:Content ID="Content1" ContentPlaceHolderID="LeftContentPlaceHolder" Runat="Server">
    <xmpie:CampaignComponents id="CampaignComponentsList" runat="server">
    </xmpie:CampaignComponents>
</asp:Content>

<asp:Content ID="Content2" ContentPlaceHolderID="RightContentplaceholder" Runat="Server">
    <xmpie:TopBlueDiv ID="EmailMarketingTopBlueDiv" runat="server" />
    <xmpie:EditButtons ID="EditButtons1" runat="server" />
    <div id="GridDiv" style="height:100%;overflow:auto;">
        <xmpie:ValidationSum ID="ValidationSum1" runat="server" />    
        <xmpie:StatusBar ID="StatusBar1" runat="server" />
        <xmpie:RecipientTableNotMatchToPlanMessage ID="ucRecipientTableNotMatchToPlanMessage" runat="server" Visible="false" />
        <table border="0" cellspacing="4" cellpadding="0">   
            <tr valign="middle"> 
                <td width="10">&nbsp;</td>
                <td>
                    <asp:Label id="EmailMarketingNameLabel" Text="Name:" runat="server" CssClass="form-prompt"></asp:Label>
                    <span class='RedFont'>*</span>
                </td>        
                <td>
                    <asp:TextBox ID="EmailMarketingNameTextBox" runat="server" CssClass="formtext" Width="300px"></asp:TextBox>
                    <asp:RequiredFieldValidator ControlToValidate="EmailMarketingNameTextBox" ErrorMessage="Please enter a value in Name."
                        ID="EmailMarketingNameRequiredFieldValidator" Display="None" runat="server">
                    </asp:RequiredFieldValidator>
                </td>           
            </tr>                
        </table> 
        
        <xmpie:ProductionRecipient ID="ProductionRecipient1" runat="server" />
        <xmpie:ProductionEmailProvider ID="ProductionEmailProvider1" runat="server" UpdateMode="Conditional" OnSelectedIndexChanged="ProductionEmailProvider1_OnSelectedIndexChanged" />
        <xmpie:ProductionEmailHeader ID="ProductionEmailHeader1" runat="server" UpdateMode="Conditional" /> 
        <xmpie:ProductionEmailBody ID="ProductionEmailBody1" runat="server" UpdateMode="Conditional" />
	    <xmpie:ProductionTracking ID="ProductionTracking1" runat="server" UpdateMode="Conditional" />
    </div>
    
<script language="javascript" type="text/javascript">
addOnloadEvent(OnLoadPrintProduction);

$(document).ready(function() 
{
    $(".SubmitButton").click(function()
    {
        ClearStatusBarMessage("<%= StatusBar1.StatusBarClientID %>");
        var selectedEmailProviderTypeID = $('#hfSelectedEmailProviderTypeID').val();

        var isNewEmailAcitivity = ("<%= IsNewEmailMarketing %>".toLowerCase() == "true");
        var isDuplicateEmailMarketing = ("<%= IsDuplicateEmailMarketing %>".toLowerCase() == "true");
        var emailActivityName = $.trim("<%= EmailMarketingName %>");
        var newEmailActivityName = $.trim($.$("EmailMarketingNameTextBox").val());
        var isRenameEmailActivity = (!isNewEmailAcitivity && !isDuplicateEmailMarketing && (emailActivityName != newEmailActivityName));
        if (isRenameEmailActivity && !confirm('Renaming the Email Activity may prevent connected Triggered Emails from being sent.\n\nAre you sure you want to rename the Email activity \'' + emailActivityName + '\'?'))
            return false;

        if ($('.SubjectTextBox').val() == '' && selectedEmailProviderTypeID != '2' && 
            selectedEmailProviderTypeID != '3' && selectedEmailProviderTypeID != '5' && selectedEmailProviderTypeID != '6')
        {
            return confirm('Do you want to save this Email Activity without a Subject?');
        }

    });
});
        
function pageLoad(sender, args)
{
    addOnFocusEventToControls();
}        
</script>
</asp:Content>

