// MessageBar.js

function GetMessageBar()
{
    var messaeBarLabelClientID = $("#MessaeBarLabelClientID").val();
    return $("#" + messaeBarLabelClientID);
}

function HideSuccessMessage()
{
    $messageBar = GetMessageBar();
    if ($messageBar.hasClass("MessageBarSuccess"))
    {
        setTimeout(function(){if ($messageBar.hasClass("MessageBarSuccess")) {$messageBar.slideToggle(1000, function() {$messageBar.removeClass();});}}, 7000);
    }
}

function HideMessageBar()
{
    $messageBar = GetMessageBar();
    $messageBar.attr("style", "display:none;");
    $messageBar.removeClass();
}

function ShowMessageBar(inMessage, inSeverity)
{
    $messageBar = GetMessageBar();
    $messageBar.html(inMessage);
    $messageBar.removeClass();
    
    if (inSeverity == 1)
        $messageBar.addClass("MessageBarError");
    else if (inSeverity == 2)
        $messageBar.addClass("MessageBarWarning");  
    else if (inSeverity == 3)
        $messageBar.addClass("MessageBarInfo");  
    else if (inSeverity == 4)
    {
        $messageBar.addClass("MessageBarSuccess");
        HideSuccessMessage();
    }
        
    $messageBar.attr("style", "display:block;");    
}

