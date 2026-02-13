//RURLSection.js

function RURLSection_InitControls(inIsEmptyExpression) {
	RURLSection_UpdateRURLSample($.trim($(".txtRURLBaseAddress").val()), $.trim($(".txtRecipientKeyFormat").val()));
	$("#lblInsertExpressionToolTip").showIf(inIsEmptyExpression.toLowerCase() === "false");
}

function RURLSection_InitEvents(inPlanID) {
	var $aRURLAdvancedSettings = $("#aRURLAdvancedSettings");
	$aRURLAdvancedSettings.click(function () {
		if ($aRURLAdvancedSettings.attr('disabled'))
			return false;

		RURLSection_LoadAdvancedSettingsDialog();
		return false;
	});

	var $txtRURLBaseAddress = $(".txtRURLBaseAddress");
	var $txtRecipientKeyFormat = $(".txtRecipientKeyFormat");

	$txtRURLBaseAddress.keyup(function () {
		RURLSection_UpdateRURLSample($.trim($txtRURLBaseAddress.val()), $.trim($txtRecipientKeyFormat.val()));
	});

	$txtRecipientKeyFormat.keyup(function () {
		RURLSection_UpdateRURLSample($.trim($txtRURLBaseAddress.val()), $.trim($txtRecipientKeyFormat.val()));
	});

	$txtRecipientKeyFormat.focus(function () {
		$("#pnlRecipientKeyFormatValidation").hide();
		RURLSection_UpdateRURLSample($.trim($txtRURLBaseAddress.val()), $.trim($txtRecipientKeyFormat.val()));
	});

	$txtRecipientKeyFormat.keydown(function () {
		$("#pnlRecipientKeyFormatValidation").hide();
	});

	$txtRURLBaseAddress.keydown(function () {
		$("#pnlBaseAddressValidation").hide();
	});

	$txtRURLBaseAddress.blur(function () {
		RURLSection_ValidateBaseAddress($(this));
		RURLSection_ValidateControls(inPlanID, true);
	});

	$.$("rbRecipientKeyPlacementEnd").change(function () {
		RURLSection_ValidateControls(inPlanID, true);
	});

	$.$("rbRecipientKeyPlacementBeginning").change(function () {
		RURLSection_ValidateControls(inPlanID, true);
	});

	$txtRecipientKeyFormat.blur(function () {
		var $this = $(this);
		var oldRecipientKeyFormat = $(this).val();

		//After onblur event, a field can be clicked and inserted to Recipient Key Format
		//so the old value of Recipient Key Format is saved and if the new value is different after 100 milliseconds, 
		//a field was inserted and there is no need to validate Recipient Key Format field.
		setTimeout(function () { RURLSection_ValidateRecipientKeyFormat($this, oldRecipientKeyFormat, inPlanID, true); }, 100);
	});

	$(".rbRecipientKeyPlacement").click(function () {
		RURLSection_UpdateRURLSample($.trim($txtRURLBaseAddress.val()), $.trim($txtRecipientKeyFormat.val()));
	});
}

function RURLSection_IsRecipientRIDPrefix() {
	var recipientRIDPrefix = false;
	if ($(".rbRecipientKeyPlacementBeginning input:radio:checked").is(':checked')) //Recipient Key At the beginning of the URL
		recipientRIDPrefix = true;

	return recipientRIDPrefix;
}

function RURLSection_UpdateRURLSample(inRURLBaseAddress, inRecipientKeyFormat) {
	if (inRURLBaseAddress == null || inRecipientKeyFormat == null) {
		inRURLBaseAddress = $.trim($(".txtRURLBaseAddress").val());
		inRecipientKeyFormat = $.trim($(".txtRecipientKeyFormat").val());
	}

	var baseAddress = "www.sampleDomain.com";
	var recipientKeyFormat = "sampleRecipientKey";

	if (typeof (inRURLBaseAddress) != "undefined" && inRURLBaseAddress != "")
		baseAddress = inRURLBaseAddress;

	if (inRecipientKeyFormat != "") {
		recipientKeyFormat = inRecipientKeyFormat;
	}
	else {
		recipientKeyFormat += $(".hfSuffixSeparator").val();
		var numericSuffixDigits = parseInt($(".hfNumericSuffixDigits").val());
		if (numericSuffixDigits == 3)
			recipientKeyFormat += "232";
		else if (numericSuffixDigits == 4)
			recipientKeyFormat += "2323";
		else if (numericSuffixDigits == 5)
			recipientKeyFormat += "23232";
		else if (numericSuffixDigits == 6)
			recipientKeyFormat += "232232";
		else
			recipientKeyFormat += "232";
	}

	var displayRURLBaseAddress = $("#hfDisplayRURLBaseAddress").val();

	if (typeof (displayRURLBaseAddress) != "undefined" &&
		displayRURLBaseAddress.toLowerCase() == "false") //host data source wizard
	{
		$("#lblRURLSample").html("http://www.sampleDomain.com/<b>" + recipientKeyFormat + "</b><br />http://<b>" + recipientKeyFormat + "</b>.sampleSubDomain.sampleDomain.com");
	}
	else if (RURLSection_IsRecipientRIDPrefix() == true) {
		$("#lblRurlBaseAddressPrefix").text("http://{{XMPieRecipientKey}}.");
		$("#lblRurlBaseAddressSuffix").text("");
		$("#lblRURLSample").text("http://" + recipientKeyFormat + "." + baseAddress);
	}
	else {
		$("#lblRurlBaseAddressPrefix").text("http://");
		$("#lblRurlBaseAddressSuffix").text("/{{XMPieRecipientKey}}");
		$("#lblRURLSample").text("http://" + baseAddress + "/" + recipientKeyFormat);
	}
}

function RURLSection_LoadAdvancedSettingsDialog() {
	var $iframe = $('#iframeRURLAdvancedSettings');
	$iframe.attr('style', 'display:block;');

	var isIE7 = navigator.userAgent.toLowerCase().indexOf("msie 7") > -1;
	var dialogHeight = 280;

	if (isIE7)
		dialogHeight = 320;

	$("#pnlRURLAdvancedSettings").dialog(
        {
        	autoOpen: true,
        	modal: true,
        	title: "Advanced Settings: Recipient Key Format",
        	height: dialogHeight,
        	width: 500,
        	position: 'center',
        	draggable: true,
        	close: function () {
        		$iframe.attr('style', 'display:none;');
        	}
        });
}

function RURLSection_ValidateControls(inPlanID, inValidateBaseAddress) {
	var $txtRURLBaseAddress = $(".txtRURLBaseAddress");
	var $txtRecipientKeyFormat = $(".txtRecipientKeyFormat");

	var isBaseAddressValid = true;
	if (inValidateBaseAddress) {
		isBaseAddressValid = RURLSection_ValidateBaseAddress($txtRURLBaseAddress);
	}

	var oldRecipientKeyFormat = $txtRecipientKeyFormat.val();
	var isRecipientKeyFormatValid = RURLSection_ValidateRecipientKeyFormat($txtRecipientKeyFormat, oldRecipientKeyFormat, inPlanID, true);

	var errorNum = 0;

	if (!isBaseAddressValid)
		errorNum++;

	if (!isRecipientKeyFormatValid)
		errorNum++;

	return WebWizard_ValidateTab(errorNum);
}

function RURLSection_ValidateBaseAddress($txtRURLBaseAddress) {
	var errorDiv = "pnlBaseAddressValidation";

	$("#" + errorDiv).hide();

	var baseAddress = $.trim($txtRURLBaseAddress.val());

	//split domain with friendly folder 
	var index = baseAddress.indexOf("/");
	var friendlyDomain = "";
	var friendlyFolder = "";

	if (index >= 0) {
		friendlyDomain = baseAddress.substring(0, index);
		friendlyFolder = baseAddress.substring(index + 1);
	}
	else {
		friendlyDomain = baseAddress;
		friendlyFolder = "";
	}

	if (baseAddress == "") {
		ShowError(errorDiv, "Please enter a Site domain.");
		return false;
	}
	else if (baseAddress.length > 200) {
		ShowError(errorDiv, "Address is too long. A maximum of 200 characters is allowed.");
		return false;
	}
	else if (baseAddress.indexOf(" ") > -1) {
		ShowError(errorDiv, "Spaces are not permitted.");
		return false;
	}
	else if (!ValidateValidURLCharacters(friendlyDomain) ||
             !ValidateValidURLCharacters(friendlyFolder)) {
		ShowError(errorDiv, "Some of the Site domain characters are invalid for a URL. Please enter a valid Site domain.");
		return false;
	}
	else {
		if (!RURLSection_ValidateFriendlyURL(friendlyDomain, friendlyFolder, errorDiv))
			return false;
	}

	return true;
}

function RURLSection_GetRecipientKeyFormatWithoutFields(inRecipientKeyFormat) {
	var recipientKeyFormat = $.trim(inRecipientKeyFormat);
	var recipientKeyFormatWithoutFields = "";
	while (recipientKeyFormat.length > 0) {
		var fieldStartIndex = recipientKeyFormat.indexOf("[[");
		var fieldEndIndex = recipientKeyFormat.indexOf("]]");

		if (fieldStartIndex < 0 || fieldEndIndex < 0 || fieldStartIndex > fieldEndIndex) {
			recipientKeyFormat = "";
		}
		else {
			recipientKeyFormatWithoutFields = recipientKeyFormat.substring(0, fieldStartIndex) +
				recipientKeyFormat.substring(fieldEndIndex + 2);
			recipientKeyFormat = recipientKeyFormatWithoutFields;
		}
	}
	return recipientKeyFormatWithoutFields;
}

function RURLSection_ValidateRecipientKeyFormat($txtRecipientKeyFormat, inOldRecipientKeyFormat, inPlanID, inValidateEmpty) {
	var errorDiv = "pnlRecipientKeyFormatValidation";

	$("#" + errorDiv).hide();

	var oldRecipientKeyFormat = $.trim(inOldRecipientKeyFormat);
	var recipientKeyFormat = $.trim($txtRecipientKeyFormat.val());

	//After onblur event, a field can be clicked and inserted to Recipient Key Format
	//so the old value of Recipient Key Format is saved and if the new value is different after 100 milliseconds, 
	//a field was inserted and there is no need to validate Recipient Key Format field.
	if (oldRecipientKeyFormat != recipientKeyFormat)
		return true;

	if (recipientKeyFormat == "" && inValidateEmpty) {
		ShowError(errorDiv, "Please enter a Recipient Key Format.");
		return false;
	}
	else if (recipientKeyFormat != "" && !recipientKeyFormat.match(/(\[\[).+(\]\])/)) {
		ShowError(errorDiv, "Recipient Key must contain at least one field. Click a field name from the list on the right to insert it.");
		return false;
	}
	else if (!ValidateValidURLCharacters(RURLSection_GetRecipientKeyFormatWithoutFields(recipientKeyFormat))) {
		ShowError(errorDiv, "Some of the domain name characters are invalid for a URL.");
		return false;
	}
	else {
		if (!RURLSection_ValidateFieldsInRecipientKeyFormat(recipientKeyFormat, inPlanID, errorDiv))
			return false;
	}

	return true;
}

function RURLSection_ValidateFriendlyURL(inFriendlyDomain, inFriendlyFolder, inErrorDiv) {
	var url = "/XMPieDashboard/Handlers/AjaxHandler.ashx";
	var postData = { 'Method': 'ValidateFriendlyURL',
		'FriendlyDomain': inFriendlyDomain,
		'FriendlyFolder': inFriendlyFolder,
		'LandingPage': '',
		'FriendlyRIDPrefix': RURLSection_IsRecipientRIDPrefix()
	};
	var jsonResult = GetSynchJSON(url, postData);
	return RURLSection_ValidateJsonResult(jsonResult, inErrorDiv);
}

function RURLSection_ValidateFieldsInRecipientKeyFormat(inRecipientKeyFormat, inPlanID, inErrorDiv) {
	var url = "/XMPieDashboard/Handlers/AjaxHandler.ashx";
	var postData = { 'Method': 'ValidateFieldsInRecipientKeyFormat', 'RecipientKeyFormat': inRecipientKeyFormat, 'PlanID': inPlanID };
	var jsonResult = GetSynchJSON(url, postData);
	return RURLSection_ValidateJsonResult(jsonResult, inErrorDiv);
}

function RURLSection_ValidateJsonResult(inJsonResult, inErrorDiv) {
	if (inJsonResult.result.toLowerCase() == 'false') {
		ShowError(inErrorDiv, inJsonResult.message);
		return false;
	}

	return true;
}
