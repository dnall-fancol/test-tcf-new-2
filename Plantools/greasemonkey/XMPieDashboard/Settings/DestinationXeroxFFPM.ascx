<%@ control language="C#" autoeventwireup="true" inherits="Settings_DestinationXeroxFFPM, App_Web_destinationxeroxffpm.ascx.f634c32f" %>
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
                <asp:Label ID="AddressLabel" runat="server" CssClass="form-prompt" Text="Location:"></asp:Label>
                <font color='red'>*</font>
            </td>
            <td>
                <asp:TextBox ID="AddressTextBox" runat="server" CssClass="formtext" Width="240"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="AddressTextBox" ErrorMessage="Location must be entered."
                    ID="AddressRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                </asp:RequiredFieldValidator>
            </td>
        </tr>
        <tr>
            <td colspan="2"><i><asp:Label ID="ExampleLabel" runat="server" CssClass="formtext" Text="<i>Location of print.exe file. For example: 'C:\folderName\', '\\computerName\sharedFolderName'. </i>"></asp:Label></i></td>        
        </tr>
        <tr>
        </tr>
        <tr>
        </tr>
        <tr>
            <td colspan="2">
                <asp:CheckBox ID="CreateCustomButtonCheckBox" runat="server" visible="false" Checked="false"/>
                <asp:Label ID="CreateCustomButtonLabel" runat="server" CssClass="form-prompt"  visible="false"></asp:Label>
            </td>
        </tr>
    </table>
</asp:Panel>
