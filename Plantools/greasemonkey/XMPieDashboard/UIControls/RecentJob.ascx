<%@ control language="C#" autoeventwireup="true" inherits="UIControls_RecentJob, App_Web_recentjob.ascx.ccb98de5" %>
<%@ Register Assembly="RadAjax.Net2" Namespace="Telerik.WebControls" TagPrefix="radA" %>

<asp:Panel ID="RecentJobPanel" runat="server">
<iframe frameborder="0" id="DownloadJob" name="DownloadJob" height="0" width="0"></iframe>
<table border="0" cellspacing="4" cellpadding="0">
	<tr>
	    <td valign="top" style="width:150px">
	  	    <asp:Label ID="RecentJobLabel" runat="server" CssClass="form-prompt" Text="Recent Job:"></asp:Label>
	  	</td>
	  	<td valign="top">
            <table border="0" cellspacing="4" cellpadding="0">
		        <tr>
			        <td style="width:16" id="MessagesTD" runat="server">
                        <asp:ImageButton id="MessagesImageButton" runat="server" width="16" height="16"></asp:ImageButton>	
                    </td>
			        <td style="width:24">
			            <asp:Image ID="StatusImage" runat="server" width="24" height="22" />
			        </td>
			        <td style="width:100%">
			            <asp:Label ID="JobOutputTypeLabel" runat="server" CssClass="formtext"></asp:Label>
			        </td>
		        </tr>
		        <tr>
			        <td colspan="3">
			            <asp:Label ID="JobSubmitTitleLabel" runat="server" CssClass="formtext" Text="Submitted:"></asp:Label>
			            &nbsp;<asp:Label ID="JobSubmitLabel" runat="server" CssClass="formtext"></asp:Label>
			        </td>
		        </tr>
	        </table>		  	
		</td>
    </tr>
 </table>    
</asp:Panel>
<radA:RadAjaxTimer ID="RadAjaxTimer1" runat="server" AutoStart="false" OnTick="RadAjaxTimer1_Tick" />