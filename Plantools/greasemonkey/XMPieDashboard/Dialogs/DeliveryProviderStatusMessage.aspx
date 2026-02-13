<%@ page language="C#" masterpagefile="~/DashboardNoHeaderMaster.master" autoeventwireup="true" inherits="Dialogs_DeliveryProviderStatusMessage, App_Web_deliveryproviderstatusmessage.aspx.c5a128b7" stylesheettheme="Default" %>

<asp:Content ID="Content1" ContentPlaceHolderID="MainContentPlaceHolder" Runat="Server">
<div class="CreditDialogDiv" style="width:100%;height:100%;overflow:hidden;">
    <input type="hidden" runat="server" id="hfLicenseKey" />
    <div id="pnlExpirationWarning" runat="server" visible="false" style="padding-left:10px; padding-top:10px;">
        <div style="vertical-align:middle;">
            <img alt="" src="../Images/ProductionStatus/warning_40_40.png" width="40" height="40" class="Image" style="float:left;" />
            <div style="float:left; padding-left:15px; padding-top:10px;" class="Text">
                Warning: This XMPie Email Service account’s annual subscription<br /> will end by <asp:Label ID="lblExpirationDate" runat="server"></asp:Label>.<br />
                If you wish to continue using this account after <asp:Label ID="lblAccountEndDate" runat="server"></asp:Label>,
                <br />please pay the account annual charge.
            </div>
        </div>
        <div style="clear:both; padding-top:30px; height:21px; text-align:center;">
            <input type="button" value="Pay Account's Annual Charge" class="btnPayPAccountAnnualCharge CreditWideButton" onmouseover="changeButton(this, 'CreditWideButtonOver')" onmouseout="changeButton(this, 'CreditWideButton')" />
        </div>
        <div class="WebWizardButtonsDiv" style="text-align:center;">
            <input type="button" id="btnConfirm" value="OK" style="height:21px;" class="WizardButton" onmouseover="changeButton(this, 'WizardButtonOver CloseButton')" onmouseout="changeButton(this, 'WizardButton CloseButton')"/>
        </div>
    </div>
    <div id="pnlExpirationError" runat="server" visible="false" style="padding-left:10px; padding-top:10px;">
        <div style="vertical-align:middle;">
            <img alt="" src="../Images/ProductionStatus/error_40_40.png" width="40" height="40" class="Image" style="float:left;" />
            <div style="float:left; padding-left:15px; padding-top:10px;" class="RedBoldText">
                Email sending failed, since this XMPie Email Service account’s<br />annual charge is overdue.<br /> 
                Please pay the account’s annual charge.
            </div>
        </div>
        <div style="clear:both; padding-top:30px; height:21px; text-align:center;">
            <input type="button" value="Pay Account's Annual Charge" class="btnPayPAccountAnnualCharge CreditWideButton" onmouseover="changeButton(this, 'CreditWideButtonOver')" onmouseout="changeButton(this, 'CreditWideButton')" />
        </div>
        <div class="WebWizardButtonsDiv" style="text-align:center;">
            <input type="button" value="OK" style="height:21px;" class="WizardButton CloseButton" onmouseover="changeButton(this, 'WizardButtonOver CloseButton')" onmouseout="changeButton(this, 'WizardButton CloseButton')"/>
        </div>
    </div>
    <div id="pnlDeletedErrorDiv" runat="server" visible="false" style="padding-left:10px; padding-top:10px;">
        <div style="vertical-align:middle;">
            <img alt="" src="../Images/ProductionStatus/error_40_40.png" width="40" height="40" class="Image" style="float:left;" />
            <div style="float:left; padding-left:15px; padding-top:10px;" class="RedBoldText">
                Email sending failed, since this XMPie Email Service account’s<br />annual charge is overdue.<br />
                This account has been deleted and can no longer be used.
            </div>
        </div>
        <div class="WebWizardButtonsDiv" style="text-align:center;">
            <input type="button" value="OK" style="height:21px;" class="WizardButton CloseButton" onmouseover="changeButton(this, 'WizardButtonOver CloseButton')" onmouseout="changeButton(this, 'WizardButton CloseButton')"/>
        </div>
    </div>
</div>
<script type="text/javascript" language="javascript">
$(document).ready(function () 
{
    // set title of credit message dialog
    window.parent.jQuery("#ProviderMessageDiv").data('title.dialog', "<%= HeaderText %>");

    $(".CloseButton").click(function () 
    {
        DestroyJQueryDialogEx("ProviderMessage", true);
        return false;
    });

    $(".btnPayPAccountAnnualCharge").click(function () 
    {
        OpenCreditStoreWindow("1", "3", $("#<%= hfLicenseKey.ClientID %>").val());
    });

    $("#btnConfirm").click(function () 
    {
        if (window.parent.jQuery("#hfShowMoreMessages").val() == '1') //show credit message and do not postback
        {
            ShowMoreMessages();
            return false;
        }

        window.parent.jQuery(".ChangeCreditButton").click();
        if (typeof (window.parent.testDeliveryProvider_ChangeCreditFunction) != "undefined") {
            window.parent.testDeliveryProvider_ChangeCreditFunction();
        }
        DestroyJQueryDialogEx("ProviderMessage", true);
        return false;
    });
});

function ShowMoreMessages() 
{
    window.parent.jQuery(".CreditMessage").dialog("open");
    CloseJQueryDialogEx("ProviderMessage");
    window.parent.jQuery("#hfShowMoreMessages").val("0");
}
</script>
</asp:Content>
