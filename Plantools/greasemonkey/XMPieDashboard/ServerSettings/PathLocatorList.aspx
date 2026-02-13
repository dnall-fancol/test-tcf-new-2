<%@ page language="C#" masterpagefile="~/DashboardWithLeftDivMaster.master" autoeventwireup="true" inherits="ServerSettings_PathLocatorList, App_Web_pathlocatorlist.aspx.5677d613" stylesheettheme="Default" %>

<%@ MasterType VirtualPath="~/DashboardWithLeftDivMaster.master" %>
 
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>
<%@ Register Src="../ServerSettings/ServerSettingsComponents.ascx" TagName="ServerSettingsComponents" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/ListButtons.ascx" TagName="ListButtons" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/ValidationSum.ascx" TagName="ValidationSum" TagPrefix="xmpie" %>
 
<asp:Content ID="Content1" ContentPlaceHolderID="LeftContentPlaceHolder" Runat="Server">
    <xmpie:ServerSettingsComponents id="ServerSettingsComponentsList" runat="server">
    </xmpie:ServerSettingsComponents>
</asp:Content>

<asp:Content ID="Content2" ContentPlaceHolderID="RightContentplaceholder" Runat="Server">
    <xmpie:TopBlueDiv ID="TopBlueDiv1" runat="server" />
    <xmpie:ListButtons ID="ListButtons1" runat="server" />
    <xmpie:ValidationSum ID="ValidationSum1" runat="server" />    
    <xmpie:StatusBar ID="StatusBar1" runat="server" />
    <div id="GridDiv" style="height:100%;overflow:auto;">
    <asp:GridView ID="PathLocatorGridView" runat="server" AutoGenerateColumns="False" 
                  DataSourceID="PathLocatorObjectDataSource"  
                  DataKeyNames="Name" AllowSorting="true" OnSorted="PathLocatorGridView_Sorted">
        <Columns>
            <asp:TemplateField SortExpression="Name" HeaderStyle-CssClass="NameHeader">
                <HeaderTemplate>
					<asp:ImageButton id="Imagebutton1" runat="server" Height='<%# GetSortHeight("Name") %>' Width='<%# GetSortWidth("Name") %>' ImageAlign="bottom" ImageUrl='<%# GetSortImage("Name") %>' CommandName="sort" CommandArgument="Name">
					</asp:ImageButton><asp:LinkButton id="Linkbutton1" runat="server" CommandName="sort" CommandArgument="Name">Name</asp:LinkButton>
                </HeaderTemplate>                    
                <ItemTemplate> 
                    <asp:Label ID="NameLabel" style="padding-left:15px;" runat="server" Text='<%# Server.HtmlEncode(XMPieDashboard.Utils.GetCroppedText(Convert.ToString(Eval("Name")))) %>' ToolTip='<%# XMPieDashboard.Utils.GetToolTipForCroppedText(Convert.ToString(Eval("Name"))) %>'></asp:Label>                    
                </ItemTemplate>
            </asp:TemplateField>
            <asp:TemplateField SortExpression="Value">
               <HeaderTemplate>
					<asp:ImageButton id="Imagebutton2" runat="server" Height='<%# GetSortHeight("Value") %>' Width='<%# GetSortWidth("Value") %>' ImageUrl='<%# GetSortImage("Value") %>' CommandName="sort" CommandArgument="Value">
					</asp:ImageButton><asp:LinkButton id="Linkbutton2" runat="server" CommandName="sort" CommandArgument="Value">Value</asp:LinkButton>
                </HeaderTemplate>            
                <ItemTemplate>
                    <asp:Label ID="Label1" runat="server" Text='<%# Eval("Value") %>'></asp:Label>
                </ItemTemplate>
            </asp:TemplateField>
            <asp:TemplateField>
                <ItemTemplate>
                    <asp:LinkButton ID="EditLinkButton" runat="server" CommandName="Edit" CommandArgument='<%# Eval("Name") %>' Text="Edit" OnClick="EditLinkButton_Click"></asp:LinkButton>
                </ItemTemplate>
            </asp:TemplateField>
        </Columns>
        <EmptyDataTemplate>
            <center><br />No Path Locators have been defined.<br /><br />
            </center> 
        </EmptyDataTemplate>
    </asp:GridView>
    </div>    
    <asp:ObjectDataSource ID="PathLocatorObjectDataSource" runat="server" SelectMethod="GetList"
        TypeName="XMPieDashboard.PathLocator" SortParameterName="SortExpression">
    </asp:ObjectDataSource>
</asp:Content>

