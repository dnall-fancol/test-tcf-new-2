<%@ control language="C#" autoeventwireup="true" inherits="AssetSource_AssetSourceFileSystem, App_Web_assetsourcefilesystem.ascx.b7550bbe" %>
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
       <tr>
            <td>
                <asp:Label ID="PathLabel" runat="server" CssClass="form-prompt" Text="Path:"></asp:Label>
            </td>
            <td>
                <asp:TextBox ID="PathTextBox" runat="server" CssClass="formtext" Width="440"></asp:TextBox>
                <asp:CheckBox ID="SearchSubFoldersCheckBox" runat="server" />
                <asp:Label ID="SearchSubFoldersLabel" runat="server" CssClass="formtext" Text="Search Sub Folders"></asp:Label>
            </td>
        </tr>
       <tr>
            <td>
                <asp:Label ID="WebPathLabel" runat="server" CssClass="form-prompt" Text="Web Path:"></asp:Label>
            </td>
            <td>
                <asp:TextBox ID="WebPathTextBox" runat="server" CssClass="formtext" Width="440"></asp:TextBox>
            </td>
        </tr>                        
    </table>
     <asp:customvalidator runat="server" id="AssetPathCustomValidator" display="None" 
                                 clientvalidationfunction="ValidateAssetsPath" 
                                 ErrorMessage="You must fill in at least one of the fields 'Path' or 'Web Path'.">
     </asp:customvalidator>
    <asp:Label ID="Label1" runat="server" CssClass="formtext" style="padding-left:10px; font-size:8pt;"
               Text="<i><b>Path</b> is used to locate assets. It is required for Proof Set generation and print production, and is optional for HTML production.</i>"></asp:Label>
    <br />       
    <asp:Label ID="Label2" runat="server" CssClass="formtext" style="padding-left:10px; font-size:8pt;"
               Text="<i><b>Web Path</b> is required for HTML production and is not used for print production. Without this value, assets will not be displayed.</i>"></asp:Label>
    <br />             
    <asp:Label ID="Label3" runat="server" CssClass="formtext" style="padding-left:10px; font-size:8pt;"
               Text="<i>You must also enter the Path to enable uProduce to search for assets during HTML production.</i>"></asp:Label>    
               
</asp:Panel>
<script language="javascript" type="text/javascript">
function ValidateAssetsPath(source, arguments)
{
    if ((document.getElementById('<%= WebPathTextBox.ClientID %>').value.replace(/\s*/g,"") == "") && 
        (document.getElementById('<%= PathTextBox.ClientID %>').value.replace(/\s*/g,"") == ""))
        arguments.IsValid = false;
    else
        arguments.IsValid = true;
}
</script>         
