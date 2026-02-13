<%@ page language="C#" masterpagefile="~/DashboardNoHeaderMaster.master" autoeventwireup="true" inherits="Settings_DeliveryProviderTest, App_Web_deliveryprovidertest.aspx.f634c32f" stylesheettheme="Default" %>

<%@ Register Src="../UIControls/EditButtons.ascx" TagName="EditButtons" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/ValidationSum.ascx" TagName="ValidationSum" TagPrefix="xmpie" %>
<%@ Register TagPrefix="radClb" Namespace="Telerik.WebControls" Assembly="RadAjax.Net2" %> 

<asp:Content ID="ListContent" ContentPlaceHolderID="MainContentPlaceHolder" Runat="Server">
    <xmpie:TopBlueDiv ID="TestTopBlueDiv" runat="server" />
    <radClb:RadAjaxPanel id="DeliveryProviderTestAjaxPanel" runat="server" EnableAJAX="true" 
        LoadingPanelID="AjaxLoadingPanel1" EnableOutsideScripts="true">
    <xmpie:EditButtons ID="EditButtons1" runat="server" />
    <div id="GridDiv" style="width:100%;height:100%;overflow:auto; overflow-x:hidden;">
    <xmpie:ValidationSum ID="ValidationSum1" runat="server" />
    <xmpie:StatusBar ID="StatusBar1" runat="server" />
    <div id="AccountExpirationErrorDiv" runat="server" class="ErrorText" visible="false">
        <div>
            Email sending failed, since this XMPie Email Service account’s annual charge<br />
            is overdue. Please pay the account’s annual charge.
        </div>
<%--        <div style="margin-left:auto; margin-right:auto; margin-top:10px; margin-bottom:5px; width:100%; text-align:center;">
            <input type="button" value="Pay account's annual charge" class="CreditWideButton btnPayAccountAnnualCharge" onmouseover="changeButton(this, 'CreditWideButtonOver')" onmouseout="changeButton(this, 'CreditWideButton')" />
        </div>--%>
    </div>
    <div id="AccountDeletedErrorDiv" runat="server" class="ErrorText" visible="false">
        <div>
            Email sending failed, since this XMPie Email Service account’s annual charge<br /> 
            is overdue. This account has been deleted and can no longer be used.
        </div>
    </div>
    <div id="PeriodicErrorDiv" runat="server" class="ErrorText" visible="false">
        <div>
            Testing delivery provider failed since periodic payment is overdue.
        </div>
        <div>
            <span>Please pay periodic charge. Email sending is disabled at this time.</span>
        </div>
        <div style="margin-left:auto; margin-right:auto; margin-top:10px; margin-bottom:5px; width:100%; text-align:center;">
        <input type="button" value="Pay periodic charge" class="CreditWideButton btnBuyEmailAdditionalCredits" onmouseover="changeButton(this, 'CreditWideButtonOver')" onmouseout="changeButton(this, 'CreditWideButton')" />
        </div>
    </div>
    <div id="OverageErrorDiv" runat="server" class="ErrorText" visible="false">
        <div>
            Testing delivery Provider failed since your current purchased credits is insufficient to complete this operation.
            <a id="aSeeCreditsDetails" class="hyperlinkformtext" href="javascript:void(0);" style="padding-left:5px;">see details</a>
        </div>
    </div>
    <table border="0" cellspacing="4" cellpadding="0" style="padding-left:15px">
        <tr style="padding-top:10px">
            <td colspan="2">
                <asp:Label ID="FromLabel" runat="server" CssClass="form-prompt" Text="From"></asp:Label>
            </td>
        </tr>
        <tr>
            <td style="padding-left:30px;">
                <asp:Label ID="FromEmailLabel" runat="server" CssClass="formtext" Text="Email:"></asp:Label>
                <span class='RedFont'>*</span>
            </td>
            <td>
                <asp:TextBox ID="FromEmailTextBox" runat="server" CssClass="formtext" Width="300px"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="FromEmailTextBox" ErrorMessage="Please specify a valid From Email."
                    ID="FromEmailRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                </asp:RequiredFieldValidator>
                <asp:CustomValidator ID="FromEmailCustomValidator" runat="server" ControlToValidate="FromEmailTextBox"
                    ErrorMessage="Please specify a valid email address in From Email."
                    Display="None" OnServerValidate="FromEmailCustomValidator_ServerValidate" >
                </asp:CustomValidator>
            </td>
        </tr>
        <tr>
            <td colspan="2">
                <asp:Label ID="ToLabel" runat="server" CssClass="form-prompt" Text="To"></asp:Label>
            </td>
        </tr>        
        <tr>
            <td style="padding-left:30px;">
                <asp:Label ID="ToEmailLabel" runat="server" CssClass="formtext" Text="Email:"></asp:Label>
                <span class='RedFont'>*</span>
            </td>
            <td>
                <asp:TextBox ID="ToEmailTextBox" runat="server" CssClass="formtext" Width="300px"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="ToEmailTextBox" ErrorMessage="Please specify a valid To Email."
                    ID="ToEmailRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                </asp:RequiredFieldValidator>
                <asp:CustomValidator ID="ToEmailCustomValidator" runat="server" ControlToValidate="ToEmailTextBox"
                    ErrorMessage="Please specify a valid email address in To Email."
                    Display="None" OnServerValidate="ToEmailCustomValidator_ServerValidate">
                </asp:CustomValidator>
            </td>
        </tr>        
        <tr>
            <td>
                <asp:Label ID="SubjectLabel" runat="server" CssClass="form-prompt" Text="Subject:"></asp:Label>
            </td>
            <td>
                <asp:TextBox ID="SubjectTextBox" runat="server" CssClass="formtext" Width="300px"></asp:TextBox>
            </td>
        </tr>
        <tr>
            <td valign="top">
                <asp:Label ID="MessageLabel" runat="server" CssClass="form-prompt" Text="Message:"></asp:Label>
            </td>
            <td>
                <asp:TextBox ID="MessageTextBox" runat="server" CssClass="formtext" 
                    TextMode="MultiLine" Rows="3" Width="300px" style="overflow:auto;"></asp:TextBox>
            </td>
        </tr> 
    </table>
    <asp:Label ID="Label1" runat="server"></asp:Label>
    </div>
    
<input type="hidden" id="hfOverageErrorURL" runat="server" />
<input type="hidden" id="hfOverageErrorDialogHeight" runat="server" value="0" />
<input type="hidden" id="hfOverageErrorDialogWidth" runat="server" value="0" />

<input type="hidden" id="hfShowMoreMessages" value="0" />
<asp:Button ID="btnChangeCredit" runat="server" CssClass="ChangeCreditButton" OnClick="btnChangeCredit_Clicked" style="display:none;"  />

<script language="javascript" type="text/javascript">
$(document).ready(function()
{
    $("#aSeeCreditsDetails").click(function()
    {
        var overageErrorUrl = $("#<%= hfOverageErrorURL.ClientID %>").val();
        if (overageErrorUrl != "")
        {
            TestDeliveryProvider_OpenCreditMessage(overageErrorUrl,
                "", 
                $("#<%= hfOverageErrorDialogWidth.ClientID %>").val(), 
                $("#<%= hfOverageErrorDialogHeight.ClientID %>").val());
        }
        return false;       
    });
    
    $(".btnBuyEmailAdditionalCredits").click(function()
    {
        OpenCreditStoreWindow("1", "1");
    });
});

function TestDeliveryProvider_btnChangeCredit_Clicked() 
{
    window.parent.ShowTestPage();
    __doPostBack("<%= btnChangeCredit.UniqueID %>", "");
}

function TestDeliveryProvider_OpenCreditMessage(inUrl, inTitle, inWidth, inHeight) 
{
    TestDeliveryProvider_OpenMessage(inUrl, inTitle, inWidth, inHeight, "CreditMessageDiv", "iframeCreditMessage");
}

function TestDeliveryProvider_OpenProviderMessage(inUrl, inTitle, inWidth, inHeight) 
{
    TestDeliveryProvider_OpenMessage(inUrl, inTitle, inWidth, inHeight, "ProviderMessageDiv", "iframeProviderMessage");
}

function TestDeliveryProvider_OpenMessage(inUrl, inTitle, inWidth, inHeight, inDialogDivID, inDialogIframeID) 
{
    window.parent.testDeliveryProvider_ChangeCreditFunction = TestDeliveryProvider_btnChangeCredit_Clicked;
    window.parent.HideTestPage();

    var $iframe = window.parent.jQuery('#' + inDialogIframeID);
    $iframe.attr('src', inUrl);
    $iframe.attr('style', 'display:none;');

    $iframe.load(function(e){
        $(this).parent("#" + inDialogDivID).children("#MessageDivLoading").hide();
        $(this).fadeIn();
    });

    var $messageDiv = window.parent.jQuery("#" + inDialogDivID);
    $messageDiv.append('<div id="MessageDivLoading" style="padding:10px;">Loading...</div>');
    $messageDiv.dialog(
    {
        autoOpen: true,
        modal: false,
        title: inTitle,
        height: parseInt(inHeight),
        width: parseInt(inWidth),
        position: 'center',
        zIndex: 4000,
        close: function () 
        {
            $iframe.attr('style', 'display:none;');
            window.parent.ShowTestPage();
        }
    });
}

</script>
</radClb:RadAjaxPanel>
<radClb:AjaxLoadingPanel id="AjaxLoadingPanel1" runat="server">
    <div style="height:50px;"></div>
    <div style="TEXT-ALIGN: center; margin-right:auto; margin-right:auto;">
        <asp:Image id="Image1" Runat="server" BorderWidth="0px"
            ImageUrl="~/RadControls/Ajax/Skins/XMPie/Sending.gif" AlternateText="Sending...">
        </asp:Image>
    </div>
</radClb:AjaxLoadingPanel>
</asp:Content>

