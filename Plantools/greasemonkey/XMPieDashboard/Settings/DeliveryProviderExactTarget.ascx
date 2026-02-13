<%@ control language="C#" autoeventwireup="true" inherits="Settings_DeliveryProviderExactTarget, App_Web_deliveryproviderexacttarget.ascx.f634c32f" %>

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
       <tr >
            <td style="width:160px;">
                <asp:Label ID="AccountLabel" runat="server" CssClass="form-prompt" Text="Username:"></asp:Label>
                <span class='RedFont'>*</span>
            </td>
            <td>
                <asp:TextBox ID="AccountTextBox" runat="server" CssClass="formtext" Width="240"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="AccountTextBox" ErrorMessage="Please specify a valid Username."
                    ID="AccountRequiredFieldValidator" Display="None" runat="server"></asp:RequiredFieldValidator>
            </td>
        </tr>
       <tr>
            <td style="width:160px;">
                <asp:Label ID="PasswordLabel" runat="server" CssClass="form-prompt" Text="Password:"></asp:Label>
                <span class='RedFont'>*</span>
            </td>
            <td>
                <asp:TextBox ID="PasswordTextBox" runat="server" CssClass="formtext" Width="240" TextMode="Password"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="PasswordTextBox" ErrorMessage="Please specify a valid Password."
                    ID="PasswordRequiredFieldValidator" Display="None" runat="server"></asp:RequiredFieldValidator>
            </td>
        </tr>                                                                                                       
    </table>
    <xmpie:ExactTargetPlaceholders ID="ucExactTargetPlaceholders" runat="server" />
</asp:Panel>
