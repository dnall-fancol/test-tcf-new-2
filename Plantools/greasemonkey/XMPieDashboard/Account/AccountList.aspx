<%@ page language="C#" autoeventwireup="true" inherits="Account_AccountList, App_Web_accountlist.aspx.dae9cef9" masterpagefile="~/DashboardMaster.master" stylesheettheme="Default" culture="auto:en-US" uiculture="auto:en-US" %>

<%@ MasterType VirtualPath="~/DashboardMaster.master" %>
<%@ Register Src="../UIControls/ListButtons.ascx" TagName="ListButtons" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>

<asp:content ID="ListContent" contentplaceholderid="MainContentPlaceHolder" runat="server">
    <xmpie:TopBlueDiv ID="TopBlueDiv1" runat="server"/>
    <xmpie:ListButtons ID="ListButtons1" runat="server" />
    <xmpie:StatusBar ID="StatusBar1" runat="server" />
    <div id="GridDiv" class="defaultGridDiv" >
    <asp:GridView ID="AccountGridView" runat="server" AutoGenerateColumns="False" 
                  DataSourceID="AccountObjectDataSource" meta:resourcekey="GridView1Resource1" 
                  DataKeyNames="AccountID" AllowSorting="true" OnSorted="AccountGridView_Sorted" OnDataBound="AccountGridView_DataBound">
        <Columns>
            <asp:TemplateField SortExpression="Name" HeaderStyle-CssClass="NameHeader">
                <HeaderTemplate>
					<asp:ImageButton id="Imagebutton1" runat="server" Height='<%# GetSortHeight("Name") %>' Width='<%# GetSortWidth("Name") %>' ImageAlign="bottom" ImageUrl='<%# GetSortImage("Name") %>' CommandName="sort" CommandArgument="Name" meta:resourcekey="Imagebutton1Resource1">
					</asp:ImageButton><asp:LinkButton id="Linkbutton1" runat="server" CommandName="sort" CommandArgument="Name" meta:resourcekey="columnNameHeader">Name</asp:LinkButton>
                </HeaderTemplate>                    
                <ItemTemplate>
					<asp:CheckBox id="SelectBox" runat="server" meta:resourcekey="SelectBoxResource1" ></asp:CheckBox>
                    <img id="Img1" src="/XmpieDashboard/images/listicons/list-account.gif" width="15" height="13" alt="" runat="server" style="vertical-align:middle"/>
                    <asp:LinkButton ID="NameLinkButton" runat="server" CommandName="Open" CommandArgument='<%# Eval("AccountID") %>' Text='<%# Server.HtmlEncode(XMPieDashboard.Utils.GetCroppedText(Convert.ToString(Eval("Name")))) %>' ToolTip='<%# XMPieDashboard.Utils.GetToolTipForCroppedText(Convert.ToString(Eval("Name"))) %>' OnClick="NameLinkButton_Click"></asp:LinkButton>                    
                </ItemTemplate>
            </asp:TemplateField>
            <asp:TemplateField SortExpression="AccountID">
               <HeaderTemplate>
					<asp:ImageButton id="Imagebutton2" runat="server" Height='<%# GetSortHeight("AccountID") %>' Width='<%# GetSortWidth("AccountID") %>' ImageUrl='<%# GetSortImage("AccountID") %>' CommandName="sort" CommandArgument="AccountID" meta:resourcekey="Imagebutton2Resource1">
					</asp:ImageButton><asp:LinkButton id="Linkbutton2" runat="server" CommandName="sort" CommandArgument="AccountID" meta:resourcekey="columnIDHeader">ID</asp:LinkButton>
                </HeaderTemplate>            
                <ItemTemplate>
                    <asp:Label ID="Label2" runat="server" Text='<%# Eval("AccountID") %>' meta:resourcekey="Label2Resource1"></asp:Label>
                </ItemTemplate>
            </asp:TemplateField>
            <asp:TemplateField SortExpression="ModifiedDate">
                <HeaderTemplate>
					<asp:ImageButton id="Imagebutton4" runat="server" CommandName="sort" CommandArgument="ModifiedDate" Height='<%# GetSortHeight("ModifiedDate") %>' Width='<%# GetSortWidth("ModifiedDate") %>' ImageUrl='<%# GetSortImage("ModifiedDate") %>' meta:resourcekey="Imagebutton4Resource1">
					</asp:ImageButton><asp:LinkButton id="Linkbutton4" runat="server" CommandName="sort" CommandArgument="ModifiedDate" meta:resourcekey="columnModifiedHeader">Modified</asp:LinkButton>
                </HeaderTemplate>            
                <ItemTemplate>
                    <asp:Label ID="Label4" runat="server" Text='<%# Eval("ModifiedDate") %>' meta:resourcekey="Label4Resource1"></asp:Label>
                </ItemTemplate>
            </asp:TemplateField>
            <asp:TemplateField SortExpression="ModifiedByName">
               <HeaderTemplate>
					<asp:ImageButton id="Imagebutton5" runat="server" CommandName="sort" Height='<%# GetSortHeight("ModifiedByName") %>' Width='<%# GetSortWidth("ModifiedByName") %>' ImageUrl='<%# GetSortImage("ModifiedByName") %>' CommandArgument="ModifiedByName" meta:resourcekey="Imagebutton5Resource1">
					</asp:ImageButton><asp:LinkButton id="Linkbutton5" runat="server" CommandName="sort" CommandArgument="ModifiedByName" meta:resourcekey="columnModifiedByHeader">Modified By</asp:LinkButton>
                </HeaderTemplate>            
                <ItemTemplate>
                    <asp:Label ID="Label5" runat="server" Text='<%# Server.HtmlEncode(Convert.ToString(Eval("ModifiedByName"))) %>'
                        meta:resourcekey="Label5Resource1"></asp:Label>
                </ItemTemplate>
            </asp:TemplateField>
            <asp:TemplateField SortExpression="Description">
               <HeaderTemplate>
					<asp:ImageButton id="Imagebutton6" runat="server" CommandName="sort" Height='<%# GetSortHeight("Description") %>' Width='<%# GetSortWidth("Description") %>' ImageUrl='<%# GetSortImage("Description") %>' CommandArgument="Description" meta:resourcekey="Imagebutton6Resource1">
					</asp:ImageButton><asp:LinkButton id="Linkbutton6" runat="server" CommandName="sort" CommandArgument="Description" meta:resourcekey="columnDescriptionHeader">Description</asp:LinkButton>
                </HeaderTemplate>            
                <ItemTemplate>
                    <asp:Label ID="Label6" runat="server" ToolTip='<%# XMPieDashboard.Utils.GetToolTipForCroppedText(Convert.ToString(Eval("Description"))) %>' Text='<%# XMPieDashboard.Utils.GetCroppedText(Convert.ToString(Eval("Description"))) %>' meta:resourcekey="Label6Resource1"></asp:Label>
                </ItemTemplate>
            </asp:TemplateField>
            <asp:TemplateField>
                <ItemTemplate>
                    <asp:LinkButton ID="EditLinkButton" runat="server" CommandName="Edit" CommandArgument='<%# Eval("AccountID") %>' Text="Edit" OnClick="EditLinkButton_Click"></asp:LinkButton>
                </ItemTemplate>
            </asp:TemplateField>
        </Columns>
        <EmptyDataTemplate>
            <center><br />No accounts have been defined.<br /><br />
            Click <i>New</i> to create a new account.
            </center> 
        </EmptyDataTemplate>
    </asp:GridView>
    </div>    
    <asp:ObjectDataSource ID="AccountObjectDataSource" runat="server" SelectMethod="GetList"
        TypeName="XMPieDashboard.Account" SortParameterName="SortExpression">
        <SelectParameters>
            <asp:SessionParameter Name="inUserID" SessionField="UserID" Type="string" />
        </SelectParameters>
    </asp:ObjectDataSource>

	<script type="text/javascript" src="<%=GetCheckMessagesURL() %>" id="uProduceMessagesScript" defer="defer"></script>
</asp:content>