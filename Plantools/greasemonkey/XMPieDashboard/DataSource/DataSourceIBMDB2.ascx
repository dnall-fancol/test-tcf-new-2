<%@ control language="C#" autoeventwireup="true" inherits="DataSource_DataSourceIBMDB2, App_Web_datasourceibmdb2.ascx.82cb3b16" %>
<asp:Panel ID="EditPanel" runat="server">
    <table border="0" cellspacing="4" cellpadding="0" style="padding-left:10px">
        <tr>
            <td style="width:150px;">
                <asp:Label ID="NameLabel" runat="server" CssClass="form-prompt" Text="Data Source Name:<font color='red'>*</font>"></asp:Label>
            </td>
            <td colspan="3">
                <asp:TextBox ID="NameTextBox" runat="server" CssClass="formtext"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="NameTextBox" ErrorMessage="Data Source Name must be entered."
                    ID="NameRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                </asp:RequiredFieldValidator>
            </td>
        </tr>
        <tr>
            <td style="width:150px;">
                <asp:Label ID="ServerLabel" runat="server" CssClass="form-prompt" Text="Server:<font color='red'>*</font>"></asp:Label>
            </td>
            <td>
                <asp:TextBox ID="ServerTextBox" runat="server" CssClass="formtext"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="ServerTextBox" ErrorMessage="Server must be entered."
                    ID="ServerRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                </asp:RequiredFieldValidator>
            </td>
            <td>
                <asp:Label ID="PortLabel" runat="server" CssClass="form-prompt" Text="Port:<font color='red'>*</font>"></asp:Label>
            </td>
            <td>
                <asp:TextBox ID="DB2PortTextBox" runat="server" CssClass="form-input" Width="55"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="DB2PortTextBox" ErrorMessage="Port must be entered."
                    ID="PortRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                </asp:RequiredFieldValidator>
            </td>
        </tr>        
        <tr>
            <td style="width:150px;">
                <asp:Label ID="DatabaseLabel" runat="server" CssClass="form-prompt" Text="Database:<font color='red'>*</font>"></asp:Label>
            </td>
            <td colspan="3">
                <asp:TextBox ID="DatabaseTextBox" runat="server" CssClass="formtext"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="DatabaseTextBox" ErrorMessage="Database must be entered."
                    ID="DatabaseRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                </asp:RequiredFieldValidator>
            </td>
        </tr>
        <tr>
            <td style="width:150px;">
                <asp:Label ID="UserLabel" runat="server" CssClass="form-prompt" Text="User:<font color='red'>*</font>"></asp:Label>
            </td>
            <td colspan="3">
                <asp:TextBox ID="UserTextBox" runat="server" CssClass="formtext"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="UserTextBox" ErrorMessage="User must be entered."
                    ID="UserRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                </asp:RequiredFieldValidator>
            </td>
        </tr>
        <tr>
            <td style="width:150px;">
                <asp:Label ID="PasswordLabel" runat="server" CssClass="form-prompt" Text="Password:"></asp:Label>
            </td>
            <td colspan="3">
                <asp:TextBox ID="PasswordTextBox" runat="server" CssClass="formtext" TextMode="Password"></asp:TextBox>
            </td>
        </tr>                
    </table>
            
</asp:Panel>

<asp:Panel ID="ViewPanel" runat="server">
    <table width="100%" border="0" cellspacing="4" cellpadding="0">
        <tr>
            <td class="formdivider" colspan="2">&nbsp;</td>
        </tr>    
        <tr>
            <td style="width:150px">
                <asp:Label ID="ServerTitleLabel" runat="server" CssClass="form-prompt" Text="Server:"></asp:Label>
            </td>
            <td >
                <asp:Label ID="ServerValueLabel" runat="server" CssClass="formtext"></asp:Label>
             </td>
        </tr>
        <tr>
            <td style="width:150px">
                <asp:Label ID="DatabaseTitleLabel" runat="server" CssClass="form-prompt" Text="Database:"></asp:Label>
            </td>
            <td>
                <asp:Label ID="DatabaseValueLabel" runat="server" CssClass="formtext"></asp:Label>
             </td>
        </tr>
        <tr>
            <td style="width:150px">
                <asp:Label ID="PortTitleLabel" runat="server" CssClass="form-prompt" Text="Port:"></asp:Label>
            </td>
            <td>
                <asp:Label ID="PortValueLabel" runat="server" CssClass="formtext"></asp:Label>
             </td>
        </tr>        
        <tr>
            <td style="width:150px">
                <asp:Label ID="UserTitleLabel" runat="server" CssClass="form-prompt" Text="User:"></asp:Label>
            </td>
            <td>
                <asp:Label ID="UserValueLabel" runat="server" CssClass="formtext"></asp:Label>
             </td>
        </tr>
    </table>
</asp:Panel>