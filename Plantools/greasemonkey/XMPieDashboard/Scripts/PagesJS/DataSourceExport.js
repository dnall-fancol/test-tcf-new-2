//DataSourceExport.js

function DataSourceExport_InitEvents(inDataSourceID)
{
    var saveButtonClientID = $("#hfSaveButtonClientID").val();
    $("#" + saveButtonClientID).click(function()
        {
            if (typeof(Page_ClientValidate) == "function" && !Page_ClientValidate())
                return false;
            
            ExportDataSource(inDataSourceID);
            return false;
        });
        
    $(window).bind('unload', function (event) { DeleteExportFolderToken(inDataSourceID); });
}

function DeleteExportFolderToken(inDataSourceID)
{
    var url = "/XMPieDashboard/DataSource/DataSourceExport.aspx?DataSourceID=" + inDataSourceID + "&Method=DeleteFolderToken";
    var postData = {};
    GetSynchJSON(url, postData);
}

function ExportDataSource(inDataSourceID)
{
    var saveButtonClientID = $("#hfSaveButtonClientID").val();
    $("#" + saveButtonClientID).hide();
    $("#GridDiv").hide();
    $("#LoadingDiv").show();
    var url = "/XMPieDashboard/DataSource/DataSourceExport.aspx?DataSourceID=" + inDataSourceID + "&Method=Export";
    var postData = $(".form1").serialize();
    GetAsynchJSON(url, postData, ExportDataSource_Succeeded, function(inXMLHttpRequest, inTextStatus, inErrorThrown) {});
}

function ExportDataSource_Succeeded(inData, inTextStatus)
{
    var saveButtonClientID = $("#hfSaveButtonClientID").val();
    var cancelButtonClientID = $("#hfCancelButtonClientID").val();
    var dataSourceName = $("#hfDataSourceName").val();
    
    if (inData.result.toLowerCase() == 'false') //Export failed
    {
        $("#" + saveButtonClientID).show();
        $("#GridDiv").show();
        $("#LoadingDiv").hide();
        ShowMessageBar(inData.message, 1);
        return;
    }
    
    $("#LoadingDiv").hide();
    $("#" + cancelButtonClientID).val("Close");
    $("#ExportDiv").show();
    
    DownloadDataSource(dataSourceName);

    $("#aDownloadDataSource").click(function()
        {
           DownloadDataSource(dataSourceName); 
           return false;
        });
}

function DownloadDataSource(inDataSourceName)
{
    var exportFileName = inDataSourceName + ".zip";
    var $iframe = $('#iframeDownloadFile');
    var url = "/XMPieDashboard/Utils/DownloadFile.aspx?ExportDataSource=1&ExportFileName=" + encodeURIComponent(exportFileName) + "&Random=" + (Math.random() * 312321);
    $iframe.attr('src', url);
}

