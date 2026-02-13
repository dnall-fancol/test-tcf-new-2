<%@ page language="C#" autoeventwireup="true" inherits="DataSource_DataSourceList, App_Web_datasourcelist.aspx.82cb3b16" masterpagefile="~/DashboardWithLeftDivMaster.master" stylesheettheme="Default" culture="auto:en-US" uiculture="auto:en-US" %>

<%@ MasterType VirtualPath="~/DashboardWithLeftDivMaster.master"  %>

<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="uc2" %>
<%@ Register Src="../Campaign/CampaignComponents.ascx" TagName="CampaignComponents" TagPrefix="uc1" %>
<%@ Register Src="../UIControls/ListButtons.ascx" TagName="ListButtons" TagPrefix="uc1" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>
<%@ Register Src="~/UIControls/MessageBar.ascx" TagName="MessageBar" TagPrefix="xmpie" %>

<asp:content ID="Content1" contentplaceholderid="LeftContentPlaceHolder" runat="server">
    <uc1:CampaignComponents id="CampaignComponentsList" runat="server">
    </uc1:CampaignComponents>
</asp:content>
<asp:content ID="ListContent" contentplaceholderid="RightContentPlaceHolder" runat="server">
    <uc2:TopBlueDiv ID="TopBlueDiv1" runat="server" TitleText="Data Sources" />
    <uc1:ListButtons ID="ListButtons1" runat="server" />
    <xmpie:StatusBar ID="StatusBar1" runat="server" />
    <xmpie:MessageBar ID="ucMessageBar" runat="server" />
    <div id="GridDiv" class="defaultGridDiv" >
        <asp:GridView ID="DataSourceGridView" runat="server" AutoGenerateColumns="False" 
                      DataKeyNames="dataSourceID" DataSourceID="DataSourceObjectDataSource" 
                      meta:resourcekey="GridViewDocListResource1" AllowSorting="true" OnSorted="DataSourceGridView_Sorted" OnDataBound="DataSourceGridView_DataBound">
            <Columns>
            <asp:TemplateField SortExpression="Name" HeaderStyle-CssClass="NameHeader">
                    <HeaderTemplate>
					    <asp:ImageButton id="Imagebutton1" runat="server" Height='<%# GetSortHeight("Name") %>' Width='<%# GetSortWidth("Name") %>' ImageAlign="bottom" ImageUrl='<%# GetSortImage("Name") %>' CommandName="sort" CommandArgument="Name" meta:resourcekey="Imagebutton1Resource1">
					    </asp:ImageButton><asp:LinkButton id="Linkbutton1" runat="server" CommandName="sort" CommandArgument="Name" meta:resourcekey="columnNameHeader">Name</asp:LinkButton>
                    </HeaderTemplate>                    
                    <ItemTemplate>
                        <input type="checkbox" id="SelectBox" runat="server" class="cbDataSource" value='<%# Eval("DataSourceID") %>' style="width:16px" />
                        <img id="Img1" src='<%# GetDataSourceTypeImage(Convert.ToString(Eval("TypeID"))) %>' width="24" alt="" runat="server" style="vertical-align:middle"/>
                        <asp:LinkButton ID="NameLinkButton" runat="server" CommandName="Open" CommandArgument='<%# Eval("DataSourceID") %>' Text='<%# Server.HtmlEncode(Convert.ToString(Eval("Name"))) %>' OnClick="NameLinkButton_Click"></asp:LinkButton>                    
                    </ItemTemplate>
                </asp:TemplateField>
                <asp:TemplateField SortExpression="DataSourceID">
                   <HeaderTemplate>
					    <asp:ImageButton id="Imagebutton2" runat="server" Height='<%# GetSortHeight("DataSourceID") %>' Width='<%# GetSortWidth("DataSourceID") %>' ImageUrl='<%# GetSortImage("DataSourceID") %>' CommandName="sort" CommandArgument="DataSourceID" meta:resourcekey="Imagebutton2Resource1">
					    </asp:ImageButton><asp:LinkButton id="Linkbutton2" runat="server" CommandName="sort" CommandArgument="DataSourceID" meta:resourcekey="columnIDHeader">ID</asp:LinkButton>
                    </HeaderTemplate>            
                    <ItemTemplate>
                        <asp:Label ID="Label4" runat="server" Text='<%# Eval("DataSourceID") %>' meta:resourcekey="Label4Resource1"></asp:Label>
                    </ItemTemplate>
                </asp:TemplateField>
                <asp:TemplateField SortExpression="Type" meta:resourcekey="TemplateFieldResource4">
                    <HeaderTemplate>
						<asp:ImageButton id="Imagebutton5" runat="server" CommandName="sort" CommandArgument="Type" Height='<%# GetSortHeight("Type") %>' Width='<%# GetSortWidth("Type") %>' ImageUrl='<%# GetSortImage("Type") %>' meta:resourcekey="Imagebutton5Resource1">
						</asp:ImageButton><asp:LinkButton id="Linkbutton3" runat="server" CommandName="sort" CommandArgument="Type" meta:resourcekey="Linkbutton3Resource1">Type</asp:LinkButton>
                    </HeaderTemplate>
                    <ItemTemplate>
                        <asp:Label ID="Label1" runat="server" Text='<%# Eval("Type") %>' meta:resourcekey="Label1Resource1"></asp:Label>
                    </ItemTemplate>
                </asp:TemplateField>
                <asp:TemplateField SortExpression="ModifiedDate" meta:resourcekey="TemplateFieldResource5">
                    <HeaderTemplate>
						<asp:ImageButton id="Imagebutton3" runat="server" CommandName="sort" CommandArgument="ModifiedDate" Height='<%# GetSortHeight("ModifiedDate") %>' Width='<%# GetSortWidth("ModifiedDate") %>' ImageUrl='<%# GetSortImage("ModifiedDate") %>' meta:resourcekey="Imagebutton3Resource1">
						</asp:ImageButton><asp:LinkButton id="Linkbutton4" runat="server" CommandName="sort" CommandArgument="ModifiedDate" meta:resourcekey="Linkbutton4Resource1">Modified</asp:LinkButton>
                    </HeaderTemplate>                    
                    <ItemTemplate>
                        <asp:Label ID="Label5" runat="server" Text='<%# Eval("ModifiedDate") %>' meta:resourcekey="Label5Resource1"></asp:Label>
                    </ItemTemplate>
                </asp:TemplateField>
                <asp:TemplateField  SortExpression="ModifiedByName" meta:resourcekey="TemplateFieldResource6">
                    <HeaderTemplate>
						<asp:ImageButton id="Imagebutton4" runat="server" CommandName="sort" CommandArgument="ModifiedByName" Height='<%# GetSortHeight("ModifiedByName") %>' Width='<%# GetSortWidth("ModifiedByName") %>' ImageUrl='<%# GetSortImage("ModifiedByName") %>' meta:resourcekey="Imagebutton4Resource1">
						</asp:ImageButton><asp:LinkButton id="Linkbutton5" runat="server" CommandName="sort" CommandArgument="ModifiedByName" meta:resourcekey="Linkbutton5Resource1">Modified By</asp:LinkButton>
                    </HeaderTemplate>                    
                    <ItemTemplate>
                        <asp:Label ID="Label3" runat="server" Text='<%# Server.HtmlEncode(Convert.ToString(Eval("ModifiedByName"))) %>' meta:resourcekey="Label3Resource1"></asp:Label>
                    </ItemTemplate>
                </asp:TemplateField>
                <asp:TemplateField  SortExpression="CheckedoutUserName" meta:resourcekey="TemplateFieldResource6">
                    <HeaderTemplate>
						<asp:ImageButton id="Imagebutton6" runat="server" CommandName="sort" CommandArgument="CheckedoutUserName" Height='<%# GetSortHeight("CheckedoutUserName") %>' Width='<%# GetSortWidth("CheckedoutUserName") %>' ImageUrl='<%# GetSortImage("CheckedoutUserName") %>'>
						</asp:ImageButton><asp:LinkButton id="Linkbutton6" runat="server" CommandName="sort" CommandArgument="CheckedoutUserName">Checked Out To</asp:LinkButton>
                    </HeaderTemplate>                    
                    <ItemTemplate>
                        <img id="LockImage"  src='<%#  XMPieDashboard.Utils.GetLockImage(Convert.ToBoolean(Eval("Checkedout"))) %>' width="16" height="16" alt="" runat="server" style="vertical-align:middle"/>                    
                        <asp:Label ID="Label6" runat="server" Text='<%# Server.HtmlEncode(Convert.ToString(Eval("CheckedoutUserName"))) %>'></asp:Label>
                    </ItemTemplate>
                </asp:TemplateField>
            </Columns>
            <EmptyDataTemplate>
                <center><br />No data sources have been defined.<br /><br />
                Click <i>New</i> to create a new data source.
                </center>
            </EmptyDataTemplate>
        </asp:GridView>
    </div>
    <asp:ObjectDataSource ID="DataSourceObjectDataSource" runat="server" SelectMethod="GetList"
        TypeName="XMPieDashboard.DataSource" SortParameterName="SortExpression">
        <SelectParameters>
            <asp:QueryStringParameter Name="inCampaignID" QueryStringField="CampaignID" Type="string" />
        </SelectParameters>
    </asp:ObjectDataSource>
</asp:content>