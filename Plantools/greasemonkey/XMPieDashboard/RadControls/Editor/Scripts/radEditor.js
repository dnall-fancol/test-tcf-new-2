var RadEditGlobalEditor = null;
var LastCurPosRange = null; //To Fix Cursor position in IE


function RadEditOnClientLoad(editor) {
	RadEditGlobalEditor = editor;
	Telerik.Web.UI.Editor.CommandList["InsertADOR"] = RadEditInsertADOR;
	Telerik.Web.UI.Editor.CommandList["InsertEmailHtmlFooter"] = RadEditInsertEmailHtmlFooter;
	Telerik.Web.UI.Editor.CommandList["InsertEmailTextFooter"] = RadEditInsertEmailTextFooter;
	Telerik.Web.UI.Editor.CommandList["InsertImage"] = function () { }; //Do Nothing
	var toolAdapter = editor.get_toolAdapter();
	toolAdapter.isIE = true;
	setTimeout("jQuery('#RadEditDiv').fadeIn('slow');", 100);


}

function RadEditGetContent() {
	if (!RadEditGlobalEditor) {
		var f = function () { RadEditGetContent(); };
		setTimeout(f, 50);
		return;
	}

	var content = RadEditGlobalEditor.get_html(true);
	return content;
}

function RadEditSetContent(inContent) {
	if (!RadEditGlobalEditor) {
		var f = function () { RadEditSetContent(inContent); };
		setTimeout(f, 50);
		return;
	}

	RadEditGlobalEditor.set_html(inContent);
}

function RadEditInsertEmailHtmlFooter(commandName, editor, args) {
	var emailFooter = $("#hfEmailHtmlFooter").val();
	InsertEmailFooter(emailFooter);
}

function RadEditInsertEmailTextFooter(commandName, editor, args) {
	var emailFooter = $("#hfEmailTextFooter").val();
	InsertEmailFooter(emailFooter);
}

function InsertEmailFooter(inEmailFooter) {
	if (jQuery.browser.msie) {
		var filterIE = RadEditGlobalEditor.get_filtersManager().getFilterByName("IEKeepObjectParamsFilter");
		emailFooter = (filterIE) ? filterIE.getDesignContent(inEmailFooter) : inEmailFooter;
	}

	RadEditGlobalEditor.setFocus();
	RadEditGlobalEditor.pasteHtml(inEmailFooter);
	return false;
}

function InitInsertAdorControl() {
	//change group name of ADORs radio buttons
	$(".rbADOR").attr("name", "ADORRadio");
	$(".rbADOR:first").attr('checked', 'checked');

	$("#btnCloseInsertADOR").click(function () {
		DestroyJQueryDialogEx("InsertAdorDialog", false);
		return false;
	});

	$("#btnInsertADOR").click(function () {
		var $adorRadio = $('[name="ADORRadio"]:checked');
		var adorName = $adorRadio.val();
		var adorTemplate = "{{" + adorName + "}}";
		var toPaste = "";

		//Insert Ador Value by type:
		if ($adorRadio.attr("AdorType") == "Graphic")	//If Graphic Ador insert img tag
			toPaste = '<img src="' + srcGraphicAdor + srcGraphicAdorParam + adorTemplate + '" style="width: 100px; height: 100px;" />';
		else if (adorName == "View In Browser")				//If View in Browser insert it's template
			toPaste = InsertViewInBrowser();
		else if (adorName == "XMPieRURL")
			toPaste = IsHtmlMode() ? '<a href="{{XMPieRURL}}">Click here</a>' : '{{XMPieRURL}}'; //Html Mode / Text Mode
		else if (adorName.indexOf("XMPie.OnlineDocument", 0) >= 0) //PDF On Demand
			toPaste = IsHtmlMode() ? '<a href="' + adorTemplate + '">Download PDF</a>' : adorTemplate; //Html Mode / Text Mode
		else
			toPaste = adorTemplate;

		if (jQuery.browser.msie) {
			var filterIE = RadEditGlobalEditor.get_filtersManager().getFilterByName("IEKeepObjectParamsFilter");
			toPaste = (filterIE) ? filterIE.getDesignContent(toPaste) : toPaste;
		}

		RadEditGlobalEditor.setFocus();
		RadEditGlobalEditor.pasteHtml(toPaste);
		DestroyJQueryDialogEx("InsertAdorDialog", false);
		return false;
	});
}

function IsHtmlMode() {
	if ($("*[id$=ContentTypeDropDownList]").length == 0)
		return $("*[id$=ContentTypeLabel]").html() == "HTML";
	else
		return $("*[id$=ContentTypeDropDownList]").val() == "2";
}

function InsertViewInBrowser() {

	var viewInBrowserTemplate = '{{XMPie.Email.ViewInBrowser}}';
	var viewInBrowserTemplateHtml = '<a href="' + viewInBrowserTemplate + '">View In Browser</a>';

	//Select Template by mode:
	if (IsHtmlMode()) //Html
		viewInBrowserTemplate = viewInBrowserTemplateHtml;

	return viewInBrowserTemplate;
}

function RadEditInsertADOR(commandName, editor, args) {
	$("#AdorSelector").dialog(
        {
        	title: "Insert ADOR",
        	height: 400,
        	width: 350,
        	modal: true
        });
}

function InitInsertImageControl() {

	$("#btnInsertImageCancel").click(function () {
		DestroyJQueryDialogEx("InsertImageDialog", false);
		return false;
	});

	$("#btnInsertImageOk").click(OnInsertImageOk);
}


function OnInsertImageOk(fileName) {

	src = proxyImageBase + encodeURIComponent(fileName.replace("+", "$")).replace(/'/g, "%27");

	var toPaste = '<img src="' + src + '" ';
	toPaste += '/>';

	if (jQuery.browser.msie) {
		var filterIE = RadEditGlobalEditor.get_filtersManager().getFilterByName("IEKeepObjectParamsFilter");
		toPaste = (filterIE) ? filterIE.getDesignContent(toPaste) : toPaste;
	}

	RadEditGlobalEditor.setFocus();
	RadEditGlobalEditor.getSelection().selectRange(LastCurPosRange); //To Fix Cursor position in IE
	RadEditGlobalEditor.pasteHtml(toPaste);
}


function RadEditFixUrls(IsHtmlMode) {


	var tmpUpload = "UploadXmpTmp/";
	var editorContent = RadEditGetContent();
	var newContent = "";


	if (IsHtmlMode) {

		//WS Images
		var regExp = /src="http:(.*?)ResourceID\=(.*?)\&amp;IsInline\=true/g;
		newContent = editorContent.replace(regExp, 'src="' + "$2");

		//Check for url without IsInline-true - when switching html / design
		regExp = /src="http:(.*?)ResourceID\=(.*?)"/g;
		newContent = newContent.replace(regExp, 'src="' + "$2" + '"');

		//Tmp Images
		var regExpTmp = proxyImageBase + "(.*?)";
		var regTmp = new RegExp(regExpTmp, "g");
		newContent = newContent.replace(regTmp, tmpUpload + "$1");

		//Graphic Ador
		var regExpGraphic = srcGraphicAdor + "\\" + srcGraphicAdorParam + "(.*?)"; // escape ? = \\?
		var regGraphicAdor = new RegExp(regExpGraphic, "g");
		newContent = newContent.replace(regGraphicAdor, "$1");
	}
	else {
		//Tmp Images
		var regExpTmp = tmpUpload + "(.*?)";
		var regTmp = new RegExp(regExpTmp, "g");
		newContent = editorContent.replace(regTmp, proxyImageBase + "$1");

		//WS Images - Break url1=before {0} url2=After {0}
		var index = UrlResourceFormat.indexOf("{0}", 0);
		var url1 = UrlResourceFormat.substring(0, index);
		var url2 = UrlResourceFormat.substring(index + 3, UrlResourceFormat.lenth);

		//WS Images - Find & Replace:
		//var regExpWS = 'src="(.*?)"';
		var regExpWS = 'src="(?!http:|https:|www.|file:|{{)(.*?)"';
		var regxWs = new RegExp(regExpWS, "g");
		newContent = newContent.replace(regxWs, 'src="' + url1 + "$1" + '"');

		//Graphic Ador
		var regExpGraphic = 'src="({{.*?}})"';
		var regGraphicAdor = new RegExp(regExpGraphic, "g");
		newContent = newContent.replace(regGraphicAdor, 'src="' + srcGraphicAdor + srcGraphicAdorParam + "$1" + '"');
	}

	RadEditSetContent(newContent);

}

function OnClientPasteHtml(sender, args) {
	var commandName = args.get_commandName();
	var value = args.get_value();
	if (commandName == "Paste") {

	}
}

function ValidateImage(file, ext) {
	//checking file extension
	if (!(ext && /^(jpg|png|jpeg|gif)$/.test(ext))) {
		// extension is not allowed
		alert("Unable to insert image because the selected file was not of type .gif, .png, .jpg or .jpeg");
		return false;
	}
}

// Add the uploaded image to the receipt HTML
function OnUploadComplete(file, response) {
	if (response.substring(0, 2) != "ok") {
		alert(response);
		return;
	}

	OnInsertImageOk(file);
}




//function StripRadEditorHtmlContent()
//{
//	if (editorType == "text")
//		RadEditSetContent(StripContent(RadEditGetContent()));   
//}

//var flagDestroyBR = false;
//function StripContent(content) 
//{
//    var brRegExp;
//    if (flagDestroyBR) 
//    {
//        brRegExp = new RegExp("%0A", "gi");
//        content = "" + content.replace(brRegExp, "");
//        brRegExp = new RegExp("<br.{0,1}/>", "gi");
//        content = "" + content.replace(brRegExp, "");
//        content = encodeURIComponent(content);
//    } 
//    else 
//    {
//        content = decodeURIComponent(content);
//        brRegExp = new RegExp("<br/>", "gi");
//        content = "" + content.replace(brRegExp, "%3Cbr%2F%3E");
//        brRegExp = new RegExp("<", "gi");
//        content = "" + content.replace(brRegExp, "&lt;");
//        brRegExp = new RegExp(">", "gi");
//        content = "" + content.replace(brRegExp, "&gt;");
//        brRegExp = new RegExp("%0A", "gi");
//        content = "" + content.replace(brRegExp, "%3Cbr%2F%3E");
//        brRegExp = new RegExp("\n", "gi");
//        content = "" + content.replace(brRegExp, "%3Cbr%2F%3E");

//    }
//    return content;
//}