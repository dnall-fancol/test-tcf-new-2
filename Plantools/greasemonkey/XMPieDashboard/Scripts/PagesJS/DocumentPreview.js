function DocumentPreview_InitControls()
{
    //set the height and overflow of the body
    $("body").css("overflow", "auto");
    $("body").css("height", "100%");

    //set the minimum width of the title bar
    var titleMinWidth = $("#divDocument").width() + $("#divPort").width() + $("#divRecipients").width() + 130;
    $(".PreviewEmailDocumentDiv .TitleBar").css("min-width", titleMinWidth + "px");
    $(".PreviewEmailDocumentDiv .TitleBarBottomLine").css("min-width", titleMinWidth + "px");

    //set the iframe dimensions
    SetIframeDimensions();

    //set the class of the master div to fix width and height problems
    $(".PreviewEmailDocumentDiv").parent().addClass("PreviewEmailDocumentMasterDiv");

    //hide the loading div
    $("#PreviewLoadingDiv").hide();

    LoadPreviewEmailDocumentFrame();
}

function SetIframeDimensions()
{
    var $iframePreviewEmailDocument = $("#iframePreviewEmailDocument");
    $iframePreviewEmailDocument.width(($(window).width() - 40) + "px");
    $iframePreviewEmailDocument.height(($(window).height() - 80) + "px");
}

function DocumentPreview_InitEvents()
{
    $(window).resize(function()
    {
        SetIframeDimensions();
    });

    $("#iframePreviewEmailDocument").load(function () 
    {
        $(this).parent("#divPreviewEmailDocumentBody").children("#PreviewLoadingDiv").hide();
        $(this).parent("#divPreviewEmailDocumentBody").next("#divLinksWarning").show();
        $(this).fadeIn();
        $(this).show();
    });

    $.$("ddlPort").change(function()
    {
        GetRecipientsCountForPort();
        LoadPreviewEmailDocumentFrame();
    });

    $("#aFirstRecipient").click(function()
    {
        $("#txtSelectedRecipient").val("1");
        $("#hfSelectedRecipientNum").val("1");
        LoadPreviewEmailDocumentFrame();
    });

    $("#aPreviousRecipient").click(function()
    {
        var selectedRecipientNum = parseInt($("#txtSelectedRecipient").val());

        if (selectedRecipientNum - 1 >= 1)
        {   
            var newSelectedRecpientNum = selectedRecipientNum - 1;
            $("#txtSelectedRecipient").val(newSelectedRecpientNum);
            $("#hfSelectedRecipientNum").val(newSelectedRecpientNum);
            LoadPreviewEmailDocumentFrame();
        }
    });

    $("#aNextRecipient").click(function()
    {
        var recipientsNum = parseInt($.$("lblRecipientsNumber").html());
        var selectedRecipientNum = parseInt($("#txtSelectedRecipient").val());

        if (selectedRecipientNum + 1 <= recipientsNum)
        {
            var newSelectedRecpientNum = selectedRecipientNum + 1;
            $("#txtSelectedRecipient").val(newSelectedRecpientNum);
            $("#hfSelectedRecipientNum").val(newSelectedRecpientNum);
            LoadPreviewEmailDocumentFrame();
        }
    });

    $("#aLastRecipient").click(function()
    {
        $("#txtSelectedRecipient").val($.$("lblRecipientsNumber").html());
        $("#hfSelectedRecipientNum").val($.$("lblRecipientsNumber").html());
        LoadPreviewEmailDocumentFrame();
    });

    $("#txtSelectedRecipient").change(function()
    {
        var recipientsNum = parseInt($.$("lblRecipientsNumber").html());
        var newSelectedRecipientNum = parseInt($("#txtSelectedRecipient").val());

        //check if the customer enters a recipient number that is not an integer or not in the recipients number range
        //if the recipient number is not valid, change it to the value that was entered before the change
        if (newSelectedRecipientNum != "" && (isNaN(newSelectedRecipientNum) || newSelectedRecipientNum < 1 || newSelectedRecipientNum > recipientsNum))
        {
            $("#txtSelectedRecipient").val($("#hfSelectedRecipientNum").val());
        }    
    });

    $("#txtSelectedRecipient").keyup(function(event)
    {
        //refresh document preview when clicking on enter key
        var nav = window.Event ? true : false; 
        if ((nav && event && typeof(event.which) != "undefined" && event.which == 13) || 
            (event && event.keyCode == 13)) 
        {
            LoadPreviewEmailDocumentFrame();
        }
    });

    $("#aRefreshPreview").click(function()
    {
        LoadPreviewEmailDocumentFrame();
    });
}

function GetRecipientsCountForPort()
{
    var url = "/XMPieDashboard/Handlers/AjaxHandler.ashx";
    var postData = {'Method': 'GetRecipientsCountForPort',  
                    'AccountName': $("#hfAccountName").val(),
                    'CampaignName': $("#hfCampaignName").val(),
                    'PortName': DocumentPreview_GetPortName()};  
                            
    GetAsynchJSON(url, postData, GetRecipientsCountForPort_Succeeded, function (inXMLHttpRequest, inTextStatus, inErrorThrown) { });
}

function GetRecipientsCountForPort_Succeeded(inData, inTextStatus)
{
    if (inData != null && typeof(inData.count) != "undefined")
    {
        $.$("lblRecipientsNumber").html(inData.count);
    }
    else
    {
        $.$("lblRecipientsNumber").html("0");
    }
}

function LoadPreviewEmailDocumentFrame()
{
    $("#PreviewLoadingDiv").show();
    var $iframe = $("#iframePreviewEmailDocument");
    $iframe.hide();
    $("#divLinksWarning").hide();

    var url = $.$("hfEmailDocumentPreviewURL").val();
    var isLocalFileDocument = (url.indexOf("/XMPieDashboard/Handlers/PreviewEmailDocument.ashx") > 0);

    if (isLocalFileDocument) //online email editor document
    {
        url += "&RecipientNumber=" + $("#txtSelectedRecipient").val() + "&PortName=" + encodeURIComponent(DocumentPreview_GetPortName());

        //when preview document content (and not document id), save the document content in the session 
        if (url.indexOf("PreviewDocumentID=0") > 0)
        {
            window.opener.OnlineEmailEditor_SaveDocumentContentInSession();
        }
    }
    else //url document
    {
        url = url.replace('{{XMPieRecipientKey}}', GetRecipientIDForRecipientNumber());
    }

    $iframe.attr('src', url);
}

function GetRecipientIDForRecipientNumber()
{
    var url = "/XMPieDashboard/Handlers/AjaxHandler.ashx";
    var postData = {'Method': 'GetRecipientIDForRecipientNumber',  
                    'AccountName': $("#hfAccountName").val(),
                    'CampaignName': $("#hfCampaignName").val(),
                    'PortName': DocumentPreview_GetPortName(),
                    'RecipientNumber':  $("#txtSelectedRecipient").val()};

    var jsonResult = GetSynchJSON(url, postData);

    var recipientID = "";
    if (typeof(jsonResult.recipientId) != "undefined")
    {
        recipientID = jsonResult.recipientId;
    }

    return recipientID;
}

function DocumentPreview_GetPortName()
{
    var portName = "";

    //in document page (online editor) there are list of ports
    //in email activity page there is only one port selected (the port that is defined in the email activity)
    if ($.$("ddlPort").is(":visible"))
        portName = $.$("ddlPort").find('option').filter(':selected').val();
    else
        portName = $.$("lblPortName").html();

    return portName;
}