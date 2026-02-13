<%@ page language="C#" autoeventwireup="true" inherits="User_UserList, App_Web_userlist.aspx.6cc23264" masterpagefile="~/DashboardMaster.master" stylesheettheme="Default" uiculture="auto:en-US" culture="auto:en-US" %>
<%@ MasterType VirtualPath="~/DashboardMaster.master" %>
<%@ Register Src="../UIControls/ListButtons.ascx" TagName="ListButtons" TagPrefix="uc1" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="uc2" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>

<asp:content ID="ListContent" contentplaceholderid="MainContentPlaceHolder" runat="server">
    <uc2:TopBlueDiv ID="UserTopBlueDiv" runat="server" TitleText="Users" />
    <uc1:ListButtons ID="ListButtons1" runat="server" />
    <xmpie:StatusBar ID="StatusBar1" runat="server" />
    <div id="GridDiv" >
    <asp:GridView ID="UserGridView" runat="server" AutoGenerateColumns="False" 
                  DataSourceID="UserObjectDataSource" meta:resourcekey="GridView1Resource1" 
                  DataKeyNames="UserID" AllowSorting="true" OnSorted="UserGridView_Sorted" 
                  OnDataBound="UserGridView_DataBound">
        <Columns>
            <asp:TemplateField SortExpression="LoginName" HeaderStyle-CssClass="NameHeader">
                <HeaderTemplate>
					<asp:ImageButton id="Imagebutton1" runat="server" Height='<%# GetSortHeight("LoginName") %>' 
					    Width='<%# GetSortWidth("LoginName") %>' ImageAlign="bottom" 
					    ImageUrl='<%# GetSortImage("LoginName") %>' CommandName="sort" CommandArgument="LoginName">
					</asp:ImageButton><asp:LinkButton id="Linkbutton1" runat="server" CommandName="sort" CommandArgument="LoginName" meta:resourcekey="columnLoginNameHeader" Text="User Name"></asp:LinkButton>
                </HeaderTemplate>                    
                <ItemTemplate>
				    <asp:CheckBox id="SelectBox" runat="server" meta:resourcekey="SelectBoxResource1" Width="16px"></asp:CheckBox>
                    <img id="Img1" src="/XmpieDashboard/images/listicons/list-user.gif" width="24" alt="" runat="server" style="vertical-align:middle"/>
                    <asp:Label ID="NameLabel" runat="server" Text='<%# Server.HtmlEncode(Convert.ToString(Eval("LoginName"))) %>' meta:resourcekey="Label1Resource1"></asp:Label>
                </ItemTemplate>
            </asp:TemplateField>
            <asp:TemplateField SortExpression="UserID">
               <HeaderTemplate>
					<asp:ImageButton id="Imagebutton2" runat="server" Height='<%# GetSortHeight("UserID") %>' Width='<%# GetSortWidth("UserID") %>' ImageUrl='<%# GetSortImage("UserID") %>' CommandName="sort" CommandArgument="UserID" meta:resourcekey="Imagebutton2Resource1">
					</asp:ImageButton><asp:LinkButton id="Linkbutton2" runat="server" CommandName="sort" CommandArgument="UserID" meta:resourcekey="columnIDHeader">ID</asp:LinkButton>
                </HeaderTemplate>            
                <ItemTemplate>
                    <asp:Label ID="Label2" runat="server" Text='<%# Eval("UserID") %>' meta:resourcekey="Label2Resource1"></asp:Label>
                </ItemTemplate>
            </asp:TemplateField>
            <asp:TemplateField SortExpression="FirstName">
               <HeaderTemplate>
					<asp:ImageButton id="Imagebutton3" runat="server" CommandName="sort" Height='<%# GetSortHeight("FirstName") %>' Width='<%# GetSortWidth("FirstName") %>' ImageUrl='<%# GetSortImage("FirstName") %>' CommandArgument="FirstName">
					</asp:ImageButton><asp:LinkButton id="Linkbutton3" runat="server" CommandName="sort" CommandArgument="FirstName" meta:resourcekey="columnFirstNameHeader">First Name</asp:LinkButton>
                </HeaderTemplate>            
                <ItemTemplate>
                    <asp:Label ID="FirstNameLabel" runat="server" Text='<%# Server.HtmlEncode(Convert.ToString(Eval("FirstName"))) %>'></asp:Label>
                </ItemTemplate>
            </asp:TemplateField>
            <asp:TemplateField SortExpression="LastName">
               <HeaderTemplate>
					<asp:ImageButton id="Imagebutton4" runat="server" CommandName="sort" Height='<%# GetSortHeight("LastName") %>' Width='<%# GetSortWidth("LastName") %>' ImageUrl='<%# GetSortImage("LastName") %>' CommandArgument="LastName">
					</asp:ImageButton><asp:LinkButton id="Linkbutton4" runat="server" CommandName="sort" CommandArgument="LastName" meta:resourcekey="columnLastNameHeader">Last Name</asp:LinkButton>
                </HeaderTemplate>            
                <ItemTemplate>
                    <asp:Label ID="LastNameLabel" runat="server" Text='<%# Server.HtmlEncode(Convert.ToString(Eval("LastName"))) %>'></asp:Label>
                </ItemTemplate>
            </asp:TemplateField>
            <asp:TemplateField SortExpression="Email">
               <HeaderTemplate>
					<asp:ImageButton id="Imagebutton5" runat="server" CommandName="sort" Height='<%# GetSortHeight("Email") %>' Width='<%# GetSortWidth("Email") %>' ImageUrl='<%# GetSortImage("Email") %>' CommandArgument="Email">
					</asp:ImageButton><asp:LinkButton id="Linkbutton5" runat="server" CommandName="sort" CommandArgument="Email" meta:resourcekey="columnEmailHeader" Text="Email"></asp:LinkButton>
                </HeaderTemplate>            
                <ItemTemplate>
                    <asp:Label ID="EmailLabel" runat="server" Text='<%# Server.HtmlEncode(Convert.ToString(Eval("Email"))) %>'></asp:Label>
                </ItemTemplate>
            </asp:TemplateField>
           <asp:TemplateField>
                <ItemTemplate>
                    <asp:LinkButton ID="EditLinkButton" runat="server" CommandName="Edit" CommandArgument='<%# Eval("UserID") %>' Text="Edit" OnClick="EditLinkButton_Click"></asp:LinkButton>
                </ItemTemplate>
            </asp:TemplateField>            
        </Columns>
        <EmptyDataTemplate>
            <center><br />No users exist.<br /><br />
            Click New to create a new user 
             </center>
        </EmptyDataTemplate>
    </asp:GridView>
    </div>
    <asp:ObjectDataSource ID="UserObjectDataSource" runat="server" SelectMethod="GetList"
        TypeName="XMPieDashboard.User" SortParameterName="SortExpression">
    </asp:ObjectDataSource>

<div id="UserDeleteMessageDiv" class="DestroyDialogPanel UserChangeMessage">
    <iframe id="iframeUserDeleteMessage" frameborder='0' width="100%" height="100%" scrolling="auto" style="display:none;"></iframe>
</div>
<asp:Button ID="btnDeleteUser" runat="server" CssClass="btnDeleteUser" OnClick="btnDeleteUser_Clicked" style="display:none;" />

<script type="text/javascript" language="javascript">
$(document).ready(function () 
{
    var url = "/XMPieDashboard/Dialogs/UserChangeMessage.aspx?MessageType=1&Random=" + (Math.random() * 312321);
    $('#iframeUserDeleteMessage').attr('src', url);

    $(".DeleteButton").click(function () 
    {
        //open warning message when deleting user 
        OpenDeleteUserMessageDialog();
        return false;
    });
});

function DeleteUser()
{
    __doPostBack("<%= btnDeleteUser.UniqueID %>", "");
}

function OpenDeleteUserMessageDialog() 
{
    var $iframe = $('#iframeUserDeleteMessage');
    $iframe.attr('style', 'display:block;');
    var dialogTitle = "Deleting a user";

    $("#UserDeleteMessageDiv").dialog(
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
