var selectDocumentListItem = "Select a Document...";

function ProductionEmailBody_Controls() 
{
    $('.divNewDocumentMenu').hide();
    ChangeMultiPartEnablement();
    ChangeDocumentLinksEnablement(1);
    ChangeDocumentLinksEnablement(2);

    $(".ContentTypePanel").hide();
    GetDocumentContentTypeAndStorageType(1, $("#ddlDocument1").find('option').filter(':selected').val());
    GetDocumentContentTypeAndStorageType(2, $("#ddlDocument2").find('option').filter(':selected').val());
}

function ProductionEmailBody_InitEvents(inDocumentEditDialog, inDocumentUploadFileDialogURL, inDocumentOnlineEditorDialogURL,
                                        inDocumentURLDialogURL, inPreviewEmailDocumentURL, inLoggedInUserID) 
{
    $("#ddlDocument1").change(function () 
    {
        DocumentDropDown_OnChange(1);
    });

    $("#ddlDocument2").change(function () 
    {
        DocumentDropDown_OnChange(2);
    });

    $.$("MultiPartCheckBox").click(function () 
    {
        ChangeMultiPartEnablement();
    });

    $("#aPreviewLink1").click(function()
    {
        if ($(this).hasClass("DisabledState"))
            return false;

        OpenPreviewDocumentPage(1, inPreviewEmailDocumentURL);
        return false;
    });

    $("#aPreviewLink2").click(function()
    {
        if ($(this).hasClass("DisabledState"))
            return false;

        OpenPreviewDocumentPage(2, inPreviewEmailDocumentURL);
        return false;
    });

    InitNewDocumentMenuEvents(inDocumentEditDialog, inDocumentUploadFileDialogURL, inDocumentOnlineEditorDialogURL, inDocumentURLDialogURL, inLoggedInUserID);
}

function OpenPreviewDocumentPage(inDocumentNumber, inPreviewEmailDocumentURL)
{
    //if port is not selected or port is selected but no port exist, display an error message
    if (!ProductionRecipient_IsPortSelected() || (ProductionRecipient_IsPortSelected() && !ProductionRecipient_IsPortExist()))
    {
        alert("Preview is only available when Port is selected\nas a recipient source (recipients section).");
        return false;
    }

    var $ddlDocument = (inDocumentNumber == 1 ? $("#ddlDocument1") : $("#ddlDocument2"));   
    var $lblContentType = ((inDocumentNumber == 1) ? $("#lblContentType1") : $("#lblContentType2"));
    var $lblStorageType = ((inDocumentNumber == 1) ? $("#lblStorageType1") : $("#lblStorageType2"));
    var selectedDocumentID = $ddlDocument.find('option').filter(':selected').val();
    var selectedDocumentName = $ddlDocument.find('option').filter(':selected').text();

    var url = inPreviewEmailDocumentURL;
    if ($lblStorageType.html().toLowerCase() == 'url') //url document
    {
        url += "&IsURLDocument=1&URL=" + encodeURIComponent(GetURLFromURLDocument(selectedDocumentID));
    }

    url += "&DocumentName=" + encodeURIComponent(selectedDocumentName) + 
           "&IsHTMLDocument=" + (($lblContentType.html().toLowerCase() == "html") ? "1" : "0") +
           "&DocumentID=" + selectedDocumentID + 
           "&PortName=" + encodeURIComponent(ProductionRecipient_GetPortName());

    WindowPopup(url, "PreviewEmailDocument" + (Math.round(Math.random() * 312312)), "800px", "600px");
}

//this function returns json object that contains the url of url document
function GetURLFromURLDocument(inDocumentID) 
{
    var url = "/XMPieDashboard/Handlers/AjaxHandler.ashx";
    var postData = { 'Method': 'GetURLDocumentInfo',
                     'DocumentID': inDocumentID };

    var jsonResult = GetSynchJSON(url, postData);

    var urlDoc = "";
    if (typeof(jsonResult.url) != "undefined")
    {
        urlDoc = jsonResult.url;
    }

    return urlDoc;
}

function DocumentDropDown_OnChange(inDocumentNumber) 
{
    var $ddlDocument = (inDocumentNumber == 1 ? $("#ddlDocument1") : $("#ddlDocument2"));
    var selectedDocumentID = $ddlDocument.find('option').filter(':selected').val();

    //get document content type and storage type
    GetDocumentContentTypeAndStorageType(inDocumentNumber, selectedDocumentID);

    //save selected document ID in hidden field
    var $hfDocumentSelectedValue = (inDocumentNumber == 1 ? $(".hfDocument1SelectedValue") : $(".hfDocument2SelectedValue"));
    $hfDocumentSelectedValue.val(selectedDocumentID);

    //change edit and preview links enablement
    ChangeEditLinkEnablement(inDocumentNumber);
    ChangePreviewLinkEnablement(inDocumentNumber);
}

function InitNewDocumentMenuEvents(inDocumentEditDialog, inDocumentUploadFileDialogURL, inDocumentOnlineEditorDialogURL, inDocumentURLDialogURL, inLoggedInUserID) 
{
    var $aNewDocumentLink1 = $("#aNewDocumentLink1");
    var $aNewDocumentLink2 = $("#aNewDocumentLink2");
    var $divNewDocumentMenu1 = $("#divNewDocumentMenu1");
    var $divNewDocumentMenu2 = $("#divNewDocumentMenu2");

    $aNewDocumentLink1.hover(
            function () 
            {
                if ($(this).hasClass("DisabledState"))
                    return false;

                $divNewDocumentMenu1.stop(true, true).animate({ opacity: "show" }, "fast");
            },
            function () 
            {
                setTimeout(function () 
                {
                    if (!$divNewDocumentMenu1.is(":hover"))
                        $divNewDocumentMenu1.animate({ opacity: "hide" }, "fast");
                }, 100);
            }
        );

    $aNewDocumentLink2.hover(
            function () 
            {
                if ($(this).hasClass("DisabledState"))
                    return false;

                $divNewDocumentMenu2.stop(true, true).animate({ opacity: "show" }, "fast");
            },
            function () 
            {
                setTimeout(function () 
                {
                    if (!$divNewDocumentMenu2.is(":hover"))
                        $divNewDocumentMenu2.animate({ opacity: "hide" }, "fast");
                }, 100);
            }
        );

    $divNewDocumentMenu1.hover(
            function () { $(this).stop(true, true).animate({ opacity: "show" }, "fast"); },
            function () 
            {
                setTimeout(function () 
                {
                    if (!$aNewDocumentLink1.is(":hover"))
                        $divNewDocumentMenu1.animate({ opacity: "hide" }, "fast");
                }, 100);
            }
        );

            $divNewDocumentMenu2.hover(
            function () { $(this).stop(true, true).animate({ opacity: "show" }, "fast"); },
            function () 
            {
                setTimeout(function () 
                {
                    if (!$aNewDocumentLink2.is(":hover"))
                        $divNewDocumentMenu2.animate({ opacity: "hide" }, "fast");
                }, 100);
            }
        );

    //open menu 1 when clicking on "New" 1 link
    $aNewDocumentLink1.click(function () 
    {
        if ($(this).hasClass("DisabledState"))
            return false;

        NewDocumentLink_Clicked($divNewDocumentMenu1);
    });

    //open menu 2 when clicking on "New" 2 link
    $aNewDocumentLink2.click(function () 
    {
        if ($(this).hasClass("DisabledState"))
            return false;

        NewDocumentLink_Clicked($divNewDocumentMenu2);
    });

    //change menu item color on mouse over
    $(".liDocumentMenu").mouseover(function () 
    {
        $(this).css("background", "#B4BECA");
    });

    //change menu item color on mouse leave
    $(".liDocumentMenu").mouseleave(function () 
    {
        $(this).css("background", "#DCE6F2");
    });

    //open edit document dialog
    $("#aEditDocumentLink1").click(function () 
    {
        if ($(this).hasClass("DisabledState"))
            return false;

        OpenEditDocumentDialog(1, inDocumentEditDialog, inLoggedInUserID);
    });

    //open edit document dialog
    $("#aEditDocumentLink2").click(function () 
    {
        if ($(this).hasClass("DisabledState"))
            return false;

        OpenEditDocumentDialog(2, inDocumentEditDialog, inLoggedInUserID);
    });

    //open upload document dialog
    $(".aDocumentUploadFile").click(function () 
    {
        OpenNewDocumentDialog(inDocumentUploadFileDialogURL, "_documentUpload");
    });

    //open document online editor dialog
    $(".aDocumentOnlineEditor").click(function () 
    {
        OpenNewDocumentDialog(inDocumentOnlineEditorDialogURL, "_documentOnelineEditor");
    });

    //open url document dialog
    $(".aDocumentURL").click(function () 
    {
        OpenNewDocumentDialog(inDocumentURLDialogURL, "_documentUrl");
    });
}

function OpenEditDocumentDialog(inDocumentNumber, inURL, inLoggedInUserID) 
{
    var $aEditDocumentLink = (inDocumentNumber == 1 ? $("#aEditDocumentLink1") : $("#aEditDocumentLink2"));
    var $ddlDocument = (inDocumentNumber == 1 ? $("#ddlDocument1") : $("#ddlDocument2"));
    var selectedDocumentID = $ddlDocument.find('option').filter(':selected').val();
    var selectedDocumentName = $ddlDocument.find('option').filter(':selected').text();

    //get document checked out user
    var jsonCheckedOutUserDetails = GetDocumentCheckedOutUser(selectedDocumentID);
    var jsonCheckedOutUserID = 0;
    if (typeof (jsonCheckedOutUserDetails.userID) != "undefined")
        jsonCheckedOutUserID = parseInt(jsonCheckedOutUserDetails.userID);

    //if the Document is checked out to another user, display an error message
    if (jsonCheckedOutUserID > 0 && jsonCheckedOutUserID != inLoggedInUserID) 
    {   
        var checkedOutUserName = "";
        if (typeof (jsonCheckedOutUserDetails.userName) != "undefined")
            checkedOutUserName = jsonCheckedOutUserDetails.userName;

        alert("Unable to edit '" +  selectedDocumentName + "' because it is currently checked out to '" + checkedOutUserName + "'.");
        return false;
    }

    //check out the document before editting (no need to to check out the document if it is already checked out to the logged in user id)
    if (jsonCheckedOutUserID != inLoggedInUserID) 
    {
        var jsonCheckOutResult = CheckOutDocument(selectedDocumentID, selectedDocumentName);
        if (typeof (jsonCheckOutResult.result) != "undefined" && jsonCheckOutResult.result.toLowerCase() == "false") 
        {
            var errorMessage = "";
            if (typeof (jsonCheckOutResult.errorMessage) != "undefined")
                errorMessage = jsonCheckOutResult.errorMessage;

            var alertErrorMessage = "Failed to check out Document '" + selectedDocumentName + "'.";
            if (errorMessage != "")
                alertErrorMessage = alertErrorMessage + " Error message: " + errorMessage;

            alert(alertErrorMessage);
            return false;
        }
    }

    //open document edit dialog
    OpenDocumentDialog(inURL + '&DocumentID=' + selectedDocumentID, "_documentEdit");
}

//this function returns json object that contains the checkedOutUserID and the checkedOutUserName
function GetDocumentCheckedOutUser(inDocumentID) 
{
    var url = "/XMPieDashboard/Handlers/AjaxHandler.ashx";
    var postData = { 'Method': 'GetDocumentCheckedOutUser',
                     'DocumentID': inDocumentID };

    return GetSynchJSON(url, postData);
}

//this function returns json object that contains the check out result and the error message in case the result is false
function CheckOutDocument(inDocumentID, inDocumentName) 
{
    var url = "/XMPieDashboard/Handlers/AjaxHandler.ashx";
    var postData = { 'Method': 'CheckOutDocument',
                     'DocumentID': inDocumentID,
                     'DocumentName': inDocumentName};

    return GetSynchJSON(url, postData);  
}

function OpenNewDocumentDialog(inURL, inDialogName) 
{
    var selectedMenuIndex = ($('#divNewDocumentMenu2').is(":visible") ? 2 : 1);
    OpenDocumentDialog(inURL + '&EmailMarketingDocumentDropDownIndex=' + selectedMenuIndex, inDialogName);
    $('.divNewDocumentMenu').hide();
}

function OpenDocumentDialog(inURL, inDialogName) 
{
    var documentDialogWidth = 950;
    var documentDialogHeight = 700;
    WindowPopup(inURL, inDialogName + (Math.round(Math.random() * 312312)), documentDialogWidth, documentDialogHeight);
    return false;
}

function NewDocumentLink_Clicked(submenu) 
{
    if (submenu.is(":visible")) 
    {
        submenu.fadeOut('fast');
    }
    else 
    {
        submenu.fadeIn('fast');
    }
}

function GetDocumentContentTypeAndStorageType(inDocumentNumber, inSelectedDocumentID) 
{
    var url = "/XMPieDashboard/Handlers/AjaxHandler.ashx";
    var postData = { 'Method': 'GetDocumentContentTypeAndStorageType',
                     'DocumentID': '' + inSelectedDocumentID + '' };

    GetAsynchJSON(url,
        postData,
        function (inData, inTextStatus) 
        {
            if (typeof (inData.contentType) != "undefined" && typeof (inData.storageType) != "undefined")
                SetDocumentContentTypeAndStorageTypeLabels(inDocumentNumber, inData.contentType, inData.storageType);
        },
        function (inXMLHttpRequest, inTextStatus, inErrorThrown) { });
}

function SetDocumentContentTypeAndStorageTypeLabels(inDocumentNumber, inContentType, inStorageType) 
{
    var $lblContentType = ((inDocumentNumber == 1) ? $("#lblContentType1") : $("#lblContentType2"));
    var $lblStorageType = ((inDocumentNumber == 1) ? $("#lblStorageType1") : $("#lblStorageType2"));
    var $ContentTypeTR = ((inDocumentNumber == 1) ? $("#ContentTypeTR1") : $("#ContentTypeTR2"));
    var $StorageTypeTR = ((inDocumentNumber == 1) ? $("#StorageTypeTR1") : $("#StorageTypeTR2"));

    $lblContentType.html(inContentType);
    $lblStorageType.html(inStorageType);
    $ContentTypeTR.showIf(inContentType != "");
    $StorageTypeTR.showIf(inStorageType != "");
}

//This function is called after creating new document using the "new document" menu
//Since there are 2 menus (multi-part document), need to pass the selected menu number as a parameter
function GetWebDocumentsDropDownValues(inSelectedMenuIndex, inSelectedDocumentID) 
{
    var url = "/XMPieDashboard/Handlers/AjaxHandler.ashx";
    var postData = { 'Method': 'GetWebDocumentsDropDownValues',
                     'CampaignID': $.$("hfCampaignID").val(),
                     'SelectedDocumentID': '' + inSelectedDocumentID + '' };

    GetAsynchJSON(url,
        postData,
        function (inData, inTextStatus) 
        {
            if (typeof (inData.webDocuments) != "undefined")
                BuildDocumentDropDownList(inSelectedMenuIndex, inData.webDocuments);
        },
        function (inXMLHttpRequest, inTextStatus, inErrorThrown) { });
}

function BuildDocumentDropDownList(inSelectedMenuIndex, inJsonWebDocuments) 
{
    var $dropDown = (inSelectedMenuIndex == 1 ? $("#ddlDocument1") : $("#ddlDocument2"));
    var dropDownSelectedValue = 0;

    var listItems = "";
    listItems += "<option value='0'>" + selectDocumentListItem + "</option>";
    for (var i = 0; i < inJsonWebDocuments.length; i++) 
    {
        listItems += "<option value='" + inJsonWebDocuments[i].id + "'>" + inJsonWebDocuments[i].name + "</option>";

        if (typeof (inJsonWebDocuments[i].selected) != "undefined")
            dropDownSelectedValue = parseInt(inJsonWebDocuments[i].id);
    }
    $dropDown.html(listItems);

    var $hfDocumentDropDownValues = (inSelectedMenuIndex == 1 ? $(".hfDocument1DropDownValues") : $(".hfDocument2DropDownValues"));
    var documentDropDownID = (inSelectedMenuIndex == 1 ? "ddlDocument1" : "ddlDocument2");
    var $hfDocumentSelectedValue = (inSelectedMenuIndex == 1 ? $(".hfDocument1SelectedValue") : $(".hfDocument2SelectedValue"));
    var selectedDocumentIDBeforeBuildingDropDown = $hfDocumentSelectedValue.val();
    var selectedDocumentIDAfterBuildingDropDown = (dropDownSelectedValue > 0 ? dropDownSelectedValue : selectedDocumentIDBeforeBuildingDropDown);

    //set the selected document ID in the document drop down
    $("#" + documentDropDownID + " option[value=" + selectedDocumentIDAfterBuildingDropDown + "]").attr('selected', 'selected');
    if (selectedDocumentIDAfterBuildingDropDown != selectedDocumentIDBeforeBuildingDropDown)
        GetDocumentContentTypeAndStorageType(inSelectedMenuIndex, selectedDocumentIDAfterBuildingDropDown);

    //save the selected document ID and the drop down list item in hidden fields
    $hfDocumentSelectedValue.val(selectedDocumentIDAfterBuildingDropDown);
    $hfDocumentDropDownValues.val(listItems);
}

function ChangeMultiPartEnablement() 
{
    var isMultiPartChecked = $.$("MultiPartCheckBox").is(':checked');
    $("#ddlDocument2").prop("disabled", !isMultiPartChecked);

    ChangeDocumentLinksEnablement(2);
}

function ChangeDocumentLinksEnablement(inDocumentNumber)
{
    ChangeNewLinkEnablement(inDocumentNumber);
    ChangeEditLinkEnablement(inDocumentNumber);
    ChangePreviewLinkEnablement(inDocumentNumber);  
}

function ChangeNewLinkEnablement(inDocumentNumber)
{
    var $aNewLink = ((inDocumentNumber == 1) ? $("#aNewDocumentLink1") : $("#aNewDocumentLink2"));
    ChangeDocumentLinkEnablement(inDocumentNumber, $aNewLink, true);
}

function ChangeEditLinkEnablement(inDocumentNumber)
{
    var $aEditLink = ((inDocumentNumber == 1) ? $("#aEditDocumentLink1") : $("#aEditDocumentLink2"));
    ChangeDocumentLinkEnablement(inDocumentNumber, $aEditLink, false);
}

function ChangePreviewLinkEnablement(inDocumentNumber)
{
    var $aPreviewLink = ((inDocumentNumber == 1) ? $("#aPreviewLink1") : $("#aPreviewLink2"));
    ChangeDocumentLinkEnablement(inDocumentNumber, $aPreviewLink, false);
}

function ChangeDocumentLinkEnablement(inDocumentNumber, inDocumentLink, inIsNewDocumentLink)
{
    var $ddlDocument = (inDocumentNumber == 1 ? $("#ddlDocument1") : $("#ddlDocument2")); 
    var selectedDocumentID = $ddlDocument.find('option').filter(':selected').val();
    var noDocumentIsSelected = parseInt(selectedDocumentID) <= 0;
    var $aDocumentLink = inDocumentLink;

    var disableDocumentLink = false;
    if (inDocumentNumber == 1)
    {
        if (!inIsNewDocumentLink)
            disableDocumentLink = noDocumentIsSelected;
    }
    else
    {
        var isMultiPartChecked = $.$("MultiPartCheckBox").is(':checked');

        if (inIsNewDocumentLink)
            disableDocumentLink = (!$.$("MultiPartCheckBox").is(':checked'));
        else
            disableDocumentLink = (!$.$("MultiPartCheckBox").is(':checked') || noDocumentIsSelected);
    }

    if (!disableDocumentLink)
    {
        EnableLink($aDocumentLink);
    }
    else
    {
        DisableLink($aDocumentLink);
    }
}                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        