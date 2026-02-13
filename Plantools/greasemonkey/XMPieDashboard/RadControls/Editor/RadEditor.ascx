<%@ control language="C#" autoeventwireup="true" inherits="RadControls_Editor_RadEditor, App_Web_radeditor.ascx.44e56e65" %>

<%@ Register Assembly="Telerik.Web.UI" Namespace="Telerik.Web.UI" TagPrefix="telerik" %>
<%@ Register Src="~/RadControls/Editor/InsertImage.ascx" TagName="InsertImage" TagPrefix="xmpie" %>

<style type="text/css">
body
{
	overflow:auto !important;
}

.Telerik.RadEditor .reTool .InsertADOR
{
	background : Transparent url('/XMPieDashboard/RadControls/Editor/images/Insert_ADOR.png') center no-repeat;
	width:71px !important;
	display:block !important;
	border:0px;
	vertical-align:middle !important;
}

.Telerik.RadEditor .reTool .InsertADOR:hover
{
	background : Transparent url('/XMPieDashboard/RadControls/Editor/images/Insert_ADOR_hover.png') center no-repeat;
	width:71px !important;
	display:block !important;
	vertical-align:middle !important;
}

.Telerik.RadEditor .reTool .InsertEmailHtmlFooter,
.Telerik.RadEditor .reTool .InsertEmailTextFooter
{
	background : Transparent url('/XMPieDashboard/RadControls/Editor/images/Insert_Email_Footer.png') center no-repeat;
	width:100px !important;
	display:block !important;
	vertical-align:middle !important;
}

.Telerik.RadEditor .reTool .InsertEmailHtmlFooter:hover, 
.Telerik.RadEditor .reTool .InsertEmailTextFooter:hover
{
	background : Transparent url('/XMPieDashboard/RadControls/Editor/images/Insert_Email_Footer_hover.png') center no-repeat;
	width:100px !important;
	display:block !important;
	vertical-align:middle !important;
}
</style>

<div style="clear:both;">
    <telerik:RadEditor EnableViewState="false" EnableResize="true" ID="RadEditor1" runat="server" Skin="Telerik"  OnClientModeChange="OnClientModeChange" OnClientPasteHtml="OnClientPasteHtml">
        <Content>
        </Content>
    </telerik:RadEditor>
</div>
<input type="hidden" id="hfEmailHtmlFooter" value="<%= EmailHtmlFooter %>" />
<input type="hidden" id="hfEmailTextFooter" value="<%= EmailTextFooter %>" />
<div id="AdorSelector" title="Choose an ADOR" class="InsertAdorDialog" style="display:none; padding-top:5px;">
    <div style="width:100%;height:100%;">
        <div id="DialogContentDiv" style="height:320px; overflow:auto;">
            <asp:DataList ID="dlADORs" runat="server" style="vertical-align:middle;">
                <ItemTemplate>
                    <input type="radio" id="rbADOR" runat="server" class="rbADOR" />
                    <asp:Image ID="imgADOR" runat="server" CssClass="Image" />
                    <asp:Label ID="lblADOR" runat="server" CssClass="InsertFieldLinkButton" ForeColor="RoyalBlue"></asp:Label>
                </ItemTemplate>
            </asp:DataList>
        </div>
        <div id="DialogButtonsDiv" class="DialogButtonsDiv">
            <input type="button" id="btnInsertADOR" value="OK" class="WizardButton" onmouseover="changeButton(this, 'WizardButtonOver')" onmouseout="changeButton(this, 'WizardButton')" />
            <input type="button" id="btnCloseInsertADOR" value="Cancel" style="margin-left:10px;" class="WizardButton" onmouseover="changeButton(this, 'WizardButtonOver')" onmouseout="changeButton(this, 'WizardButton')"/>
        </div>
    </div>
</div>

<div id="DialogInsertImage" title="Insert an Image" class="InsertImageDialog" style="display:none; padding-top:5px;">
    <div style="width:100%;height:100%;">

        <div style="padding:5px;">
            <div id="contInsertImage" style="height:65px; overflow:auto;">
          
                <xmpie:InsertImage ID="InsertImage1" runat="server" />

            </div>
            <div id="contInsertImageFooter" class="DialogButtonsDiv">
                <input type="button" id="btnInsertImageOk" value="OK" class="WizardButton" onmouseover="changeButton(this, 'WizardButtonOver')" onmouseout="changeButton(this, 'WizardButton')" />
                <input type="button" id="btnInsertImageCancel" value="Cancel" style="margin-left:10px;" class="WizardButton" onmouseover="changeButton(this, 'WizardButtonOver')" onmouseout="changeButton(this, 'WizardButton')"/>
            </div>
        </div>
    </div>
</div>

<div id="hidTmpCont" style="display:none;"></div>

<script type="text/javascript" language="javascript" src="/XMPieDashboard/RadControls/Editor/Scripts/radEditor.js?Ver=<%=XMPieDashboard.Utils.GetVersionNumber()%>"></script>
<script type="text/javascript" language="javascript" src="/XMPieDashboard/Scripts/ajaxupload.3.0.js?Ver=<%=XMPieDashboard.Utils.GetVersionNumber()%>"></script>

<script language="javascript" type="text/javascript">

var IsFooterMode = '<%=DisplayInsertEmailFooterButton%>' == 'False';
Sys.Application.add_load(function() 
{
    var editor = $find("<%=RadEditor1.ClientID%>"); //get a reference to RadEditor's client object
    RadEditOnClientLoad(editor);
});

   var proxyImageBase = '<%=XMPieDashboard.Utils.TmpUrlPerSession%>';
   var srcGraphicAdorParam = '<%=XMPieDashboard.OnlineEditorUtils.srcGraphicAdorParam %>';
   var srcGraphicAdor = '<%=XMPieDashboard.OnlineEditorUtils.srcGraphicAdor %>';

   $(document).ready(function () {
   	SetCustomButton("InsertEmailHtmlFooter", 103);
   	SetCustomButton("InsertEmailTextFooter", 103);

   	var widthInsertADOR = 80;
   	SetCustomButton("InsertADOR", widthInsertADOR);
   	if ($.browser.msie)
   		$(".InsertADOR").parent().parent().parent().css("width", (widthInsertADOR + 10).toString() + "px"); //IE Fix


   	InitInsertAdorControl();
   	InitInsertImageControl();
   	AllowResize();
   	InitUploadImage();

   	//Hide Insert Image in footer edit
   	if (IsFooterMode)
   		$(".InsertImage").closest("ul").hide();

   	//Fix Chrome bug in toolbar
   	if (/chrome/.test(navigator.userAgent.toLowerCase()))
   		$(".reToolbarWrapper").width("900px");
   });

function SetCustomButton(inButtonClass, inWidth)
{
    var $customButton = $("." + inButtonClass);
    $customButton.parent().parent().css("width", inWidth.toString() + "px");
    $customButton.parent().css("width", inWidth.toString() + "px");
    $customButton.parent().css("display", "inline");
}

function OnClientModeChange(editor, args)
{
	//http://www.telerik.com/help/aspnet-ajax/setbuttonstate.html
	var mode = editor.get_mode();
   if (mode == 2) //html mode
   {
       setTimeout(function()
          {
              //EnableToolbarButton(editor, "InsertEmailTextFooter");
              //EnableToolbarButton(editor, "InsertEmailHtmlFooter");
              //EnableToolbarButton(editor, "InsertADOR");
             var editorContent = RadEditGetContent();
              editorContent = editorContent.replace(
                "href=\"%7B%7BXMPie.Email.Commercial.UnsubscribeURL%7D%7D\"",
                "href=\"{{XMPie.Email.Commercial.UnsubscribeURL}}\"");
              RadEditSetContent(editorContent);
          }, 0);
   }

    RadEditFixUrls(mode == 2);
}

function EnableToolbarButton(editor, inButtonName)
{
    var tool = editor.getToolByName(inButtonName);
    if (tool != null)
        tool.setState(0);
}

//Allow resize when window resize by disabling min-width and EnableResize="false"
function AllowResize() {
	var items = $(".RadEditor").filter("div");
	try{ //Bug in IE7
		items.each(function (index) {
			var that = $(this);
			if (that.css("min-width")) {
				that.css("min-width", "inherit")
			}
		});
	}
	catch(ex){}
}

//Upload Image:
function InitUploadImage()
{
	var btn = $("a[title='Insert Image']");
	if (btn.length > 0) {
		new AjaxUpload(btn[0],
            {
            	action: '<%=ResolveClientUrl("~/Handlers/UploadFileQQ.ashx") + "?AspSessionId=" + Session.SessionID%>',
            	params: { AspSessionId: "<%=Session.SessionID %>" },
            	allowedExtensions: ['jpg', 'jpeg', 'png', 'gif'],
            	onSubmit: ValidateImage,
            	onComplete: OnUploadComplete
            });

		btn.mouseover(function () {
			LastCurPosRange = RadEditGlobalEditor.getSelection().getRange(); //To Fix Cursor position in IE

		});
	}
}

function RadEditor_GetHtmlContent()
{
    var editor = $find("<%=RadEditor1.ClientID%>"); //get a reference to RadEditor's client object
    return editor.get_html(true);
}

function RadEditor_GetTextContent()
{
    var editor = $find("<%=RadEditor1.ClientID%>"); //get a reference to RadEditor's client object
    return editor.get_text();
}
</script>
