<%@ page language="C#" masterpagefile="~/DashboardWithLeftDivMaster.master" autoeventwireup="true" inherits="EmailMarketing_EmailMarketingTest, App_Web_emailmarketingtest.aspx.9a67a2de" stylesheettheme="Default" %>

<%@ MasterType VirtualPath="~/DashboardWithLeftDivMaster.master" %>

<%@ Register Src="../Campaign/CampaignComponents.ascx" TagName="CampaignComponents" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/EditButtons.ascx" TagName="EditButtons" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/ValidationSum.ascx" TagName="ValidationSum" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>
<%@ Register Src="../Production/ProductionRecipientRange.ascx" TagName="ProductionRecipientRange"
    TagPrefix="xmpie" %>
<%@ Register Src="../Production/ProductionPrintProduction.ascx" TagName="ProductionPrintProduction"
    TagPrefix="xmpie" %>
 
<asp:content ID="Content1" contentplaceholderid="LeftContentPlaceHolder" runat="server">
    <xmpie:CampaignComponents id="CampaignComponentsList" runat="server">
    </xmpie:CampaignComponents>
</asp:content>

<asp:content ID="ListContent" contentplaceholderid="RightContentPlaceHolder" runat="server">
    <xmpie:TopBlueDiv ID="EmailTopBlueDiv" runat="server" />
    <xmpie:EditButtons ID="EditButtons1" runat="server" />
    <div id="GridDiv" style="height:100%;overflow:auto;">
    <xmpie:ValidationSum ID="ValidationSum1" runat="server" />    
    <xmpie:StatusBar ID="StatusBar1" runat="server" />
    <table border="0" cellspacing="4" cellpadding="0">
        <tr valign="middle" >
            <td style="padding-left:13px; padding-top:5px;">
                <asp:Label ID="ToEmailLabel" runat="server" Text="To" CssClass="form-prompt"></asp:Label>
            </td>
        </tr>
        <tr valign="middle">
            <td style="padding-left:52px">
                <asp:Label ID="EmailLabel" runat="server" Text="Email:" CssClass="formtext"></asp:Label>
                <span class='RedFont'>*</span>
                <asp:TextBox ID="EmailTextBox" runat="server" Width="300px" CssClass="formtext"></asp:TextBox>
                <asp:RequiredFieldValidator ID="EmailRequiredFieldValidator" runat="server" ErrorMessage="Please enter a value in To Email." ControlToValidate="EmailTextBox" Display="None"></asp:RequiredFieldValidator>
                <asp:CustomValidator ID="EmailCustomValidator" runat="server" ControlToValidate="EmailTextBox"
                    ErrorMessage="The value in To Email is invalid. Please enter a valid email address."
                    Display="None" OnServerValidate="EmailCustomValidator_ServerValidate">
                </asp:CustomValidator>
            </td>
        </tr>
        <tr>
            <td style="padding-left:110px">
                <span class="smallformtext">Separate multiple emails with a semicolon (;)</span>
            </td>
        </tr>
        <tr>
            <td style="padding-left:13px; padding-top:5px;">
                <asp:Label ID="RangeLabel" runat="server" Text="Range:" CssClass="form-prompt"></asp:Label>
            </td>
        </tr>
        <tr>
            <td>
                <xmpie:ProductionRecipientRange ID="ProductionRecipientRange1" runat="server" />
            </td>
        </tr>
        <tr>
            <td>
                <xmpie:ProductionPrintProduction ID="ProductionPrintProduction1" runat="server" />
            </td>
        </tr>
        <tr>
            <td  style="padding-left:13px; padding-top:5px;">
                <span class="formtext">* Test Emails are not tracked</span>
            </td>
        </tr>
    </table>
    </div>

<input type="hidden" id="hfShowMoreMessages" value="0" />
<asp:Button ID="btnChangeCredit" runat="server" CssClass="ChangeCreditButton" OnClick="btnChangeCredit_Clicked" style="display:none;" />

<script language="javascript" type="text/javascript">
addOnloadEvent(OnLoadPrintProduction);

function ChangeCredit() 
{
    __doPostBack("<%= btnChangeCredit.UniqueID %>", "");
}
</script>    
</asp:content>

