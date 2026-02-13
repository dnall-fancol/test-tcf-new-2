// JScript File

function SummarySection_InitControls(inJsonSummary, inObjectName, inSupportCreateWebSite)
{
    var result = inJsonSummary.result;
    var errorsNum = inJsonSummary.errorsNum;
    
    var successResult = false;

    if (result.toLowerCase() == "true") //Success
    {
        successResult = true;
        $("#lblSummaryChanges").text("Summary of Settings");
        WebWizard_OnLoadSummarySucceed(inObjectName);
    }
    else //Error
    {
        successResult = false; 
        $("#lblSummaryChanges").text("Errors");
        $("#lblSummary").html("Restart the <b>Adapt Campaign for the Web</b> process to try it again.");
        var $lblDoneAdapt = $("#lblDoneAdapt");
        $lblDoneAdapt.text($lblDoneAdapt.text() + " (Failed)");   
        WebWizard_OnLoadSummaryFailed(inObjectName, errorsNum);           
    }  

    $("#btnSummaryRestartAdapting").showIf(!successResult); 
    
    if (inSupportCreateWebSite.toLowerCase() == 'false' && successResult)
    {
        $("#pnlCreateWebSite").hide();
        $("#pnlSummaryChanges").attr("style", "padding-top:5px;");
    }
}

function SummarySection_InitEvents(inRURLWizardUrl, inSummaryContentDivClientID)
{
    $("#btnSummaryRestartAdapting").click(function()
        {
            //document.location.hash = 0;
			$("#hfRefreshParentWindow").val("0");
            location.reload(true);
        });
        
    $(".CreateWebSiteButton").click(function()
        {
            if (inRURLWizardUrl.indexOf("<%%RurlWizardServerName%%>") < 0 )
            {
                window.open(inRURLWizardUrl, "_RURLWizardWindow");
                return;
            }
            
            var url = "/XMPieDashboard/Handlers/AjaxHandler.ashx";
            var postData = {'Method': 'GetRURLWizardServerName'};
            var jsonResult = GetSynchJSON(url, postData);
            
            //if the name of RURL Wizard Server Name is not empty, replace the place holder
            //<%%RurlWizardServerName%%> with the name of this name
            if (typeof(jsonResult.name) != 'undefined' && jsonResult.name != null && jsonResult.name != "")
            {
                inRURLWizardUrl = inRURLWizardUrl.replace("<%%RurlWizardServerName%%>", jsonResult.name);
                window.open(inRURLWizardUrl, "_RURLWizardWindow");
            } 
            else
            {
                //display a message to the user in case RURL Wizard Server Name is empty
                alert('A Web site could not be created, since RURL Wizard is not fully configured. Please set the Domain field in the RURL wizard settings page and try again.');
            }
        });
        
    $("#aSave").click(function()
        {		
		    var fileContent = encodeURIComponent($("#" + inSummaryContentDivClientID).html());
		    var funcName = 'SendForm' + (Math.round(Math.random() * 312312));
		    
		    var html = new Array();
		    html.push('<html><body onload="' + funcName + '();"><form id="sendForm" action="/XMPieDashboard/Utils/DownloadFile.aspx?Random=' + (Math.random() * 3123213) + '" method="post">');
		    html.push('<input type="hidden" name="DownloadFileContent" value="1" /><input type="hidden" name="FileContent" value="' + fileContent + '" /></form>');
            html.push('<script type="text/javascript">function ' + funcName + '() {document.getElementById("sendForm").submit();}</script></body></html>');
            
		    iframe = document.createElement('IFRAME');
		    var iframeid =(Math.random() * 213123);
		    $(iframe).attr({ style: 'display:none',
		                     id: iframeid});
		                     document.body.appendChild(iframe);
		                     
		    var documentToWriteTo = iframe.contentWindow.document;
		    var iframe = document.frames ? document.frames[iframeid] : document.getElementById(iframeid);
            documentToWriteTo.open();
            documentToWriteTo.write(html.join(''));
            documentToWriteTo.close();
        });
    
    $("#aPrint").click(function()
        {
            //Thanks to Erik Zaadi for this jQuery plugin!
            $("#pnlSummary").printElement({pageTitle:'Summary'});
        });
}

