<%@ control language="C#" autoeventwireup="true" inherits="Settings_DestinationNetworkPath, App_Web_destinationnetworkpath.ascx.f634c32f" %>
<asp:Panel ID="EditPanel" runat="server">
    <table width="100%" border="0" cellspacing="4" cellpadding="0" style="padding-left:10px">
        <tr>
            <td style="width:160px;">
                <asp:Label ID="NameLabel" runat="server" CssClass="form-prompt" Text="Name:"></asp:Label>
                <font color='red'>*</font>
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
                <asp:Label ID="AddressLabel" runat="server" CssClass="form-prompt" Text="Network Folder Path:"></asp:Label>
                <font color='red'>*</font>
            </td>
            <td>
                <asp:TextBox ID="AddressTextBox" runat="server" CssClass="formtext" Width="240"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="AddressTextBox" ErrorMessage="Network Folder Path must be entered."
                    ID="AddressRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                </asp:RequiredFieldValidator>
                <asp:RegularExpressionValidator ID="AddressRegularExpressionValidator" runat="server" 
                    ControlToValidate="AddressTextBox" Display="None"
                    ErrorMessage="Network Folder Path contains invalid characters." 
                    ValidationExpression="[^<>\|\*\?&quot;]*" > 
                </asp:RegularExpressionValidator>
            </td>
        </tr>
        <tr>
            <td colspan="2"><i><asp:Label ID="ExampleLabel" runat="server" CssClass="formtext" Text="<i>for example: 'C:\folderName\', '\\computerName\sharedFolderName'. </i>"></asp:Label></i></td>        
        </tr>
    </table>
</asp:Panel>
