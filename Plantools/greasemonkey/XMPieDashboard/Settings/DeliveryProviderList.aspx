<%@ page language="C#" masterpagefile="~/DashboardWithLeftDivMaster.master" autoeventwireup="true" inherits="Settings_DeliveryProviderList, App_Web_deliveryproviderlist.aspx.f634c32f" stylesheettheme="Default" %>

<%@ MasterType VirtualPath="~/DashboardWithLeftDivMaster.master" %>

<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>
<%@ Register Src="../ServerSettings/ServerSettingsComponents.ascx" TagName="ServerSettingsComponents" TagPrefix="xmpie" %>
<%@ Register Src="../Settings/SettingsComponents.ascx" TagName="SettingsComponents" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/ListButtons.ascx" TagName="ListButtons" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>

<asp:Content ID="Content1" ContentPlaceHolderID="LeftContentPlaceHolder" Runat="Server">
    <xmpie:SettingsComponents id="SettingsComponentList" runat="server" Visible="false">
    </xmpie:SettingsComponents>
    <xmpie:ServerSettingsComponents id="ServerSettingsComponentsList" runat="server" Visible="false">
    </xmpie:ServerSettingsComponents>
</asp:Content>

<asp:Content ID="ListContent" ContentPlaceHolderID="RightContentplaceholder" Runat="Server">
    <xmpie:TopBlueDiv ID="DestinationTopBlueDiv" runat="server" TitleText="Delivery Providers" />
    <xmpie:ListButtons ID="ListButtons1" runat="server" />
    <xmpie:StatusBar ID="StatusBar1" runat="server" />
    
    <div id="GridDiv" >
        <asp:GridView ID="DeliveryProviderGridView" runat="server" AutoGenerateColumns="False" 
                      DataKeyNames="DeliveryProviderID" DataSourceID="DeliveryProviderObjectDataSource" 
                      AllowSorting="true" OnRowCommand="DeliveryProviderGridView_RowCommand" 
                      OnSorted="DeliveryProviderGridView_Sorted">
            <Columns>
                <asp:TemplateField SortExpression="Name" HeaderStyle-CssClass="NameHeader">
                    <HeaderTemplate>
					    <asp:ImageButton id="Imagebutton1" runat="server" Height='<%# GetSortHeight("Name") %>' Width='<%# GetSortWidth("Name") %>' ImageAlign="bottom" ImageUrl='<%# GetSortImage("Name") %>' CommandName="sort" CommandArgument="Name" meta:resourcekey="Imagebutton1Resource1">
					    </asp:ImageButton><asp:LinkButton id="Linkbutton1" runat="server" CommandName="sort" CommandArgument="Name" meta:resourcekey="columnNameHeader">Name</asp:LinkButton>
                    </HeaderTemplate>                    
                    <ItemTemplate>
					    <asp:CheckBox id="SelectBox" runat="server" meta:resourcekey="SelectBoxResource1" Width="16px"></asp:CheckBox>
                        <img id="Img1" src="/XmpieDashboard/images/listicons/list-printer.gif" width="24" alt="" runat="server" style="vertical-align:middle"/>
                        <asp:Label ID="NameLabel" runat="server" Text='<%# Server.HtmlEncode(Convert.ToString(Eval("Name"))) %>'
                            meta:resourcekey="Label1Resource1"></asp:Label>
                    </ItemTemplate>
                </asp:TemplateField>
                <asp:TemplateField SortExpression="DeliveryProviderID">
                   <HeaderTemplate>
					    <asp:ImageButton id="Imagebutton2" runat="server" Height='<%# GetSortHeight("DeliveryProviderID") %>' Width='<%# GetSortWidth("DeliveryProviderID") %>' ImageUrl='<%# GetSortImage("DeliveryProviderID") %>' CommandName="sort" CommandArgument="DeliveryProviderID" meta:resourcekey="Imagebutton2Resource1">
					    </asp:ImageButton><asp:LinkButton id="Linkbutton2" runat="server" CommandName="sort" CommandArgument="DeliveryProviderID" meta:resourcekey="columnIDHeader">ID</asp:LinkButton>
                    </HeaderTemplate>            
                    <ItemTemplate>
                        <asp:Label ID="IDLabel" runat="server" Text='<%# Eval("DeliveryProviderID") %>' meta:resourcekey="Label2Resource1"></asp:Label>
                    </ItemTemplate>
                </asp:TemplateField> 
                <asp:TemplateField SortExpression="Type">
                    <HeaderTemplate>
						<asp:ImageButton id="Imagebutton3" runat="server" CommandName="sort" CommandArgument="Type" Height='<%# GetSortHeight("Type") %>' Width='<%# GetSortWidth("Type") %>' ImageUrl='<%# GetSortImage("Type") %>' meta:resourcekey="Imagebutton3Resource1">
						</asp:ImageButton><asp:LinkButton id="Linkbutton3" runat="server" CommandName="sort" CommandArgument="Type" meta:resourcekey="Linkbutton3Resource1">Type</asp:LinkButton>
                    </HeaderTemplate>
                    <ItemTemplate>
                        <asp:Label ID="TypeLabel" runat="server" Text='<%# Eval("Type") %>' meta:resourcekey="Label3Resource1"></asp:Label>
                    </ItemTemplate>
                </asp:TemplateField>  
                <asp:ButtonField Text="Edit" CommandName="Select" meta:resourcekey="EditButtonFieldResource"></asp:ButtonField>          
            </Columns>
            <EmptyDataTemplate>
                <center><br />No delivery provider was defined.<br /><br />
                Click <i>New</i> to define a new delivery provider. 
                </center>
            </EmptyDataTemplate>
        </asp:GridView>
    </div>        
    <asp:ObjectDataSource ID="DeliveryProviderObjectDataSource" runat="server" SelectMethod="GetList"
        TypeName="XMPieDashboard.DeliveryProvider" SortParameterName="SortExpression">
    </asp:ObjectDataSource>
    
</asp:Content>

