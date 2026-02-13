<%@ control language="C#" autoeventwireup="true" inherits="DataSource_DataSourceMySQL, App_Web_datasourcemysql.ascx.82cb3b16" %>
<asp:Panel ID="EditPanel" runat="server">
    <table border="0" cellspacing="4" cellpadding="0" style="padding-left:10px">
        <tr>
            <td style="width:150px;">
                <span class="form-prompt">Version:</span>
            </td>
            <td colspan="3">
                <asp:DropDownList ID="ddlVersion" runat="server" CssClass="formtext">
                    <asp:ListItem Text="4.0" Value="4"></asp:ListItem>
                    <asp:ListItem Text="5.0 using ODBC" Value="5"></asp:ListItem>
                </asp:DropDownList>
            </td>
        </tr>
        <tr>
            <td style="width:150px;">
                <asp:Label ID="NameLabel" runat="server" CssClass="form-prompt" Text="Data Source Name:"></asp:Label>
                <span class='RedFont'>*</span>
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
                <asp:Label ID="ServerLabel" runat="server" CssClass="form-prompt" Text="Server:"></asp:Label>
                <span class='RedFont'>*</span>
            </td>
            <td>
                <asp:TextBox ID="ServerTextBox" runat="server" CssClass="formtext"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="ServerTextBox" ErrorMessage="Server must be entered."
                    ID="ServerRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                </asp:RequiredFieldValidator>
            </td>
            <td >
                <asp:Label ID="PortLabel" runat="server" CssClass="form-prompt" Text="Port:"></asp:Label>
                <span class='RedFont'>*</span>
            </td>
            <td>
                <asp:TextBox ID="MySQLPortTextBox" runat="server" CssClass="form-input" Width="55"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="MySQLPortTextBox" ErrorMessage="Port must be entered."
                    ID="PortRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                </asp:RequiredFieldValidator>
            </td>
        </tr>        
        <tr>
            <td style="width:150px;">
                <asp:Label ID="DatabaseLabel" runat="server" CssClass="form-prompt" Text="Database:"></asp:Label>
                <span class='RedFont'>*</span>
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
                <asp:Label ID="UserLabel" runat="server" CssClass="form-prompt" Text="User:"></asp:Label>
                <span class='RedFont'>*</span>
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
                <asp:Label ID="VersionTitleLabel" runat="server" CssClass="form-prompt" Text="Version:"></asp:Label>
            </td>
            <td >
                <asp:Label ID="VersionValueLabel" runat="server" CssClass="formtext"></asp:Label>
             </td>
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