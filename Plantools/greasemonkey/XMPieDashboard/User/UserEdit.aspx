<%@ page language="C#" autoeventwireup="true" inherits="User_UserEdit, App_Web_useredit.aspx.6cc23264" masterpagefile="~/DashboardMaster.master" stylesheettheme="Default" culture="auto:en-US" uiculture="auto:en-US" %>
<%@ MasterType VirtualPath="~/DashboardMaster.master" %>

<%@ Register Src="../UIControls/EditButtons.ascx" TagName="EditButtons" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/ValidationSum.ascx" TagName="ValidationSum" TagPrefix="xmpie" %>

<asp:content ID="ListContent" contentplaceholderid="MainContentPlaceHolder" runat="server">
    <xmpie:TopBlueDiv ID="UserTopBlueDiv" runat="server"/>
    <xmpie:EditButtons ID="EditButtons1" runat="server" />
    <div id="GridDiv" class="paddingLeft_5">
    <xmpie:StatusBar ID="StatusBar1" runat="server" />
    <xmpie:ValidationSum ID="ValidationSum1" runat="server" />
    <table border="0" cellspacing="0" cellpadding="0">
    	<tr>
	        <td valign="top">
             <table border="0" cellspacing="2" >
			    <tr class="listHeader">
			        <td colspan="2">
			            <asp:Label ID="LoginInformationLabel" runat="server" CssClass="listHeader" Text="Login Information:"></asp:Label>
    	            </td>
			    </tr>      
		        <tr class="form-text">
		            <td>
		  	            <asp:Label ID="LoginNameLabel" runat="server" CssClass="form-prompt" Text="Login Name:"></asp:Label><font color="red">*</font>
		  	        </td>
		  	        <td>
                        <asp:TextBox ID="LoginNameTextBox" class="LoginNameTextBox" Width="154px" runat="server" MaxLength="30"></asp:TextBox>
                        <asp:RequiredFieldValidator ControlToValidate="LoginNameTextBox" ErrorMessage="Login Name must be entered."
                            ID="LoginNameRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                        </asp:RequiredFieldValidator>
          	        </td>
			    </tr>	
		        <tr>
		            <td>
		  	            <asp:Label ID="PasswordLabel" runat="server" CssClass="form-prompt" Text="Password:"></asp:Label><font color="red">*</font>
		  	        </td>
		  	        <td>
                        <asp:TextBox ID="PasswordTextBox" class="PasswordTextBox" runat="server" Width="154px" TextMode="Password" MaxLength="20"></asp:TextBox>
                        <asp:RequiredFieldValidator ControlToValidate="PasswordTextBox" ErrorMessage="Password must be entered."
                            ID="PasswordRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                        </asp:RequiredFieldValidator>
                        
          	        </td>
			    </tr>
		        <tr>
		            <td>
		  	            <asp:Label ID="ConfirmPasswordLabel" runat="server" CssClass="form-prompt" Text="Confirm Password:"></asp:Label><font color="red">*</font>
		  	        </td>
		  	        <td>
                        <asp:TextBox ID="ConfirmPasswordTextBox" runat="server" Width="154px" TextMode="Password"></asp:TextBox>
                        <asp:RequiredFieldValidator ControlToValidate="ConfirmPasswordTextBox" ErrorMessage="Confirm Password must be entered."
                            ID="ConfirmPasswordRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                        </asp:RequiredFieldValidator>
          	        </td>
			    </tr>					    			  			    		           
			    <tr style="height:24px">
			        <td>&nbsp</td>
			    </tr>
			    <tr>
			        <td colspan="2">
			            <asp:Label ID="UserPreferencesLabel" runat="server" CssClass="listHeader" Text="User Preferences:"></asp:Label>
			        </td>
			    </tr>
		        <tr id="ProofINDDQueueTR" runat="server" visible="false">
		            <td>
		  	            <asp:Label ID="ProofINDDQueueLabel" runat="server" CssClass="form-prompt" Text="Proof print-documents on:"></asp:Label>
		  	        </td>
		  	        <td>
                          <asp:DropDownList ID="ProofINDDQueueDropDownList" runat="server" CssClass="formtext"></asp:DropDownList>
		  	        </td>
			    </tr>
			    <tr id="QueueSeparatorTR" runat="server" visible="false">
			        <td>&nbsp</td>
			    </tr>
		        <tr>
		            <td>
		  	            <asp:Label ID="LanguageLabel" runat="server" CssClass="form-prompt" Text="Language:"></asp:Label>
		  	        </td>
		  	        <td>
                          <asp:DropDownList ID="LanguageDropDownList" runat="server" CssClass="formtext">
                            <asp:ListItem Value="1" Text="English"></asp:ListItem> 
                            <asp:ListItem Value="3" Text="Japanese"></asp:ListItem> 
                          </asp:DropDownList>
		  	        </td>
			    </tr>
		        <tr id="SharedAccountsTR" runat="server" >
		            <td valign="top">
		  	            <asp:Label ID="ShareAccountsLabel" runat="server" CssClass="form-prompt" Text="Can View Accounts:"></asp:Label>
		  	        </td>
		  	        <td align="left">
                        <asp:CheckBoxList ID="AccountsCheckBoxList" runat="server"></asp:CheckBoxList>
                        <asp:Label id="NoAccountLabel" runat="server" CssClass="formtext" visible="false"
                                   Text="<i>No accounts are defined for this customer.</i>"></asp:Label>
			        </td>
                </tr>
             </table>	        
	        </td>
    		 <td valign="top">
            <asp:DetailsView ID="UserDetailsView" runat="server" AutoGenerateRows="False" 
                             DataSourceID="UserObjectDataSource" DataKeyNames="UserID"
                             HeaderText="User Information:" HeaderStyle-CssClass="listHeader" >
                <Fields>
                    <asp:TemplateField HeaderText="First Name:&lt;font color=&quot;red&quot;&gt;*&lt;/font&gt;">
                        <EditItemTemplate>
                            <asp:TextBox ID="FirstName" runat="server" Text='<%# Bind("FirstName") %>'></asp:TextBox>
                            <asp:RequiredFieldValidator ControlToValidate="FirstName" ErrorMessage="First Name must be entered."
                                ID="FirstNameRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                            </asp:RequiredFieldValidator>
                        </EditItemTemplate>
                        <InsertItemTemplate>
                            <asp:TextBox ID="FirstName" runat="server" Text='<%# Bind("FirstName") %>'></asp:TextBox>
                            <asp:RequiredFieldValidator ControlToValidate="FirstName" ErrorMessage="First Name must be entered."
                                ID="FirstNameRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                            </asp:RequiredFieldValidator>
                        </InsertItemTemplate>
                    </asp:TemplateField>
                    <asp:TemplateField HeaderText="Last Name:&lt;font color=&quot;red&quot;&gt;*&lt;/font&gt;">
                        <EditItemTemplate>
                            <asp:TextBox ID="LastName" runat="server" Text='<%# Bind("LastName") %>'></asp:TextBox>
                            <asp:RequiredFieldValidator ControlToValidate="LastName" ErrorMessage="Last Name must be entered."
                                ID="LastNameRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                            </asp:RequiredFieldValidator>
                        </EditItemTemplate>
                        <InsertItemTemplate>
                            <asp:TextBox ID="LastName" runat="server" Text='<%# Bind("LastName") %>'></asp:TextBox>
                            <asp:RequiredFieldValidator ControlToValidate="LastName" ErrorMessage="Last Name must be entered."
                                ID="LastNameRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                            </asp:RequiredFieldValidator>
                        </InsertItemTemplate>
                    </asp:TemplateField>
                    <asp:TemplateField HeaderText="Email:&lt;font color=&quot;red&quot;&gt;*&lt;/font&gt;">
                        <EditItemTemplate>
                            <asp:TextBox ID="Email" runat="server" Text='<%# Bind("Email") %>'></asp:TextBox>
                            <asp:RequiredFieldValidator ControlToValidate="Email" ErrorMessage="Email must be entered."
                                ID="EmailRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                            </asp:RequiredFieldValidator>
                            <asp:RegularExpressionValidator ID="RegularExpressionValidator1" runat="server" 
                                ErrorMessage="Please enter a valid Email." ControlToValidate="Email" Display="None"
                                SetFocusOnError="true" ValidationExpression="\w+([-+.']\w+)*@\w+([-.]\w+)*\.\w+([-.]\w+)*">
                            </asp:RegularExpressionValidator>
                        </EditItemTemplate>
                        <InsertItemTemplate>
                            <asp:TextBox ID="Email" runat="server" Text='<%# Bind("Email") %>'></asp:TextBox>
                            <asp:RequiredFieldValidator ControlToValidate="Email" ErrorMessage="Email must be entered."
                                ID="EmailRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                            </asp:RequiredFieldValidator>
                            <asp:RegularExpressionValidator ID="RegularExpressionValidator1" runat="server" 
                                ErrorMessage="Please enter a valid Email." ControlToValidate="Email" Display="None"
                                SetFocusOnError="true" ValidationExpression="\w+([-+.']\w+)*@\w+([-.]\w+)*\.\w+([-.]\w+)*">
                            </asp:RegularExpressionValidator>
                        </InsertItemTemplate>
                    </asp:TemplateField>
                    <asp:TemplateField HeaderText="Address:">
                        <EditItemTemplate>
                            <asp:TextBox ID="Address" runat="server" Text='<%# Bind("Address") %>'></asp:TextBox>
                        </EditItemTemplate>
                        <InsertItemTemplate>
                            <asp:TextBox ID="Address" runat="server" Text='<%# Bind("Address") %>'></asp:TextBox>
                        </InsertItemTemplate>
                    </asp:TemplateField>
                    <asp:TemplateField HeaderText="City:">
                        <EditItemTemplate>
                            <asp:TextBox ID="City" runat="server" Text='<%# Bind("City") %>'></asp:TextBox>
                        </EditItemTemplate>
                        <InsertItemTemplate>
                            <asp:TextBox ID="City" runat="server" Text='<%# Bind("City") %>'></asp:TextBox>
                        </InsertItemTemplate>
                    </asp:TemplateField>
                    <asp:TemplateField HeaderText="State:">
                        <EditItemTemplate>
                            <asp:TextBox ID="State" runat="server" Text='<%# Bind("State") %>'></asp:TextBox>
                        </EditItemTemplate>
                        <InsertItemTemplate>
                            <asp:TextBox ID="State" runat="server" Text='<%# Bind("State") %>'></asp:TextBox>
                        </InsertItemTemplate>
                    </asp:TemplateField>
                   <asp:TemplateField HeaderText="Country:">
                        <EditItemTemplate>
                            <asp:TextBox ID="Country" runat="server" Text='<%# Bind("Country") %>'></asp:TextBox>
                        </EditItemTemplate>
                        <InsertItemTemplate>
                            <asp:TextBox ID="Country" runat="server" Text='<%# Bind("Country") %>'></asp:TextBox>
                        </InsertItemTemplate>
                    </asp:TemplateField>            
                   <asp:TemplateField HeaderText="Zip Code:">
                        <EditItemTemplate>
                            <asp:TextBox ID="ZipCode" runat="server" Text='<%# Bind("ZipCode") %>'></asp:TextBox>
                        </EditItemTemplate>
                        <InsertItemTemplate>
                            <asp:TextBox ID="ZipCode" runat="server" Text='<%# Bind("ZipCode") %>'></asp:TextBox>
                        </InsertItemTemplate>
                    </asp:TemplateField>    
                   <asp:TemplateField HeaderText="Phone Number:">
                        <EditItemTemplate>
                            <asp:TextBox ID="PhoneNumber" runat="server" Text='<%# Bind("PhoneNumber") %>'></asp:TextBox>
                        </EditItemTemplate>
                        <InsertItemTemplate>
                            <asp:TextBox ID="PhoneNumber" runat="server" Text='<%# Bind("PhoneNumber") %>'></asp:TextBox>
                        </InsertItemTemplate>
                    </asp:TemplateField>                         
                </Fields>
            </asp:DetailsView>
            </td>
         </tr>
       </table>
    </div>
    <asp:ObjectDataSource ID="UserObjectDataSource" runat="server" SelectMethod="Get"
                          TypeName="XMPieDashboard.User" InsertMethod="Create" UpdateMethod="Update"
                          OnSelected="UserObjectDataSource_Selected" OnInserted="UserObjectDataSource_Inserted">
        <SelectParameters>
            <asp:QueryStringParameter Name="inUserID" QueryStringField="UserID" Type="string" />
        </SelectParameters>
        <UpdateParameters>
            <asp:ControlParameter ControlID="LanguageDropDownList" Name="Language" Type="string" />
            <asp:ControlParameter ControlID="PasswordTextBox" Name="Password" Type="string" />
            <asp:ControlParameter ControlID="LoginNameTextBox" Name="LoginName" Type="string" />
        </UpdateParameters>
        <InsertParameters>
            <asp:ControlParameter ControlID="LanguageDropDownList" Name="Language" Type="string" />
            <asp:ControlParameter ControlID="PasswordTextBox" Name="Password" Type="string" />
            <asp:ControlParameter ControlID="LoginNameTextBox" Name="LoginName" Type="string" />
        </InsertParameters>
     </asp:ObjectDataSource>

<div id="UserChangeMessageDiv" class="DestroyDialogPanel UserChangeMessage">
    <iframe id="iframeUserChangeMessage" frameborder='0' width="100%" height="100%" scrolling="auto" style="display:none;"></iframe>
</div>
<asp:Button ID="btnChangeUser" runat="server" CssClass="btnChangeUser" OnClick="btnChangeUser_Clicked" style="display:none;" />

<input type="hidden" id="hfEditUser" class="hfEditUser" value="0" runat="server" />
<input type="hidden" id="hfOldUsername" class="hfOldUsername" runat="server" />
<input type="hidden" id="hfOldPassword" class="hfOldPassword" runat="server" />

<script type="text/javascript" language="javascript">
$(document).ready(function () 
{
    var url = "/XMPieDashboard/Dialogs/UserChangeMessage.aspx?MessageType=2&Random=" + (Math.random() * 312321);
    $('#iframeUserChangeMessage').attr('src', url);

    $(".SubmitButton").click(function () 
    {
        var isNewUser = $(".hfEditUser").val();
        var oldUsername = $(".hfOldUsername").val();
        var oldPassword = $(".hfOldPassword").val();
        var newUsername = $.trim($(".LoginNameTextBox").val());
        var newPassword = $.trim($(".PasswordTextBox").val());
        
        //open warning message when changing user credentials
        if (isNewUser === '1' && (oldUsername !== newUsername || oldPassword !== newPassword)) 
        {
            OpenUserChangeMessageDialog();
            return false;
        }
    });
});

function ChangeUser()
{
    __doPostBack("<%= btnChangeUser.UniqueID %>", "");
}

function OpenUserChangeMessageDialog() 
{
    var $iframe = $('#iframeUserChangeMessage');
    $iframe.attr('style', 'display:block;');
    var dialogTitle = "Changing user credentials";

    $("#UserChangeMessageDiv").dialog(
    {
        autoOpen: true,
        modal: true,
        title: dialogTitle,
        height: 250,
        width: 550,
        position: 'center',
        draggable: true,
        close: function () {
            $iframe.attr('style', 'display:none;');
        }
    });
}
</script>
</asp:content>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                          