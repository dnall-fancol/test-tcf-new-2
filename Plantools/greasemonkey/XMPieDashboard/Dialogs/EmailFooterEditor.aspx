<%@ page title="" language="C#" masterpagefile="~/DashboardNoHeaderMaster.master" autoeventwireup="true" inherits="EmailMarketing_EmailFooterEdit, App_Web_emailfootereditor.aspx.c5a128b7" stylesheettheme="Default" %>

<%@ Register Src="../UIControls/EditButtons.ascx" TagName="EditButtons" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/ValidationSum.ascx" TagName="ValidationSum" TagPrefix="xmpie" %>
<%@ Register Src="~/RadControls/Editor/RadEditor.ascx" TagName="RadEditor" TagPrefix="xmpie" %>

<asp:Content ID="Content1" ContentPlaceHolderID="MainContentPlaceHolder" Runat="Server">
    <div style="background-color:#e8f3f7; height:10px;"></div>
    <xmpie:EditButtons ID="EditButtons1" runat="server" />
    <div style="height:100%;overflow:hidden;">
        <xmpie:ValidationSum ID="ValidationSum1" runat="server" />    
        <xmpie:StatusBar ID="StatusBar1" runat="server" />
        <input type="hidden" id="hfEditorType" runat="server" />
        <div style="padding:10px;">
            <xmpie:RadEditor ID="ucRadEditor" runat="server" />
        </div>
    </div>
    
<script type="text/javascript" language="javascript">
$(document).ready(function()
{
    var editorType = $("#<%= hfEditorType.ClientID %>").val();
    var $pnlEmailFooter = null;
    
    if (editorType.toLowerCase() == "html")
    {
        $pnlEmailFooter = window.parent.jQuery(".pnlEmailHtmlFooter");
    }
    else 
    {
        $pnlEmailFooter = window.parent.jQuery(".pnlEmailTextFooter");
    }
    
    RadEditSetContent($pnlEmailFooter.html());       
});

function SaveEmailHtmlFooter()
{
    var $pnlEmailHtmlFooter = window.parent.jQuery(".pnlEmailHtmlFooter");
    var $hfEmailHtmlFooter = window.parent.jQuery(".hfEmailHtmlFooter");
    if ($pnlEmailHtmlFooter == null)
        return;
    
    var editorContent = RadEditGetContent();
    editorContent = editorContent.replace(
        "href=\"%7B%7BXMPie.Email.Commercial.UnsubscribeURL%7D%7D\"",
        "href=\"{{XMPie.Email.Commercial.UnsubscribeURL}}\"");
    $hfEmailHtmlFooter.val(EncodeXmlSpecialCharacters(editorContent));
    $pnlEmailHtmlFooter.html(editorContent);
}

function SaveEmailTextFooter()
{
    var $pnlEmailTextFooter = window.parent.jQuery(".pnlEmailTextFooter");
    var $hfEmailTextFooter = window.parent.jQuery(".hfEmailTextFooter");
    if ($pnlEmailTextFooter == null)
        return;
        
    var editorContent = RadEditGetContent();
    $hfEmailTextFooter.val(EncodeXmlSpecialCharacters(editorContent));
    $pnlEmailTextFooter.html(RadEditGetContent());
}
</script>
</asp:Content>

