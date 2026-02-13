<%@ page language="C#" autoeventwireup="true" inherits="Document_DocumentDeploy, App_Web_documentdeploy.aspx.49b3123a" masterpagefile="~/DashboardWithLeftDivMaster.master" stylesheettheme="Default" culture="auto:en-US" uiculture="auto:en-US" %>

<%@ MasterType VirtualPath="~/DashboardWithLeftDivMaster.master" %>

<%@ Register Src="../Campaign/CampaignComponents.ascx" TagName="CampaignComponents" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/EditButtons.ascx" TagName="EditButtons" TagPrefix="xmpie" %>
<%@ Register Src="../Production/ProductionRecipient.ascx" TagName="ProductionRecipient"
    TagPrefix="xmpie" %>
<%@ Register Src="../Production/ProductionWebAssetAndResourcePath.ascx" TagName="ProductionWebAssetAndResourcePath"
    TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/ValidationSum.ascx" TagName="ValidationSum" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/RecipientTableNotMatchToPlanMessage.ascx" TagName="RecipientTableNotMatchToPlanMessage" TagPrefix="xmpie" %>

<asp:content ID="Content1" contentplaceholderid="LeftContentPlaceHolder" runat="server">
    <xmpie:CampaignComponents id="CampaignComponentsList" runat="server">
    </xmpie:CampaignComponents>
</asp:content>
<asp:content ID="ListContent" contentplaceholderid="RightContentPlaceHolder" runat="server">
    <xmpie:TopBlueDiv ID="DocTopBlueDiv" runat="server" />
    <xmpie:EditButtons ID="EditButtons1" runat="server" />
    <div id="GridDiv" style="height:100%;overflow:auto;">
        <xmpie:ValidationSum ID="ValidationSum1" runat="server" />    
        <xmpie:StatusBar ID="StatusBar1" runat="server" />
        <xmpie:RecipientTableNotMatchToPlanMessage ID="ucRecipientTableNotMatchToPlanMessage" runat="server" Visible="false" />
        <xmpie:ProductionRecipient ID="ProductionRecipient1" runat="server" />
        <xmpie:ProductionWebAssetAndResourcePath ID="ProductionWebAssetAndResourcePath1" runat="server" />
    </div>
    <script language="javascript">
        addOnloadEvent(OnLoadWebProduction);
    </script>
</asp:content>

