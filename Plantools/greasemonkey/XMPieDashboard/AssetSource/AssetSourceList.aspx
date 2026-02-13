<%@ page language="C#" autoeventwireup="true" inherits="AssetSource_AssetSourceList, App_Web_assetsourcelist.aspx.b7550bbe" masterpagefile="~/DashboardWithLeftDivMaster.master" stylesheettheme="Default" culture="auto:en-US" uiculture="auto:en-US" %>
<%@ MasterType VirtualPath="~/DashboardWithLeftDivMaster.master" %>

<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="uc2" %>
<%@ Register Src="../Campaign/CampaignComponents.ascx" TagName="CampaignComponents" TagPrefix="uc1" %>
<%@ Register Src="../UIControls/ListButtons.ascx" TagName="ListButtons" TagPrefix="uc1" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>

<asp:content ID="Content1" contentplaceholderid="LeftContentPlaceHolder" runat="server">
    <uc1:CampaignComponents id="CampaignComponentsList" runat="server">
    </uc1:CampaignComponents>
</asp:content>
<asp:content ID="ListContent" contentplaceholderid="RightContentPlaceHolder" runat="server">
    <uc2:TopBlueDiv ID="AssetSourceTopBlueDiv" runat="server"/>
    <uc1:ListButtons ID="ListButtons1" runat="server" />
    <xmpie:StatusBar ID="StatusBar1" runat="server" />
    <div id="GridDiv" class="defaultGridDiv" >
        <asp:GridView ID="AssetSourceGridView" runat="server" AutoGenerateColumns="False" 
                      DataKeyNames="assetSourceID" DataSourceID="AssetSourceObjectDataSource" 
                      meta:resourcekey="GridViewDocListResource1" AllowSorting="true"
                      OnSorted="AssetSourceGridView_Sorted" OnRowDataBound="AssetSourceGridView_RowDataBound" OnDataBound="AssetSourceGridView_DataBound">
            <Columns>
            <asp:TemplateField SortExpression="Name">
                    <HeaderTemplate>
					    <asp:ImageButton id="Imagebutton1" runat="server" Height='<%# GetSortHeight("Name") %>' Width='<%# GetSortWidth("Name") %>' ImageAlign="bottom" ImageUrl='<%# GetSortImage("Name") %>' CommandName="sort" CommandArgument="Name" meta:resourcekey="Imagebutton1Resource1">
					    </asp:ImageButton><asp:LinkButton id="Linkbutton1" runat="server" CommandName="sort" CommandArgument="Name" meta:resourcekey="columnNameHeader">Name</asp:LinkButton>
                    </HeaderTemplate>                    
                    <ItemTemplate>
					    <asp:CheckBox id="SelectBox" runat="server" meta:resourcekey="SelectBoxResource1" Width="16px" ></asp:CheckBox>
                        <img id="Img1" src='<%# GetAssetSourceTypeImage(Convert.ToInt32(Eval("Type"))) %>' width="24" alt="" runat="server" style="vertical-align:middle"/>
                        <asp:LinkButton ID="NameLinkButton" runat="server" CommandName="Open" CommandArgument='<%# Eval("AssetSourceID") %>' Text='<%# Server.HtmlEncode(Convert.ToString(Eval("Name"))) %>' OnClick="NameLinkButton_Click"></asp:LinkButton>                    
                    </ItemTemplate>
                <HeaderStyle CssClass="NameHeader" />
                </asp:TemplateField>
                <asp:TemplateField SortExpression="AssetSourceID">
                   <HeaderTemplate>
					    <asp:ImageButton id="Imagebutton2" runat="server" Height='<%# GetSortHeight("AssetSourceID") %>' Width='<%# GetSortWidth("AssetSourceID") %>' ImageUrl='<%# GetSortImage("AssetSourceID") %>' CommandName="sort" CommandArgument="AssetSourceID" meta:resourcekey="Imagebutton2Resource1">
					    </asp:ImageButton><asp:LinkButton id="Linkbutton2" runat="server" CommandName="sort" CommandArgument="AssetSourceID" meta:resourcekey="columnIDHeader">ID</asp:LinkButton>
                    </HeaderTemplate>            
                    <ItemTemplate>
                        <asp:Label ID="Label4" runat="server" Text='<%# Eval("AssetSourceID") %>' meta:resourcekey="Label4Resource1"></asp:Label>
                    </ItemTemplate>
                </asp:TemplateField>
                <asp:TemplateField SortExpression="Type" meta:resourcekey="TemplateFieldResource4">
                    <HeaderTemplate>
						<asp:ImageButton id="Imagebutton5" runat="server" CommandName="sort" CommandArgument="Type" Height='<%# GetSortHeight("Type") %>' Width='<%# GetSortWidth("Type") %>' ImageUrl='<%# GetSortImage("Type") %>' meta:resourcekey="Imagebutton5Resource1">
						</asp:ImageButton><asp:LinkButton id="Linkbutton3" runat="server" CommandName="sort" CommandArgument="Type" meta:resourcekey="Linkbutton3Resource1">Type</asp:LinkButton>
                    </HeaderTemplate>
                    <ItemTemplate>
                        <asp:Label ID="TypeIDLabel" runat="server" Text='<%# Eval("Type") %>' Visible="false"></asp:Label>                
                        <asp:Label ID="TypeLabel" runat="server" Text='<%# GetAssetSourceTypeName(Convert.ToInt32(Eval("Type"))) %>' meta:resourcekey="Label1Resource1"></asp:Label>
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
						<asp:ImageButton id="Imagebutton4" runat="server" CommandName="sort" CommandArgument="ModifiedByName" Height='<%# GetSortHeight("ModifiedByName") %>' Width='<%# GetSortWidth("ModifiedByName") %>'  ImageUrl='<%# GetSortImage("ModifiedByName") %>' meta:resourcekey="Imagebutton4Resource1">
						</asp:ImageButton><asp:LinkButton id="Linkbutton5" runat="server" CommandName="sort" CommandArgument="ModifiedByName" meta:resourcekey="Linkbutton5Resource1">Modified By</asp:LinkButton>
                    </HeaderTemplate>                    
                    <ItemTemplate>
                        <asp:Label ID="Label3" runat="server" Text='<%# Server.HtmlEncode(Convert.ToString(Eval("ModifiedByName"))) %>' meta:resourcekey="Label3Resource1"></asp:Label>
                    </ItemTemplate>
                </asp:TemplateField>
                <asp:TemplateField  SortExpression="Priority">
                    <HeaderTemplate>
						<asp:ImageButton id="Imagebutton6" runat="server" CommandName="sort" CommandArgument="Priority" Height='<%# GetSortHeight("Priority") %>' Width='<%# GetSortWidth("Priority") %>' ImageUrl='<%# GetSortImage("Priority") %>' meta:resourcekey="Imagebutton4Resource1">
						</asp:ImageButton><asp:LinkButton id="Linkbutton6" runat="server" CommandName="sort" CommandArgument="Priority" meta:resourcekey="Linkbutton5Resource1">Priority</asp:LinkButton>
                    </HeaderTemplate>                    
                    <ItemTemplate>
                        <asp:Label ID="PriorityLabel" runat="server" Text='<%# Eval("Priority") %>' meta:resourcekey="Label6Resource1"></asp:Label>
                    </ItemTemplate>
                </asp:TemplateField>
                <asp:TemplateField  SortExpression="Active" ItemStyle-HorizontalAlign="Center">
                    <HeaderTemplate>
						<asp:ImageButton id="Imagebutton7" runat="server" CommandName="sort" CommandArgument="Active" Height='<%# GetSortHeight("Active") %>' Width='<%# GetSortWidth("Active") %>' ImageUrl='<%# GetSortImage("Active") %>'>
						</asp:ImageButton><asp:LinkButton id="Linkbutton7" runat="server" CommandName="sort" CommandArgument="Active" Text="Active"></asp:LinkButton>
                    </HeaderTemplate>                    
                    <ItemTemplate>
                        <img id="ActiveImage"  src='<%#  GetActiveImage(Convert.ToBoolean(Eval("Active"))) %>' width="16" height="16" alt="" runat="server" style="vertical-align:middle;text-align:center;"/>                    
                    </ItemTemplate>
                </asp:TemplateField>
                <asp:TemplateField>
                    <ItemTemplate>
                        <asp:LinkButton ID="EditLinkButton" runat="server" CommandName="Edit" CommandArgument='<%# Eval("AssetSourceID") %>' Text="Edit" OnClick="EditLinkButton_Click"></asp:LinkButton>
                    </ItemTemplate>
                </asp:TemplateField>
            </Columns>
            <EmptyDataTemplate>
                <center><br />No asset sources have been defined.<br /><br />
                Click <i>New</i> to create a new asset source.
                </center>
            </EmptyDataTemplate>
        </asp:GridView>
        </div>
    <asp:ObjectDataSource ID="AssetSourceObjectDataSource" runat="server" SelectMethod="GetList"
        TypeName="XMPieDashboard.AssetSource" SortParameterName="SortExpression">
        <SelectParameters>
            <asp:QueryStringParameter Name="inCampaignID" QueryStringField="CampaignID" Type="string" />
        </SelectParameters>
    </asp:ObjectDataSource>
</asp:content>