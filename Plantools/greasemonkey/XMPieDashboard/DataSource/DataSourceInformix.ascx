<%@ control language="C#" autoeventwireup="true" inherits="DataSource_DataSourceInformix, App_Web_datasourceinformix.ascx.82cb3b16" %>
<asp:Panel ID="EditPanel" runat="server">
    <table border="0" cellspacing="4" cellpadding="0" style="padding-left:10px;">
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
                <asp:Label ID="DatabaseLabel" runat="server" CssClass="form-prompt" Text="Database:"></asp:Label>
                <font color='red'>*</font>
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
                <asp:Label ID="ServerLabel" runat="server" CssClass="form-prompt" Text="Server:"></asp:Label>
                <font color='red'>*</font>
            </td>
            <td colspan="3">
                <asp:TextBox ID="ServerTextBox" runat="server" CssClass="formtext"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="ServerTextBox" ErrorMessage="Server must be entered."
                    ID="ServerRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                </asp:RequiredFieldValidator>
            </td>
        </tr>
        <tr>
            <td style="width:150px;">
                <asp:Label ID="HostLabel" runat="server" CssClass="form-prompt" Text="Host:"></asp:Label>
                <font color='red'>*</font>
            </td>
            <td>
                <asp:TextBox ID="HostTextBox" runat="server" CssClass="formtext"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="HostTextBox" ErrorMessage="Host must be entered."
                    ID="HostRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                </asp:RequiredFieldValidator>
            </td>
            <td>
                <asp:Label ID="ServiceLabel" runat="server" CssClass="form-prompt" Text="Service:<font color='red'>*</font>"></asp:Label>
            </td>
            <td>
                <asp:TextBox ID="ServiceTextBox" runat="server" CssClass="form-input" Width="40px"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="ServiceTextBox" ErrorMessage="Service must be entered."
                    ID="ServiceRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                </asp:RequiredFieldValidator>
            </td>
        </tr>
        <tr>
            <td style="width: 150px;">
                <asp:Label ID="ProtocolLabel" runat="server" CssClass="form-prompt" Text="Protocol:<font color='red'>*</font>"></asp:Label>
            </td>
            <td colspan="3">
                <asp:DropDownList ID="ProtocolDropDownList" runat="server" CssClass="formtext"></asp:DropDownList>
                <asp:RequiredFieldValidator ControlToValidate="ProtocolDropDownList" ErrorMessage="Protocol must be entered."
                    ID="ProtocolRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                </asp:RequiredFieldValidator>
            </td>
        </tr>
        <tr>
            <td style="width: 150px;">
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
            <td style="width: 150px;">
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
                <asp:Label ID="DatabaseTitleLabel" runat="server" CssClass="form-prompt" Text="Database:"></asp:Label>
            </td>
            <td>
                <asp:Label ID="DatabaseValueLabel" runat="server" CssClass="formtext"></asp:Label>
             </td>
        </tr>          
        <tr>
            <td style="width:150px">
                <asp:Label ID="ServerTitleLabel" runat="server" CssClass="form-prompt" Text="Server:"></asp:Label>
            </td>
            <td>
                <asp:Label ID="ServerValueLabel" runat="server" CssClass="formtext"></asp:Label>
             </td>
        </tr>
         <tr>
            <td style="width:150px">
                <asp:Label ID="HostTitleLabel" runat="server" CssClass="form-prompt" Text="Host:"></asp:Label>
            </td>
            <td>
                <asp:Label ID="HostValueLabel" runat="server" CssClass="formtext"></asp:Label>
             </td>
        </tr>
        <tr>
            <td style="width:150px">
                <asp:Label ID="ServiceTitleLabel" runat="server" CssClass="form-prompt" Text="Service:"></asp:Label>
            </td>
            <td>
                <asp:Label ID="ServiceValueLabel" runat="server" CssClass="formtext"></asp:Label>
             </td>
        </tr>
        <tr>
            <td style="width:150px">
                <asp:Label ID="ProtocolTitleLabel" runat="server" CssClass="form-prompt" Text="Protocol:"></asp:Label>
            </td>
            <td>
                <asp:Label ID="ProtocolValueLabel" runat="server" CssClass="formtext"></asp:Label>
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