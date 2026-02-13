<%@ page language="C#" masterpagefile="~/DashboardWithLeftDivMaster.master" autoeventwireup="true" inherits="ServerSettings_PlanPartList, App_Web_planpartlist.aspx.5677d613" stylesheettheme="Default" %>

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
    <asp:GridView ID="PlanPartGridView" runat="server" AutoGenerateColumns="False" 
                  DataSourceID="PlanPartObjectDataSource"  
                  DataKeyNames="PlanPartID" AllowSorting="true" OnSorted="PlanPartGridView_Sorted">
        <Columns>
            <asp:TemplateField SortExpression="DllName" HeaderStyle-CssClass="NameHeader">
                <HeaderTemplate>
					<asp:ImageButton id="Imagebutton1" runat="server" Height='<%# GetSortHeight("DllName") %>' Width='<%# GetSortWidth("DllName") %>' ImageAlign="bottom" ImageUrl='<%# GetSortImage("DllName") %>' CommandName="sort" CommandArgument="DllName">
					</asp:ImageButton><asp:LinkButton id="Linkbutton1" runat="server" CommandName="sort" CommandArgument="DllName">Dll Name</asp:LinkButton>
                </HeaderTemplate>                    
                <ItemTemplate> 
					<asp:CheckBox id="SelectBox" runat="server" Width="16px"></asp:CheckBox>
                    <asp:LinkButton ID="NameLinkButton" runat="server" CommandName="Open" CommandArgument='<%# Eval("PlanPartID") %>' Text='<%# Server.HtmlEncode(XMPieDashboard.Utils.GetCroppedText(Convert.ToString(Eval("DllName")))) %>' ToolTip='<%# XMPieDashboard.Utils.GetToolTipForCroppedText(Convert.ToString(Eval("DllName"))) %>' OnClick="DllNameLinkButton_Click"></asp:LinkButton>                    
                </ItemTemplate>
            </asp:TemplateField>
            <asp:TemplateField SortExpression="PlanPartID">
               <HeaderTemplate>
					<asp:ImageButton id="Imagebutton2" runat="server" Height='<%# GetSortHeight("PlanPartID") %>' Width='<%# GetSortWidth("PlanPartID") %>' ImageUrl='<%# GetSortImage("PlanPartID") %>' CommandName="sort" CommandArgument="AccountID">
					</asp:ImageButton><asp:LinkButton id="Linkbutton2" runat="server" CommandName="sort" CommandArgument="PlanPartID">ID</asp:LinkButton>
                </HeaderTemplate>            
                <ItemTemplate>
                    <asp:Label ID="Label1" runat="server" Text='<%# Eval("PlanPartID") %>'></asp:Label>
                </ItemTemplate>
            </asp:TemplateField>
            <asp:TemplateField SortExpression="FuncName">
               <HeaderTemplate>
					<asp:ImageButton id="Imagebutton5" runat="server" CommandName="sort" Height='<%# GetSortHeight("FuncName") %>' Width='<%# GetSortWidth("FuncName") %>' ImageUrl='<%# GetSortImage("FuncName") %>' CommandArgument="FuncName">
					</asp:ImageButton><asp:LinkButton id="Linkbutton5" runat="server" CommandName="sort" CommandArgument="FuncName">Function Name</asp:LinkButton>
                </HeaderTemplate>            
                <ItemTemplate>
                    <asp:Label ID="Label3" runat="server" Text='<%# Server.HtmlEncode(Convert.ToString(Eval("FuncName"))) %>'></asp:Label>
                </ItemTemplate>
            </asp:TemplateField>
            <asp:TemplateField SortExpression="Cache">
               <HeaderTemplate>
					<asp:ImageButton id="Imagebutton6" runat="server" CommandName="sort" Height='<%# GetSortHeight("Cache") %>' Width='<%# GetSortWidth("Cache") %>' ImageUrl='<%# GetSortImage("Cache") %>' CommandArgument="Cache">
					</asp:ImageButton><asp:LinkButton id="Linkbutton6" runat="server" CommandName="sort" CommandArgument="Cache">Cache</asp:LinkButton>
                </HeaderTemplate>            
                <ItemTemplate>
                    <asp:Label ID="Label4" runat="server" ToolTip='<%# XMPieDashboard.Utils.GetToolTipForCroppedText(Convert.ToString(Eval("Cache"))) %>' Text='<%# XMPieDashboard.Utils.GetCroppedText(Convert.ToString(Eval("Cache"))) %>'></asp:Label>
                </ItemTemplate>
            </asp:TemplateField>
            <asp:TemplateField SortExpression="Sync">
               <HeaderTemplate>
					<asp:ImageButton id="Imagebutton7" runat="server" CommandName="sort" Height='<%# GetSortHeight("Sync") %>' Width='<%# GetSortWidth("Sync") %>' ImageUrl='<%# GetSortImage("Sync") %>' CommandArgument="Cache">
					</asp:ImageButton><asp:LinkButton id="Linkbutton7" runat="server" CommandName="sort" CommandArgument="Sync">Sync</asp:LinkButton>
                </HeaderTemplate>            
                <ItemTemplate>
                    <asp:Label ID="Label5" runat="server" ToolTip='<%# XMPieDashboard.Utils.GetToolTipForCroppedText(Convert.ToString(Eval("Sync"))) %>' Text='<%# XMPieDashboard.Utils.GetCroppedText(Convert.ToString(Eval("Sync"))) %>'></asp:Label>
                </ItemTemplate>
            </asp:TemplateField>
            <asp:TemplateField>
                <ItemTemplate>
                    <asp:LinkButton ID="EditLinkButton" runat="server" CommandName="Edit" CommandArgument='<%# Eval("PlanPartID") %>' Text="Edit" OnClick="EditLinkButton_Click"></asp:LinkButton>
                </ItemTemplate>
            </asp:TemplateField>
        </Columns>
        <EmptyDataTemplate>
            <center><br />No Plan Parts have been defined.<br /><br />
            </center> 
        </EmptyDataTemplate>
    </asp:GridView>
    </div>    
    <asp:ObjectDataSource ID="PlanPartObjectDataSource" runat="server" SelectMethod="GetList"
        TypeName="XMPieDashboard.PlanPart" SortParameterName="SortExpression">
    </asp:ObjectDataSource>     
</asp:Content>

