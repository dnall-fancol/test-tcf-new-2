<%@ page language="C#" inherits="EmailMarketing_EmailMarketingList, App_Web_emailmarketinglist.aspx.9a67a2de" masterpagefile="~/DashboardWithLeftDivMaster.master" stylesheettheme="Default" culture="auto:en-US" uiculture="auto:en-US" %>

<%@ MasterType VirtualPath="~/DashboardWithLeftDivMaster.master" %>

<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="uc2" %>
<%@ Register Src="../Campaign/CampaignComponents.ascx" TagName="CampaignComponents" TagPrefix="uc1" %>
<%@ Register Src="../UIControls/ListButtons.ascx" TagName="ListButtons" TagPrefix="uc1" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>

<asp:Content ID="Content1" ContentPlaceHolderID="LeftContentPlaceHolder" Runat="Server">
    <uc1:CampaignComponents id="CampaignComponentsList" runat="server">
    </uc1:CampaignComponents>
</asp:Content>

<asp:Content ID="ListContent" ContentPlaceHolderID="RightContentplaceholder" Runat="Server">
    <uc2:TopBlueDiv ID="EmailMarketingTopBlueDiv" runat="server"/>
    <uc1:ListButtons ID="ListButtons1" runat="server" />
    <xmpie:StatusBar ID="StatusBar1" runat="server" />
    
        <div id="GridDiv" class="defaultGridDiv" >
        <asp:GridView ID="EmailMarketingGridView" runat="server" AutoGenerateColumns="False" 
                      DataKeyNames="EmailMarketingID" DataSourceID="EmailMarketingObjectDataSource" 
                      AllowSorting="True" OnSorted="EmailMarketingGridView_Sorted">
            <Columns>
                <asp:TemplateField SortExpression="Name" HeaderStyle-CssClass="NameHeader">
                    <HeaderTemplate>
					    <asp:ImageButton id="Imagebutton1" runat="server" Height='<%# GetSortHeight("Name") %>' Width='<%# GetSortWidth("Name") %>' ImageAlign="bottom" ImageUrl='<%# GetSortImage("Name") %>' CommandName="sort" CommandArgument="Name">
					    </asp:ImageButton><asp:LinkButton id="Linkbutton1" runat="server" CommandName="sort" CommandArgument="Name">Name</asp:LinkButton>
                    </HeaderTemplate>                    
                    <ItemTemplate>
					    <asp:CheckBox id="SelectBox" runat="server" Width="16px"></asp:CheckBox>
                        <asp:LinkButton ID="NameLinkButton" runat="server" CommandName="Open" CommandArgument='<%# Eval("EmailMarketingID") %>' Text='<%# Server.HtmlEncode(XMPieDashboard.Utils.GetCroppedText(Convert.ToString(Eval("Name")))) %>' ToolTip='<%# XMPieDashboard.Utils.GetToolTipForCroppedText(Convert.ToString(Eval("Name"))) %>' OnClick="NameLinkButton_Click"></asp:LinkButton>                    
                    </ItemTemplate>
                </asp:TemplateField>
                <asp:TemplateField SortExpression="EmailMarketingID">
                    <HeaderTemplate>
				    	<asp:ImageButton id="Imagebutton2" runat="server" Height='<%# GetSortHeight("EmailMarketingID") %>' Width='<%# GetSortWidth("EmailMarketingID") %>' ImageUrl='<%# GetSortImage("EmailMarketingID") %>' CommandName="sort" CommandArgument="EmailMarketingID">
					    </asp:ImageButton><asp:LinkButton id="Linkbutton2" runat="server" CommandName="sort" CommandArgument="EmailMarketingID">ID</asp:LinkButton>
                    </HeaderTemplate>            
                    <ItemTemplate>
                        <asp:Label ID="Label2" runat="server" Text='<%# Eval("EmailMarketingID") %>'></asp:Label>
                    </ItemTemplate>
                </asp:TemplateField>
                <asp:TemplateField SortExpression="ModifiedDate">
                    <HeaderTemplate>
    					<asp:ImageButton id="Imagebutton4" runat="server" CommandName="sort" CommandArgument="ModifiedDate" Height='<%# GetSortHeight("ModifiedDate") %>' Width='<%# GetSortWidth("ModifiedDate") %>' ImageUrl='<%# GetSortImage("ModifiedDate") %>'>
	    				</asp:ImageButton><asp:LinkButton id="Linkbutton4" runat="server" CommandName="sort" CommandArgument="ModifiedDate">Modified</asp:LinkButton>
                    </HeaderTemplate>            
                    <ItemTemplate>
                        <asp:Label ID="Label4" runat="server" Text='<%# Eval("ModifiedDate") %>'></asp:Label>
                    </ItemTemplate>
                </asp:TemplateField>
                <asp:TemplateField SortExpression="ModifiedByName">
                <HeaderTemplate>
					    <asp:ImageButton id="Imagebutton5" runat="server" CommandName="sort" Height='<%# GetSortHeight("ModifiedByName") %>' Width='<%# GetSortWidth("ModifiedByName") %>' ImageUrl='<%# GetSortImage("ModifiedByName") %>' CommandArgument="ModifiedByName">
					    </asp:ImageButton><asp:LinkButton id="Linkbutton5" runat="server" CommandName="sort" CommandArgument="ModifiedByName">Modified By</asp:LinkButton>
                    </HeaderTemplate>            
                    <ItemTemplate>
                        <asp:Label ID="Label5" runat="server" Text='<%# Server.HtmlEncode(Convert.ToString(Eval("ModifiedByName"))) %>'></asp:Label>
                    </ItemTemplate>
                </asp:TemplateField>
                <asp:TemplateField SortExpression="Last Sent">
                    <HeaderTemplate>
				    	<asp:ImageButton id="Imagebutton6" runat="server" CommandName="sort" Height='<%# GetSortHeight("LastSent") %>' Width='<%# GetSortWidth("LastSent") %>' ImageUrl='<%# GetSortImage("LastSent") %>' CommandArgument="LastSentDate">
					    </asp:ImageButton><asp:LinkButton id="Linkbutton6" runat="server" CommandName="sort" CommandArgument="LastSent">Last Sent</asp:LinkButton>
                    </HeaderTemplate>            
                    <ItemTemplate>
                        <asp:Label ID="Label6" runat="server" Text='<%# Eval("LastSent") %>'></asp:Label>
                    </ItemTemplate>
                </asp:TemplateField>
                <asp:TemplateField  SortExpression="CheckedoutUserName">
                    <HeaderTemplate>
						<asp:ImageButton id="Imagebutton7" runat="server" CommandName="sort" CommandArgument="CheckedoutUserName" Height='<%# GetSortHeight("CheckedoutUserName") %>' Width='<%# GetSortWidth("CheckedoutUserName") %>' ImageUrl='<%# GetSortImage("CheckedoutUserName") %>'>
						</asp:ImageButton><asp:LinkButton id="Linkbutton7" runat="server" CommandName="sort" CommandArgument="CheckedoutUserName">Checked Out To</asp:LinkButton>
                    </HeaderTemplate>                    
                    <ItemTemplate>
                        <img id="LockImage"  src='<%# XMPieDashboard.Utils.GetLockImage(Convert.ToBoolean(Eval("Checkedout"))) %>' width="16" height="16" alt="" runat="server" style="vertical-align:middle"/>                    
                        <asp:Label ID="Label7" runat="server" Text='<%# Server.HtmlEncode(Convert.ToString(Eval("CheckedoutUserName"))) %>'></asp:Label>
                    </ItemTemplate>
                </asp:TemplateField>
            </Columns>
            <EmptyDataTemplate>
                <center><br />No Email Activities have been defined.<br /><br />
                Click <i>New</i> to add a new Email Activity. 
                </center>
            </EmptyDataTemplate>
        </asp:GridView>
    </div>
    <asp:ObjectDataSource ID="EmailMarketingObjectDataSource" runat="server" SelectMethod="GetList"
        TypeName="XMPieDashboard.EmailMarketing" SortParameterName="SortExpression">
        <SelectParameters>
            <asp:QueryStringParameter Name="inCampaignID" QueryStringField="CampaignID" Type="string" />
        </SelectParameters>
    </asp:ObjectDataSource>
</asp:Content>

