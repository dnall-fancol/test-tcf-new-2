<%@ page language="C#" masterpagefile="~/DashboardNoHeaderMaster.master" autoeventwireup="true" inherits="DataSource_DataSourceExport, App_Web_datasourceexport.aspx.82cb3b16" stylesheettheme="Default" %>

<%@ Register Src="../UIControls/EditButtons.ascx" TagName="EditButtons" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/ValidationSum.ascx" TagName="ValidationSum" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/MessageBar.ascx" TagName="MessageBar" TagPrefix="xmpie" %>

<asp:content ID="ListContent" contentplaceholderid="MainContentPlaceHolder" runat="server">
<div>
    <xmpie:TopBlueDiv ID="DataSourceTopBlueDiv" runat="server"/>
    <xmpie:EditButtons ID="EditButtons1" runat="server" />
    <xmpie:MessageBar ID="MessageBar1" runat="server" />
    <div id="GridDiv" class="defaultGridDiv" >
    <xmpie:ValidationSum ID="ValidationSum1" runat="server" />
    <asp:Panel runat="server" ID="DataSourceTypePanel">
   	    <table border="0" cellspacing="4" cellpadding="0" style="width:100%;padding-left:10px">
            <tr style="padding-top:10px;">
        	    <td>
        	 	    <span class="form-promt"></span>
        	 	</td>
        	</tr>
        	<tr>
        	    <td>
        	 	    <span class="form-prompt">Select a Data Source type and then click <b>Export</b>:</span>
        	    </td>
        	</tr>
   		    <tr>
   		        <td>
                    <asp:DropDownList ID="DataSourceTypeDropDownList" runat="server" CssClass="formtext" AutoPostBack="True" />
   		        </td>
   		    </tr>
        </table>
    </asp:Panel>
    <asp:PlaceHolder ID="DataSourcePlaceHolder" runat="server"></asp:PlaceHolder>
    <asp:CustomValidator ID="CustomValidator1" runat="server" Display="None" EnableClientScript="False"/>
    </div>
    <input type="hidden" id="hfSaveButtonClientID" value="<%= SaveButtonClientID %>" />
    <input type="hidden" id="hfCancelButtonClientID" value="<%= CancelButtonClientID %>" />
    <input type="hidden" id="hfDataSourceName" value="<%= DataSourceName %>" />
    <div id="LoadingDiv" style="padding:20px; display:none;">
		<div class="uploadCpkgMain">
			<div class="progressFrame">
				<div class="progressFrameTop Relative">
					<div id="ProgressBarTxtInfo" class="ProgressBarTxtInfo">
						Processing
					</div>
				</div>
				<div class="contCpkgUploadProgress">
					<div class="processingTitle">Exporting Data Source, please wait...</div>
					<img src="../Images/upload-waiting.gif" style="vertical-align:middle;" alt="" />
				</div>
			</div>
		</div>
    </div>
    <iframe id="iframeDownloadFile" width="0" height="0" frameborder="0"></iframe>
    <div id="ExportDiv" style="padding:20px; display:none;">
        <div>The exported Data Source <b><%= DataSourceName %></b> is ready for download.</div>
        <div style="padding-top:10px;">
            <a id="aDownloadDataSource" href="#" class="hyperlinkformtext">Click here</a>
            <span> if download doesn't start automatically.</span>
        </div>
    </div>
</div>

<script type="text/javascript" src="../Scripts/PagesJS/DataSourceExport.min.js?BuildNum=<!-- #include virtual='/XmpieDashboard/BuildNumber.txt' -->"></script>

<script type="text/javascript">
$(document).ready(function()
{
    DataSourceExport_InitEvents("<%= DataSourceID %>");
});
</script>
</asp:content>
