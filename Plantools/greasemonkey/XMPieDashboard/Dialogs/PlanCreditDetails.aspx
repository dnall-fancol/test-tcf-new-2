<%@ page language="C#" autoeventwireup="true" inherits="Dialogs_PlanCreditDetails, App_Web_plancreditdetails.aspx.c5a128b7" masterpagefile="~/DashboardNoHeaderMaster.master" stylesheettheme="Default" %>

<asp:Content ID="cntPlanCreditDetails" ContentPlaceHolderID="MainContentPlaceHolder" Runat="Server">
<div style="width:100%;height:100%;overflow:auto;">
    <div style="padding:10px;">
    <table width="80px">
        <tr>
            <td>
                <asp:Label ID="lblCreditPeriod" runat="server" CssClass="CreditsDialogCaption"></asp:Label>
            </td>
            <td style="padding-left:10px;">
                <asp:Label ID="lblCredit" runat="server" CssClass="CreditsDialogValue"></asp:Label>
            </td>
            <td>
                <asp:Label ID="lblCreditInfo" runat="server" CssClass="CreditsDialogInfo"></asp:Label>
            </td>
        </tr>
        <tr>
            <td>
                <asp:Label ID="lblMaxOverage" runat="server" Text="Max allowed overage" CssClass="CreditsDialogCaption"></asp:Label>
            </td>
            <td style="padding-left:10px;">
                <asp:Label ID="lblOverage" runat="server" CssClass="CreditsDialogValue"></asp:Label>
            </td>
            <td>
                <asp:Label ID="lblOverageInfo" runat="server" Text="Within period" CssClass="CreditsDialogInfo"></asp:Label>
            </td>
        </tr>
        <tr id="MaxRolloverTR" runat="server">
            <td>
                <asp:Label ID="lblMaxRolloverTitle" runat="server" Text="Max rollover Credits" CssClass="CreditsDialogCaption"></asp:Label>
            </td>
            <td style="padding-left:10px;">
                <asp:Label ID="lblMaxRollover" runat="server" CssClass="CreditsDialogValue"></asp:Label>
            </td>
            <td>
                <asp:Label ID="lblMaxRolloverInfo" runat="server" Text="+ any additional credits purchased in current three-month period" CssClass="CreditsDialogInfo"></asp:Label>
            </td>
        </tr>
    </table>
    </div>
    <div  class="WebWizardButtonsDiv">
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
