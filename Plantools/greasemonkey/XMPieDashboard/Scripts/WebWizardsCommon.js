// WebWizardsCommon.js

function WebWizards_InitEvents() {
	SetButtonsRolloverEvents($("#btnCancel"), "WizardButton", "WizardButtonOver");
	SetButtonsRolloverEvents($("#btnPrevious"), "WizardButton", "WizardButtonOver");
	SetButtonsRolloverEvents($("#btnNext"), "WizardBlueButton", "WizardBlueButtonOver");
	SetButtonsRolloverEvents($("#btnFinish"), "WizardBlueButton", "WizardBlueButtonOver");
	SetButtonsRolloverEvents($("#btnRestartAdapting"), "WizardButtonLarge", "WizardButtonLargeOver");
}

function WebWizards_SetButtonsProperties(
    inShowCancelButton,
    inShowPreviousButton,
    inShowNextButton,
    inShowFinishButton,
    inShowCreateWebSiteButton,
    inShowRestartAdaptingButton,
    inDisablePreviousButton,
    inDisableNextButton,
    inCancelButtonText) {
	var $btnCancel = $("#btnCancel");
	var $btnPrevious = $("#btnPrevious");
	var $btnNext = $("#btnNext");
	$btnCancel.showIf(inShowCancelButton);
	$btnPrevious.showIf(inShowPreviousButton);
	$btnNext.showIf(inShowNextButton);
	$("#btnFinish").showIf(inShowFinishButton);
	$btnRestartAdapting = $("#btnRestartAdapting");
	if ($btnRestartAdapting)
		$btnRestartAdapting.showIf(inShowRestartAdaptingButton);

	//bug 22272: refresh the buttons div to fix a problem that in Chrome the buttons are not visible sometimes (finish button does not appear, etc..)
	$("#pnlButtons").hide().fadeIn(100);

	$btnCancel.val(inCancelButtonText);

	$btnPrevious.removeClass();
	if (inDisablePreviousButton) {
		$btnPrevious.addClass('WizardDisabledButton');
		$btnPrevious.attr('disabled', 'disabled');
	}
	else {
		$btnPrevious.addClass('WizardButton');
		$btnPrevious.removeAttr('disabled');
	}

	$btnNext.removeClass();
	if (inDisableNextButton) {
		$btnNext.addClass('WizardDisabledButton');
		$btnNext.attr('disabled', 'disabled');
	}
	else {
		$btnNext.addClass('WizardBlueButton');
		$btnNext.removeAttr('disabled');
	}
}

function WebWizard_RefreshParentAndCloseWindow(inAdaptExisting) {
	//Do not refresh parent window if no change occured
	if (inAdaptExisting.toLowerCase() == "true" &&
        GetSelectedTab() != $("#tabs").tabs("length") - 1) {
		return false;
	}

	RefreshParentPageFromPopUp($(".hfRefreshUrl").val(), $(".hfParentLocation").val());
	window.close();
}

function WebWizard_BlockRefreshAndEnterKeys() {
	var nav = window.Event ? true : false;
	var isIE8 = navigator.userAgent.toLowerCase().indexOf("msie 8") > -1;
	var isIE9 = navigator.userAgent.toLowerCase().indexOf("msie 9") > -1;

	if (nav && !isIE8 && !isIE9 && false) {
		window.captureEvents(Event.KEYDOWN);
		window.addEventListener('keydown', WebWizard_NetscapeEventHandler_KeyDown, false);
	}
	else {
		document.onkeydown = WebWizard_MicrosoftEventHandler_KeyDown;
	}
}

//KeyCode 13 is enter key and 116 is F5 key
function WebWizard_NetscapeEventHandler_KeyDown(e) {
	if ((e.which == 13 && e.target.type != 'textarea' && e.target.type != 'submit') ||
        (e.which == 116)) {
		e.stopPropagation();
		e.preventDefault();
		return false;
	}
	return true;
}

function WebWizard_MicrosoftEventHandler_KeyDown() {
	if ((event.keyCode == 13 && event.srcElement.type != 'textarea' && event.srcElement.type != 'submit') ||
        (event.keyCode == 116)) {
		event.cancelBubble = true;
		event.returnValue = false;
		event.keyCode = 0;
		return false;
	}

	return true;
}

//function WebWizard_RefreshByHash()
//{
//    if (document.location.hash != "")
//    {
//        var selectedTab = parseInt(document.location.hash.substring(1));
//        var tabsNum = parseInt($("#tabs").tabs("length"));
//        
//        SelectTab(selectedTab);
//        SetButtonsByTabIndex(selectedTab);
//        
//        if (selectedTab < tabsNum - 2)
//        {
//            $("#tabs").tabs("enable", 0);
//            
//            if (selectedTab > 0)
//            {
//                $("#tabs").tabs("enable", 1);
//            }
//        } 
//    }
//}

function WizardPreValidation_Failed() {
	$("#tabs").tabs();
	$("#tabs").fadeIn();

	var tabsNum = $("#tabs").tabs("length");

	while (tabsNum > 1) {
		$("#tabs").tabs("remove", tabsNum - 1);
		tabsNum = $("#tabs").tabs("length");
	}

	$("#lblFirstTabName").text("Done");
	$("#lblFirstTabHeader").text("Adapt Campaign for the Web: Done");
}

function GetSelectedTab() {
	var $tabs = $("#tabs").tabs();
	return $tabs.tabs('option', 'selected');
}

function SelectTab(inTabIndex) {
	$("#tabs").tabs("enable", inTabIndex);
	$("#tabs").tabs("select", inTabIndex);
}

function OnClickPreviousTab() {
	if ($("#btnPrevious").attr('disabled'))
		return false;

	var currentTab = GetSelectedTab();
	var previousTab = currentTab - 1;
	if ($("#tabs").data(previousTab.toString() + "_hidden") == true && previousTab != 0) {
		previousTab--;
	}

	SelectTab(previousTab);
	return true;
}

function OnClickNextTab(inIsFinishClicked) {
	if ($("#btnNext").attr('disabled'))
		return false;

	var currentTab = GetSelectedTab();
	var nextTab = currentTab + 1;
	if ($("#tabs").data(nextTab.toString() + "_hidden") == true && nextTab != $("#tabs").tabs("length")) {
		nextTab++;
	}

	$("#tabs").data("FinishedButtonClicked", inIsFinishClicked);
	SelectTab(nextTab);

	if ($("#tabs").data("ValidationResult") == false) {
		if ($("#tabs").data(nextTab.toString() + "_disabled") == true) {
			$("#tabs").tabs("disable", nextTab);
		}

		return false;
	}

	return true;
}

function DisableOtherTabs(inCurrentTab) {
	var tabsNum = $("#tabs").tabs("length");
	var tabsArray = new Array();
	for (var i = 0; i < tabsNum; i++) {
		if (i != inCurrentTab)
			tabsArray.push(i);
	}
	$('#tabs').data('disabled.tabs', tabsArray);
}

//jQuery progress bar
function OnClickFinish(inUrl) {
	if (!OnClickNextTab(true))
		return false;

	var currentTab = GetSelectedTab();
	DisableOtherTabs(currentTab);

	var postData = $(".form1").serialize();
	$.post(inUrl, postData);
	ProgressBar_StartProcess();
}

function ProgressBar_StartProcess() {
	setTimeout(ProgressBar_CheckProcess, 1000);
}

function ProgressBar_CheckProcess() {
	var url = "/XMPieDashboard/Handlers/AjaxHandler.ashx";
	var postData = { 'Method': 'GetProgress' };
	GetAsynchJSON(url, postData, GetProgress_Succeeded, function (inXMLHttpRequest, inTextStatus, inErrorThrown) { });
}

function GetProgress_Succeeded(inData, inTextStatus) {
	var progressStatus = inData.status;

	if (progressStatus.toLowerCase() == "processing end") {
		var nextTab = GetSelectedTab() + 1;
		$("#tabs").data("ActivateValidation", false);
		SelectTab(nextTab);
		DisableOtherTabs(nextTab);
		var handlerURL = "/XMPieDashboard/Handlers/AjaxHandler.ashx?Method=ControlLoader&ControlName=SummarySection";
		$("#pnlSummaryContent").load(handlerURL);
		return;
	}

	$("#ProcessingStatusText").html("Adapt Campaign for the Web: Processing (" + progressStatus + ")");
	setTimeout(ProgressBar_CheckProcess, 1000);
}

function IsResourceLockedByAnotherUser(inResourceType, inResourceID) {
	var url = "/XMPieDashboard/Handlers/AjaxHandler.ashx";
	var postData = { 'Method': 'IsResourceLockedByAnotherUser', 'ResourceType': inResourceType, 'ResourceID': inResourceID };
	var jsonResult = GetSynchJSON(url, postData);

	if (jsonResult.result.toLowerCase() == 'true')
		return true;

	return false;
}

function WebWizard_ValidateTab(inErrorsNum) {
	if (inErrorsNum == 0) {
		HideMessageBar();
		return true;
	}

	if (inErrorsNum == 1) {
		ShowMessageBar("An error was issued, see details below. Please correct it and try again.", 1);
	}
	else if (inErrorsNum > 1) {
		ShowMessageBar(inErrorsNum + " errors were issued, see details below. Please correct them and try again.", 1);
	}

	return false;
}

