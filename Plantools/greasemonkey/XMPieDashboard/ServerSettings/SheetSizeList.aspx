<%@ page language="C#" masterpagefile="~/DashboardWithLeftDivMaster.master" autoeventwireup="true" inherits="ServerSettings_SheetSizeList, App_Web_sheetsizelist.aspx.5677d613" stylesheettheme="Default" culture="auto:en-US" uiculture="auto:en-US" %>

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
    <div id="GridDiv" >
    <asp:GridView ID="SheetSizeGridView" runat="server" AutoGenerateColumns="False" DataKeyNames="SheetSizeID" 
        AllowSorting="true" OnSorted="SheetSizeGridView_Sorted" OnSorting="SheetSizeGridView_Sorting" OnRowDataBound="SheetSizeGridView_RowDataBound">
        <Columns>
             <asp:TemplateField SortExpression="Name" HeaderStyle-CssClass="NameHeader" ItemStyle-Width="50%">
                <HeaderTemplate>
					<asp:ImageButton id="NameImagebutton" runat="server" Height='<%# GetSortHeight("Name") %>' Width='<%# GetSortWidth("Name") %>' ImageAlign="bottom" ImageUrl='<%# GetSortImage("Name") %>' CommandName="sort" CommandArgument="Name">
					</asp:ImageButton><asp:LinkButton id="NameLinkbutton" runat="server" CommandName="sort" CommandArgument="Name">Name</asp:LinkButton>
                </HeaderTemplate>                    
                <ItemTemplate>
                    <asp:CheckBox id="SelectBox" runat="server" Width="16px"></asp:CheckBox>
                    <img id="imgSheetSize" src="/XmpieDashboard/images/listicons/list-configuration-file.gif" width="24" alt="" runat="server" style="vertical-align:middle"/>
                    <asp:Label ID="NameLabel" runat="server" Text='<%# Server.HtmlEncode(XMPieDashboard.Utils.GetCroppedText(Convert.ToString(Eval("Name")))) %>' ToolTip='<%# XMPieDashboard.Utils.GetToolTipForCroppedText(Convert.ToString(Eval("Name"))) %>'></asp:Label>                    
                </ItemTemplate>
            </asp:TemplateField>
            <asp:TemplateField SortExpression="SheetSizeID" ItemStyle-Width="10%">
                <HeaderTemplate>
					<asp:ImageButton id="IDImagebutton" runat="server" Height='<%# GetSortHeight("SheetSizeID") %>' Width='<%# GetSortWidth("SheetSizeID") %>' ImageAlign="bottom" ImageUrl='<%# GetSortImage("SheetSizeID") %>' CommandName="sort" CommandArgument="SheetSizeID">
					</asp:ImageButton><asp:LinkButton id="IDLinkbutton" runat="server" CommandName="sort" CommandArgument="SheetSizeID">ID</asp:LinkButton>
                </HeaderTemplate>                    
                <ItemTemplate> 
                    <asp:Label ID="IDLabel" runat="server" Text='<%# Eval("SheetSizeID") %>'></asp:Label>                    
                </ItemTemplate>
            </asp:TemplateField>
            <asp:TemplateField SortExpression="Width" ItemStyle-Width="5%">
               <HeaderTemplate>
					<asp:ImageButton id="WidthImagebutton" runat="server" Height='<%# GetSortHeight("Width") %>' Width='<%# GetSortWidth("Width") %>' ImageUrl='<%# GetSortImage("Width") %>' CommandName="sort" CommandArgument="Width">
					</asp:ImageButton><asp:LinkButton id="WidthLinkbutton" runat="server" CommandName="sort" CommandArgument="Width">Width</asp:LinkButton>
                </HeaderTemplate>            
                <ItemTemplate>
                    <asp:Label ID="WidthLabel" runat="server" Text='<%# Eval("Width") %>'></asp:Label>
                </ItemTemplate>
            </asp:TemplateField>
            <asp:TemplateField ItemStyle-Width="10%">          
                <ItemTemplate>
                    <asp:Label ID="WidthMeasurementLabel" runat="server"></asp:Label>
                </ItemTemplate>
            </asp:TemplateField>
            <asp:TemplateField SortExpression="Height" ItemStyle-Width="5%">
               <HeaderTemplate>
					<asp:ImageButton id="HeightImagebutton" runat="server" Height='<%# GetSortHeight("Height") %>' Width='<%# GetSortWidth("Height") %>' ImageUrl='<%# GetSortImage("Height") %>' CommandName="sort" CommandArgument="Height">
					</asp:ImageButton><asp:LinkButton id="HeightLinkbutton" runat="server" CommandName="sort" CommandArgument="Height">Height</asp:LinkButton>
                </HeaderTemplate>            
                <ItemTemplate>
                    <asp:Label ID="HeightLabel" runat="server" Text='<%# Eval("Height") %>'></asp:Label>
                </ItemTemplate>
            </asp:TemplateField>
            <asp:TemplateField ItemStyle-Width="10%">          
                <ItemTemplate>
                    <asp:Label ID="HeightMeasurementLabel" runat="server"></asp:Label>
                </ItemTemplate>
            </asp:TemplateField>
            <asp:TemplateField ItemStyle-Width="10%">
                <ItemTemplate>
                    <asp:LinkButton ID="EditLinkButton" runat="server" CommandName="Edit" CommandArgument='<%# Eval("SheetSizeID") %>' Text="Edit" OnClick="EditLinkButton_Click"></asp:LinkButton>
                </ItemTemplate>
            </asp:TemplateField>
        </Columns>
        <EmptyDataTemplate>
            <center><br />No Sheet Sizes have been defined.<br /><br />
            </center> 
        </EmptyDataTemplate>
    </asp:GridView>
    </div>    
</asp:Content>
