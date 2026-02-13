<%@ page language="C#" autoeventwireup="true" inherits="Font_FontList, App_Web_fontlist.aspx.b122f0a6" masterpagefile="~/DashboardWithLeftDivMaster.master" stylesheettheme="Default" culture="auto:en-US" uiculture="auto:en-US" %>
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
    <uc2:TopBlueDiv ID="FontTopBlueDiv" runat="server" TitleText="Fonts" />
    <uc1:ListButtons ID="ListButtons1" runat="server" />
    <xmpie:StatusBar ID="StatusBar1" runat="server" />
    <div id="GridDiv" class="defaultGridDiv" >
        <asp:GridView ID="FontGridView" runat="server" AutoGenerateColumns="False" 
                      DataKeyNames="fontID" DataSourceID="FontObjectDataSource" 
                      meta:resourcekey="GridViewDocListResource1" AllowSorting="true" OnSorted="FontGridView_Sorted" OnDataBound="FontGridView_DataBound">
            <Columns>
                <asp:TemplateField SortExpression="Name" HeaderStyle-CssClass="NameHeader">
                    <HeaderTemplate>
					    <asp:ImageButton id="Imagebutton1" runat="server" Height='<%# GetSortHeight("Name") %>' Width='<%# GetSortWidth("Name") %>' ImageAlign="bottom" ImageUrl='<%# GetSortImage("Name") %>' CommandName="sort" CommandArgument="Name" meta:resourcekey="Imagebutton1Resource1">
					    </asp:ImageButton><asp:LinkButton id="Linkbutton1" runat="server" CommandName="sort" CommandArgument="Name" meta:resourcekey="columnNameHeader">Name</asp:LinkButton>
                    </HeaderTemplate>                    
                    <ItemTemplate>
					    <asp:CheckBox id="SelectBox" runat="server" meta:resourcekey="SelectBoxResource1" Width="16px"></asp:CheckBox>
                        <img id="Img1" src='<%# GetFontTypeImage(Convert.ToString(Eval("FileName"))) %>' width="16" alt="" runat="server" style="vertical-align:middle"/>
                        <asp:LinkButton ID="NameLinkButton" runat="server" CommandName="Open" CommandArgument='<%# Eval("FontID") %>' Text='<%# Eval("Name") %>' OnClick="NameLinkButton_Click"></asp:LinkButton>                                            
                    </ItemTemplate>
                </asp:TemplateField>
                <asp:TemplateField SortExpression="FontID">
                   <HeaderTemplate>
					    <asp:ImageButton id="Imagebutton2" runat="server" Height='<%# GetSortHeight("FontID") %>' Width='<%# GetSortWidth("FontID") %>' ImageUrl='<%# GetSortImage("FontID") %>' CommandName="sort" CommandArgument="FontID" meta:resourcekey="Imagebutton2Resource1">
					    </asp:ImageButton><asp:LinkButton id="Linkbutton2" runat="server" CommandName="sort" CommandArgument="FontID" meta:resourcekey="columnIDHeader">ID</asp:LinkButton>
                    </HeaderTemplate>            
                    <ItemTemplate>
                        <asp:Label ID="Label4" runat="server" Text='<%# Eval("FontID") %>' meta:resourcekey="Label4Resource1"></asp:Label>
                    </ItemTemplate>
                </asp:TemplateField>
                <asp:TemplateField SortExpression="FileName" meta:resourcekey="TemplateFieldResource4">
                    <HeaderTemplate>
						<asp:ImageButton id="Imagebutton5" runat="server" CommandName="sort" CommandArgument="FileName" Height='<%# GetSortHeight("FileName") %>' Width='<%# GetSortWidth("FileName") %>' ImageUrl='<%# GetSortImage("FileName") %>' meta:resourcekey="Imagebutton5Resource1">
						</asp:ImageButton><asp:LinkButton id="Linkbutton3" runat="server" CommandName="sort" CommandArgument="FileName" meta:resourcekey="columnFileNameHeader">File Name</asp:LinkButton>
                    </HeaderTemplate>
                    <ItemTemplate>
                        <asp:Label ID="Label1" runat="server" Text='<%# Eval("FileName") %>' meta:resourcekey="Label1Resource1"></asp:Label>
                    </ItemTemplate>
                </asp:TemplateField>
                <asp:TemplateField SortExpression="ModifiedDate" meta:resourcekey="TemplateFieldResource5">
                    <HeaderTemplate>
						<asp:ImageButton id="Imagebutton3" runat="server" CommandName="sort" CommandArgument="ModifiedDate" Height='<%# GetSortHeight("ModifiedDate") %>' Width='<%# GetSortWidth("ModifiedDate") %>' ImageUrl='<%# GetSortImage("ModifiedDate") %>' meta:resourcekey="Imagebutton3Resource1">
						</asp:ImageButton><asp:LinkButton id="Linkbutton4" runat="server" CommandName="sort" CommandArgument="ModifiedDate" meta:resourcekey="columnModifiedDateHeader">Modified</asp:LinkButton>
                    </HeaderTemplate>                    
                    <ItemTemplate>
                        <asp:Label ID="Label5" runat="server" Text='<%# Eval("ModifiedDate") %>' meta:resourcekey="Label5Resource1"></asp:Label>
                    </ItemTemplate>
                </asp:TemplateField>
                <asp:TemplateField  SortExpression="ModifiedByName" meta:resourcekey="TemplateFieldResource6">
                    <HeaderTemplate>
						<asp:ImageButton id="Imagebutton4" runat="server" CommandName="sort" CommandArgument="ModifiedByName" Height='<%# GetSortHeight("ModifiedByName") %>' Width='<%# GetSortWidth("ModifiedByName") %>' ImageUrl='<%# GetSortImage("ModifiedByName") %>' meta:resourcekey="Imagebutton4Resource1">
						</asp:ImageButton><asp:LinkButton id="Linkbutton5" runat="server" CommandName="sort" CommandArgument="ModifiedByName" meta:resourcekey="columnModifiedByHeader">Modified By</asp:LinkButton>
                    </HeaderTemplate>                    
                    <ItemTemplate>
                        <asp:Label ID="Label3" runat="server" Text='<%# Server.HtmlEncode(Convert.ToString(Eval("ModifiedByName"))) %>' meta:resourcekey="Label3Resource1"></asp:Label>
                    </ItemTemplate>
                </asp:TemplateField>
            </Columns>
            <EmptyDataTemplate>
                <center><br />No fonts have been defined.<br /><br />
                Click <i>Upload</i> to upload new fonts.
                </center>
            </EmptyDataTemplate>
        </asp:GridView>
    </div>
    <asp:ObjectDataSource ID="FontObjectDataSource" runat="server" SelectMethod="GetList"
                          TypeName="XMPieDashboard.Font" SortParameterName="SortExpression">
        <SelectParameters>
            <asp:QueryStringParameter Name="inCampaignID" QueryStringField="CampaignID" Type="string" />
        </SelectParameters>
    </asp:ObjectDataSource>
</asp:content>