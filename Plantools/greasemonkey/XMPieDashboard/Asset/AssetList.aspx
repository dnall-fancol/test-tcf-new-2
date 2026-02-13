<%@ page language="C#" autoeventwireup="true" inherits="Asset_AssetList, App_Web_assetlist.aspx.d0db31c4" masterpagefile="~/DashboardWithLeftDivMaster.master" stylesheettheme="Default" culture="auto:en-US" uiculture="auto:en-US" %>
         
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
    <uc2:TopBlueDiv ID="AssetTopBlueDiv" runat="server" TitleText="Asset" />
    <uc1:ListButtons ID="ListButtons1" runat="server" />
    <xmpie:StatusBar ID="StatusBar1" runat="server" />
    <div id="GridDiv">
        <asp:GridView ID="AssetGridView" runat="server" AutoGenerateColumns="False" OnDataBound="AssetGridView_DataBound">
            <Columns>
                <asp:TemplateField SortExpression="Name" HeaderStyle-CssClass="NameHeader">
                    <HeaderTemplate>
					    <asp:ImageButton id="ibSorting1" runat="server" Height='<%# GetSortHeight("Name") %>' Width='<%# GetSortWidth("Name") %>' ImageAlign="bottom" ImageUrl='<%# GetSortImage("Name") %>' CommandName="sort" CommandArgument="Name" meta:resourcekey="Imagebutton1Resource1">
					    </asp:ImageButton><asp:LinkButton id="Linkbutton1" runat="server" CommandName="sort" CommandArgument="Name" meta:resourcekey="columnNameHeader">Name</asp:LinkButton>
                    </HeaderTemplate>                    
                    <ItemTemplate>
					    <asp:CheckBox id="SelectBox" runat="server" meta:resourcekey="SelectBoxResource1" ></asp:CheckBox>
                        <img id="Img1" src='<%# GetAssetTypeImage(Convert.ToString(Eval("FileName"))) %>'  alt="" runat="server" style="vertical-align:middle;width:24px;height:22px;"/>
                        <asp:LinkButton ID="NameLinkButton" runat="server" CommandName="Open" CommandArgument='<%# Eval("AssetID") %>' Text='<%# Eval("Name") %>' OnClick="NameLinkButton_Click"></asp:LinkButton>                    
                    </ItemTemplate>
                </asp:TemplateField>
                <asp:TemplateField SortExpression="AssetID">
                   <HeaderTemplate>
					    <asp:ImageButton id="ibSorting2" runat="server" Height='<%# GetSortHeight("AssetID") %>' Width='<%# GetSortWidth("AssetID") %>' ImageUrl='<%# GetSortImage("AssetID") %>' CommandName="sort" CommandArgument="AssetID" meta:resourcekey="Imagebutton2Resource1">
					    </asp:ImageButton><asp:LinkButton id="Linkbutton2" runat="server" CommandName="sort" CommandArgument="AssetID" meta:resourcekey="columnIDHeader">ID</asp:LinkButton>
                    </HeaderTemplate>            
                    <ItemTemplate>
                        <asp:Label ID="Label4" runat="server" Text='<%# Eval("AssetID") %>' meta:resourcekey="Label4Resource1"></asp:Label>
                    </ItemTemplate>
                </asp:TemplateField>
                <asp:TemplateField SortExpression="Type" meta:resourcekey="TemplateFieldResource4">
                    <HeaderTemplate>
						<asp:ImageButton id="ibSorting3" runat="server" CommandName="sort" CommandArgument="Type" Height='<%# GetSortHeight("Type") %>' Width='<%# GetSortWidth("Type") %>' ImageUrl='<%# GetSortImage("Type") %>' meta:resourcekey="Imagebutton5Resource1">
						</asp:ImageButton><asp:LinkButton id="Linkbutton3" runat="server" CommandName="sort" CommandArgument="Type" meta:resourcekey="Linkbutton3Resource1">Type</asp:LinkButton>
                    </HeaderTemplate>
                    <ItemTemplate>
                        <asp:Label ID="Label1" runat="server" Text='<%# Eval("Type") %>' meta:resourcekey="Label1Resource1"></asp:Label>
                    </ItemTemplate>
                </asp:TemplateField>
                <asp:TemplateField SortExpression="ModifiedDate" meta:resourcekey="TemplateFieldResource5">
                    <HeaderTemplate>
						<asp:ImageButton id="ibSorting4" runat="server" CommandName="sort" CommandArgument="ModifiedDate" Height='<%# GetSortHeight("ModifiedDate") %>' Width='<%# GetSortWidth("ModifiedDate") %>' ImageUrl='<%# GetSortImage("ModifiedDate") %>' meta:resourcekey="Imagebutton3Resource1">
						</asp:ImageButton><asp:LinkButton id="Linkbutton4" runat="server" CommandName="sort" CommandArgument="ModifiedDate" meta:resourcekey="Linkbutton4Resource1">Modified</asp:LinkButton>
                    </HeaderTemplate>                    
                    <ItemTemplate>
                        <asp:Label ID="Label5" runat="server" Text='<%# Eval("ModifiedDate") %>' meta:resourcekey="Label5Resource1"></asp:Label>
                    </ItemTemplate>
                </asp:TemplateField>
                <asp:TemplateField  SortExpression="ModifiedByName" meta:resourcekey="TemplateFieldResource6">
                    <HeaderTemplate>
						<asp:ImageButton id="ibSorting5" runat="server" CommandName="sort" CommandArgument="ModifiedByName" Height='<%# GetSortHeight("ModifiedByName") %>' Width='<%# GetSortWidth("ModifiedByName") %>' ImageUrl='<%# GetSortImage("ModifiedByName") %>' meta:resourcekey="Imagebutton4Resource1">
						</asp:ImageButton><asp:LinkButton id="Linkbutton5" runat="server" CommandName="sort" CommandArgument="ModifiedByName" meta:resourcekey="Linkbutton5Resource1">Modified By</asp:LinkButton>
                    </HeaderTemplate>                    
                    <ItemTemplate>
                        <asp:Label ID="Label3" runat="server" Text='<%# Server.HtmlEncode(Convert.ToString(Eval("ModifiedByName"))) %>' meta:resourcekey="Label3Resource1"></asp:Label>
                    </ItemTemplate>
                </asp:TemplateField>
                <asp:TemplateField  SortExpression="Checkedout" ItemStyle-HorizontalAlign="Center">
                    <HeaderTemplate>
						<asp:ImageButton id="ibSorting6" runat="server" CommandName="sort" CommandArgument="Checkedout" Height='<%# GetSortHeight("Checkedout") %>' Width='<%# GetSortWidth("Checkedout") %>' ImageUrl='<%# GetSortImage("Checkedout") %>'>
						</asp:ImageButton><asp:LinkButton id="Linkbutton6" runat="server" CommandName="sort" CommandArgument="Checkedout" Text="Checked Out"></asp:LinkButton>
                    </HeaderTemplate>                    
                    <ItemTemplate>
                        <img id="LockImage"  src='<%# XMPieDashboard.Utils.GetLockImage(Convert.ToBoolean(Eval("Checkedout"))) %>' Width="16" Height="16" alt="" runat="server"  align="absmiddle" style="vertical-align:middle;text-align:center;"/>                    
                    </ItemTemplate>
                </asp:TemplateField>
            </Columns>
            <EmptyDataTemplate>
                <center><br />No assets have been defined.<br /><br />
                Click <i>Upload</i> to upload new assets.
                </center> 
            </EmptyDataTemplate>
        </asp:GridView>
     </div>
</asp:content>