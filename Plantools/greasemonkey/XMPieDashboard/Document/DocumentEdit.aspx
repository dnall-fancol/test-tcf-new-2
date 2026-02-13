<%@ page language="C#" autoeventwireup="true" inherits="Document_DocumentEdit, App_Web_documentedit.aspx.49b3123a" masterpagefile="~/DashboardNoHeaderMaster.master" stylesheettheme="Default" culture="auto:en-US" uiculture="auto:en-US" %>

<%@ Register Src="../UIControls/EditButtons.ascx" TagName="EditButtons" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/ValidationSum.ascx" TagName="ValidationSum" TagPrefix="xmpie" %>

<%@ Reference Control="DocumentTextStream.ascx" %>

<asp:content ID="ListContent" contentplaceholderid="MainContentPlaceHolder" runat="server">
    <xmpie:TopBlueDiv ID="DocumentTopBlueDiv" runat="server"/>
    <xmpie:EditButtons ID="EditButtons1" runat="server" />
    
    <div >

        <xmpie:StatusBar ID="StatusBar1" runat="server" /> 
        <xmpie:ValidationSum ID="ValidationSum1" runat="server" />   
        <asp:Panel runat="server" ID="DocumentTypePanel">
   		    <table border="0" cellspacing="4" cellpadding="0" width="100%">
   		        <tr>
	                <td style="width:7px"></td>
                    <td style="width:170px">
                        <asp:Label ID="DocumentSourceLabel" runat="server" CssClass="form-prompt" Text="Document Source:"></asp:Label>
                    </td>
   		            <td>
                        <asp:DropDownList ID="DocumentEditActionDropDownList" runat="server" CssClass="formtext" AutoPostBack="True">
                        </asp:DropDownList>
                        <asp:Label ID="DocumentEditActionLabel" runat="server" CssClass="formtext" Visible="false" ></asp:Label>  		        
   		            </td>
   		        </tr>
   		        <tr>
				    <td class="formdivider" colspan="3">&nbsp;</td>
   		        </tr>
            </table>
         </asp:Panel>
        <input type="hidden" id="hfCampaignID" value="<%= CampaignID %>" />
        <input type="hidden" id="hfDocumentID" value="<%= DocumentID %>" />
        <input type="hidden" id="hfDocumentName" value="<%= DocumentName %>" />
        <asp:PlaceHolder ID="DocumentPlaceHolder" runat="server" EnableViewState="False"></asp:PlaceHolder>
        <asp:CustomValidator ID="CustomValidator1" runat="server" Display="None" EnableClientScript="False"/>
    </div>

<asp:Label ID="Label1" runat="server"></asp:Label>
    
<script language="javascript" type="text/javascript">
addOnloadEvent(OnLoadPrintProduction);
        
function pageLoad(sender, args)
{
    addOnFocusEventToControls();
}

$(document).ready(function()
{
    $(".EmailMarketing_CloseDocumentDialog").click(function() 
    { 
        EmailMarketing_CloseDocumentDialog();
    });
});   

function EmailMarketing_CloseDocumentDialog()
{
    //close new document menu
    window.parent.jQuery(".divNewDocumentMenu").hide();

    //close parent manu
    DestroyJQueryDialog();
    return false;
}
</script>
    
</asp:content>


