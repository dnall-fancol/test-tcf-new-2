<%@ page language="C#" autoeventwireup="true" inherits="DataSource_DataSourceEdit, App_Web_datasourceedit.aspx.82cb3b16" masterpagefile="~/DashboardNoHeaderMaster.master" stylesheettheme="Default" culture="auto:en-US" uiculture="auto:en-US" %>

<%@ Register Src="../UIControls/EditButtons.ascx" TagName="EditButtons" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/ValidationSum.ascx" TagName="ValidationSum" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>

<asp:content ID="ListContent" contentplaceholderid="MainContentPlaceHolder" runat="server">
        <xmpie:TopBlueDiv ID="DataSourceTopBlueDiv" runat="server"/>
        <xmpie:EditButtons ID="EditButtons1" runat="server" />
        <xmpie:StatusBar ID="StatusBar1" runat="server" />
        <div id="GridDiv" class="defaultGridDiv" >
        <xmpie:ValidationSum ID="ValidationSum1" runat="server" />
            <asp:Panel runat="server" ID="DataSourceTypePanel">
   		        <table border="0" cellspacing="4" cellpadding="0" style="width:100%;padding-left:10px">
        	 		<tr style="height:10px">
        	 		    <td colspan="2">&nbsp;</td>
        	 		 </tr>
   		            <tr>
                        <td style="width:150px;">
                            <asp:Label ID="TypeLabel" runat="server" CssClass="form-prompt" Text="Data Source Type:"></asp:Label>
                        </td>
   		                <td>
                            <asp:DropDownList ID="DataSourceTypeDropDownList" runat="server" CssClass="formtext" AutoPostBack="True" />
   		                </td>
   		            </tr>
   		            <tr>
				        <td class="formdivider" colspan="2">&nbsp;</td>
   		            </tr>
                </table>
             </asp:Panel>
             <input type="hidden" id="hfCampaignID" value="<%= CampaignID %>" />
             <input type="hidden" id="hfDataSourceID" value="<%= DataSourceID %>" />
            <asp:PlaceHolder ID="DataSourcePlaceHolder" runat="server"></asp:PlaceHolder>
            <div id="pnlXMSCheckinWarning" runat="server" visible="false" class="contWarning" style="height:40px;">
                <span class="">Warning: </span>
                <span class="formtext">Data in existing Data Source will be deleted and replaced with the uploaded Data Source.</span><br />
                <span class="formtext" style="padding-top:3px;">To keep the data in the existing Data Source, upload this file as a </span>
                <asp:LinkButton ID="lbNewDataSource" runat="server" OnClick="lbNewDataSource_Click" CausesValidation="false" CssClass="WebWizardLink">New Data Source</asp:LinkButton>
                <span class="formtext">.</span>
            </div>
            <asp:CustomValidator ID="CustomValidator1" runat="server" Display="None" EnableClientScript="False"/>
        </div>
</asp:content>


