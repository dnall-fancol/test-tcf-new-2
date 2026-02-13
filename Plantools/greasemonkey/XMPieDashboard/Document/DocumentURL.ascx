<%@ control language="C#" autoeventwireup="true" inherits="Document_DocumentURL, App_Web_documenturl.ascx.49b3123a" %>
 
<%@ Register Src="~/UIControls/InsertFields.ascx" TagName="InsertAdors" TagPrefix="xmpie" %> 

<table border="0" cellspacing="4" cellpadding="0">
    <tr>
        <td id="InsertFieldsFirstTD">
        <asp:Panel ID="EditPanel" runat="server">
        <table border="0" cellspacing="4" cellpadding="0" style="padding-left:10px;">
            <tr>
                <td style="width:160px;">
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
                      ClientValidationFunction="ValidateDocumentName" ControlToValidate="NameTextBox" Display="None" 
                      OnServerValidate="DocumentNameCustomValidator_ServerValidate"></asp:CustomValidator>
                </td>
            </tr>
            <tr>
                <td >
                    <asp:Label ID="ContentTypeTitleLabel" runat="server" CssClass="form-prompt" Text="Content Type:"></asp:Label>
                </td>
                <td>
                    <asp:DropDownList ID="ContentTypeDropDownList" runat="server" CssClass="formtext">
                    </asp:DropDownList>
                    <asp:Label ID="ContentTypeLabel" runat="server" CssClass="formtext" Visible="false"></asp:Label>
                </td>
            </tr>
            <tr>
                <td>
                    <asp:Label ID="URLLabel" runat="server" CssClass="form-prompt" Text="URL:"></asp:Label>
                    <span class='RedFont'>*</span>
                </td>
                <td>
                    <asp:DropDownList ID="URLProtocolDropDownList" runat="server" CssClass="formtext"></asp:DropDownList>
                    <asp:TextBox ID="URLTextBox" runat="server" CssClass="formtext" Width="250px"></asp:TextBox>
                    <asp:RequiredFieldValidator ControlToValidate="URLTextBox" ErrorMessage="Please specify a valid URL for the Document."
                        ID="URLRequiredFieldValidator" Display="None" runat="server">
                    </asp:RequiredFieldValidator>
                </td>
            </tr>        
            <tr id="BaseURLTR">
                <td>
                    <asp:Label ID="BaseURLLabel" runat="server" CssClass="form-prompt" Text="Base URL:" ></asp:Label>
                </td>
                <td>
                    <asp:DropDownList ID="BaseURLProtocolDropDownList" runat="server" CssClass="formtext"></asp:DropDownList>
                    <asp:TextBox ID="BaseURLTextBox" runat="server" CssClass="formtext" Width="250px"></asp:TextBox>
                </td>
            </tr>
            <tr>
                <td>
                    <asp:Label ID="CharacterSetLabel" runat="server" CssClass="form-prompt" Text="Character Set:"></asp:Label>
                </td>
                <td>
                    <asp:DropDownList ID="CharacterSetDropDownList" runat="server" CssClass="formtext">
                    </asp:DropDownList>
                </td>
            </tr>    
            <tr style="height:100px;">
                <td>
                    &nbsp;
                </td>
            </tr>
        </table>
        </asp:Panel>
        </td>
        <td style="padding-left:30px;">
            <xmpie:InsertAdors ID="InsertAdors" runat="server" />
        </td>
    </tr>
</table>

<script language="javascript" type="text/javascript">

function <%=this.ClientID %>_SetBaseURLVisibility()
{
    var ddlContentType = document.getElementById('<%= ContentTypeDropDownList.ClientID %>');
    var lblContentType = document.getElementById('<%= ContentTypeLabel.ClientID %>');
    var baseURLTR = document.getElementById('BaseURLTR');
    
    if (!baseURLTR || (!ddlContentType && !lblContentType))
        return false;

    var contentType = "";
    if (ddlContentType) //create new document
        contentType = ddlContentType.options[ddlContentType.selectedIndex].innerHTML;
    else if (lblContentType) //update document
        contentType = lblContentType.innerHTML;
        
    baseURLTR.showIf(contentType.toLowerCase() != "html");
}

function ValidateDocumentName(source, arguments)
{
    var documentNameTextBox = document.getElementById('<%= NameTextBox.ClientID %>');
    
    if (documentNameTextBox.value.length > 255)
        arguments.IsValid = false;
    else
        arguments.IsValid = true;
}
</script>