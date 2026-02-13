<%@ page language="C#" autoeventwireup="true" inherits="Document_DocumentProcessHtml, App_Web_documentprocesshtml.aspx.49b3123a" masterpagefile="~/DashboardWithLeftDivMaster.master" stylesheettheme="Default" culture="auto:en-US" uiculture="auto:en-US" %>

<%@ MasterType VirtualPath="~/DashboardWithLeftDivMaster.master" %>

<%@ Register Src="../Campaign/CampaignComponents.ascx" TagName="CampaignComponents" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/EditButtons.ascx" TagName="EditButtons" TagPrefix="xmpie" %>
<%@ Register Src="../Production/ProductionRecipient.ascx" TagName="ProductionRecipient"
    TagPrefix="xmpie" %>
<%@ Register Src="../Production/ProductionRecipientRange.ascx" TagName="ProductionRecipientRange"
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
    <xmpie:StatusBar ID="StatusBar1" runat="server" />
    <xmpie:RecipientTableNotMatchToPlanMessage ID="ucRecipientTableNotMatchToPlanMessage" runat="server" Visible="false" />
    <xmpie:ValidationSum ID="ValidationSum1" runat="server" />
    <xmpie:ProductionRecipient ID="ProductionRecipient1" runat="server" />
    <xmpie:ProductionRecipientRange ID="ProductionRecipientRange1" runat="server" />
    <xmpie:ProductionWebAssetAndResourcePath ID="ProductionWebAssetAndResourcePath1" runat="server" />

    <div class="ProductionSectionPadding">
    <asp:HiddenField ID="SectionOpen" runat="server" Value="0"/>
    <div id="OutputTitlePanel" runat="server" class="ProductionSectionTitle">
	    <img id="OutputImage" src="/XMPieDashboard/Images/minus.gif" alt="" runat="server" style="vertical-align:middle"/>
	    <asp:Label ID="OutputTitleLabel" runat="server" Text="Mailing List Output" CssClass="SectionTitle"></asp:Label>
    </div>
    <div id="OutputPanel" runat="server" class="ProductionSection">
        <table border="0" cellspacing="4" cellpadding="0">
            <tr valign="middle"> 
                <td >
                    <asp:Label ID="StoreTypeLabel" runat="server" CssClass="form-prompt" Text="Store As"></asp:Label>
		        </td>
                <td>
                    <asp:DropDownList ID="StoreTypeDropDownList" runat="server" CssClass="formtext">
                        <asp:ListItem Value="MDB" Text="Access File"></asp:ListItem>
                        <asp:ListItem Value="XLS" Text="Excel File"></asp:ListItem>
                    </asp:DropDownList>
		        </td>        
	        </tr>	
           <tr valign="middle"> 
                <td >
                    <asp:Label ID="EmailLabel" runat="server" CssClass="form-prompt" Text="Email"></asp:Label>
		        </td>
                <td>
                    <asp:DropDownList ID="EmailDropDownList" runat="server" CssClass="formtext">
                    </asp:DropDownList>
		        </td>        
	        </tr>		
           <tr valign="middle"> 
                <td >
                    <asp:Label ID="SenderLabel" runat="server" CssClass="form-prompt" Text="Sender"></asp:Label>
		        </td>
                <td>
                    <asp:DropDownList ID="SenderDropDownList" runat="server" CssClass="formtext">
                    </asp:DropDownList>
		        </td>        
	        </tr>		
           <tr valign="middle"> 
                <td >
                    <asp:Label ID="SubjectLabel" runat="server" CssClass="form-prompt" Text="Subject"></asp:Label>
		        </td>
                <td>
                    <asp:DropDownList ID="SubjectDropDownList" runat="server" CssClass="formtext">
                    </asp:DropDownList>
		        </td>        
	        </tr>			    	    	    	
        </table> 
        </div>   
    </div>
    </div>
    <script language="javascript" type="text/javascript">
        addOnloadEvent(OnLoadWebProduction);
    </script>    
</asp:content>


