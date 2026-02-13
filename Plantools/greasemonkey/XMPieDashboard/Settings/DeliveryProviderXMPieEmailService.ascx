<%@ control language="C#" autoeventwireup="true" inherits="Settings_DeliveryProviderXMPieEmailService, App_Web_deliveryproviderxmpieemailservice.ascx.f634c32f" %>

<%@ Register Src="~/Settings/ExactTargetPlaceholders.ascx" TagName="ExactTargetPlaceholders" TagPrefix="xmpie" %>

<asp:Panel ID="EditPanel" runat="server">
    <table width="100%" border="0" cellspacing="4" cellpadding="0" style="padding-left:10px">
        <tr>
            <td style="width:160px;">
                <asp:Label ID="NameLabel" runat="server" CssClass="form-prompt" Text="Name:"></asp:Label>
                <span class='RedFont'>*</span>
            </td>
            <td>
                <asp:TextBox ID="NameTextBox" runat="server" CssClass="formtext" Width="240" MaxLength="255"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="NameTextBox" ErrorMessage="Please specify a valid Name."
                    ID="NameRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true"></asp:RequiredFieldValidator>
            </td>
        </tr>                             
       <tr id="ETLicenseTR" runat="server">
            <td style="width:160px;">
                <asp:Label ID="LicenseLabel" runat="server" CssClass="form-prompt" Text="License:"></asp:Label>
                <span class='RedFont'>*</span>
            </td>
            <td>
                <asp:TextBox ID="LicenseTextBox" runat="server" CssClass="formtext" Width="240"></asp:TextBox>
                <asp:Label ID="lblLicenseKey" runat="server" CssClass="formtext" Visible="false"></asp:Label>
                <asp:RequiredFieldValidator ControlToValidate="LicenseTextBox" ErrorMessage="Please specify a valid License."
                    ID="LicenseRequiredFieldValidator" Display="None" runat="server"></asp:RequiredFieldValidator>
            </td>
        </tr>                                                                                                     
    </table>
    <xmpie:ExactTargetPlaceholders ID="ucExactTargetPlaceholders" runat="server" />
</asp:Panel>
