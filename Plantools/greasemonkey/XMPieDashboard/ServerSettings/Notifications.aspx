<%@ page language="C#" masterpagefile="~/DashboardWithLeftDivMasterN.master" autoeventwireup="true" inherits="ServerSettings_Notifications, App_Web_notifications.aspx.5677d613" stylesheettheme="Default" %>

<%@ Register Assembly="XMPWebCustomControls" Namespace="XMPWebCustomControls" TagPrefix="xmp" %>
<%@ MasterType VirtualPath="~/DashboardWithLeftDivMasterN.master" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>
<%@ Register Src="ServerSettingsComponents.ascx" TagName="ServerSettingsComponents"
    TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/EditButtons.ascx" TagName="EditButtons" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/ValidationSum.ascx" TagName="ValidationSum" TagPrefix="xmpie" %>

<asp:Content ID="ContentHeader" ContentPlaceHolderID="HeadPlaceHolder" runat="Server">
    <script src="/XMPieDashboard/Scripts/jQuery/jquery-1.7.2.min.js" type="text/javascript"></script>

        	<style type="text/css" media="screen">
		.watermark {
			color: #999 !important;
		}

	</style>
</asp:Content>
<asp:Content ID="Content1" ContentPlaceHolderID="LeftContentPlaceHolder" runat="Server">
    <xmpie:ServerSettingsComponents ID="ServerSettingsComponentsList" runat="server">
    </xmpie:ServerSettingsComponents>
</asp:Content>
<asp:Content ID="Content2" ContentPlaceHolderID="RightContentplaceholder" runat="Server">
    <xmpie:TopBlueDiv ID="TopBlueDiv1" runat="server" />
    <xmpie:EditButtons ID="EditButtons1" runat="server" />
    <div id="GridDiv">
        <xmpie:StatusBar ID="StatusBar1" runat="server" />
        <xmpie:ValidationSum ID="ValidationSum1" runat="server" />
        <div style="padding-left: 5px; margin-top: 10px; margin-bottom: 20px;">
            <span class="form-prompt">Please select Delivery Provider and set up the email parameters.</span>
            <xmp:InfoPopup ID="NotificationToolTip" runat="server" ButtonImageUrl="../Images/ProductionStatus/question_mark_icon.gif">
            </xmp:InfoPopup>
        </div>
        <table border="0" cellspacing="4" cellpadding="0" style="padding-top: 2px;">
            <tr>
                <td style="width: 190px;">
                    <span class="form-prompt">Email Delivery Provider:</span> <span class='RedFont'>*</span>
                </td>
                <td>
                    <asp:DropDownList ID="EmailProviderDropDownList" runat="server" CssClass="formtext"
                        CausesValidation="false">
                    </asp:DropDownList>
                    <input type="hidden" id="hfEmailProvidersTypes" runat="server" value="" />
                    <i>
                        <asp:Label ID="NoEmailProviderLabel" runat="server" Text="No Email Provider was defined."
                            Visible="false"></asp:Label></i>
                    <br />
                    <asp:LinkButton ID="DefineEmailProviderLinkButton" runat="server" Text="Define a new Email Provider"
                        Visible="false" Style="text-decoration: underline;" CausesValidation="False"
                        OnClick="DefineEmailProviderLinkButton_Click"></asp:LinkButton>
                </td>
            </tr>

                                    <tr>
                <td style="width: 250px;">
                    <span class="form-prompt">From Email Address:</span> <span class='RedFont'>*</span>
                </td>
                <td>
                     <asp:TextBox ID="txtFromEmailAddress" runat="server" Width="350px" CssClass="formtext" ClientIDMode="Static"></asp:TextBox>
                    <asp:RequiredFieldValidator ID="FromEmailRequiredFieldValidator" runat="server" ErrorMessage="Please enter an email address."
                        ControlToValidate="txtFromEmailAddress" Display="None"></asp:RequiredFieldValidator>
                    <asp:CustomValidator ID="NotificationFromEmailCustomValidator" runat="server" ControlToValidate="txtFromEmailAddress"
                        ErrorMessage="The value in Email Addresses to notify is invalid. Please enter a valid email address."
                        Display="None" OnServerValidate="EmailCustomValidator_ServerValidate">
                    </asp:CustomValidator>
                </td>
            </tr>

            <tr>
                <td style="width: 190px;">
                    <span class="form-prompt">Email Addresses to notify:</span> <span class='RedFont'>*</span>
                </td>
                <td>
                    <asp:TextBox ID="txtEmailAddresses" runat="server" 
                        Width="350px" CssClass="formtext"></asp:TextBox>
                    <asp:RequiredFieldValidator ID="EmailRequiredFieldValidator" runat="server" ErrorMessage="Please enter an email address."
                        ControlToValidate="txtEmailAddresses" Display="None"></asp:RequiredFieldValidator>
                    <asp:CustomValidator ID="NotificationEmailCustomValidator" runat="server" ControlToValidate="txtEmailAddresses"
                        ErrorMessage="The value in Email Addresses to notify is invalid. Please enter a valid email address."
                        Display="None" OnServerValidate="EmailCustomValidator_ServerValidate">
                    </asp:CustomValidator>
                </td>
            </tr>
            <tr>
                <td style="width: 190px; height: 22px;">
                </td>
                <td style="padding-left: 10px; height: 22px;">
                    <span class="smallformtext">Separate multiple emails with a semicolon (;)</span>
                </td>
            </tr>


        </table>
    </div>
    <script src="/XMPieDashboard/Scripts/jQuery/UI/jquery.watermark.js" type="text/javascript"></script>

    <script type="text/javascript">
        $(function ()
        {
            $("#txtFromEmailAddress").watermark("admin@yourcompanyname.com");
        });
</script>
</asp:Content>
