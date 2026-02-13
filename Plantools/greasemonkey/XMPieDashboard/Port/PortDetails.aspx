<%@ page language="C#" masterpagefile="~/DashboardWithLeftDivMaster.master" autoeventwireup="true" inherits="Port_PortDetails, App_Web_portdetails.aspx.b6beeb70" stylesheettheme="Default" culture="auto:en-US" uiculture="auto:en-US" %>
         
<%@ MasterType VirtualPath="~/DashboardWithLeftDivMaster.master" %>

<%@ Register Src="../UIControls/DetailButtons.ascx" TagName="DetailButtons" TagPrefix="uc3" %>
<%@ Register Src="../Campaign/CampaignComponents.ascx" TagName="CampaignComponents" TagPrefix="uc1" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="uc2" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/ListButtons.ascx" TagName="ListButtons" TagPrefix="xmpie" %>

<asp:Content ID="Content1" ContentPlaceHolderID="LeftContentPlaceHolder" Runat="Server">
    <uc1:CampaignComponents id="CampaignComponentsList" runat="server">
    </uc1:CampaignComponents>
</asp:Content>
<asp:Content ID="Content2" ContentPlaceHolderID="RightContentplaceholder" Runat="Server">
    <uc2:TopBlueDiv ID="PortTopBlueDiv" runat="server" />
    <uc3:DetailButtons ID="DetailButtons1" runat="server" />
    <div id="GridDiv" class="defaultGridDiv" >
    <xmpie:StatusBar ID="StatusBar1" runat="server" />
    <table border="0" cellspacing="4" cellpadding="0">
        <tr>
            <td style="width:200px;">
                <span class="DetailsViewHeader">Name:</span>
            </td>
            <td>
                <asp:Label ID="lblName" runat="server" CssClass="formtext"></asp:Label>
            </td>
        </tr>
        <tr>
            <td>
                <span class="DetailsViewHeader">ID:</span>
            </td>
            <td>
                <asp:Label ID="lblPortID" runat="server" CssClass="formtext"></asp:Label>
            </td>
        </tr>
        <tr>
            <td>
                <span class="DetailsViewHeader">Job ID:</span>
            </td>
            <td>
                <asp:Label ID="lblJobID" runat="server" CssClass="formtext"></asp:Label>
            </td>
        </tr>
        <tr>
            <td>
                <span class="DetailsViewHeader">Created By:</span>
            </td>
            <td>
                <asp:Label ID="lblCreatedBy" runat="server" CssClass="formtext"></asp:Label>
            </td>
        </tr>
        <tr>
            <td>
                <span class="DetailsViewHeader">Modified By:</span>
            </td>
            <td>
                <asp:Label ID="lblModifiedBy" runat="server" CssClass="formtext"></asp:Label>
            </td>
        </tr>
        <tr>
            <td class="portFormDivider" colspan="2">&nbsp;</td>
        </tr>
        <tr>
            <td>
                <span class="DetailsViewHeader">Recipient Information:</span>
            </td>
            <td>
                <asp:Label ID="lblRecipientInfo" runat="server" CssClass="formtext"></asp:Label>
            </td>
        </tr>
        <tr runat="Server" id="dataSourcesTR">
            <td>
                <span class="DetailsViewHeader">Additional Data Sources:</span>
            </td>
            <td>
                <asp:Label ID="lblDataSources" runat="server" CssClass="formtext"></asp:Label>
            </td>
        </tr>
        <tr>
            <td class="portFormDivider" colspan="2">&nbsp;</td>
        </tr>
        <tr>
            <td>
                <span class="DetailsViewHeader">Assets:</span>
            </td>
            <td>
                <asp:Label ID="lblAssets" runat="server" CssClass="formtext"></asp:Label>
            </td>
        </tr>
        <tr id="ResponseUrlTR1" runat="server">
            <td class="portFormDivider" colspan="2">&nbsp;</td>
        </tr>
        <tr id="ResponseUrlTR2" runat="server">
            <td>
                <span class="DetailsViewHeader">Response URL:</span>
            </td>
            <td>
                <asp:Label ID="lblCustomResponseURL" runat="server" CssClass="formtext"></asp:Label>
            </td>
        </tr>
        <tr runat="server" id="LandingPageTR">
            <td>
                <span class="DetailsViewHeader">&nbsp;</span>
            </td>
            <td>
                <asp:Label ID="lblLandingPage" runat="server" CssClass="formtext"></asp:Label>
            </td>
        </tr>
        <tr runat="server" id="FriendlyRedirectTR">
            <td>
                <span class="DetailsViewHeader">&nbsp;</span>
            </td>
            <td>
                <asp:Label ID="lblFriendlyRedirect" runat="server" CssClass="formtext"></asp:Label>
            </td>
        </tr>
        <tr>
            <td class="portFormDivider" colspan="2">&nbsp;</td>
        </tr>
        <tr>
            <td>
                <span class="DetailsViewHeader">Tracking:</span>
            </td>
            <td>
                <asp:Label ID="lblActivateTracking" runat="server" CssClass="formtext"></asp:Label>
            </td>
        </tr>
        <tr>
            <td>
                <span class="form-prompt">&nbsp;</span>
            </td>
            <td>
                <asp:TextBox ID="TrackedADORsText" runat="server" TextMode="MultiLine" 
                    Rows="1" BorderWidth="0px" BorderStyle="None" CssClass="formtext" 
                    style="overflow:auto;" ReadOnly="true" Width="100%"></asp:TextBox> 
            </td>
        </tr>
    </table>
    
    <br />
    <uc2:TopBlueDiv ID="RelatedJobBlueDiv" runat="server" />
    <asp:GridView ID="JobGridView" runat="server" AutoGenerateColumns="False" 
         DataKeyNames="JobID" OnRowDataBound="JobGridView_RowDataBound">
        <Columns>
            <asp:TemplateField>
                <HeaderTemplate>
		            <asp:Label id="Label1" runat="server" Text="Job ID"></asp:Label>
                </HeaderTemplate>            
                <ItemTemplate>
                    <asp:LinkButton ID="JobIDLinkButton" runat="server" CommandName="JobID" CommandArgument='<%# Eval("JobID") %>' Text='<%# Eval("JobID") %>' OnClick="JobIDLinkButton_Click" style="text-decoration:underline;"></asp:LinkButton>
                </ItemTemplate>
            </asp:TemplateField>
            <asp:TemplateField>
                <HeaderTemplate>
                    <asp:Label id="Label2" runat="server" Text="Status"></asp:Label>
                </HeaderTemplate>
                <ItemTemplate>
                    <asp:Label ID="TypeIDLabel" runat="server" Text='<%# Eval("TypeID") %>' Visible="false"></asp:Label>
                    <asp:Label ID="MaxMessageSeverityLabel" runat="server" Text='<%# Eval("maxMessageSeverity") %>' Visible="false"></asp:Label>			            
                    <asp:ImageButton id="MessagesImageButton" runat="server" width="16" height="16" style="vertical-align:middle"></asp:ImageButton>
                    <asp:Label ID="StatusIDLabel" runat="server" Text='<%# Eval("StatusID") %>' Visible="false"></asp:Label>                                        	
                    <asp:Image ID="StatusImage" runat="server" width="24" height="22" ImageUrl='<%# Eval("StatusGif") %>' style="vertical-align:middle"/>                        
                    <asp:Label ID="StatusLabel" runat="server" Text='<%# Eval("Status") %>'></asp:Label>
                </ItemTemplate>
                <HeaderStyle CssClass="NameHeader1" />
            </asp:TemplateField>                
            <asp:TemplateField>
                <HeaderTemplate>
			        <asp:Label id="Label3" runat="server">Started</asp:Label>
                </HeaderTemplate>                    
                <ItemTemplate>
                    <asp:Label ID="ProductionStartTimeLabel" runat="server" Text='<%# Eval("ProductionStartTime") %>'></asp:Label>
                </ItemTemplate>
            </asp:TemplateField>
        </Columns>
    </asp:GridView>
    </div>
</asp:Content>

