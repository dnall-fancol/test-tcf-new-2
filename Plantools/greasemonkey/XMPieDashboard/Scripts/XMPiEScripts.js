//-------------------------------------------------------------------------------------------------------------------------------
//                                          Forms Validations
//-------------------------------------------------------------------------------------------------------------------------------
function FocusOnValidation()
{
    if (Page_ClientValidate() == false)
    { 
        var gridDiv = document.getElementById("GridDiv");
        gridDiv.scrollTop = 0;
        return false; 
    }
    else
    {
        return true;
    }
}

function FocusOnPrintValidation(inValidationSummery, inInpositionValidationSummery)
{
    if (Page_ClientValidate() == false)
    { 
        var validationSummery = document.getElementById(inValidationSummery);
        if (validationSummery != null)
            validationSummery.style.display = "block";

        var imposValidationSummery = document.getElementById(inInpositionValidationSummery);
        if (imposValidationSummery != null)
            imposValidationSummery.style.display = "none";
        
        var gridDiv = document.getElementById("GridDiv");
        gridDiv.scrollTop = 0;
            
        return false; 
    }
    else
    {
    
        var validationSummery = document.getElementById(inValidationSummery);
        if (validationSummery != null)
            validationSummery.style.display = "block";

        var imposValidationSummery = document.getElementById(inInpositionValidationSummery);
        if (imposValidationSummery != null)
            imposValidationSummery.style.display = "none";
    
        return true;
    }
}

function SetRowDisplay(inRow,inShow)
{
    if(inShow)
        ShowRow(inRow);
    else
        HideRow(inRow);
}

function ShowRowNetscape(inRow)
{
    inRow.style.display = 'table-row';
}

function ShowRowNotNetscape(inRow)
{
    inRow.style.display = 'inline-block';
}

function ShowRow(inRow)
{
	if (isNetscape())
	    ShowRowNetscape(inRow);
    else
		ShowRowNotNetscape(inRow);
}

function HideRow(inRow)
{
    inRow.style.display = 'none';
} 

function UpdateUploadProgress(progressArea, args)
{
    if (args.get_progressData().ProcessingStarted)
    {
        args.set_cancel(true);
        progressArea.hide();
        return false;
    }
}

function UpdateServerProgress(progressArea, args)
{
    if (!args.get_progressData().ProcessingStarted)
    {
        args.set_cancel(true);
        return false;
    }
}

function ConfirmClose()
{
    gUploadStarted++;
    if ((gUploadStarted > 2) && (event.clientY < 0))
    {
        event.returnValue = 'This will cancel the upload process.';
    }
}

function OnLoginLoad(inAction)
{
    if (this.window.name != '') 
    {
        if (document.getElementById(inAction).value.toLowerCase() == "sessionexpired")
            alert('You have been logged out due to lack of activity.\nPlease log in again.');
        else
            alert('You are no longer logged in.\nPlease log in again.');

        var openerFound = false;
        var myOpener = this.window.top.opener;
        if ((myOpener != null) && (typeof (myOpener.document) == 'object'))
        {
            myURL = this.location.href.toLowerCase();
            myURL = myURL.substr(0, myURL.indexOf("/xmpiedashboard/")) + "/xmpiedashboard/";
            if (myOpener.location.href.toLowerCase().search(myURL) == 0)
            {
                myOpener.location.href = myURL + "Login.aspx";
                openerFound = true;
            }
        }
        if (!openerFound)
            window.open('Login.aspx');

        this.window.top.close();
    };
}

function ConfirmDelete(inEntityName, inEntityNamePluralForm, inForm, inDeleteText)
{
    switch (GetCheckedEnum(inForm))
    {
        case -1:
            alert("No " + inEntityNamePluralForm + " have been defined. There is nothing to delete.");
            return false;
        case 0: 
            alert("Please select at least one " + inEntityName + " to delete.");
            return false;
        case 1:
            if (inDeleteText != null)
                return confirm(inDeleteText + ' Are you sure you want to delete the selected ' + inEntityName + '?');
            else
                return confirm('Are you sure you want to delete the selected ' + inEntityName + '?');
        default:
            if (inDeleteText != null)
            {
                inDeleteText = inDeleteText.replace(inEntityName, inEntityNamePluralForm);
                return confirm(inDeleteText + ' Are you sure you want to delete the selected ' + inEntityNamePluralForm + '?');
            }
            else
                return confirm('Are you sure you want to delete the selected ' + inEntityNamePluralForm + '?');
             
    }
    return false;
}

function ConfirmDuplicate(inEntityName, inEntityNamePluralForm, inForm)
{
    switch (GetCheckedEnum(inForm))
    {
        case -1:
            alert("No " + inEntityNamePluralForm + " have been defined. There is nothing to duplicate.");
            return false;
        case 0: 
            alert("Please select at least one " + inEntityName + " to duplicate.");
            return false;
        case 1:
            return true;
        default:
            alert('Please select only one Email Activity to duplicate.');           
    }
    return false;
}

function ConfirmAbort(inEntityName, inEntityNamePluralForm,  inForm, inAbortText)
{
    switch (GetCheckedEnum(inForm))
    {
        case -1:
            alert("No " + inEntityNamePluralForm + " have been defined. There is nothing to abort.");
            return false;
        case 0: 
            alert("Please select at least one " + inEntityName + " to abort.");
            return false;
        case 1:
            if (inAbortText != null)
                return confirm(inAbortText + ' Are you sure you want to abort the selected ' + inEntityName + '?');
            else
                return confirm('Are you sure you want to abort the selected ' + inEntityName + '?');
        default:
            if (inAbortText != null)
            {
                inAbortText = inAbortText.replace(inEntityName, inEntityNamePluralForm);
                return confirm(inAbortText + ' Are you sure you want to abort the selected ' + inEntityNamePluralForm + '?');
            }
            else
                return confirm('Are you sure you want to abort the selected ' + inEntityNamePluralForm + '?');
             
    }
    return false;
}

function ConfirmAdaptForWeb(inForm)
{
    switch (GetCheckedEnum(inForm))
    {
        case -1:
            alert("Please select a Campaign to adapt for the web.");
            return false;
        case 0: 
            alert("Please select a Campaign to adapt for the web.");
            return false;
        case 1:
            var campaignID = $(".cbCampaign:checkbox:checked").val();
            
            var url = "/XMPieDashboard/Handlers/AjaxHandler.ashx";
    
            var postData = {'Method': 'ValidateCampaignHasPlan', 
                            'CampaignID': campaignID};
                    
            var jsonResult = GetSynchJSON(url, postData);
            if (jsonResult.result.toLowerCase() == 'false')
            {
                alert("The campaign must have a plan file in order to adapt it for the web.");
                return false;
            }
            
            var url = "/XmpieDashboard/Campaign/CampaignWebReadyWizard.aspx?CampaignID=" + campaignID + "&AdaptExisting=1";;
            OpenWindow(url, "AdaptCampaignForWeb", 700, 630);
            return false;    
        default:
            alert("Please select only one Campaign.");
            return false;
             
    }
    return false;
}

function GetDataSourceType(inDataSourceID)
{
    var handlerUrl = "/XMPieDashboard/Handlers/AjaxHandler.ashx";
    var postData = {'Method': 'GetDataSourceType', 'DataSourceID': inDataSourceID};
    var jsonResult = GetSynchJSON(handlerUrl, postData);
    return jsonResult.type.toUpperCase();
}

function ValidateDataSourceRadUpload(inRadUpload,
    inDataSourceID,
    inDataSourceName,
    inFileType, 
    inCampaignID, 
    inAllowedExtensionsErrorMessage)
{
    var errorMessage = "";
    var fileInputs = inRadUpload.getFileInputs();  
    
    if (fileInputs[0].value.length == 0) 
    {
        errorMessage = inFileType + " file must be entered.";
        return {'result': false, 'message': errorMessage};
    }
    else
    {
       if (!inRadUpload.validateExtensions())
       {
           errorMessage = inAllowedExtensionsErrorMessage;
           return {'result': false, 'message': errorMessage};
       }
    }

    var url = "/XMPieDashboard/Handlers/AjaxHandler.ashx";
    
    var postData = {'Method': 'IsDataSourceNameExist', 
                    'CampaignID': inCampaignID, 
                    'DataSourceID': inDataSourceID,
                    'DataSourceName': inDataSourceName};
                    
    var jsonResult = GetSynchJSON(url, postData);
     
    if (jsonResult.result.toLowerCase() == 'true')
    {
        errorMessage = 'Another Data Source with the same name already exists.';
        return {'result': false, 'message': errorMessage};
    }
    
    return {'result': true, 'message': ''};
}

function AssetSourceMove(inForm)
{
    switch (GetCheckedEnum(inForm))
    {
        case -1:
            alert("No Asset Sources have been defined. There is nothing to move.");
            return false;
        case 0: 
            alert("Please select one asset source to move.");
            return false;
        case 1:
            return true;
        default:
            alert("Only one Asset Source can be moved at a time. Please select only one asset source.");
            return false;
    }
    return false;
}

function CheckSelectedItems(inEntityName, inEntityNamePluralForm, inAction, inForm)
{
    switch (GetCheckedEnum(inForm))
    {
        case -1:
            alert("No " + inEntityNamePluralForm + " have been defined. There is nothing to " + inAction + ".");
            return false;
        case 0: 
            alert("Please select at least one " + inEntityName + " to " + inAction + ".");
            return false;
        default:
            return true;
    }
    return false;
}

// returns 0, 1 or 2 (zero, single or multiple respectively)
//returns -1 if there are no items
function GetCheckedEnum(inForm)
{
    var checkboxCount=0;
    var checked = 0;
    var elements = inForm.elements;
    for (var i = 0; i < elements.length && checked < 2; ++i)
    {
        if (elements[i].type.toLowerCase() == "checkbox")
        {
            ++checkboxCount;
            if (elements[i].checked)
                ++checked;
        }
    }
    if (checkboxCount == 0)
        return -1; 
    else
        return checked;
}

function OnLoadPrintProduction()
{
    var initStartTime = new Date();
    setDivHeight('LeftDiv', false);
    setDivHeight('GridDiv', true);
    
    if (typeof(OnLoadRecipient) != "undefined")
        OnLoadRecipient();
    if (typeof(OnLoadRecipientRange) != "undefined")
        OnLoadRecipientRange();
    if (typeof(OnLoadProductionDiv) != "undefined")
        OnLoadProductionDiv();
        
    if (typeof(OnLoadCopies) != "undefined")
        OnLoadCopies();
    if (typeof(OnLoadJDF) != "undefined")
        OnLoadJDF();
    if (typeof(OnLoadImposition) != "undefined")
        OnLoadImposition();
    if (typeof(AdvancedDiv) != "undefined")
        OnLoadAdvanced();
    if (typeof(OnLoadPolicies) != "undefined")
        OnLoadPolicies();
    if (typeof(OnLoadWeb) != "undefined")
        OnLoadWeb();   
    if (typeof(OnLoadInsertFields) != "undefined")
        OnLoadInsertFields();
    if (typeof(OnLoadInsertFieldsPage) != "undefined")
        OnLoadInsertFieldsPage();
    if (typeof(OnLoadTracking) != "undefined")
        OnLoadTracking();

	//var initEndTime = new Date();
    //alert (initEndTime - initStartTime + "ms");        

    if (typeof(OnFinishLoadPrintProduction) != "undefined")
        OnFinishLoadPrintProduction();
}

function OnLoadDocumentDetails()
{
    if (typeof(OnLoadDocumentDetailsFilePrint) != "undefined")
        OnLoadDocumentDetailsFilePrint();
}

function OnLoadTouchPoint()
{
    if (typeof(OnLoadTouchPoint) != "undefined")
        OnLoadTouchPoint();
}

function OnLoadWebProduction()
{
    if (typeof(OnLoadRecipient) != "undefined")
        OnLoadRecipient();
    if (typeof(OnLoadRecipientRange) != "undefined")
        OnLoadRecipientRange();
    if (typeof(OnLoadWeb) != "undefined")
        OnLoadWeb();
    setDivHeight('LeftDiv', false);
    setDivHeight('GridDiv', true);
}

function OnLoadDestination()
{
    if (typeof(OnLoadSMTPDestination) != "undefined")
        OnLoadSMTPDestination();
}

function SelectRadioButton(inRadioButton)
{
    inRadioButton.checked = true;
}

function ChangeEnablement(inDisabled, inControlIDArray)
{
    var control
    for (var i = 0 ; i < inControlIDArray.length ; ++i)
    {
        control = document.getElementById(inControlIDArray[i]);
        if (control != null)
            control.disabled = inDisabled;
    }
}

function ChangeEnablementForControls(inDisabled, inControlArray)
{
    for (var i = 0 ; i < inControlArray.length ; ++i)
    {
        if (inControlArray[i] != null)
            inControlArray[i].disabled = inDisabled;
    }
}

function ChangeValidatorEnablement(inDisabled, inValidatorArray)
{
    if (inValidatorArray != null)
    {
        var validator
        for (var i = 0 ; i < inValidatorArray.length ; ++i)
        {
            validator = document.getElementById(inValidatorArray[i]);
            if (validator != null)
                ValidatorEnable(validator, inDisabled);
        }
    }
}

function ChangeValidatorEnablementForControls(inDisabled, inValidatorArray)
{
    if (inValidatorArray != null)
    {
        var validator
        for (var i = 0 ; i < inValidatorArray.length ; ++i)
        {
            if (inValidatorArray[i] != null)
                ValidatorEnable(inValidatorArray[i], inDisabled);
        }
    }
}

function ChangeControlAndValidatorEnablementByRadio(inRadioButton, inControlArray, inValidatorArray)
{
    var aControl = document.getElementById(inRadioButton);
    if (aControl != null)
    {
        disabled = !aControl.checked;
        ChangeEnablement(disabled, inControlArray);
        ChangeValidatorEnablement(!disabled, inValidatorArray);
    }
}

function SaveHiddenValues(inControlArray, inHiddenControlArray)
{
    var control;
    var hiddenControl;
    for (var i = 0 ; i < inControlArray.length ; ++i)
    {
        control = document.getElementById(inControlArray[i]);
        hiddenControl = document.getElementById(inHiddenControlArray[i]);
        if ((control != null) && (hiddenControl != null)) 
        {
            if ((control.type == "checkbox") || (control.type == "radio"))
                hiddenControl.value = control.checked;
            else
                hiddenControl.value = control.value;
        }
    }
}

function DownloadTheJob(inJobID, inFileIndex, inIsJDF, inFileFullPath)
{
    window.frames['DownloadJob'].location.href = 
		'/XMPieDashboard/JobCenter/JobDownload.aspx?JobID=' + 
		inJobID + "&FileIndex=" + inFileIndex + "&IsJDF=" + inIsJDF + 
		"&FileFullPath=" + inFileFullPath;
}

function fillObjectNameByFileName(inFileName, aForm, objectName, withExt)
{
	if (aForm[objectName].value.replace(/\s*/g,"") == "")
	{
		var lastSlashPlace;
		if (isMac())
		{
			lastSlashPlace = inFileName.lastIndexOf('/');
		}
		else
		{
		    lastSlashPlace = inFileName.lastIndexOf('\\');
        }

		inFileName = inFileName.substr(lastSlashPlace + 1);

        //fix bug 23043
        var fakePathIndex = inFileName.indexOf("\\fakepath\\");
        if (fakePathIndex > -1)
            inFileName = inFileName.substr(fakePathIndex + 10);

		if (withExt == 0)
		{
			//take off the extention
			var periodPlace = inFileName.lastIndexOf('.');
			inFileName = inFileName.substr(0,periodPlace);
		}
		aForm[objectName].value = inFileName;
	}
}

function ClearStatusBarMessage(lblStatusBar)
{
    var lblStatusBarObj = document.getElementById(lblStatusBar);
               
    if (lblStatusBarObj)
        lblStatusBarObj.style.display = 'none';
}

//---------------------------------------------------------------------------------------------------------------------------
//											Global functions
//-------------------------------------------------------------------------------------------------------------------------------
function isNetscape()
{
	return (navigator.appName.indexOf("Netscape")>=0);
}

function isMac()
{
	return (navigator.userAgent.toLowerCase().indexOf("mac")>=0);
}

function isSafari()
{
	return (navigator.appVersion.indexOf("Safari")>=0);
}

function blockEnter(event)
{
	var charCode = (navigator.appName == "Netscape") ? event.which : event.keyCode;
	if (charCode == 13){
		return false;
	}
	return true;
}

function NetscapeEventHandler_KeyDown(e) 
{ 
    if (e.which == 13 && e.target.type != 'textarea' && e.target.type != 'submit') 
    {
        e.stopPropagation();
        e.preventDefault();
        return false;
    }
    return true; 
} 

function MicrosoftEventHandler_KeyDown() 
{ 
    if (event.keyCode == 13 && event.srcElement.type != 'textarea' && event.srcElement.type != 'submit') 
    {
	    event.cancelBubble = true;
	    return false;
	}
    return true; 
} 

function changeButton(button, className)
{           
    if (!isNetscape() && this.document.readyState.toLowerCase() != "complete")
        return;
    
    if (button.className.indexOf('pressed') < 0)
        button.className = className;
}
		
function setDivHeight(inElementID, inSetWidth)
{

    var divObj = this.document.getElementById(inElementID);
    if (!divObj)
        return;
    var theWindowHeight = GetWindowHeight();
    //var theWindowHeight = 570;
    var divHeight = theWindowHeight - getPageCoords (divObj, "Y") - 25;
    
    if (divHeight >= 0) {
        divObj.style.height = divHeight + "px";
    }

    if (false) {
        var theWindowWidth = GetWindowWidth();
        var divWidth = theWindowWidth - getPageCoords (divObj, "X");
        if (divWidth >= 0)
            divObj.style.width = divWidth + "px";
    }
    SetOverflow(divObj);  
}

function SetOverflow(inElement)
{
    if (isNetscape())
        return;
    //16 is the width of the scroll bar
    if (inElement.scrollHeight <= inElement.clientHeight ||
        inElement.scrollWidth - inElement.clientWidth != 16)
    {
        inElement.style.overflowX = "auto";
    }
    else 
        inElement.style.overflowX = "hidden";

}

function getPageCoords (inObj, inAxis)
{
    var obj = inObj;
    var retVal = 0;
    var calcX = inAxis == "X";
    while (obj) 
    {
        if (calcX)
            retVal += obj.offsetLeft;
        else
            retVal += obj.offsetTop;
        obj = obj.offsetParent;
    }
    return retVal;
}

function GetWindowHeight()
{
    var theWindowHeight;
    if (isNetscape()) 
		theWindowHeight = window.innerHeight;
	else
	{
		theWindowHeight = this.document.documentElement.clientHeight;
        if (!theWindowHeight)
            theWindowHeight = document.body.clientHeight;
    }
    return theWindowHeight;
}

function GetWindowWidth()
{
    var theWindowWidth;
    if (isNetscape()) 
	    theWindowWidth = window.innerWidth;
    else
    {        
        theWindowWidth = this.document.documentElement.clientWidth;
        if (!theWindowWidth)
            theWindowWidth = document.body.clientWidth;
    }
    return theWindowWidth;
}

function isDigit (aChar)
{   
	return ((aChar >= "0") && (aChar <= "9"));
}

function isInteger (aString)
{   
	if (aString.length < 1)
		return false;
		
	var i;
    for (i = 0; i < aString.length; i++){
        var currentChar = aString.charAt(i);
        if (!isDigit(currentChar)) return false;
    }
    return true;
}

function isFloat(aString)
{
	if (aString.length < 1)
		return false;
		
	var i;
	var currentChar;
    for (i = 0; i < aString.length; i++)
    {
        currentChar = aString.charAt(i);
        if (!isDigit(currentChar))
        {
            if (i == aString - 1 || (aString.charAt(i) != "." && aString.charAt(i) != ","))
                return false;
        }
    }
    	
    return true;	
}

function RoundNumber(inNumber) 
{
	var roundLength = 3; // The number of decimal places to round to
	return Math.round(inNumber * Math.pow(10,roundLength))/Math.pow(10,roundLength);
}

function isPositiveFloat(aString)
{
	return ((isFloat(aString)) && (parseFloat(aString) > 0));
}

function isNonNegativeFloat(aString)
{
	return ((isFloat(aString)) && (parseFloat(aString) >= 0));
}

function isPositiveInteger (aString){   
    return ((isInteger(aString))&& (parseInt(aString, 10) > 0));
}

function scrollDivToAnchor(anchorId)
{
	if (!isMac())
		location.hash = anchorId;
}

function Highlight( rowId ) 
{
  var row = document.getElementById ( rowId );
  if (lastRowId) {
      var lastRow = document.getElementById ( lastRowId );
      if ( lastRow ) 
		lastRow.style.backgroundColor='white';
  }
  row.style.backgroundColor='#cccccc';
}

function toggleProcessDivVisibility(divObjectID,divImageID, inHiddenField)
{
	toggleDivVisibility(divObjectID,divImageID, "/XmpieDashboard/Images/minus.gif", "/XmpieDashboard/Images/plus.gif", inHiddenField);
}

function toggleDivVisibility(divObjectID,divImageID, openImg, closeImg, inHiddenField)
{
	var divObject = document.getElementById(divObjectID);
	var hiddenField = document.getElementById(inHiddenField);
			
	if (divObject.style.display == 'none') 
		setDivToVisible(divObjectID,divImageID,openImg, inHiddenField);
	else
		setDivToInvisible(divObjectID,divImageID,closeImg, inHiddenField);
}
		
function setDivToVisible(divObjectID,divImageID,openImg, inHiddenField)
{
	var divObject = document.getElementById(divObjectID);
	var divImage = document.getElementById(divImageID);
			
	divImage.src = openImg;
	divObject.style.display = 'block';
	
	var hiddenField = document.getElementById(inHiddenField);
	if (hiddenField != null)
	{
	    hiddenField.value = "1";
	}
}
				
function setDivToInvisible(divObjectID,divImageID,closeImg, inHiddenField)
{
	var divObject = document.getElementById(divObjectID);
	var divImage = document.getElementById(divImageID);
			
	divImage.src = closeImg;
	divObject.style.display = 'none';
	
	var hiddenField = document.getElementById(inHiddenField);
	if (hiddenField != null)
	{
	    hiddenField.value = "0";
	}
}

function SetCookie(name, value, expire) 
{
     strCookie = name + "=" + escape(value);
     if (expire)
         strCookie += "; expires=" + expire.toGMTString();
     strCookie += "; path=/";
     document.cookie = strCookie;
}

function GetCookie(Name) 
{
     var search = Name + "="
     if (document.cookie.length > 0) { 
         // if there are any cookies
         offset = document.cookie.indexOf(search)
         if (offset != -1) { 
             // if cookie exists
             offset += search.length

             // set index of beginning of value
             end = document.cookie.indexOf(";", offset)

             // set index of end of cookie value
             if (end == -1)
                 end = document.cookie.length

             return unescape(document.cookie.substring(offset, end))
         }
     }
}

function getFutureDate(inDaysToAdd) 
{
    var newdate=new Date();
    var newTimeMs=newdate.getTime()+(inDaysToAdd*24*60*60*1000);
    newdate.setTime(newTimeMs);
    return newdate;
}

function OpenMaximizeWindow(filePath, aName) 
{
	winstyle = "toolbar=no,menubar=no,location=no,resizable=yes";
	//winstyle +=  ",height=" + (screen.availHeight-25) + ",width=" + (screen.availWidth-10);
	//winstyle += ",TOP=0,LEFT=0";
	winName = aName;
	aSubWin = window.open(filePath,winName,winstyle);
	aSubWin.window.focus();
	return void(0);
}

//if inSeparator is comma, inString is for example: "str1","str2","str3"
function ConvertStringToArray(inString, inSeparator)
{
    var array = new Array(); 
      
    if (inString == "")
    {
        return array;
    }

    var separator = "\"" + inSeparator + "\"";
    
    do
    {
        var separatorIndex = inString.indexOf(separator);
        
        if (separatorIndex > -1)
        {
            array.push(inString.substring(1, separatorIndex));
            inString = inString.substring(separatorIndex + 2);
        }
        else
        {
            inString = inString.substring(1);
            array.push(inString.substring(0, inString.length - 1));
            inString = "";
        }
    }
    while (inString != "");
    
    return array;
}

//-------------------------------------------------------------------------------------------------------------------------------
//                                          Insert Fields
//-------------------------------------------------------------------------------------------------------------------------------  

var insertFieldsErrorMessage = "";
var controlHasFocusClientID = "";
var InsertFieldsControlArray = new Array();

function SetInsertFieldsControlArray(inInsertFieldsControlArray)
{
    for (var i=0 ; i < inInsertFieldsControlArray.length; i++)
    {
        InsertFieldsControlArray[i] = inInsertFieldsControlArray[i];
    }
}

function addOnFocusEventToControls()
{
    var f = document.forms[0];
    var focusHandler;
    var controlID = "";
    
    for (var i=0 ; i<f.elements.length ; i++)
    {
        if (this.id != undefined)
            controlID = this.id;
                
        if (controlID.match("InsertFields") && controlID.match("lblField"))
            return;
                    
        focusHandler = f.elements[i].onfocus;

        if (!focusHandler) 
            f.elements[i].onfocus=function(){controlHasFocusClientID=this.id}
        else 
            f.elements[i].onfocus=function(){if (typeof(focusHandler) == "function") focusHandler(); controlHasFocusClientID=this.id;};
    }
} 

//-------------------------------------------------------------------------------------------------------------------------------
//                                          Execute Dynamic Functions
//-------------------------------------------------------------------------------------------------------------------------------  

function RegisterJsFunction(inJsFunction, inJsFunctionsArray)
{
    var functionExistsInArray = false;
    
    for (var i=0 ; i< inJsFunctionsArray.length ; ++i)
    {
        if (inJsFunctionsArray[i] == inJsFunction)
            functionExistsInArray = true;
    }
    
    if (functionExistsInArray == false)
        inJsFunctionsArray[inJsFunctionsArray.length] = inJsFunction;
}

function ExecuteScript(inJsFunction)
{
    if (inJsFunction == "")
        return;
        
    var dj_global = this;
    
    if(window.execScript)
    {
        window.execScript(inJsFunction, "javascript");
        return null;
    }
    else
    {
        return dj_global.eval ? dj_global.eval(inJsFunction) : eval(inJsFunction);
    }
}

//-------------------------------------------------------------------------------------------------------------------------------
//                                          Production Confirmation Messages
//-------------------------------------------------------------------------------------------------------------------------------  

// Java script functions to run on submit production
var jsFunctionsToRunOnSubmit = new Array();
// Confirmation Messages to display on submit production
var confirmationMessagesArray = new Array();

function RegisterJsFunctionOnSubmit(inJsFunction)
{
    RegisterJsFunction(inJsFunction, jsFunctionsToRunOnSubmit);
}

function AddConfirmationMessage(inConfirmationMessage)
{
    RegisterJsFunction(inConfirmationMessage, confirmationMessagesArray);
}

function RunJsFunctionsOnSubmit()
{
    for (var i=0 ; i< jsFunctionsToRunOnSubmit.length ; ++i)
    {
        ExecuteScript(jsFunctionsToRunOnSubmit[i]);
    }   
}

function DisplayProductionConfirmationMessage()
{
    var confirmationMessage = "";
    var isOneConfirmMessage = new Boolean(true);
    
    if (confirmationMessagesArray.length > 1)
        isOneConfirmMessage = false;
        
    for (var i=0 ; i< confirmationMessagesArray.length ; ++i)
    {
        if (confirmationMessagesArray[i] != "")
            confirmationMessage += '- ' + confirmationMessagesArray[i] + '\n';
    }
    
    //clear confirmationMessagesArray
    for (var i=0 ; i<= confirmationMessagesArray.length ; ++i)
    {
        confirmationMessagesArray.pop();
    }   
   
    if (confirmationMessage == "")
        return true;

    if (isOneConfirmMessage)
        confirmationMessage = 'Warning:\n' + confirmationMessage.substr(2) + '\nAre you sure you want to continue?';
    else
        confirmationMessage = 'Warnings:\n' + confirmationMessage + '\nAre you sure you want to continue?';
       
    return confirm(confirmationMessage); 
}

//-------------------------------------------------------------------------------------------------------------------------------
//                                          Telerik
//-------------------------------------------------------------------------------------------------------------------------------  

//This code is used to provide a reference to the radwindow "wrapper"   
function GetRadWindow()   
{   
    if (window.radWindow == null && window.frameElement == null)
        return null;
            
    var oWindow = null;   
    if (window.radWindow) oWindow = window.radWindow;   
    else if (window.frameElement.radWindow) oWindow = window.frameElement.radWindow;   
        return oWindow;   
}

function CloseRadWindow()
{
    GetRadWindow().Close();
    return false;
}

// Java script functions to run on close RadWindow
var jsFunctionsToRunOnCloseRadWindow = new Array();

function RegisterJsFunctionOnCloseRadWindow(inJsFunction)
{
    RegisterJsFunction(inJsFunction, jsFunctionsToRunOnCloseRadWindow);
}

function RunJsFunctionsOnCloseRadWindow()
{
    for (var i=0 ; i< jsFunctionsToRunOnCloseRadWindow.length ; ++i)
    {
        ExecuteScript(jsFunctionsToRunOnCloseRadWindow[i]);
    }
}

//-------------------------------------------------------------------------------------------------------------------------------
//                                          Auto Refresh
//-------------------------------------------------------------------------------------------------------------------------------  

// clear auto-refresh in job center and other pages
function ClearInterval(radAjaxTimer)
{
    try
    {
        if(radAjaxTimer != null)
        {
            radAjaxTimer.Stop();
        }
    }
    catch(ex)
    {
        // do nothing
    }
}

function StartInterval(radAjaxTimer)
{
    try
    {
        if(radAjaxTimer != null)
        {
            radAjaxTimer.Start();
        }
    }
    catch(ex)
    {
        // do nothing
    }
}

//-------------------------------------------------------------------------------------------------------------------------------
//                                          Loading Div
//-------------------------------------------------------------------------------------------------------------------------------  

function addOnloadEvent(fnc)
{
    if ( typeof window.addEventListener != "undefined" )
    {
        window.addEventListener( "load", fnc, false );
    }
    else if ( typeof window.attachEvent != "undefined" ) 
    {
        window.attachEvent( "onload", fnc );
    }
    else 
    {
        if ( window.onload != null ) 
        {
            var oldOnload = window.onload;
            window.onload = function ( e ) 
            {
                oldOnload( e );
                window[fnc]();
            }
        }
        else 
        window.onload = fnc;
    }
}

//-------------------------------------------------------------------------------------------------------------------------------
//                                          AJAX
//-------------------------------------------------------------------------------------------------------------------------------

function GetSynchJSON(inUrl, inPostData)
{
    var result = $.ajax({
       type: "POST",
       async: false,
       timeout: 500,
       dataType: "json",
       url: inUrl,
       data: inPostData
     });
    
    if (result.responseText == "")
        return {};
        
    var jsonResult = JSON.parse(result.responseText);
    if (typeof(jsonResult.result) != 'undefined' && jsonResult.result == 'false' && 
        typeof(jsonResult.reason) != 'undefined' && jsonResult.reason == 'session timeout')
    {
        HandleSessionTimeout();
        return;
    }
    
    return jsonResult;
}

function GetAsynchJSON(inUrl, inPostData, inCallback, inErrorHandler)
{               
    $.ajax({
       type: "POST",
       async: true,
       dataType: "json",
       url: inUrl,
       data: inPostData,
       success: function(inData, inTextStatus)
        {
            if (typeof(inData.result) != 'undefined' && inData.result == 'false' && 
                typeof(inData.reason) != 'undefined' && inData.reason == 'session timeout')
            {
                HandleSessionTimeout();
                return;
            }
            
            if (typeof(inCallback) != "undefined")
                inCallback(inData, inTextStatus);
        },
       error: inErrorHandler
     });
}

function HandleSessionTimeout()
{
    var loginPage = "/XMPieDashboard/login.aspx";
    
    if (window.opener != null && typeof (window.opener.document) == 'object')
    {
        window.close();
        window.opener.location.href = loginPage;
    }
    else
    {
        window.location.href = loginPage;
    }
}

/*function GetSynchronousJSONResponse(url, postData) 
{
    var xmlhttp = null;
    if (window.XMLHttpRequest)
        xmlhttp = new XMLHttpRequest();
    else if (window.ActiveXObject) 
    {
        if (new ActiveXObject("Microsoft.XMLHTTP"))
            xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
        else
            xmlhttp = new ActiveXObject("Msxml2.XMLHTTP");
    }
    
    // to be ensure non-cached version of response
    url = url + "?rnd=" + Math.random(); 
    
    xmlhttp.open("POST", url, false);//false means synchronous
    xmlhttp.setRequestHeader("Content-Type", "application/json; charset=utf-8");
    xmlhttp.send(postData);
    var responseText = xmlhttp.responseText;
    return responseText;
}*/

//-------------------------------------------------------------------------------------------------------------------------------
//                                          Misc
//-------------------------------------------------------------------------------------------------------------------------------

//Thanks to Erik Zaadi
$.fn.showIf = function(show, arg){
    return this[show ? 'show' : 'hide'](arg);
};

function BuildRecipientTablesTable(inTblRecipientTablesID, inCompatibleTables, inShowRecipientsCount)
{   
    var $tblRecipientTables = $("#" + inTblRecipientTablesID);
	
	if (inShowRecipientsCount)
		$tblRecipientTables.append("<tr class='WebWizardTableHeader'><th></th><th>Table Name</th><th>No. of Recipients</th></tr>");
	else
		$tblRecipientTables.append("<tr class='WebWizardTableHeader'><th></th><th>Table Name</th></tr>");
    
    for (var i=0 ; i < inCompatibleTables.length ; i++)
    {
        var rowCssClass = "WebWizardTableAlternativeRow";
        if (i%2 == 0)
        {
            rowCssClass = "WebWizardTableRow";
        }
        
        inCompatibleTables[i].name = inCompatibleTables[i].name.replace(/'/g, "&#39;");
        
		var tblRecipientTablesTR = "<tr class='" + rowCssClass + 
            "'><td style='text-align:left;'><input type='checkbox' class='cbRecipientTable' value='" + 
            inCompatibleTables[i].name + 
            "' /></td><td><span>" + 
            inCompatibleTables[i].name + 
            "</span></td>";

		if (inShowRecipientsCount)
		{
			tblRecipientTablesTR += "<td><span>" + 
				inCompatibleTables[i].recipientsCount + 
				"</span></td>";
		}

		tblRecipientTablesTR += "</tr>";
        $tblRecipientTables.append(tblRecipientTablesTR);
    }
}

//This function get compatible tables names in JSON object and return JSON object
//that contains comptaible tables names and recipients count for each table
function GetRecipientsCountForCompatibleTables(inData, inPlanID, inDataSourceID)
{
    for (var i in inData.compatibleTables)
    { 
        var recipientsCount = GetRecipientsCount(inPlanID, inDataSourceID, inData.compatibleTables[i].name);
        inData.compatibleTables[i].recipientsCount = recipientsCount;
    }
   
    return inData;
}

function GetRecipientsCount(inPlanID, inDataSourceID, inTableName)
{
    var url = "/XMPieDashboard/Handlers/AjaxHandler.ashx";

    var postData = {'Method': 'GetRecipientsCount', 
                    'PlanID': inPlanID, 
                    'DataSourceID': inDataSourceID, 
                    'TableName': inTableName};
                        
    var jsonResult = GetSynchJSON(url, postData);
    return jsonResult.count;
}

function GetRecipientsCountAsync(inPlanID, inDataSourceID, inTableName, inCallback, inErrorHandler)
{
    var url = "/XMPieDashboard/Handlers/AjaxHandler.ashx";

    var postData = {'Method': 'GetRecipientsCount', 
                    'PlanID': inPlanID, 
                    'DataSourceID': inDataSourceID, 
                    'TableName': inTableName};
                        
    GetAsynchJSON(url, postData, inCallback, inErrorHandler);
}

function SelectAllCheckBoxes()
{
    $("input:checkbox").attr('checked', 'checked'); 
}

function UnSelectAllCheckBoxes()
{
    $("input:checkbox").each(function()
        {
            var $this = $(this);
            if (!($this.attr('disabled')))
                $this.removeAttr('checked');
        });
}

function ShowError(inErrorDiv, inErrorMessage)
{
    var $errorDiv = $("#" + inErrorDiv);
    $errorDiv.show();
    $errorDiv.html(inErrorMessage);
}

function LoadHelpDialogs()
{
    var $helpItemLink = $(".HelpItemLink");
    $helpItemLink.each(function()
        {
            var $this = $(this);

            $this.click(function()
                { 
                    var helpItemID = $this.attr("rel");
                    var url = "/XMPieDashboard/Help/HelpPage.aspx?ID=" + helpItemID;
                    var windowAttributes = CreateWindowAttributes(635, 600, "no", "yes");
                    OpenWindowWithAttr(url, "HelpItem", 635, 600, windowAttributes);
                    return false; 
                });
            
            if ($this.hasClass("HelpButton") == false)
                return;
                
            $this.mouseover(function()
                { 
                    $this.removeClass("HelpButton");
                    $this.addClass("HelpButtonOver");      
                    return false; 
                });
                
            $this.mouseout(function()
                { 
                    $this.removeClass("HelpButtonOver");
                    $this.addClass("HelpButton");      
                    return false; 
                });
        });
}

function CloseJQueryDialog()
{
    window.parent.jQuery(".DialogPanel").dialog('close');
}

function CloseJQueryDialogEx(inDialogClass) 
{
    window.parent.jQuery("." + inDialogClass).dialog('close');
}

function DestroyJQueryDialog()
{
	DestroyJQueryDialogEx("DestroyDialogPanel", true);
}

function DestroyJQueryDialogEx(inDialogClass, inIframeDialog)
{
	var $DialogPanel = null;

	if (inIframeDialog)
		$DialogPanel = window.parent.jQuery("." + inDialogClass);
	else
		$DialogPanel = $("." + inDialogClass);

    $DialogPanel.dialog('close');
    $DialogPanel.dialog('destroy');
}

function DisableButton(inButtonClass)
{
    var $button = $("." + inButtonClass);
    $button.attr('disabled', 'disabled');
    $button.removeClass("Button");
    $button.addClass("DisabledButton");
    $button.mouseover(function(){ });
    $button.mouseout(function(){ });
}

function EnableButton(inButtonClass)
{
    var $button = $("." + inButtonClass);
    $button.removeAttr('disabled');
    $button.removeClass("DisabledButton");
    $button.addClass("Button");
    SetButtonsRolloverEvents($button, "Button", "ButtonOver");
}

function SetButtonsRolloverEvents($button, inClass, inOverClass)
{
    if ($button == null)
        return;
        
    $button.mouseover(function()
        {   
            $button.removeClass(inClass);
            $button.addClass(inOverClass);
        });
        
    $button.mouseout(function()
        { 
            $button.removeClass(inOverClass);
            $button.addClass(inClass);
        });
}

function OpenCreditDialog(inDialogDivID, inIframeID, inUrl, inTitle, inWidth, inHeight, inAutoOpen) 
{
    if (typeof (inAutoOpen) == "undefined")
        inAutoOpen = true;

    OpenJQueryDialog(inDialogDivID, inIframeID, inUrl, inTitle, inWidth, inHeight, inAutoOpen);
}

function OpenJQueryDialog(inDialogDivID, inIframeID, inUrl, inTitle, inWidth, inHeight, inAutoOpen) 
{
    var fixURLLocation = "";
    var $DialogDiv = $("#" + inDialogDivID);
    var $iframe = null;
    if (inIframeID != null && inIframeID != "") {
        $iframe = $("#" + inIframeID);
        $iframe.hide();
        $iframe.attr('src', inUrl);
        fixURLLocation = inUrl;

        $iframe.load(function (e) {
            if (fixURLLocation != "" && $iframe.get(0).contentWindow.location != "") {
                $iframe.get(0).contentWindow.location = fixURLLocation;
            }
            fixURLLocation = "";

            $(this).parent("#" + inDialogDivID).children("#DialogDivLoading").hide();
            $(this).fadeIn();
            $iframe.show();
        });

        $DialogDiv.append('<div id="DialogDivLoading" style="padding:10px;">Loading...</div>');
    }

    var winWidth = document.documentElement.clientWidth;
    if (winWidth < document.body.scrollWidth)
        winWidth = document.body.scrollWidth;
    var winHeight = document.documentElement.clientHeight;
    if (winHeight < document.body.scrollHeight)
        winHeight = document.body.scrollHeight;

    var $BlockingAllDiv = $("#BlockingAllDiv");
    $BlockingAllDiv.width(winWidth);
    $BlockingAllDiv.height(winHeight);
    //$BlockingAllDiv.show();

    $DialogDiv.dialog(
    {
        autoOpen: inAutoOpen,
        modal: true,
        title: inTitle,
        height: parseInt(inHeight),
        width: parseInt(inWidth),
        position: 'center',
        close: function () {
            $BlockingAllDiv.hide();
            if ($iframe != null)
                $iframe.hide();
        }
    });
    $('.ui-dialog .ui-dialog-content').css('overflow', 'hidden');
}

function OpenProviderStatusMessage(inURL, inTitle, inWidth, inHeight, inAutoOpen) 
{
    if (typeof (inAutoOpen) == "undefined")
        inAutoOpen = true;

    OpenJQueryDialog("ProviderMessageDiv", "iframeProviderMessage", inURL, inTitle, inWidth, inHeight, inAutoOpen);
}

function OpenCreditMessage(inURL, inTitle, inWidth, inHeight, inAutoOpen) 
{
    if (typeof (inAutoOpen) == "undefined")
        inAutoOpen = true;

    OpenCreditDialog("CreditMessageDiv", "iframeCreditMessage", inURL, inTitle, inWidth, inHeight, inAutoOpen);
}

function OpenWindow(inUrl, inWindowName, inWidth, inHeight)
{
    var attributes = CreateWindowAttributes(inWidth, inHeight, "no", "no");
    window.open(inUrl, inWindowName, attributes);
}

function CreateWindowAttributes(inWidth, inHeight, inResizable, inScrollBars)
{
    var top = (screen.height - inHeight) / 2;
    var left = (screen.width - inWidth) / 2;
            
    var attributes = "toolbar=no, menubar=no, location=no, resizable=" + inResizable + 
        ", scrollbars=" + inScrollBars + ", height=" + 
        inHeight + ", width=" + inWidth + ", top=" + top + ", left=" + left;
        
    return attributes;
}

function OpenWindowWithAttr(inUrl, inWindowName, inWidth, inHeight, inAttributes)
{ 
    window.open(inUrl, inWindowName, inAttributes);
}

//Refresh parent page when closing pop-up window
function RefreshParentPageFromPopUp(inRefreshUrl, inParentLocation)
{
    if ((window.opener != null) && 
        (typeof (window.opener.document) == 'object'))
    {
        if (window.opener.location.href.search(inParentLocation) != -1)
            window.opener.location.href = inRefreshUrl;
    }
}

//inLicenseType: { Email = 1, RURL = 2 }, inAction: { BuyAdditional = 1, PayPeriodic = 2, PayAccountAnnualCharge = 3 }
function OpenCreditStoreWindow(inLicenseType, inAction, inLicenseKey)
{
    var url = "/XMPieDashboard/Handlers/AjaxHandler.ashx";
    var postData = {'Method': 'GetCreditStoreURL',
                    'LicenseType': inLicenseType,
                    'LicenseKey': inLicenseKey, 
                    'Action': inAction};
    var jsonResult = GetSynchJSON(url, postData);

    if (typeof (jsonResult.url) != "undefined" && jsonResult.url != "") 
    {
        window.open(jsonResult.url, jsonResult.windowName);
    }
}

function EnableLink($link)
{
    $link.removeAttr('disabled');
    $link.removeClass("DisabledState");
}

function DisableLink($link)
{
    $link.attr('disabled', 'disabled');
    $link.addClass("DisabledState");
}

function ValidateValidURLCharacters(inString)
{
	var string = inString;
    if (string == "")
        return true;

	//URL RFC: http://www.ietf.org/rfc/rfc2396.txt
    if (string.indexOf(" ") > -1 || 
		string.indexOf(":") > -1 ||
        string.indexOf("?") > -1 ||
        string.indexOf("&") > -1 ||
        string.indexOf("*") > -1 ||
        string.indexOf("#") > -1 || 
        string.indexOf("<") > -1 ||
        string.indexOf(">") > -1 ||
        string.indexOf("|") > -1 ||
        string.indexOf('"') > -1 ||
        string.indexOf("'") > -1 ||
		string.indexOf(";") > -1 ||
		string.indexOf("/") > -1 ||
		string.indexOf("=") > -1 ||
		string.indexOf("+") > -1 ||
		string.indexOf("$") > -1 ||
		string.indexOf(",") > -1 ||
		string.indexOf("%") > -1 ||
		string.indexOf("!") > -1 ||
		string.indexOf("~") > -1)
    {
        return false;
    }

    return true;
}

function EncodeXmlSpecialCharacters(inString)
{
	var encodedString = inString;
    encodedString = encodedString.replace(/&/g, "&amp;");
    encodedString = encodedString.replace(/"/g, "&quot;");
    encodedString = encodedString.replace(/'/g, "&apos;");
    encodedString = encodedString.replace(/</g, "&lt;");
    encodedString = encodedString.replace(/>/g, "&gt;");
	return encodedString;
}


function WindowPopup(url, name, windowWidth, windowHeight)
{
	myleft = (screen.width) ? (screen.width - windowWidth) / 2 : 100;
	mytop = (screen.height) ? (screen.height - windowHeight) / 2 : 100;
	properties = "width=" + windowWidth + ",height=" + windowHeight + ",toolbar=no,location=no,directories=no,menubar=no,scrollbars=yes,resizable=yes, top=" + mytop + ",left=" + myleft;
	return window.open(url, name, properties);
}

function ToJSON(o) {
		if (o == null) return null;
		if (typeof o == "string") return "'" + escape(o) + "'";
		if (typeof o != "object") return o;

		var array = [];
		var isArray = o instanceof Array;

		for (var key in o) {
			array.push(isArray ? ToJSON(o[key]) : key + ":" + ToJSON(o[key]));
		}

		return isArray ? "[" + array.toString() + "]" : "{" + array.toString() + "}";
	}

function FromJSON(text) {
	function Unescape(data) {
		if (data == null) return null;

		for (var key in data) {
			var item = data[key];

			if (!item) continue;
			if (item.constructor == String) data[key] = unescape(item);
			if (typeof data == "object") Unescape(item);
		}
	}

	var data = null;

	if (text && text.length > 0)
		eval("data = " + text);

	Unescape(data);

	return data;
}


jQuery.$ = getServerControl;
function getServerControl(id, type) {
	return $((type || "*") + "[id$=" + id + "]");
}

//Check checkbox:
$.fn.check = function(mode) {
	var mode = mode || 'on'; // if mode is undefined, use 'on' as default
	return this.each(function() {
		switch(mode) {
		case 'on':
			this.checked = true;
			break;
		case 'off':
			this.checked = false;
			break;
		case 'toggle':
			this.checked = !this.checked;
			break;
		}
	});
};


function OpenAddRecipientTableWithLoadingDiv(inAccountID, inCampaignID, inDataSourceID, inRecipientTableID, inRecipientTableName, inCloseAction, inAddOnlyOneTable)
{
	var url = '/XMPieDashboard/General/LoadingDivPage.aspx?RedirectUrl=';

    var redirectUrl = '/XMPieDashboard/DataSource/RecipientTablesUpdate.aspx?AccountID=' + inAccountID + '&CampaignID=' + inCampaignID + "&DataSourceID=" + inDataSourceID;
	if (inRecipientTableID != null && inRecipientTableID != "")
		redirectUrl += "&RecipientTableId=" + inRecipientTableID + "&RecipientTableName=" + inRecipientTableName;

    if (inCloseAction != null && inCloseAction != "")
        redirectUrl += "&CloseAction=" + inCloseAction;

    if (inAddOnlyOneTable)
        redirectUrl += "&AddOnlyOneTable=1";

    url = url + encodeURIComponent(redirectUrl);
		
	WindowPopup(url, 'RecipientTable', 700, 750);
}

function IsCampaignHasPorts(inCampaignID, inIncludingSuspendedJobs)
{
    var url = "/XMPieDashboard/Handlers/AjaxHandler.ashx";
    var postData = {'Method': 'IsCampaignHasPorts',  
                    'CampaignID': inCampaignID,
                    'IncludeSuspendedJobs': inIncludingSuspendedJobs};
    var jsonResult = GetSynchJSON(url, postData);
    
    if (typeof(jsonResult.result) != "undefined" && jsonResult.result.toLowerCase() == "true")
    {
        return true;
    }
    
    return false;
}                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                               