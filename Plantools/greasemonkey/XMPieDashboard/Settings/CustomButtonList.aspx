<%@ page language="C#" autoeventwireup="true" inherits="Settings_CustomButtonList, App_Web_custombuttonlist.aspx.f634c32f" masterpagefile="~/DashboardWithLeftDivMaster.master" stylesheettheme="Default" culture="auto:en-US" uiculture="auto:en-US" %>
<%@ MasterType VirtualPath="~/DashboardWithLeftDivMaster.master" %>

<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="uc2" %>
<%@ Register Src="../ServerSettings/ServerSettingsComponents.ascx" TagName="ServerSettingsComponents" TagPrefix="xmpie" %>
<%@ Register Src="../Settings/SettingsComponents.ascx" TagName="SettingsComponents" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/ListButtons.ascx" TagName="ListButtons" TagPrefix="uc1" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>

<asp:content ID="Content1" contentplaceholderid="LeftContentPlaceHolder" runat="server">
    <xmpie:SettingsComponents id="SettingsComponentList" runat="server" Visible="false">
    </xmpie:SettingsComponents>
    <xmpie:ServerSettingsComponents id="ServerSettingsComponentsList" runat="server" Visible="false">
    </xmpie:ServerSettingsComponents>
</asp:content>
<asp:content ID="ListContent" contentplaceholderid="RightContentPlaceHolder" runat="server">
    <uc2:TopBlueDiv ID="CustomButtonTopBlueDiv" runat="server" TitleText="Custom Buttons" />
    <uc1:ListButtons ID="ListButtons1" runat="server" />
    <xmpie:StatusBar ID="StatusBar1" runat="server" />

    <div id="GridDiv" >
        <asp:GridView ID="CustomButtonGridView" runat="server" AutoGenerateColumns="False" 
                      DataKeyNames="SettingID" DataSourceID="CustomButtonObjectDataSource" 
                      meta:resourcekey="GridViewDocListResource1" AllowSorting="true"
                      OnRowCommand="CustomButtonGridView_RowCommand" OnSorted="CustomButtonGridView_Sorted">
            <Columns>
                <asp:TemplateField SortExpression="Name" HeaderStyle-CssClass="NameHeader">
                    <HeaderTemplate>
					    <asp:ImageButton id="Imagebutton1" runat="server" Height='<%# GetSortHeight("Name") %>' Width='<%# GetSortWidth("Name") %>' ImageAlign="bottom" ImageUrl='<%# GetSortImage("Name") %>' CommandName="sort" CommandArgument="Name" meta:resourcekey="Imagebutton1Resource1">
					    </asp:ImageButton><asp:LinkButton id="Linkbutton1" runat="server" CommandName="sort" CommandArgument="Name" meta:resourcekey="columnNameHeader">Name</asp:LinkButton>
                    </HeaderTemplate>                    
                    <ItemTemplate>
                        <img id="Img1" src="/XmpieDashboard/images/listicons/custom-button.png" width="24" alt="" runat="server" style="vertical-align:middle"/>
                        <asp:Label ID="NameLabel" runat="server" Text='<%# Eval("Name") %>' meta:resourcekey="Label1Resource1"></asp:Label>
                    </ItemTemplate>
                </asp:TemplateField>
                <asp:TemplateField SortExpression="SettingID">
                   <HeaderTemplate>
					    <asp:ImageButton id="Imagebutton2" runat="server" Height='<%# GetSortHeight("SettingID") %>' Width='<%# GetSortWidth("SettingID") %>' ImageUrl='<%# GetSortImage("SettingID") %>' CommandName="sort" CommandArgument="SettingID" meta:resourcekey="Imagebutton2Resource1">
					    </asp:ImageButton><asp:LinkButton id="Linkbutton2" runat="server" CommandName="sort" CommandArgument="SettingID" meta:resourcekey="columnIDHeader">ID</asp:LinkButton>
                    </HeaderTemplate>            
                    <ItemTemplate>
                        <asp:Label ID="Label4" runat="server" Text='<%# Eval("SettingID") %>' meta:resourcekey="Label4Resource1"></asp:Label>
                    </ItemTemplate>
                </asp:TemplateField>
                <asp:TemplateField SortExpression="SubType" meta:resourcekey="TemplateFieldResource4">
                    <HeaderTemplate>
						<asp:ImageButton id="Imagebutton5" runat="server" CommandName="sort" CommandArgument="SubType" Height='<%# GetSortHeight("SubType") %>' Width='<%# GetSortWidth("SubType") %>' ImageUrl='<%# GetSortImage("SubType") %>' meta:resourcekey="Imagebutton5Resource1">
						</asp:ImageButton><asp:LinkButton id="Linkbutton3" runat="server" CommandName="sort" CommandArgument="SubType" meta:resourcekey="Linkbutton3Resource1">Type</asp:LinkButton>
                    </HeaderTemplate>
                    <ItemTemplate>
                        <asp:Label ID="Label1" runat="server" Text='<%# Eval("SubType") %>' meta:resourcekey="Label1Resource1"></asp:Label>
                    </ItemTemplate>
                </asp:TemplateField>
                <asp:TemplateField SortExpression="Destination" meta:resourcekey="TemplateFieldResource5">
                    <HeaderTemplate>
						<asp:ImageButton id="Imagebutton3" runat="server" CommandName="sort" CommandArgument="Destination" Height='<%# GetSortHeight("Destination") %>' Width='<%# GetSortWidth("Destination") %>' ImageUrl='<%# GetSortImage("Destination") %>' meta:resourcekey="Imagebutton3Resource1">
						</asp:ImageButton><asp:LinkButton id="Linkbutton4" runat="server" CommandName="sort" CommandArgument="Destination" meta:resourcekey="Linkbutton4Resource1">Value</asp:LinkButton>
                    </HeaderTemplate>                    
                    <ItemTemplate>
                        <asp:Label ID="Label5" runat="server" Text='<%# Eval("Destination") %>' meta:resourcekey="Label5Resource1"></asp:Label>
                    </ItemTemplate>
                </asp:TemplateField>
                <asp:TemplateField  SortExpression="Passive">
                    <HeaderTemplate>
						<asp:ImageButton id="Imagebutton7" runat="server" CommandName="sort" CommandArgument="Passive" Height='<%# GetSortHeight("Passive") %>' Width='<%# GetSortWidth("Passive") %>' ImageUrl='<%# GetSortImage("Passive") %>'>
						</asp:ImageButton><asp:LinkButton id="Linkbutton7" runat="server" CommandName="sort" CommandArgument="Passive" Text="Enable"></asp:LinkButton>
                    </HeaderTemplate>                    
                    <ItemTemplate>
                        <img id="EnableImage"  src='<%#  GetEnableImage(Convert.ToBoolean(Eval("Passive"))) %>' Width="16" Height="16" alt="" runat="server" style="vertical-align:middle;text-align:center;"/>                    
                    </ItemTemplate>
                </asp:TemplateField>
                <asp:ButtonField Text="Edit" CommandName="Select" meta:resourcekey="EditButtonFieldResource"></asp:ButtonField>                
            </Columns>
        </asp:GridView>
    </div>        
    <asp:ObjectDataSource ID="CustomButtonObjectDataSource" runat="server" SelectMethod="GetList"
        TypeName="XMPieDashboard.CustomButton" SortParameterName="SortExpression">
    </asp:ObjectDataSource>
</asp:content>
