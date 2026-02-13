<%@ page language="C#" autoeventwireup="true" inherits="Plan_PlanList, App_Web_planlist.aspx.58f3eb61" masterpagefile="~/DashboardWithLeftDivMaster.master" stylesheettheme="Default" culture="auto:en-US" uiculture="auto:en-US" %>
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
    <uc2:TopBlueDiv ID="PlanTopBlueDiv" runat="server"/>
    <uc1:ListButtons ID="ListButtons1" runat="server" />
    <xmpie:StatusBar ID="StatusBar1" runat="server" />
    
    <div id="GridDiv" >
        <asp:GridView ID="PlanGridView" runat="server" AutoGenerateColumns="False" 
                      DataKeyNames="planID" DataSourceID="PlanObjectDataSource" 
                      meta:resourcekey="GridViewDocListResource1" AllowSorting="True" OnSorted="PlanGridView_Sorted" OnDataBound="PlanGridView_DataBound">
            <Columns>
            <asp:TemplateField SortExpression="Name" HeaderStyle-CssClass="NameHeader">
                    <HeaderTemplate>
            			<asp:ImageButton id="Imagebutton1" runat="server" Height='<%# GetSortHeight("Name") %>' Width='<%# GetSortWidth("Name") %>' ImageAlign="bottom" ImageUrl='<%# GetSortImage("Name") %>' CommandName="sort" CommandArgument="Name"/>
					    <asp:LinkButton id="Linkbutton1" runat="server" CommandName="sort" CommandArgument="Name">Name</asp:LinkButton>
                    </HeaderTemplate>                    
                    <ItemTemplate>
                        <img id="Img1" src="/XmpieDashboard/images/listicons/list-plan.gif" width="24" alt="" runat="server" style="vertical-align:middle"/>
                        <asp:LinkButton ID="NameLinkButton" runat="server" CommandName="Open" CommandArgument='<%# Eval("PlanID") %>' Text='<%# Eval("Name") %>' OnClick="NameLinkButton_Click"></asp:LinkButton>                    
                    </ItemTemplate>
            </asp:TemplateField>
            <asp:TemplateField SortExpression="PlanID">
               <HeaderTemplate>
					<asp:ImageButton id="Imagebutton2" runat="server" Height='<%# GetSortHeight("PlanID") %>' Width='<%# GetSortWidth("PlanID") %>' ImageUrl='<%# GetSortImage("PlanID") %>' CommandName="sort" CommandArgument="PlanID">
					</asp:ImageButton><asp:LinkButton id="Linkbutton2" runat="server" CommandName="sort" CommandArgument="PlanID">ID</asp:LinkButton>
                </HeaderTemplate>            
                <ItemTemplate>
                    <asp:Label ID="Label2" runat="server" Text='<%# Eval("PlanID") %>'></asp:Label>
                </ItemTemplate>
            </asp:TemplateField>
            <asp:TemplateField SortExpression="ModifiedDate">
                <HeaderTemplate>
					<asp:ImageButton id="Imagebutton5" runat="server" CommandName="sort" CommandArgument="ModifiedDate" Height='<%# GetSortHeight("ModifiedDate") %>' Width='<%# GetSortWidth("ModifiedDate") %>' ImageUrl='<%# GetSortImage("ModifiedDate") %>' meta:resourcekey="Imagebutton5Resource1">
					</asp:ImageButton><asp:LinkButton id="Linkbutton5" runat="server" CommandName="sort" CommandArgument="ModifiedDate" meta:resourcekey="columnModifiedHeader">Modified</asp:LinkButton>
                </HeaderTemplate>            
                <ItemTemplate>
                    <asp:Label ID="Label5" runat="server" Text='<%# Eval("ModifiedDate") %>' meta:resourcekey="Label5Resource1"></asp:Label>
                </ItemTemplate>
            </asp:TemplateField>
            <asp:TemplateField SortExpression="ModifiedByName">
               <HeaderTemplate>
					<asp:ImageButton id="Imagebutton3" runat="server" CommandName="sort" Height='<%# GetSortHeight("ModifiedByName") %>' Width='<%# GetSortWidth("ModifiedByName") %>' ImageUrl='<%# GetSortImage("ModifiedByName") %>' CommandArgument="ModifiedByName" meta:resourcekey="Imagebutton3Resource1">
					</asp:ImageButton><asp:LinkButton id="Linkbutton3" runat="server" CommandName="sort" CommandArgument="ModifiedByName" meta:resourcekey="columnModifiedByHeader">Modified By</asp:LinkButton>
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
                        <img id="LockImage"  src='<%#  XMPieDashboard.Utils.GetLockImage(Convert.ToBoolean(Eval("Checkedout"))) %>' Width="16" Height="16" alt="" runat="server" style="vertical-align:middle"/>                    
                        <asp:Label ID="Label6" runat="server" Text='<%# Server.HtmlEncode(Convert.ToString(Eval("CheckedoutUserName"))) %>'></asp:Label>
                    </ItemTemplate>
                </asp:TemplateField>
            </Columns>
            <EmptyDataTemplate>
                <center><br />No plan has been defined.<br /><br />
                Click <i>Upload</i> to upload a new plan file. 
                </center>
            </EmptyDataTemplate>
        </asp:GridView>
    </div>
    <asp:ObjectDataSource ID="PlanObjectDataSource" runat="server" SelectMethod="GetList"
        TypeName="XMPieDashboard.Plan" SortParameterName="SortExpression" OnSelected="PlanObjectDataSource_Selected">
        <SelectParameters>
            <asp:QueryStringParameter Name="inCampaignID" QueryStringField="CampaignID" Type="string" />
            <asp:Parameter Direction="Output" Name="outPlanExists" Type="string" />
        </SelectParameters>
    </asp:ObjectDataSource>
</asp:content>