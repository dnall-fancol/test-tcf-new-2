<%@ page language="C#" autoeventwireup="true" inherits="Document_DocumentProcessINDD, App_Web_documentprocessindd.aspx.49b3123a" masterpagefile="~/DashboardWithLeftDivMaster.master" stylesheettheme="Default" culture="auto:en-US" uiculture="auto:en-US" %>

<%@ MasterType VirtualPath="~/DashboardWithLeftDivMaster.master" %>

<%@ Register Assembly="Telerik.Web.UI" Namespace="Telerik.Web.UI" TagPrefix="telerik" %>
<%@ Register Src="../Campaign/CampaignComponents.ascx" TagName="CampaignComponents" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/EditButtons.ascx" TagName="EditButtons" TagPrefix="xmpie" %>
<%@ Register Src="../Production/ProductionRecipient.ascx" TagName="ProductionRecipient"
    TagPrefix="xmpie" %>
<%@ Register Src="../Production/ProductionRecipientRange.ascx" TagName="ProductionRecipientRange"
    TagPrefix="xmpie" %>
<%@ Register Src="../Production/ProductionPrintCopies.ascx" TagName="ProductionPrintCopies"
    TagPrefix="xmpie" %>
<%@ Register Src="../Production/ProductionPrintPolicies.ascx" TagName="ProductionPrintPolicies"
    TagPrefix="xmpie" %>
<%@ Register Src="../Production/ProductionPrintProduction.ascx" TagName="ProductionPrintProduction"
    TagPrefix="xmpie" %>
<%@ Register Src="../Production/ProductionPrintImposition.ascx" TagName="ProductionPrintImposition"
    TagPrefix="xmpie" %>
<%@ Register Src="../Production/ProductionPrintJDF.ascx" TagName="ProductionPrintJDF"
    TagPrefix="xmpie" %>
<%@ Register Src="../Production/ProductionPrintAdvanced.ascx" TagName="ProductionPrintAdvanced"
    TagPrefix="xmpie" %>
<%@ Register Src="../Production/ProductionTracking.ascx" TagName="ProductionTracking"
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
        <xmpie:ProductionRecipientRange ID="ProductionRecipientRange1" runat="server" />
        <xmpie:ProductionPrintProduction ID="ProductionPrintProduction1" runat="server" />
        <xmpie:ProductionTracking ID="ProductionTracking1" runat="server" />
        <xmpie:ProductionPrintPolicies ID="ProductionPrintPolicies1" runat="server" />
        <xmpie:ProductionPrintCopies ID="ProductionPrintCopies1" runat="server" />
        <xmpie:ProductionPrintImposition ID="ProductionPrintImposition1" runat="server" />
        <xmpie:ProductionPrintAdvanced id="ProductionPrintAdvanced1" runat="server" />
        <xmpie:ProductionPrintJDF ID="ProductionPrintJDF1" runat="server" />
    </div>
<script language="javascript">
addOnloadEvent(OnLoadPrintProduction);

$(document).ready(function() {
    $(".SmallHelpItem").mouseover(function() {
        $(this).removeClass("SmallHelpButton");
        $(this).addClass("SmallHelpButtonOver");
        return false;
    });

    $(".SmallHelpItem").mouseout(function() {
        $(this).removeClass("SmallHelpButtonOver");
        $(this).addClass("SmallHelpButton");
        return false;
    });
});
</script>
<telerik:RadAjaxManager ID="RadAjaxManager1" runat="server">
</telerik:RadAjaxManager>
</asp:content>