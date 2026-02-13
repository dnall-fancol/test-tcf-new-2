<%@ control language="C#" autoeventwireup="true" inherits="Document_DocumentLocalEmail, App_Web_documentlocalemail.ascx.49b3123a" %>
 
 <asp:Panel ID="LocalEmailPanel" runat="server">
    <table border="0" cellspacing="4" cellpadding="0" style="padding-left:10px;">
        <tr>
            <td style="width:150px">
                <asp:Label ID="NameLabel" runat="server" CssClass="form-prompt" Text="Document Name:"></asp:Label>
                <span class='RedFont'>*</span>
            </td>
            <td>
                <asp:TextBox ID="NameTextBox" runat="server" CssClass="formtext" Width="300px"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="NameTextBox" ErrorMessage="Please specify a valid Document Name."
                    ID="NameRequiredFieldValidator" Display="None" runat="server">
                </asp:RequiredFieldValidator>
                <asp:CustomValidator ID="NameCustomValidator" runat="server" 
                  ErrorMessage="Document Name is too long. Please specify a Document Name with up to 255 characters."
                  ClientValidationFunction="ValidateDocumentName" ControlToValidate="NameTextBox" 
                  Display="None" OnServerValidate="DocumentNameCustomValidator_ServerValidate">
                </asp:CustomValidator>
            </td>
        </tr>
        <tr>
            <td style="width:150px;">
                <asp:Label ID="ContentTypeTitleLabel" runat="server" CssClass="form-prompt" Text="Content Type:"></asp:Label>
            </td>
            <td colspan="3">
                <asp:DropDownList ID="ContentTypeDropDownList" runat="server" CssClass="formtext">
                </asp:DropDownList>
                <asp:Label ID="ContentTypeLabel" runat="server" CssClass="formtext" Visible="false"></asp:Label>
            </td>
        </tr>
        <tr>
            <td style="width:150px" valign="top">
                <asp:Label ID="EmailPageLabel" runat="server" CssClass="form-prompt" Text="Email Page:"></asp:Label> 
                <span class='RedFont'>*</span>
            </td>
            <td colspan="3">
                <asp:DropDownList ID="EmailPageDropDownList" runat="server" CssClass="formtext">
                </asp:DropDownList>
                <i><asp:Label id="NoEmailPageLabel" runat="server" style="font-size:8pt;" 
                    Text="No email pages could be found." Visible="false"></asp:Label></i>        
                <br />
                <asp:LinkButton ID="ExportUCreateXMLinkButton" runat="server" CssClass="hyperlinkformtext" 
                    Text="Export uCreate XM Site Definitions" Visible="false" CausesValidation="False" 
                    OnClick="ExportUCreateXMLinkButton_Click">
                </asp:LinkButton>
                <asp:Label ID="ExportUCreateXMLabel" runat="server" CssClass="smallformtext" 
                    Text="and import them in the Dreamweaver Site Manager." 
                    Visible="false">
                </asp:Label>
            </td>
        </tr>
        <tr>
            <td style="width: 150px;">
                <asp:Label ID="CharacterSetLabel" runat="server" CssClass="form-prompt" Text="Character Set:"></asp:Label>
            </td>
            <td colspan="3">
                <asp:DropDownList ID="CharacterSetDropDownList" runat="server" CssClass="formtext">
                </asp:DropDownList>
            </td>
        </tr>
    </table>
            
</asp:Panel>

<script language="javascript" type="text/javascript">

function ValidateDocumentName(source, arguments)
{
    var documentNameTextBox = document.getElementById('<%= NameTextBox.ClientID %>');
    
    if (documentNameTextBox.value.length > 255)
        arguments.IsValid = false;
    else
        arguments.IsValid = true;
}

</script>