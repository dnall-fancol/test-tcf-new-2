<%@ page language="C#" autoeventwireup="true" inherits="ErrorPage, App_Web_errorpage.aspx.cdcab7d2" masterpagefile="~/DashboardMaster.master" stylesheettheme="Default" culture="auto:en-US" uiculture="auto:en-US" enablesessionstate="True" %>

<%@ MasterType VirtualPath="~/DashboardMaster.master" %>

<asp:content ID="ListContent" contentplaceholderid="MainContentPlaceHolder" runat="server">
<div id="GridDiv">
     <table id="BodyTable" cellspacing="0" cellpadding="0" width="100%" border="0" style="border-style:solid; border-color:Black">
        <tr valign="top" >
	        <td class="ErrorText" align="left">
                <asp:Label ID="Label1" runat="server" Text="&nbsp;Error occurred:"></asp:Label><br />
                <asp:Label ID="Label2" runat="server" Text="&nbsp;&nbsp;A system error has occurred."></asp:Label><br />
                <asp:Label ID="Label3" runat="server" Text="&nbsp;&nbsp;Sorry for the inconvenience."></asp:Label>
			    <table id="Table1" cellspacing="0" cellpadding="1" border="0" width="90%">
    			    <tr>
					    <td style="width:125">
					        <asp:linkbutton id="DetailsLinkButton" runat="server" Width="112px" OnClick="DetailsLinkButton_Click"></asp:linkbutton>
					    </td>
					    <td></td>
				    </tr>
				    <tr>
					    <td style="width:125"></td>
					    <td style="white-space:normal;">
						    <asp:Label id="ExceptionDetailsLabel" runat="server"></asp:Label>
					    </td>
				    </tr>
			    </table>
			    </td >
		    </tr>
	    </table>   
</div> 
</asp:content>