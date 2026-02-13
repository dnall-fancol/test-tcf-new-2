<%@ page language="C#" autoeventwireup="true" inherits="Monitoring_tools_XMPieDatabaseSize, App_Web_xmpiedatabasesize.aspx.1b5413a3" %>

<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head runat="server">
    <title></title>
    <link href="/XMPieDashboard/Styles/jQueryUI_1.8.20/jquery.ui.all.css" rel="stylesheet"
        type="text/css" />
    <link href="/xmpiedashboard/App_Themes/Default/MonitorTool.css" rel="stylesheet"
        type="text/css" />

</head>
<body>
    <div class="toolDiv">
        <div id="databaseSizeContent">
        </div>
    </div>
    <script src="/XMPieDashboard/Scripts/jQuery/jquery-1.7.2.min.js" type="text/javascript"></script>
    <script src="/XMPieDashboard/Scripts/jQuery/UI/jquery-ui-1.8.20.min.js" type="text/javascript"></script>
    <script src="/XMPieDashboard/Scripts/jQuery/jQuery.tmpl.min.js" type="text/javascript"></script>
    <script src="/xmpiedashboard/Monitoring/js/utils.js" type="text/javascript"></script>
    <script type="text/javascript">
        function GetDatabaseDisplayStateClass(displayState)
        {
            displayStateClass = "ui-icon ";
            if (displayState == 1)
                displayStateClass = displayStateClass + "ui-icon-minusthick"
            else
                displayStateClass = displayStateClass + "ui-icon-plusthick"
            return displayStateClass;
        }


        $(function ()
        {
            $(".toolHeader .ui-icon").click(function ()
            {
                $(this).toggleClass("ui-icon-minusthick").toggleClass("ui-icon-plusthick");
                $(this).parents(".toolSection:first").find(".toolContent").toggle();
            });

            var monitorToolID = getParameterByName("monitorToolID");

            tpl.loadTemplates(['MonitorToolDatabaseSize_db', 'MonitorToolDatabaseSize_NoSizeLimit_db'], function ()
            {
                $.ajax({
                    type: "POST",
                    url: "/xmpiedashboard/Monitoring/tools/XMPieMonitorWM.aspx/DoAction",
                    data: "{'monitorToolID':'" + monitorToolID + "', 'action': '', 'privateData': ''}",
                    contentType: "application/json; charset=utf-8",
                    dataType: "json",
                    error: function (xhr, status, error)
                    {
                        //alert('error');
                    },
                    success: function (msg)
                    {   
                        var sqlInfo = jQuery.parseJSON(msg.d);

                        $("#ToolStatus").addClass('toolStatus' + sqlInfo.Status);
                        $("#diskSpaceStatus").addClass('toolStatus' + sqlInfo.Status);
                        if (sqlInfo.DatabaseInfoList)
                        {
                            var dbTmplt;
                            for (var i = 0; i < sqlInfo.DatabaseInfoList.length; i++)
                            {
                                // simulate sql no limit 
                                // sqlInfo.DatabaseInfoList[i].SQLVersion.DatabaseMaxSize = -1;
                                if (sqlInfo.DatabaseInfoList[i].SQLVersion.DatabaseMaxSize == -1)
                                    dbTmplt = tpl.get('MonitorToolDatabaseSize_NoSizeLimit_db');
                                else
                                    dbTmplt = tpl.get('MonitorToolDatabaseSize_db');
                                $("<div class='DatabaseSizeContent' id='databaseSizeContent" + i + "'></div>").appendTo("#databaseSizeContent");

                                dbObj = new Object();
                                dbObj.status = sqlInfo.DatabaseInfoList[i].Status;
                                dbObj.dbName = sqlInfo.DatabaseInfoList[i].DatabaseName;
                                dbObj.DisplayState = sqlInfo.DatabaseInfoList[i].DisplayState;
                                dbObj.totalSize = Math.round(sqlInfo.DatabaseInfoList[i].SQLVersion.DatabaseMaxSize * 100) / 100;

                                dbObj.size = (Math.round(sqlInfo.DatabaseInfoList[i].SizeMB * 100) / 100);
                                dbObj.freeSize = (Math.round((dbObj.totalSize - dbObj.size / 1024) * 100) / 100);
                                if (dbObj.size < 0)
                                {
                                    dbObj.size = dbObj.size / 1024;
                                    dbObj.sizeUnits = 'GB';
                                }
                                else
                                    dbObj.sizeUnits = 'MB';
                                dbObj.SQLType = sqlInfo.DatabaseInfoList[i].SQLVersion.SQLType;
                                dbObj.SQLInstance = sqlInfo.DatabaseInfoList[i].SQLVersion.SQLInstance;
                                dbObj.Edition = sqlInfo.DatabaseInfoList[i].SQLVersion.Edition;
                                dbObj.Version = sqlInfo.DatabaseInfoList[i].SQLVersion.Version;
                                dbObj.DatabaseMaxSize = sqlInfo.DatabaseInfoList[i].SQLVersion.DatabaseMaxSize;
                                dbObj.Level = sqlInfo.DatabaseInfoList[i].SQLVersion.Level
                                $.tmpl(dbTmplt, dbObj).appendTo("#databaseSizeContent" + i);

                                if (sqlInfo.DatabaseInfoList[i].SQLVersion.DatabaseMaxSize != -1)
                                {
                                    var barVal = sqlInfo.DatabaseInfoList[i].SizeMB * 100 / (dbObj.totalSize * 1024);
                                    var curProgress = $(".graphBar", $("#databaseSizeContent" + i));
                                    curProgress.progressbar({ value: barVal });
                                    // if (sqlInfo.DatabaseInfoList[i].Status == '2')
                                    $('.ui-widget-header', curProgress).removeClass("ui-widget-header").addClass("ui-widget-header-" + sqlInfo.DatabaseInfoList[i].Status);
                                }
                            }
                        }

                        $(".toolHeader .ui-icon").click(function (event)
                        {
                            $(this).toggleClass("ui-icon-minusthick").toggleClass("ui-icon-plusthick");
                            $(this).parents(".toolSection:first").find(".toolContent").toggle();
                            if ($(this).hasClass('ui-icon-plusthick'))
                                displayState = 0;
                            else
                                displayState = 1;
                            var dbName = $(this).attr("data-dbName");
                            SetDisplayParams(monitorToolID, dbName, displayState);
                        });
                        $(".ui-icon-plusthick").each(function ()
                        {
                            $(this).parents(".toolSection:first").find(".toolContent").hide();
                        });
                    }
                });
            });

            // get parameter from the url
            function getParameterByName(name)
            {
                name = name.replace(/[\[]/, "\\\[").replace(/[\]]/, "\\\]");
                var regexS = "[\\?&]" + name + "=([^&#]*)";
                var regex = new RegExp(regexS);
                var results = regex.exec(window.location.search);
                if (results == null)
                    return "";
                else
                    return decodeURIComponent(results[1].replace(/\+/g, " "));
            }
        });
        </script>
    </body>
</html>
