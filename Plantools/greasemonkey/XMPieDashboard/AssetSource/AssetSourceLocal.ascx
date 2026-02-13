<%@ control language="C#" autoeventwireup="true" inherits="AssetSource_AssetSourceLocal, App_Web_assetsourcelocal.ascx.b7550bbe" %>
<asp:Panel ID="EditPanel" runat="server">
    <table width="100%" border="0" cellspacing="4" cellpadding="0" style="padding-left:10px">
        <tr>
            <td style="width:120px">
                <asp:Label ID="NameLabel" runat="server" CssClass="form-prompt" Text="Name:"></asp:Label>
                <span class='RedFont'>*</span>
            </td>
            <td>
                <asp:TextBox ID="NameTextBox" runat="server" CssClass="formtext" MaxLength="50"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="NameTextBox" ErrorMessage="Asset Source Name must be entered."
                    ID="NameRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                </asp:RequiredFieldValidator>
            </td>
        </tr>
    </table>
</asp:Panel>






