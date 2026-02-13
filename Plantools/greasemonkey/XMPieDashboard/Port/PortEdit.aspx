<%@ page language="C#" autoeventwireup="true" inherits="Port_PortEdit, App_Web_portedit.aspx.b6beeb70" masterpagefile="~/DashboardWithLeftDivMaster.master" stylesheettheme="Default" culture="auto:en-US" uiculture="auto:en-US" %>

<%@ MasterType VirtualPath="~/DashboardWithLeftDivMaster.master" %>

<%@ Register Src="../Campaign/CampaignComponents.ascx" TagName="CampaignComponents" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/EditButtons.ascx" TagName="EditButtons" TagPrefix="xmpie" %>
<%@ Register Src="../Production/ProductionRecipient.ascx" TagName="ProductionRecipient" TagPrefix="xmpie" %>
<%@ Register Src="../Production/ProductionWebAssetAndResourcePath.ascx" TagName="ProductionWebAssetAndResourcePath" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/ValidationSum.ascx" TagName="ValidationSum" TagPrefix="xmpie" %>
<%@ Register Src="../Production/ProductionTracking.ascx" TagName="ProductionTracking" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/RecipientTableNotMatchToPlanMessage.ascx" TagName="RecipientTableNotMatchToPlanMessage" TagPrefix="xmpie" %>

<asp:content ID="Content1" contentplaceholderid="LeftContentPlaceHolder" runat="server">
    <xmpie:CampaignComponents id="CampaignComponentsList" runat="server">
    </xmpie:CampaignComponents>
</asp:content>
<asp:content ID="ListContent" contentplaceholderid="RightContentPlaceHolder" runat="server">
    <xmpie:TopBlueDiv ID="PortTopBlueDiv" runat="server" />
    <xmpie:EditButtons ID="EditButtons1" runat="server" />
    <div id="GridDiv">
    <xmpie:StatusBar ID="StatusBar1" runat="server" />
    <xmpie:RecipientTableNotMatchToPlanMessage ID="ucRecipientTableNotMatchToPlanMessage" runat="server" Visible="false" />
    <div id="NotInitDiv" runat="server" class="ErrorText" visible="false">
        <asp:Label ID="lblNotInit" runat="server"></asp:Label>
    </div>
    <div id="PeriodicErrorDiv" runat="server" class="ErrorText" visible="false">
        <div>
            <asp:Label ID="lblPeriodicCreateOrEditPort" runat="server"></asp:Label>
            failed since periodic payment is overdue.
        </div>
        <div>
            <span>Please pay periodic charge. Port creation is disabled at this time.</span>
            <input type="button" id="btnPayPeriodic" value="Pay periodic charge" style="margin-left:10px;" class="CreditWideButton" onmouseover="changeButton(this, 'CreditWideButtonOver')" onmouseout="changeButton(this, 'CreditWideButton')" />
        </div>
    </div>
    <div id="OverageErrorDiv" runat="server" class="ErrorText" visible="false">
        <div>
            <asp:Label ID="lblOverageCreateOrEditPort" runat="server"></asp:Label>
            failed since your current RURL Credits are insufficient to complete this operation.
            <a id="aSeeCreditsDetails" class="hyperlinkformtext" href="javascript:void(0);" style="padding-left:5px;">See details</a>
        </div>
        <div>Buy additional RURL Credits using button above to complete this operation.</div>
    </div>
    <xmpie:ValidationSum ID="ValidationSum1" runat="server" />
       <table border="0" cellspacing="4" cellpadding="0">   
            <tr valign="middle"> 
                <td width="10">&nbsp;</td>
                <td>
                    <asp:Label id="PortNameLabel" Text="Name:" runat="server" CssClass="form-prompt"></asp:Label>
                     <font color="red">*</font>
                </td>        
                <td>
                    <asp:TextBox ID="PortNameTextBox" runat="server" CssClass="formtext" Width="200px"></asp:TextBox>
                    <asp:RequiredFieldValidator ControlToValidate="PortNameTextBox" ErrorMessage="Please enter a value in Name."
                        ID="PortNameRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                    </asp:RequiredFieldValidator>
                </td>
          
              </tr>                
	            <tr id="trackingTR" visible="false" runat="server"> 
                    <td width="10">&nbsp;</td>
                    <td colspan="2">
                        <asp:CheckBox ID="EnableTrackingCheckBox" runat="server" CssClass="form-prompt" text="Enable uTrack Tracking"/>
                    </td>            
	            </tr> 
	            <tr runat="Server" id="NoteTR" style="padding-top:5px;">
	                <td colspan="2">&nbsp;</td>
	                <td>
                        <asp:Label ID="NoteLabel" runat="server" Text="<b>Note:</b> Changing the Port name will break all existing connections to it" CssClass="formtext"></asp:Label>
	                </td>
	            </tr> 
        </table>  
        <xmpie:ProductionRecipient ID="ProductionRecipient1" runat="server" />
        <asp:HiddenField ID="AdvancedSectionOpen" runat="server" Value="0" />
        <div id="AdvancedPanelTitle" runat="server" class="ProductionSectionTitle">
	    <img id="AdvancedImage" src="/XMPieDashboard/images/plus.gif" alt="" runat="server" style="vertical-align:middle"/>
	    <asp:Label ID="AdvancedLabel" runat="server" Text="Additional settings" CssClass="SectionTitle"></asp:Label>
        </div>

        <div id="AdvancedPanel" runat="server" class="ProductionSectionClosed" style="display:none">

        <asp:CheckBox ID="CreateOnlineCheckBox" runat="server" CssClass="form-prompt" text="Create Online"/>

        <xmpie:ProductionWebAssetAndResourcePath ID="ProductionWebAssetAndResourcePath1" runat="server" />
        <xmpie:ProductionTracking ID="ProductionTracking1" runat="server" />
        </div>
    </div>
    
<input type="hidden" id="hfOverageErrorURL" runat="server" />
<input type="hidden" id="hfOverageErrorDialogHeight" runat="server" />
<input type="hidden" id="hfOverageErrorDialogWidth" runat="server" />

<asp:Button ID="btnChangeCredit" runat="server" CssClass="ChangeCreditButton" OnClick="btnChangeCredit_Clicked" style="display:none;" />

<script language="javascript" type="text/javascript">
addOnloadEvent(OnLoadWebProduction);

$(document).ready(function()
{
    $("#btnPayPeriodic").click(function()
    {
        OpenCreditStoreWindow('2', '2');
    });

    $("#aSeeCreditsDetails").click(function()
    {
        var overageErrorUrl = $("#<%= hfOverageErrorURL.ClientID %>").val();
        if (overageErrorUrl != "")
        {
            OpenCreditMessage(overageErrorUrl,
                "", 
                $("#<%= hfOverageErrorDialogWidth.ClientID %>").val(), 
                $("#<%= hfOverageErrorDialogHeight.ClientID %>").val());
        }
        return false;       
    });
});

function ChangeCredit() 
{
    __doPostBack("<%= btnChangeCredit.UniqueID %>", "");
}
</script>
</asp:content>

