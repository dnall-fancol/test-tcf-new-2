//TopBlueDiv.js

function InitCreditStatus()
{
    var isXMS = $(".hfIsXMS").val();

    UpdateCreditStatus(true);
    
    var $aCreditStatus = $("#aCreditStatus");
    var $aCreditStatusVisible = $("#aCreditStatusVisible");
    var $CreditContentDiv = $("#CreditContentDiv");
    var $CreditStatusLinkDiv = $("#CreditStatusLinkDiv");
    var $CreditBlockingDiv = $("#CreditBlockingDiv");
//    var $CreditHideLinkBorderDiv = $("#CreditHideLinkBorderDiv");
    var $hfSelectedCreditTab = $(".hfSelectedCreditTab");
    var $aEmailCredit = $("#aEmailCredit");
    var $aRURLBandwidth = $("#aRURLBandwidth");
    var $EmailCreditTab = $("#EmailCreditTab");
    var $RURLBandwidthTab = $("#RURLBandwidthTab");
    
    if (isXMS == "0")
    {
        $RURLBandwidthTab.hide();
    }
    
    var winWidth = document.documentElement.clientWidth;
	if (winWidth < document.body.scrollWidth)
	    winWidth = document.body.scrollWidth;	
	var winHeight = document.documentElement.clientHeight;
	if (winHeight < document.body.scrollHeight)
	    winHeight = document.body.scrollHeight;
	    
	$aCreditStatusVisible.click( function(){
        if ($CreditContentDiv.is(":visible")) {
            CloseCreditContent($CreditStatusLinkDiv, $CreditBlockingDiv, $CreditContentDiv, $aCreditStatus);
            return false;
        }	    
    });
	    
    $aCreditStatus.click(function() 
    { 
        if ($CreditContentDiv.is(":visible"))
        {
            CloseCreditContent($CreditStatusLinkDiv, $CreditBlockingDiv, $CreditContentDiv, $aCreditStatus);
            return false;
        }
        if ($hfSelectedCreditTab.val() == "0")
        {
            if (isXMS == "1")
                OpenCreditTabBySeverity($aEmailCredit, $aRURLBandwidth);
            else
                $aEmailCredit.click();
        }
        
        if ($hfSelectedCreditTab.val() == "1")
            $aEmailCredit.click();
        else if ($hfSelectedCreditTab.val() == "2")
            $aRURLBandwidth.click();

//        $CreditStatusLinkDiv.removeClass();
//        $CreditStatusLinkDiv.addClass("CreditStatusLinkDiv_VisibleContent");
		$CreditStatusLinkDiv.hide();
        $CreditContentDiv.show(500);
//        $CreditHideLinkBorderDiv.width($CreditStatusLinkDiv.width());
//        $CreditHideLinkBorderDiv.width('110px');
//        $CreditHideLinkBorderDiv.height(6);
//        $CreditHideLinkBorderDiv.show();
//        $aCreditStatus.removeClass();
//        $aCreditStatus.addClass("CreditStatusLink_VisibleContent");
		    
		$CreditBlockingDiv.width(winWidth);
		$CreditBlockingDiv.height(winHeight);
        $CreditBlockingDiv.show();
        
        UpdateCreditStatus(false);
        return false;
    });
    
    var creditDetailsDialogWidth = 550;
    var creditDetailsDialogHeight = 340;
    var planDetailsDialogWidth = 600;
	var rurlPlaceDetailsDialogHeight = 130;
    var emailPlanDetailsDialogHeight = 170;
    
    var $EmailSeeDetails = $(".EmailSeeDetails");
    $EmailSeeDetails.click(function()
    {
        UpdateCreditStatus(false);
        var url = "/XMPieDashboard/Dialogs/CreditStatusDetails.aspx?LicenseType=1";
        OpenCreditMessage(url, "Email Credit Status Details", creditDetailsDialogWidth, creditDetailsDialogHeight); 
    });
    
    var $EmailPlanDetails = $(".EmailPlanDetails");
    $EmailPlanDetails.click(function()
    {
        var url = "/XMPieDashboard/Dialogs/PlanCreditDetails.aspx?LicenseType=1";
        OpenCreditMessage(url, "Email Plan Details", planDetailsDialogWidth, emailPlanDetailsDialogHeight);
    });
    
    var $RurlSeeDetails = $(".RurlSeeDetails");
    $RurlSeeDetails.click(function()
    {
        UpdateCreditStatus(false);
        var url = "/XMPieDashboard/Dialogs/CreditStatusDetails.aspx?LicenseType=2";
        OpenCreditMessage(url, "Remaining RURL Credit Details", creditDetailsDialogWidth, creditDetailsDialogHeight); 
    });    

    var $RurlPlanDetails = $(".RurlPlanDetails");
    $RurlPlanDetails.click(function()
    {
        var url = "/XMPieDashboard/Dialogs/PlanCreditDetails.aspx?LicenseType=2";
        OpenCreditMessage(url, "RURL Plan Details", planDetailsDialogWidth, rurlPlaceDetailsDialogHeight); 
    });
    
    var $CreditHideTabBorderDiv = $("#CreditHideTabBorderDiv");
    
    $aEmailCredit.click(function() 
    { 
        $hfSelectedCreditTab.val("1");
        $EmailCreditTab.removeClass("CreditTabUnSelected");
        $EmailCreditTab.addClass("CreditTabSelected"); 
        $RURLBandwidthTab.removeClass("CreditTabSelected");
        $RURLBandwidthTab.addClass("CreditTabUnSelected"); 
        $CreditHideTabBorderDiv.removeAttr("style");
        $CreditHideTabBorderDiv.attr("style", "top:36px;");
        
        SetEmailCreditVisibilityByStatus();
    });
    
    $aRURLBandwidth.click(function() 
    {     
        $hfSelectedCreditTab.val("2");
        $EmailCreditTab.removeClass("CreditTabSelected");
        $EmailCreditTab.addClass("CreditTabUnSelected"); 
        $RURLBandwidthTab.removeClass("CreditTabUnSelected");
        $RURLBandwidthTab.addClass("CreditTabSelected"); 
        $CreditHideTabBorderDiv.removeAttr("style");
        $CreditHideTabBorderDiv.attr("style", "top:72px;");
        
        SetRURLBandwidthVisibilityByStatus();
    });
    
    var $hfRefreshCreditStatus = $("#hfRefreshCreditStatus");
    
    $("#btnRefreshCreditStatus").click(function()
    {  
        $hfRefreshCreditStatus.val("0");
        OpenCreditDialog("RefreshStatusProgressDialogDiv", "", "", "Refresh Status", 400, 247);
        $("#RefreshStatusProgressDiv").show();
        // fix - remove border around wizard
        $('#RefreshStatusProgressDialogDiv').parent().css('borderWidth', 0);        
        $('#RefreshStatusProgressDialogDiv').parent().css('backgroundColor', 'transparent');
        setTimeout(function() {ReactivateLicense();}, 10000);
    });
    
    $("#btnCancelRefreshStatus").click(function()
    {
        CloseRefreshStatusDialog();
        $hfRefreshCreditStatus.val("1");
        UpdateCreditStatus(true);
        return false;
    });
    
    $("#btnRefreshStatusDialogClose").click(function()
    {
        CloseRefreshStatusDialog();
        $hfRefreshCreditStatus.val("1");
        UpdateCreditStatus(true);
        return false;
    });
    
    $("#btnCloseCreditStatus").click(function() 
    {
        CloseCreditContent($CreditStatusLinkDiv, $CreditBlockingDiv, $CreditContentDiv, $aCreditStatus);
    });
    
    $(".btnTearDownSites").click(function()
    {
        window.location.href = "/XMPieDashboard/Account/AccountList.aspx";
    });
    
    $(".btnBuyEmailAdditionalCredits").click(function()
    {
        OpenCreditStoreWindow("1", "1");
    });
    
    $(".btnBuyRURLAdditionalCredits").click(function()
    {
        OpenCreditStoreWindow("2", "1");
    });
    
    $(".btnPayEmailPeriodicCharge").click(function()
    {
        OpenCreditStoreWindow("1", "2");
    }); 
    
    $(".btnPayRURLPeriodicCharge").click(function()
    {
        OpenCreditStoreWindow("2", "2");
    }); 
}

//open the tab with highest severity (e.g. if the status of RURL bandwidth is error and the status of 
//email credit is warning, the tab of RURL bandwidth will be opened when the user open the credit status
function OpenCreditTabBySeverity($aEmailCredit, $aRURLBandwidth)
{
    var $hfCreditOverallStatus = $("#hfCreditOverallStatus");
    if ($hfCreditOverallStatus.val() == "" ||
        $hfCreditOverallStatus.val() == "ok" ||
        $hfCreditOverallStatus.val() == "notinit")
    {
        $aEmailCredit.click();
        return;
    }
    
    var emailGeneralStatus = $("#hfEmailUsageGeneralStatus").val();
    var portGeneralStatus = $("#hfPortUsageGeneralStatus").val();
    
    if (emailGeneralStatus == "error")
    {
        $aEmailCredit.click();
        return;
    }
    else if (portGeneralStatus == "error")
    {
        $aRURLBandwidth.click();
        return;
    }
    else if (emailGeneralStatus == "warning")
    {
        $aEmailCredit.click();
        return;
    }
    else if (portGeneralStatus == "warning")
    {
        $aRURLBandwidth.click();
        return;
    }
    
    $aEmailCredit.click();
}

function CloseCreditContent($CreditStatusLinkDiv, 
                            $CreditBlockingDiv, 
//                            $CreditHideLinkBorderDiv, 
                            $CreditContentDiv, 
                            $aCreditStatus)
{
//    $CreditStatusLinkDiv.removeClass();
//    $CreditStatusLinkDiv.addClass("CreditStatusLinkDiv_HiddenContent");
    $CreditBlockingDiv.hide();
//    $CreditHideLinkBorderDiv.hide();
    $CreditContentDiv.hide(500);
	$CreditStatusLinkDiv.show();
//    $aCreditStatus.removeClass();
//    $aCreditStatus.addClass("CreditStatusLink_HiddenContent");
}

function ReactivateLicense()
{
    var url = "/XMPieDashboard/Handlers/AjaxHandler.ashx";
    var postData = {'Method': 'ReactivateLicense'};           
    GetAsynchJSON(url, postData, ReactivateLicense_Succeeded, ReactivateLicense_Failed);
}

function ReactivateLicense_Succeeded(inData, inTextStatus)
{
    var jsonResult = {"emailusage" : {"status":"ok","message":""}, 
                      "portusage" : {"status":"ok","message":""}, 
                      "overallstatus" : "error"};
         
    if (inData.result.toLowerCase() == 'false')
    {
        if (inData.emailmessage != "")
        {
            jsonResult.emailusage.status = "failed";
            jsonResult.emailusage.message = inData.emailmessage;
        }
        
        if (inData.portmessage != "")
        {
            jsonResult.portusage.status = "failed";
            jsonResult.portusage.message = inData.emailmessage;
        }
        
        SetCreditStatusControls(jsonResult);
        $("#hfRefreshCreditStatus").val("1");
        RefreshUpdateCreditStatus();
    }
    else
    {
        $("#hfRefreshCreditStatus").val("1");
        UpdateCreditStatus(true);
    }
    
    CloseRefreshStatusDialog();
}

function ReactivateLicense_Failed(inXMLHttpRequest, inTextStatus, inErrorThrown)
{
    CloseRefreshStatusDialog();
    $("#hfRefreshCreditStatus").val("1");
    UpdateCreditStatus(true);
}

function CloseRefreshStatusDialog()
{
    DestroyJQueryDialog();
    $("#RefreshStatusProgressDiv").hide();
}

function UpdateCreditStatus(inSetRefreshTimeout)
{
    var $hfJSONCreditStatus = $(".hfJSONCreditStatus");
    //the value of hfJSONCreditStatus hidden field is not empty only when loading the page
    //for the first time (come back from the server when IsPostBack is false)
    if ($hfJSONCreditStatus.val() != "")
    {
        var jsonResult = JSON.parse($hfJSONCreditStatus.val());
        //console.log($hfJSONCreditStatus.val());
        $hfJSONCreditStatus.val("");
        if (typeof(jsonResult.result) != 'undefined' && jsonResult.result == 'false' && 
            typeof(jsonResult.reason) != 'undefined' && jsonResult.reason == 'session timeout')
        {
            HandleSessionTimeout();
            return;
        }
        
        SetCreditStatusControls(jsonResult);
        RefreshUpdateCreditStatus();
        
        $(".CreditContentLoading").hide();
        return;
    }
    
    $(".CreditContentLoading").hide();
    if ($("#hfRefreshCreditStatus").val() == "0")
        return;
    
    var successHandler = UpdateCreditStatus_Succeeded;
    
    //if inSetRefreshTimeout is false, do not setTimeout to call UpdateCreditStatus again
    if (!inSetRefreshTimeout)
        successHandler = UpdateCreditStatusOnce_Succeeded;
    
    var url = "/XMPieDashboard/Handlers/AjaxHandler.ashx";
    var postData = {'Method': 'GetCreditStatus'};           
    GetAsynchJSON(url, postData, successHandler, function(inXMLHttpRequest, inTextStatus, inErrorThrown) {});
}

function UpdateCreditStatus_Succeeded(inData, inTextStatus)
{
    SetCreditStatusControls(inData);
    RefreshUpdateCreditStatus();
}

function UpdateCreditStatusOnce_Succeeded(inData, inTextStatus)
{
    SetCreditStatusControls(inData);
}

function SetCreditStatusControls(inData)
{ 
    UpdateOverallStatus(inData);
    UpdateEmailCreditStatus(inData);
    UpdateRURLCreditStatus(inData);
}

function RefreshUpdateCreditStatus()
{   
    var autoRefreshIntervalInSeconds = $("#hfCreditStatusAutoRefreshIntervalInSeconds").val();
    setTimeout(function() {UpdateCreditStatus();}, autoRefreshIntervalInSeconds * 1000);
}

function UpdateOverallStatus(inData)
{
    if (typeof(inData.overallstatus) == "undefined")
        return;
        
    $("#hfCreditOverallStatus").val(inData.overallstatus);
    UpdateCreditStatusIcon("", "imgCreditOverallStatus", inData.overallstatus, "small");     
}

function UpdateEmailCreditStatus(inData)
{
    if (typeof(inData.emailusage) == "undefined")
        return;

    $("#hfEmailUsageStatus").val(inData.emailusage.status);
    var generalStatus = inData.emailusage.generalstatus;
    if ((typeof(inData.emailusage.generalstatus) == "undefined"))
        generalStatus = GetGeneralStatus(inData.emailusage.status);
    $("#hfEmailUsageGeneralStatus").val(generalStatus);

    UpdateCreditStatusIcon("imgEmailStatusMedium", "", generalStatus, "medium");
    UpdateCreditStatusIcon("imgEmailCreditStatusLarge", "", generalStatus, "large");
    
    SetEmailCreditValues(inData.emailusage.prepaid, 
                         inData.emailusage.usedoverage,
                         inData.emailusage.remaining,
                         inData.emailusage.remainingoverage, 
                         inData.emailusage.nextperiodactivationdate, 
                         inData.emailusage.paymentdate,
                         inData.emailusage.nextperiodpaymentdate, 
                         inData.emailusage.endoftermdate);

    SetDeliveryProvidersStatus(inData);
    
    //if email credit tab is selected, set email credit visibility by status  
    if ($("#EmailCreditTab").hasClass("CreditTabSelected"))
    {
        SetEmailCreditVisibilityByStatus();
    }
}

function UpdateRURLCreditStatus(inData)
{
    if (typeof(inData.portusage) == "undefined")
        return;

    $("#hfPortUsageStatus").val(inData.portusage.status);
    var generalStatus = inData.portusage.generalstatus;
    if ((typeof (inData.portusage.generalstatus) == "undefined"))
        generalStatus = GetGeneralStatus(inData.portusage.status);
    $("#hfPortUsageGeneralStatus").val(generalStatus);
    $("#hfRURLMaxUsedOverage").val(inData.portusage.maxusedoverage);

    UpdateCreditStatusIcon("imgRURLStatusMedium", "", generalStatus, "medium");
    UpdateCreditStatusIcon("imgRURLCreditStatusLarge", "", generalStatus, "large");
    
    SetRURLCreditValues(inData.portusage.prepaid, 
                        inData.portusage.usedcredits,
                        inData.portusage.usedoverage,
                        inData.portusage.remaining,
                        inData.portusage.remainingoverage, 
                        inData.portusage.paymentdate, 
                        inData.portusage.nextperiodpaymentdate, 
                        inData.portusage.maxusedoverage);
                        
    //if RURL bandwidth tab is selected, set RURL bandwidth visibility by status                     
    if ($("#RURLBandwidthTab").hasClass("CreditTabSelected"))
    {
        SetRURLBandwidthVisibilityByStatus();
    }
}

function SetDeliveryProvidersStatus(inData) 
{
    //Each XES subscription plan contains the original account that was created with the plan. 
    //This account does not require additional payment beyond the plan cost, 
    //and is active as long as the subscription plan is active.

    var accountExpirationErrorDivID = "AccountExpirationErrorDiv";
    var accountExpirationWarningDivID = "AccountExpirationWarningDiv";

    //hide all delivery providers status divs
    $("." + accountExpirationErrorDivID).hide();
    $("." + accountExpirationWarningDivID).hide();

    var deliveryProvidersStatus = inData.emailusage.deliveryproviders;
    if (typeof(deliveryProvidersStatus) == "undefined")
        return;

    //Additional accounts that are defined as delivery provider will show the relevant messages in the credit status.
    for (var i = 0; i < deliveryProvidersStatus.length; i++) 
    {
        var statusDivID = "";
        if (deliveryProvidersStatus[i].status == "expirationerror")
            statusDivID = accountExpirationErrorDivID;
        else if (deliveryProvidersStatus[i].status == "expirationwarning")
            statusDivID = accountExpirationWarningDivID;

        if (statusDivID == "")
            continue;

        if (i == 0) 
        {
            $("#" + statusDivID).show();
        }
        else // i > 0
        {
            var statusDiv = $("#" + statusDivID + i);
            if (statusDiv.length > 0) 
            {
                statusDiv.show();
            }
        }

        if (i > 0 && $("#" + statusDivID + i).length <= 0) //create a new div (using clone) if the div does not exist
        {
            //duplicate div for additional delivery providers
            var newDeliveryProviderStatusDiv = $("#" + statusDivID).clone(false);
            statusDivID = statusDivID + i;
            newDeliveryProviderStatusDiv.attr("id", statusDivID);
            newDeliveryProviderStatusDiv.appendTo("#EmailCreditDiv");
            newDeliveryProviderStatusDiv.show();
        }
        else if (i > 0) //if the div exists, just need to change the values in the div so need to know the correct statusDivID 
        {
            statusDivID = statusDivID + i;
        }

        $("#" + statusDivID + " .lblDeliveryProviderName").html(deliveryProvidersStatus[i].name);
        $("#" + statusDivID + " .lblLicenseKey").html(deliveryProvidersStatus[i].licensekey);
        $("#" + statusDivID + " .lblExpirationDate").html(deliveryProvidersStatus[i].expirationdate);

        var licenseKey = deliveryProvidersStatus[i].licensekey;
        $("#" + statusDivID + " .btnPayAccountAnnualCharge").click(function () 
        {
            OpenCreditStoreWindow("1", "3", licenseKey);
        }); 
    }
}

function SetEmailCreditValues(inPrepaid, 
                              inUsedOverage,
                              inRemaining, 
                              inRemainingOverage, 
                              inNextPeriodActivationDate, 
                              inPaymentDate, 
                              inNextPeriodPaymentDate,
                              inSubscriptionEndDate)
{
    $("#lblEmailPrepaid").html(inPrepaid); 
    $("#lblRemainingEmails").html(inRemaining); 
    $("#lblEmailNextPeriodActivationDate").html(inNextPeriodActivationDate);
    $("#lblEmailRemainingOverage").html(inRemainingOverage);
    $("#lblEmailPaymentDate").html(inPaymentDate);
    $("#lblEmailNextPeriodPaymentDate").html(inNextPeriodPaymentDate);
    $(".lblEmailUsedOverage").html(inUsedOverage);
    $("#lblSubscriptionEndDate").html(inSubscriptionEndDate);
}

function SetRURLCreditValues(inPrepaid, 
                             inUsedCredits,
                             inUsedOverage,
                             inRemaining, 
                             inRemainingOverage, 
                             inPaymentDate, 
                             inNextPeriodPaymentDate, 
                             inMaxUsedOverage)
{
    $("#lblRURLPrepaid").html(inPrepaid);
    //***** NEW FOR 5.3 ******************************
    $("#lblUsedRURLs").html(inUsedCredits);
    //************************************************
    $("#lblRemainingRURLs").html(inRemaining); 
    $("#lblRURLRemainingOverage").html(inRemainingOverage);
    $("#lblRURLPaymentDate").html(inPaymentDate);
    $(".lblRURLNextPeriodPaymentDate").html(inNextPeriodPaymentDate);
    $(".lblRURLUsedOverage").html(inUsedOverage);
    $("#lblRURLMaxUsedOverage").html(inMaxUsedOverage);
}

function SetEmailCreditVisibilityByStatus()
{
    $(".EmailCredit").show();
    $(".RURLBandwidth").hide();

    var status = $("#hfEmailUsageStatus").val();
    $("#EmailNotInitDiv").showIf(status == "notinit");
    $("#RemainingEmailsDiv").showIf(status == "ok" || status == "periodicwarning" || status == "overagewarning" || status == "periodicandoveragewarning");
    $("#RemainingEmailsBuyCreditsDiv").showIf(status == "ok");
    $("#EmailOverageWarningDiv").showIf(status == "overagewarning" || status == "periodicandoveragewarning");
    $("#EmailPeriodicWarningDiv").showIf(status == "periodicwarning" || status == "periodicandoveragewarning");
    $("#EmailEndOfTermWarningDiv").showIf(status == "endoftermwarning" || status == "endoftermandoveragewarning");
    $("#EmailOverageErrorDiv").showIf(status == "overageerror" || status == "periodicandoverageerror");
    $("#EmailPeriodicErrorDiv").showIf(status == "periodicandoverageerror" || status == "periodicerror" && status != "failed");
    $("#EmailEndOfTermErrorDiv").showIf(status == "expirationerror");
    $("#EmailErrorDiv").showIf(status == "failed" || status == "invalidlicense");
}

function SetRURLBandwidthVisibilityByStatus()
{
    $(".EmailCredit").hide();
    $(".RURLBandwidth").show();
    
    var status = $("#hfPortUsageStatus").val();
    $("#RURLNotInitDiv").showIf(status == "notinit");
    //***** NEW FOR 5.3 *****************************
    $("#RemainingRURLsDiv").showIf(status == "ok" || status == "overagewarning" || status == "periodicandoveragewarning");
    $("#RemainingRURLsBuyCreditsDiv").hide();
    $("#RURLOverageWarningDiv").hide();
    $("#RURLPeriodicWarningDiv").hide();
    $("#RURLOverageErrorDiv").hide();
    $("#RURLPeriodicErrorDiv").hide();
    $("#RURLErrorDiv").hide();
    $("#RURLMaxUsedOverageNoteDiv").hide();
    //***********************************************
    
//    $("#RemainingRURLsDiv").showIf(status == "ok" || status == "periodicwarning" || status == "overagewarning" || status == "periodicandoveragewarning");
//    $("#RemainingRURLsBuyCreditsDiv").showIf(status == "ok");
//    $("#RURLOverageWarningDiv").showIf(status == "overagewarning" || status == "periodicandoveragewarning");
//    $("#RURLPeriodicWarningDiv").showIf(status == "periodicwarning" || status == "periodicandoveragewarning");
//    $("#RURLOverageErrorDiv").showIf(status == "overageerror" || status == "periodicandoverageerror");
//    $("#RURLPeriodicErrorDiv").showIf(status == "periodicandoverageerror" || status == "periodicerror" && status != "failed");
//    $("#RURLErrorDiv").showIf(status == "failed" || status == "invalidlicense" || status == "expirationerror");
//    $("#RURLMaxUsedOverageNoteDiv").showIf(parseInt($("#hfRURLMaxUsedOverage").val()) > 0);
}

function GetGeneralStatus(inStatus)
{
    if (inStatus == "invalidlicense" ||
        inStatus == "periodicerror" ||
        inStatus == "overageerror" ||
        inStatus == "periodicandoverageerror" ||
        inStatus == "expirationerror" || 
        inStatus == "failed")
    {
        return "error";
    }
    
    if (inStatus == "periodicwarning" ||
        inStatus == "overagewarning" ||
        inStatus == "periodicandoveragewarning")
    {
        return "warning";
    }

    return inStatus;
}

function UpdateCreditStatusIcon(inImageID, inImageClass, inStatus, inIconSize) 
{
    var creditStatusIconPath = "../Images/ProductionStatus/";
    var creditStatusImage = "";
    var creditStatusImageExtension = "";
    //var status = GetGeneralStatus(inStatus.toLowerCase());

    if (inIconSize == "small")
        creditStatusImageExtension = "_18_18.png";
    else if (inIconSize == "medium")
        creditStatusImageExtension = "_24_24.png";
    else
        creditStatusImageExtension = "_40_40.png";

    if (inStatus == "notinit")
    {
        creditStatusImage = "not_init";
    }
    else
    {
        creditStatusImage = inStatus;
    }
    
    var iconPath = creditStatusIconPath + creditStatusImage + creditStatusImageExtension;
    
    if (inImageID != null && inImageID != "")
        $("#" + inImageID).attr("src", iconPath);
    else if (inImageClass != null & inImageClass != "")
        $("." + inImageClass).attr("src", iconPath);
}

                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                              