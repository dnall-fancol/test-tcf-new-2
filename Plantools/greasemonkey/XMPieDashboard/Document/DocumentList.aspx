<%@ page language="C#" autoeventwireup="true" inherits="Document_DocumentList, App_Web_documentlist.aspx.49b3123a" masterpagefile="~/DashboardWithLeftDivMaster.master" stylesheettheme="Default" culture="auto:en-US" uiculture="auto:en-US" %>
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
    <uc2:TopBlueDiv ID="DocTopBlueDiv" runat="server" TitleText="Documents" />
    <uc1:ListButtons ID="ListButtons1" runat="server" />
    <xmpie:StatusBar ID="StatusBar1" runat="server" />
    
    <div id="GridDiv" >
        <asp:GridView ID="DocumentGridView" runat="server" AutoGenerateColumns="False" 
                      DataKeyNames="documentID" DataSourceID="DocumentObjectDataSource" 
                      AllowSorting="true" OnSorted="DocumentGridView_Sorted" OnDataBound="DocumentGridView_DataBound">
            <Columns>
                <asp:TemplateField SortExpression="Name" HeaderStyle-CssClass="NameHeader">
                    <HeaderTemplate>
					    <asp:ImageButton id="Imagebutton1" runat="server" Height='<%# GetSortHeight("Name") %>' Width='<%# GetSortWidth("Name") %>' ImageAlign="bottom" ImageUrl='<%# GetSortImage("Name") %>' CommandName="sort" CommandArgument="Name" meta:resourcekey="Imagebutton1Resource1">
					    </asp:ImageButton><asp:LinkButton id="Linkbutton1" runat="server" CommandName="sort" CommandArgument="Name" meta:resourcekey="columnNameHeader">Name</asp:LinkButton>
                    </HeaderTemplate>                    
                    <ItemTemplate>
					    <asp:CheckBox id="SelectBox" runat="server" meta:resourcekey="SelectBoxResource1" Width="16px"></asp:CheckBox>
                        <img id="Img1" src='<%# GetDocumentTypeImage(Convert.ToInt32(Eval("TypeID"))) %>' width="24" alt="" runat="server" style="vertical-align:middle"/>
                        <asp:LinkButton ID="NameLinkButton" runat="server" CommandName="Open" CommandArgument='<%# Eval("DocumentID") %>' Text='<%# Server.HtmlEncode(Convert.ToString(Eval("DisplayName"))) %>' OnClick="NameLinkButton_Click"></asp:LinkButton>                    
                    </ItemTemplate>
                </asp:TemplateField>
                <asp:TemplateField SortExpression="DocumentID">
                   <HeaderTemplate>
					    <asp:ImageButton id="Imagebutton2" runat="server" Height='<%# GetSortHeight("DocumentID") %>' Width='<%# GetSortWidth("DocumentID") %>' ImageUrl='<%# GetSortImage("DocumentID") %>' CommandName="sort" CommandArgument="DocumentID" meta:resourcekey="Imagebutton2Resource1">
					    </asp:ImageButton><asp:LinkButton id="Linkbutton2" runat="server" CommandName="sort" CommandArgument="DocumentID" meta:resourcekey="columnIDHeader">ID</asp:LinkButton>
                    </HeaderTemplate>            
                    <ItemTemplate>
                        <asp:Label ID="Label4" runat="server" Text='<%# Eval("DocumentID") %>' meta:resourcekey="Label4Resource1"></asp:Label>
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
                <asp:TemplateField SortExpression="Storage" >
                    <HeaderTemplate>
						<asp:ImageButton id="Imagebutton7" runat="server" CommandName="sort" CommandArgument="Storage" Height='<%# GetSortHeight("Storage") %>' Width='<%# GetSortWidth("Storage") %>' ImageUrl='<%# GetSortImage("Storage") %>'>
						</asp:ImageButton><asp:LinkButton id="Linkbutton8" runat="server" CommandName="sort" CommandArgument="Storage">Storage</asp:LinkButton>
                    </HeaderTemplate>
                    <ItemTemplate>
                        <asp:Label ID="Label8" runat="server" Text='<%# Eval("Storage") %>' ></asp:Label>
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
                        <img id="LockImage"  src='<%# XMPieDashboard.Utils.GetLockImage(Convert.ToBoolean(Eval("Checkedout"))) %>' width="16" height="16" alt="" runat="server" style="vertical-align:middle"/>                    
                        <asp:Label ID="Label6" runat="server" Text='<%# Server.HtmlEncode(Convert.ToString(Eval("CheckedoutUserName"))) %>'></asp:Label>
                    </ItemTemplate>
                </asp:TemplateField>
            </Columns>
        </asp:GridView>
     </div>
    <asp:ObjectDataSource ID="DocumentObjectDataSource" runat="server" SelectMethod="GetList"
        TypeName="XMPieDashboard.Document" SortParameterName="SortExpression">
        <SelectParameters>
            <asp:QueryStringParameter Name="inCampaignID" QueryStringField="CampaignID" Type="string" />
        </SelectParameters>
    </asp:ObjectDataSource>
</asp:content>