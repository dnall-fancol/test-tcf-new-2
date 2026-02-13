<%@ control language="C#" autoeventwireup="true" inherits="DataSource_DataSourceCounter, App_Web_datasourcecounter.ascx.82cb3b16" %>
<asp:Panel ID="EditPanel" runat="server">
    <table border="0" cellspacing="4" cellpadding="0" style="padding-left:10px">
        <tr>
            <td style="width:150px">
                <asp:Label ID="NameLabel" runat="server" CssClass="form-prompt" Text="Data Source Name:"></asp:Label>
                <span class='RedFont'>*</span>
            </td>
            <td>
                <asp:TextBox ID="NameTextBox" runat="server" CssClass="formtext"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="NameTextBox" ErrorMessage="Data Source Name must be entered."
                    ID="NameRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                </asp:RequiredFieldValidator>
            </td>
        </tr>
        <tr>
            <td style="width:150px">
                <asp:Label ID="FromLabel" runat="server" CssClass="form-prompt" Text="From:"></asp:Label>
                <span class='RedFont'>*</span>
            </td>
            <td>
                <asp:TextBox ID="FromTextBox" runat="server" CssClass="formtext"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="FromTextBox" ErrorMessage="From field must be entered."
                    ID="FromRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                </asp:RequiredFieldValidator>
                <asp:CustomValidator ID="FromCustomValidator" runat="server" Display="None"
                    ErrorMessage="Please enter a numeric value in From."
                    ControlToValidate="FromTextBox"
                    OnServerValidate="FromCustomValidator_ServerValidate">
                </asp:CustomValidator>
            </td>
        </tr>
        <tr>
            <td style="width:150px">
                <asp:Label ID="ToLabel" runat="server" CssClass="form-prompt" Text="To:"></asp:Label>
                <span class='RedFont'>*</span>
            </td>
            <td>
                <asp:TextBox ID="ToTextBox" runat="server" CssClass="formtext"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="ToTextBox" ErrorMessage="To field must be entered."
                    ID="ToRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                </asp:RequiredFieldValidator>
                <asp:CustomValidator ID="ToCustomValidator" runat="server" Display="None"
                    ErrorMessage="Please enter a numeric value in To."
                    ControlToValidate="ToTextBox"
                    OnServerValidate="ToCustomValidator_ServerValidate">
                </asp:CustomValidator>
            </td>
        </tr>
        <tr>
            <td style="width:150px">
                <asp:Label ID="StepLabel" runat="server" CssClass="form-prompt" Text="Step:"></asp:Label>
                <span class='RedFont'>*</span>
            </td>
            <td>
                <asp:TextBox ID="StepTextBox" runat="server" CssClass="formtext"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="StepTextBox" ErrorMessage="Step field must be entered."
                    ID="StepRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                </asp:RequiredFieldValidator>
                <asp:CustomValidator ID="StepCustomValidator" runat="server" Display="None"
                    ErrorMessage="Please enter a numeric value in Step."
                    ControlToValidate="StepTextBox"
                    OnServerValidate="StepCustomValidator_ServerValidate">
                </asp:CustomValidator>
            </td>
        </tr>
         <tr>
            <td style="width:150px">
                <asp:Label ID="FieldNameLabel" runat="server" CssClass="form-prompt" Text="Field Name:"></asp:Label>
                <span class='RedFont'>*</span>
            </td>
            <td>
                <asp:TextBox ID="FieldNameTextBox" runat="server" CssClass="formtext"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="FieldNameTextBox" ErrorMessage="Field Name must be entered."
                    ID="FieldNameRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                </asp:RequiredFieldValidator>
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
                <asp:Label ID="FromTitleLabel" runat="server" CssClass="form-prompt" Text="From:"></asp:Label>
            </td>
            <td >
                <asp:Label ID="FromValueLabel" runat="server" CssClass="formtext"></asp:Label>
             </td>
        </tr>
        <tr>
            <td style="width:150px">
                <asp:Label ID="ToTitleLabel" runat="server" CssClass="form-prompt" Text="To:"></asp:Label>
            </td>
            <td>
                <asp:Label ID="ToValueLabel" runat="server" CssClass="formtext"></asp:Label>
             </td>
        </tr>
        <tr>
            <td style="width:150px">
                <asp:Label ID="StepTitleLabel" runat="server" CssClass="form-prompt" Text="Step:"></asp:Label>
            </td>
            <td>
                <asp:Label ID="StepValueLabel" runat="server" CssClass="formtext"></asp:Label>
             </td>
        </tr>
       <tr>
            <td style="width:150px">
                <asp:Label ID="FieldNameTitleLabel" runat="server" CssClass="form-prompt" Text="Field Name:"></asp:Label>
            </td>
            <td>
                <asp:Label ID="FieldNameValueLabel" runat="server" CssClass="formtext"></asp:Label>
             </td>
        </tr>        
    </table>
</asp:Panel>
