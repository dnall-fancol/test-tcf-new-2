<%@ page language="C#" autoeventwireup="true" inherits="Settings_DestinationList, App_Web_destinationlist.aspx.f634c32f" masterpagefile="~/DashboardWithLeftDivMaster.master" stylesheettheme="Default" culture="auto:en-US" uiculture="auto:en-US" %>
<%@ MasterType VirtualPath="~/DashboardWithLeftDivMaster.master" %>

<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="uc2" %>
<%@ Register Src="../Settings/SettingsComponents.ascx" TagName="SettingsComponents" TagPrefix="uc1" %>
<%@ Register Src="../UIControls/ListButtons.ascx" TagName="ListButtons" TagPrefix="uc1" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>

<asp:content ID="Content1" contentplaceholderid="LeftContentPlaceHolder" runat="server">
    <uc1:SettingsComponents id="SettingsComponentList" runat="server">
    </uc1:SettingsComponents>
</asp:content>
<asp:content ID="ListContent" contentplaceholderid="RightContentPlaceHolder" runat="server">
    <uc2:TopBlueDiv ID="DestinationTopBlueDiv" runat="server" TitleText="Destinations" />
    <uc1:ListButtons ID="ListButtons1" runat="server" />
    <xmpie:StatusBar ID="StatusBar1" runat="server" />
   
    <div id="GridDiv" >
        <asp:GridView ID="DestinationGridView" runat="server" AutoGenerateColumns="False" 
                      DataKeyNames="SettingID" DataSourceID="DestinationObjectDataSource" 
                      meta:resourcekey="GridViewDocListResource1" AllowSorting="true"
                      OnRowCommand="DestinationGridView_RowCommand" OnSorted="DestinationGridView_Sorted" OnDataBound="DestinationGridView_DataBound">
            <Columns>
                <asp:TemplateField SortExpression="Name" HeaderStyle-CssClass="NameHeader">
                    <HeaderTemplate>
					    <asp:ImageButton id="Imagebutton1" runat="server" Height='<%# GetSortHeight("Name") %>' Width='<%# GetSortWidth("Name") %>' ImageAlign="bottom" ImageUrl='<%# GetSortImage("Name") %>' CommandName="sort" CommandArgument="Name" meta:resourcekey="Imagebutton1Resource1">
					    </asp:ImageButton><asp:LinkButton id="Linkbutton1" runat="server" CommandName="sort" CommandArgument="Name" meta:resourcekey="columnNameHeader">Name</asp:LinkButton>
                    </HeaderTemplate>                    
                    <ItemTemplate>
					    <asp:CheckBox id="SelectBox" runat="server" meta:resourcekey="SelectBoxResource1" Width="16px"></asp:CheckBox>
                        <img id="Img1" src="/XmpieDashboard/images/listicons/list-printer.gif" width="24" alt="" runat="server" style="vertical-align:middle"/>
                        <asp:Label ID="NameLabel" runat="server" Text='<%# Server.HtmlEncode(Convert.ToString(Eval("Name"))) %>' meta:resourcekey="Label1Resource1"></asp:Label>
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
						</asp:ImageButton><asp:LinkButton id="Linkbutton4" runat="server" CommandName="sort" CommandArgument="Destination" meta:resourcekey="Linkbutton4Resource1">Destination</asp:LinkButton>
                    </HeaderTemplate>                    
                    <ItemTemplate>
                        <asp:Label ID="Label5" runat="server" Text='<%# Eval("Destination") %>' meta:resourcekey="Label5Resource1"></asp:Label>
                    </ItemTemplate>
                </asp:TemplateField>
                <asp:ButtonField Text="Edit" CommandName="Select" meta:resourcekey="EditButtonFieldResource"></asp:ButtonField>                
            </Columns>
            <EmptyDataTemplate>
                <center><br />No destination was defined.<br /><br />
                Click <i>New</i> to define a new destination. 
                </center>
            </EmptyDataTemplate>
        </asp:GridView>
    </div>        
    <asp:ObjectDataSource ID="DestinationObjectDataSource" runat="server" SelectMethod="GetList"
        TypeName="XMPieDashboard.Destination" SortParameterName="SortExpression">
    </asp:ObjectDataSource>
</asp:content>