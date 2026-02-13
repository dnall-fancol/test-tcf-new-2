<%@ page language="C#" masterpagefile="~/DashboardNoHeaderMaster.master" autoeventwireup="true" inherits="Dialogs_CreditChangeMessage, App_Web_creditchangemessage.aspx.c5a128b7" stylesheettheme="Default" %>

<asp:Content ID="Content1" ContentPlaceHolderID="MainContentPlaceHolder" Runat="Server">
<div class="CreditDialogDiv" style="width:100%;height:100%;overflow:hidden;">
    <input type="hidden" id="hfLicenseType" runat="server" value="0" />
    <div id="OverageDiv" runat="Server" visible="false" style="padding-left:10px; padding-top:10px;">
        <div style="height:260px;">
        <div id="NoteDiv" style="vertical-align:middle;">
            <img alt="" id="imgStatus" runat="server" src="../Images/ProductionStatus/warning_40_40.png" width="40" height="40" class="Image" style="float:left;" />
            <div style="float:left; padding-left:5px; padding-top:10px; padding-right:30px;">
                <asp:Label ID="lblTopNoteTitle" runat="server" CssClass="RedText" visible="false">Note:</asp:Label>
                <asp:Label ID="lblOverageWarningNote" runat="server" CssClass="Text"></asp:Label>
            </div>
        </div>
        <div style="padding-left:40px; padding-top:15px; clear:both;">
            <div class="Text">
                Details:
            </div>
            <div style="padding-top:10px;">
                <div style="width:210px; float:left;">
                    <asp:Label ID="lblRemainingTitle" runat="server" CssClass="BoldText"></asp:Label>
                </div>
                <div style="float:left; width:10px;">
                    <asp:Label ID="lblRemainingSign" runat="server" CssClass="RedBoldText">-</asp:Label>
                </div>
                <div style="float:left; width:60px; text-align:right;">
                    <asp:Label ID="lblRemaining" runat="server" CssClass="Text"></asp:Label>
                </div>
                <asp:Label ID="lblRemainingRedOverageText" runat="server" CssClass="RedBoldText" style="padding-left:5px;" Visible="false">overage</asp:Label>
            </div>
            <div id="OldCountDiv" runat="server" visible="false" style="padding-top:5px; clear:both;">
                <div style="width:210px; float:left;">
                    <span class="BoldText">Current Data Source</span>
                </div>
                <div style="float:left; width:10px;" class="Text">+</div>
                <div style="float:left; width:60px; text-align:right;">
                    <asp:Label ID="lblOldCount" runat="server" CssClass="Text"></asp:Label>
                </div>
            </div>
            <div style="padding-top:5px; clear:both;">
                <div style="width:210px; float:left;">
                    <asp:Label ID="lblCountToBeUsedTitle" runat="server" CssClass="BoldText"></asp:Label>
                </div>
                <div style="float:left; width:10px;" class="Text">-</div>
                <div style="float:left; width:60px; text-align:right;">
                    <asp:Label ID="lblCountToBeUsed" runat="server" CssClass="Text"></asp:Label>
                </div>
            </div>
            <div style="clear:both; width:340px; padding-top:5px; padding-bottom:5px;">
                <hr />
            </div>
            <div>
                <div style="width:210px; float:left;">
                    <asp:Label ID="lblStatusIfTitle" runat="server" CssClass="BoldText"></asp:Label>
                </div>
                <div style="float:left; width:10px;" class="RedBoldText">-</div>
                <div style="float:left; width:60px; text-align:right;">
                    <asp:Label ID="lblUsedOverageAfter" runat="server" CssClass="RedBoldText"></asp:Label>
                </div>
                <asp:Label ID="lblUsedOverageAfterRedOverageText" runat="server" CssClass="RedBoldText" style="padding-left:5px;" Visible="false">overage</asp:Label>
            </div>
            <div style="margin-top:20px; clear:both; padding-right:30px;" class="Text">
                <asp:Label ID="lblRemainingOverageAfterNote" runat="server" Visible="false"></asp:Label>
                <asp:Label ID="lblAllowedOverageNote" runat="server" Visible="false"></asp:Label>
            </div>
            <div style="padding-top:10px;" id="ProceedDiv" class="Text" runat="server" visible="false">
                Do you want to proceed?
            </div>
        </div>
        </div>
        <div id="OverageBuyAdditionalDiv" runat="server" visible="false" class="ButtonsDivRight">
            <input type="button" id="btnBuyAdditionalCredits" value="Buy additional email credits" class="CreditWideButton" onmouseover="changeButton(this, 'CreditWideButtonOver')" onmouseout="changeButton(this, 'CreditWideButton')" />
        </div>
        <div id="OverageErrorButtons" runat="server" visible="false" class="ButtonsDivRight">
            <input type="button" value="Close" style="height:21px;" class="WizardButton CloseButton" onmouseover="changeButton(this, 'WizardButtonOver CloseButton')" onmouseout="changeButton(this, 'WizardButton CloseButton')"/>
        </div>
        <div id="OverageWarningButtons" runat="server" class="WebWizardButtonsDiv" visible="false">
            <input type="button" id="btnConfirm" value="OK" class="WizardButton" onmouseover="changeButton(this, 'WizardButtonOver')" onmouseout="changeButton(this, 'WizardButton')" />
            <input type="button" value="Cancel" style="margin-left:10px;" class="WizardButton CloseButton" onmouseover="changeButton(this, 'WizardButtonOver CloseButton')" onmouseout="changeButton(this, 'WizardButton CloseButton')"/>
        </div>
    </div>
    <div id="PeriodicDiv" runat="server" visible="false" style="padding-left:10px; padding-top:10px;">
        <div style="vertical-align:middle;">
            <img alt="" src="../Images/ProductionStatus/error_40_40.png" width="40" height="40" class="Image" style="float:left;" />
            <div style="float:left; padding-left:5px; padding-top:10px;" class="RedBoldText">
                Email sending failed since periodic payment is overdue.<br />
                Please pay periodic charge. Email sending is disabled at this time.
            </div>
        </div>
        <div style="clear:both; padding-top:20px; height:21px; text-align:center;">
            <input type="button" id="btnPayPeriodicCharge" value="Pay periodic charge" class="CreditWideButton" onmouseover="changeButton(this, 'CreditWideButtonOver')" onmouseout="changeButton(this, 'CreditWideButton')" />
        </div>
        <div class="ButtonsDivRight">
            <input type="button" value="Close" style="height:21px;" class="WizardButton CloseButton" onmouseover="changeButton(this, 'WizardButtonOver CloseButton')" onmouseout="changeButton(this, 'WizardButton CloseButton')"/>
        </div>
    </div>
    <div id="NotInitDiv" runat="server" visible="false" style="padding-left:10px; padding-top:10px;">
        <div style="vertical-align:middle;">
            <img alt="" src="../Images/ProductionStatus/error_40_40.png" width="40" height="40" class="Image" style="float:left;" />
            <div style="float:left; padding-left:5px; padding-top:10px; color:Red;">
                <asp:Label ID="lblNotInit" runat="server" CssClass="RedBoldText"></asp:Label>
            </div>
        </div>
        <div class="ButtonsDivRight">
            <input type="button" value="Close" style="height:21px; margin-left:10px;" class="WizardButton CloseButton" onmouseover="changeButton(this, 'WizardButtonOver CloseButton')" onmouseout="changeButton(this, 'WizardButton CloseButton')"/>
        </div>
    </div>
</div>

<script type="text/javascript" language="javascript">
$(document).ready(function () 
{
    // set title of credit message dialog
    window.parent.jQuery("#CreditMessageDiv").data('title.dialog', "<%= HeaderText %>");

    $("#btnConfirm").click(function () 
    {
        window.parent.jQuery("#hfValidateCredit").val("0");

        if (window.parent.jQuery("#hfShowMoreMessages").val() == '1') //show account message and do not postback
        {
            ShowMoreMessages();
            return false;
        }

        if (typeof (window.parent.testDeliveryProvider_ChangeCreditFunction) != "undefined") //test delivery provider
        {
            window.parent.testDeliveryProvider_ChangeCreditFunction();
        }
        else 
        {
            window.parent.ChangeCredit();
        }

        DestroyJQueryDialogEx("CreditMessage", true);
        return false;
    });

    $(".CloseButton").click(function () 
    {
        DestroyJQueryDialogEx("CreditMessage", true);
        return false;
    });

    var $hfLicenseType = $("#<%= hfLicenseType.ClientID %>");
    $("#btnBuyAdditionalCredits").click(function () 
    {
        var licenseType = $hfLicenseType.val();
        OpenCreditStoreWindow(licenseType, "1");
    });

    $("#btnPayPeriodicCharge").click(function () 
    {
        var licenseType = $hfLicenseType.val();
        OpenCreditStoreWindow(licenseType, "2");
    });
});

function ShowMoreMessages() 
{
    window.parent.jQuery(".ProviderMessage").dialog("open");
    CloseJQueryDialogEx("CreditMessage");
    window.parent.jQuery("#hfShowMoreMessages").val("0");
}
</script>
</asp:Content>

