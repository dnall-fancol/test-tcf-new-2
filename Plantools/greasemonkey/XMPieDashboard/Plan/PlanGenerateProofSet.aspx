<%@ page language="C#" autoeventwireup="true" inherits="Plan_PlanGenerateProofSet, App_Web_plangenerateproofset.aspx.58f3eb61" masterpagefile="~/DashboardWithLeftDivMaster.master" stylesheettheme="Default" culture="auto:en-US" uiculture="auto:en-US" %>

<%@ MasterType VirtualPath="~/DashboardWithLeftDivMaster.master" %>

<%@ Register Src="../Campaign/CampaignComponents.ascx" TagName="CampaignComponents" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/EditButtons.ascx" TagName="EditButtons" TagPrefix="xmpie" %>
<%@ Register Src="../Production/ProductionRecipient.ascx" TagName="ProductionRecipient"
    TagPrefix="xmpie" %>
<%@ Register Src="../Production/ProductionRecipientRange.ascx" TagName="ProductionRecipientRange"
    TagPrefix="xmpie" %>
<%@ Register Src="../Production/ProductionPrintProduction.ascx" TagName="ProductionPrintProduction"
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
        <xmpie:StatusBar ID="StatusBar1" runat="server" />
        <xmpie:RecipientTableNotMatchToPlanMessage ID="ucRecipientTableNotMatchToPlanMessage" runat="server" Visible="false" />
        <xmpie:ValidationSum ID="ValidationSum1" runat="server" />    
        <xmpie:ProductionRecipient ID="ProductionRecipient1" runat="server" />
        <xmpie:ProductionRecipientRange ID="ProductionRecipientRange1" runat="server" />
        <xmpie:ProductionPrintProduction ID="ProductionPrintProduction1" runat="server" />
    </div>
   <script language="javascript" type="text/javascript">
        addOnloadEvent(OnLoadPrintProduction);
    </script>    
</asp:content>
