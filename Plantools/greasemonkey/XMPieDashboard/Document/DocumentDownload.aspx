<%@ page language="C#" autoeventwireup="true" inherits="Document_DocumentDownload, App_Web_documentdownload.aspx.49b3123a" masterpagefile="~/DashboardWithLeftDivMaster.master" stylesheettheme="Default" culture="auto:en-US" uiculture="auto:en-US" %>

<%@ MasterType VirtualPath="~/DashboardWithLeftDivMaster.master" %>

<%@ Register Src="../Campaign/CampaignComponents.ascx" TagName="CampaignComponents" TagPrefix="uc1" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="uc2" %>
<%@ Register Src="../UIControls/EditButtons.ascx" TagName="EditButtons" TagPrefix="uc3" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>

<asp:content ID="Content1" contentplaceholderid="LeftContentPlaceHolder" runat="server">
    <uc1:CampaignComponents id="CampaignComponentsList" runat="server">
    </uc1:CampaignComponents>
</asp:content>
<asp:content ID="ListContent" contentplaceholderid="RightContentPlaceHolder" runat="server">
    <uc2:TopBlueDiv ID="DocTopBlueDiv" runat="server" TitleText="Document" />
    <uc3:EditButtons ID="EditButtons1" runat="server" />
    <xmpie:StatusBar ID="StatusBar1" runat="server" />
    <table border="0" cellspacing="4" cellpadding="0">
        <tr>
            <td width="10"></td>
            <td>
                <asp:Label ID="DownloadTypeLabel" runat="server" CssClass="form-prompt" Text="What would you like to download:"></asp:Label>
            </td>
        </tr>
        <tr>
            <td width="10"></td>
            <td>
                <asp:RadioButtonList ID="DownloadTypeRadioButtonList" runat="server" CssClass="formtext">
                    <asp:ListItem value="dpkg" Text="Document Package" Selected="True"></asp:ListItem>
                    <asp:ListItem value="layout" Text="Original file"></asp:ListItem>
                </asp:RadioButtonList>
            </td> 
        </tr>
    </table>       
</asp:content>

