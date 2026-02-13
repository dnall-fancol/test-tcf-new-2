<%@ control language="C#" autoeventwireup="true" inherits="Settings_DestinationFTP, App_Web_destinationftp.ascx.f634c32f" %>
<asp:Panel ID="EditPanel" runat="server">
    <table width="100%" border="0" cellspacing="4" cellpadding="0" style="padding-left:10px">
        <tr>
            <td style="width:160px;">
                <asp:Label ID="NameLabel" runat="server" CssClass="form-prompt" Text="Name:"></asp:Label>
                <span class='RedFont'>*</span>
            </td>
            <td>
                <asp:TextBox ID="NameTextBox" runat="server" CssClass="formtext" Width="240"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="NameTextBox" ErrorMessage="Name must be entered."
                    ID="NameRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                </asp:RequiredFieldValidator>
            </td>
        </tr>
       <tr>
            <td style="width:160px;">
                <asp:Label ID="FtpHostLabel" runat="server" CssClass="form-prompt" Text="FTP Host:"></asp:Label>
                <span class='RedFont'>*</span>
            </td>
            <td>
                <asp:TextBox ID="FtpHostTextBox" runat="server" CssClass="formtext" Width="240"></asp:TextBox>
                <i><asp:Label ID="FtpHostExampleLabel" runat="server" CssClass="formtext" Text="<i>for example: 'ftp.xmpie.com'.</i>"></asp:Label></i>
                <asp:RequiredFieldValidator ControlToValidate="FtpHostTextBox" ErrorMessage="FTP Host must be entered."
                    ID="FtpHostRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                </asp:RequiredFieldValidator>
            </td>
        </tr>
        <tr>
            <td style="width:160px;">
                <asp:Label ID="RemotePathLabel" runat="server" CssClass="form-prompt" Text="Remote path:"></asp:Label>
            </td>
            <td>
                <asp:TextBox ID="RemotePathTextBox" runat="server" CssClass="formtext" Width="240"></asp:TextBox>
                <i><asp:Label ID="RemotePathExampleLabel" runat="server" CssClass="formtext" Text="<i>for example: '/RemotePath'.</i>"></asp:Label></i>
            </td>
        </tr>
       <tr>
            <td style="width:160px;">
                <asp:Label ID="LoginLabel" runat="server" CssClass="form-prompt" Text="Login:"></asp:Label>
            </td>
            <td>
                <asp:TextBox ID="LoginTextBox" runat="server" CssClass="formtext" Width="240"></asp:TextBox>
            </td>
        </tr>
       <tr>
            <td style="width:160px;">
                <asp:Label ID="PasswordLabel" runat="server" CssClass="form-prompt" Text="Password:"></asp:Label>
            </td>
            <td>
                <asp:TextBox ID="PasswordTextBox" runat="server" CssClass="formtext" Width="240" TextMode="Password"></asp:TextBox>
            </td>
        </tr>                                                        
       <tr>
            <td style="width:160px;">
                <asp:Label ID="PortLabel1" runat="server" CssClass="form-prompt" Text="Port:"></asp:Label>
            </td>
            <td>
                <asp:TextBox ID="PortTextBox" runat="server" CssClass="formtext" Width="50"></asp:TextBox>
            </td>
        </tr>
       <tr>
            <td colspan="2">
                <asp:CheckBox ID="PassiveCheckBox" runat="server" />
                <asp:Label ID="PassiveLabel" runat="server" CssClass="form-prompt" Text="Passive"></asp:Label>
            </td>
        </tr>                                                                               
    </table>
</asp:Panel>
