<%@ page language="C#" autoeventwireup="true" inherits="Dialogs_CreditStatusDetails, App_Web_creditstatusdetails.aspx.c5a128b7" masterpagefile="~/DashboardNoHeaderMaster.master" stylesheettheme="Default" %>

<asp:Content ID="cntCreditStatusDetails" ContentPlaceHolderID="MainContentPlaceHolder" Runat="Server">
<div style="width:100%;height:100%;">
    <table style="margin:10px;width:85%" cellspacing="5">
        <tr>
            <td>
                <asp:Label ID="lblPlanCreditCaption" runat="server" CssClass="CreditsDialogCaption"></asp:Label>
            </td>
            <td>&nbsp;</td>
            <td align="right">
                <asp:Label ID="lblPlanCredit" runat="server" CssClass="CreditsDialogValue"></asp:Label>
            </td>
            <td>
                <asp:Label ID="lblPlanCreditExpiry" runat="server" CssClass="CreditsDialogInfo"></asp:Label>
            </td>
        </tr>
        <tr id="AdditionalCreditsTR" runat="server">
            <td>
                <asp:Label ID="lblAdditionalCreditCaption" runat="server" CssClass="CreditsDialogCaption"></asp:Label>
            </td>
            <td>
                <asp:Label ID="lblPlus" runat="server" Text="+" CssClass="CreditsDialogValue"></asp:Label>
            </td>
            <td align="right">
                <asp:Label ID="lblAdditionalCredit" runat="server" CssClass="CreditsDialogValue"></asp:Label>
            </td>
            <td>
                <asp:Label ID="lblAdditionalCreditExpiry" runat="server" CssClass="CreditsDialogInfo"></asp:Label>
            </td>
        </tr>
        <tr>
            <td>
                <asp:Label ID="lblHowManyUsedCaption" runat="server" CssClass="CreditsDialogCaption"></asp:Label>
            </td>
            <td>
                <asp:Label ID="lblMinus1" runat="server" Text="-" CssClass="CreditsDialogValue"></asp:Label>
            </td>
            <td align="right">
                <asp:Label ID="lblHowManyUsed" runat="server" CssClass="CreditsDialogValue"></asp:Label>
            </td>
            <td>
                <asp:Label ID="lblHowManyUsedInfo" runat="server" CssClass="CreditsDialogInfo"></asp:Label>
            </td>
        </tr>
        <tr>
            <td>
                <asp:Label ID="lblOnDemandUsedCaption" runat="server" CssClass="CreditsDialogCaption"></asp:Label>
            </td>
            <td>
                <asp:Label ID="lblMinus2" runat="server" Text="-" CssClass="CreditsDialogValue"></asp:Label>
            </td>
            <td align="right">
                <asp:Label ID="lblOnDemandUsed" runat="server" CssClass="CreditsDialogValue"></asp:Label>
            </td>
            <td>
                <asp:Label ID="lblOnDemandUsedInfo" runat="server" CssClass="CreditsDialogInfo"></asp:Label>
            </td>
        </tr>
        <tr>
            <td colspan="3"><hr /></td>
        </tr>
        <tr>
            <td>
                <asp:Label ID="lblCreditStatusCaption" runat="server" CssClass="CreditsDialogBigCaption"></asp:Label>
            </td>
            <td>&nbsp;</td>
            <td align="right">
                <asp:Label ID="lblCreditStatus" runat="server"></asp:Label>
            </td>
        </tr>
    </table>
    <div style="width:475px; height:70px;margin-left:10px;margin-top:20px;padding-left:10px;padding-top:10px;padding-right:10px;vertical-align:middle;">
        <asp:Label ID="lblInformation" runat="server" CssClass="CreditsDialogInfo"></asp:Label>
    </div>
    <div class="WebWizardButtonsDiv">
        <input type="button" id="btnClose" value="Close" class="CreditCloseButton" onmouseover="changeButton(this, 'CreditCloseButtonOver')" onmouseout="changeButton(this, 'CreditCloseButton')" />
    </div>
</div>
<script type="text/javascript" language="javascript">
$(document).ready(function()
{    
    $("#btnClose").click(function() 
    { 
        DestroyJQueryDialog();
        return false;
    });
});
</script>
</asp:Content>