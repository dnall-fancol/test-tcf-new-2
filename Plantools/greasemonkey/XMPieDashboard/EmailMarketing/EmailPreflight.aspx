<%@ page title="" language="C#" masterpagefile="~/DashboardWithLeftDivMaster.master" autoeventwireup="true" inherits="EmailMarketing_EmailPreflight, App_Web_emailpreflight.aspx.9a67a2de" stylesheettheme="Default" %>

<%@ MasterType VirtualPath="~/DashboardWithLeftDivMaster.master" %>

<%@ Register Src="../Campaign/CampaignComponents.ascx" TagName="CampaignComponents" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/EditButtons.ascx" TagName="EditButtons" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/ValidationSum.ascx" TagName="ValidationSum" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>
<%@ Register Src="EmailSpamNote.ascx" TagName="EmailSpamNote" TagPrefix="xmpie" %> 
<%@ Register Src="../Production/ProductionRecipientRange.ascx" TagName="ProductionRecipientRange"
    TagPrefix="xmpie" %>
  <%@ Register Src="../Production/ProductionPrintProduction.ascx" TagName="ProductionPrintProduction"
    TagPrefix="xmpie" %>
<%@ Register Src="../Production/ProductionEmailValidations.ascx" TagName="ProductionEmailValidations"
    TagPrefix="xmpie" %>
 
<asp:content ID="Content1" contentplaceholderid="LeftContentPlaceHolder" runat="server">
    <xmpie:CampaignComponents id="CampaignComponentsList" runat="server">
    </xmpie:CampaignComponents>
</asp:content>

<asp:content ID="ListContent" contentplaceholderid="RightContentPlaceHolder" runat="server">
    <xmpie:TopBlueDiv ID="EmailTopBlueDiv" runat="server" />
    <xmpie:EditButtons ID="EditButtons1" runat="server" />
    <div id="GridDiv" style="height:100%;overflow:auto;">
    <xmpie:ValidationSum ID="ValidationSum1" runat="server" />    
    <xmpie:StatusBar ID="StatusBar1" runat="server" />
    <table border="0" cellspacing="4" cellpadding="0">
        <tr>
            <td style="vertical-align:top;">
                <table border="0" cellspacing="2" cellpadding="0">
                    <tr valign="middle" >
                        <td style="padding-left:13px; padding-top:5px;" colspan="4">
                            <span class="formtext">
                                Preflight simulates email sending and validates that the email document was generated,<br />
                                it has valid document structure and legal email addresses were set.
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <xmpie:ProductionRecipientRange ID="ProductionRecipientRange1" runat="server" />
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <xmpie:ProductionPrintProduction ID="ProductionPrintProduction1" runat="server" />
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <xmpie:ProductionEmailValidations ID="ProductionEmailValidations1" runat="server" />
                        </td>
                    </tr>
                </table>
            </td>
            <td style="padding-left:100px; vertical-align:top; padding-top:15px;">
                <xmpie:EmailSpamNote ID="EmailSpamNote1" runat="server" />
            </td> 
        </tr>
	</table>
</div>

<script language="javascript" type="text/javascript">
    addOnloadEvent(OnLoadPrintProduction);
</script>  
</asp:Content>


