<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
        "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta http-equiv="Content-Type" content="text/html;charset=utf-8" />
    <title>Disk space</title>
   
    <link href="/xmpiedashboard/Styles/jQueryUI_1.8.20/jquery.ui.all.css" rel="stylesheet"
        type="text/css" />
    <link href="/xmpiedashboard/App_Themes/Default/MonitorTool.css" rel="stylesheet"
        type="text/css" />
</head>
<body>
    
    <div id="DiskSpaceContent" class="toolDiv">
    </div>

    <script src="/xmpiedashboard/Scripts/jQuery/jquery-1.7.2.min.js" type="text/javascript"></script>
    <script src="/XMPieDashboard/Scripts/jQuery/jQuery.tmpl.min.js" type="text/javascript"></script>
    <script src="/xmpiedashboard/Scripts/jQuery/UI/jquery-ui-1.8.20.min.js" type="text/javascript"></script>
    <script src="/xmpiedashboard/Monitoring/js/utils.js" type="text/javascript"></script>
    <script type="text/javascript">
        /***** functions called from templates ****/
        function GetDiskSpaceDisplayStateClass(displayState)
        {
            displayStateClass = "ui-icon ";
            if (displayState == 1)
                displayStateClass = displayStateClass + "ui-icon-minusthick"
            else
                displayStateClass = displayStateClass + "ui-icon-plusthick"
  
            return displayStateClass;
        }
        /***** end functions called from templates ****/

        $(function ()
        {
            var monitorToolID = getParameterByName("monitorToolID");
            var ConvertToGB = 1073741824;

            tpl.loadTemplates(['MonitorToolDiskSpace', 'MonitorToolDiskSpace_disk'], function ()
            {
                $.ajax({
                    type: "POST",
                    url: "/xmpiedashboard/Monitoring/tools/XMPieMonitorWM.aspx/DoAction",
                    data: "{'monitorToolID':'" + monitorToolID + "', 'action': '', 'privateData': ''}",
                    contentType: "application/json; charset=utf-8",
                    dataType: "json",
                    error: function (xhr, status, error)
                    {
                        // alert('error');
                    },
                    success: function (msg)
                    {
                        var serversInfo = jQuery.parseJSON(msg.d);
                        var monitorToolDiskSpaceTmplt = tpl.get('MonitorToolDiskSpace')
                        var monitorToolDiskSpaceDiskTmplt = tpl.get('MonitorToolDiskSpace_disk')
                        var re = /-?\d+/;
                        var status = 0;

                        for (var i = 0; i < serversInfo.length; i++)
                        {
                            if (serversInfo[i].Status > status)
                                status = serversInfo[i].Status;
                            var m = re.exec(serversInfo[i].ModifiedDate);

                            serversInfo[i].ModifiedDate = new Date(parseInt(m[0]));
                            serversInfo[i].ModifiedDate = GetDateTimeString(serversInfo[i].ModifiedDate);

                            $("<div class='toolSection' id='ServerDiv" + i + "'></div>").appendTo("#DiskSpaceContent");
                            $.tmpl(monitorToolDiskSpaceTmplt, serversInfo[i]).appendTo("#ServerDiv" + i);
                            $("<div class='toolContent' id='ServerContent" + i + "'></div>").appendTo("#ServerDiv" + i);

                            if ((serversInfo[i].DriveInfoList != null) && (serversInfo[i].DriveInfoList.length))
                            {
                                for (var j = 0; j < serversInfo[i].DriveInfoList.length; j++)
                                {
                                    var barVal = 100 - serversInfo[i].DriveInfoList[j].TotalFreeSpace * 100 / serversInfo[i].DriveInfoList[j].TotalSize;

                                    serversInfo[i].DriveInfoList[j].TotalFreeSpace = Math.round(serversInfo[i].DriveInfoList[j].TotalFreeSpace * 100 / ConvertToGB) / 100;
                                    serversInfo[i].DriveInfoList[j].TotalSize = Math.round(serversInfo[i].DriveInfoList[j].TotalSize * 100 / ConvertToGB) / 100;
                                    $.tmpl(monitorToolDiskSpaceDiskTmplt, serversInfo[i].DriveInfoList[j]).appendTo("#ServerContent" + i);
                                    var curProgress = $(".graphBar", $("#ServerContent" + i)).eq(j);
                                    curProgress.progressbar({ value: barVal });
                                    $('.ui-widget-header', curProgress).removeClass("ui-widget-header").addClass("ui-widget-header-" + serversInfo[i].DriveInfoList[j].Status);
                                }
                            }
                        }
                        window.parent.SetStatus(monitorToolID, status);
                        $(".toolHeader .ui-icon").click(function (event)
                        {

                            $(this).toggleClass("ui-icon-minusthick").toggleClass("ui-icon-plusthick");
                            $(this).parents(".toolSection:first").find(".toolContent").toggle();
                            if ($(this).hasClass('ui-icon-plusthick'))
                                displayState = 0;
                            else
                                displayState = 1;
                            var serverName = $(this).attr("data-serverName");
                            SetDisplayParams(monitorToolID, serverName, displayState);
                        });
                        $(".ui-icon-plusthick").each(function ()
                        {
                            $(this).parents(".toolSection:first").find(".toolContent").hide();
                        });
                    }
                });
            });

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

            function GetDateTimeString(dt)
            {
                var month = dt.getMonth() + 1;
                var dtFormat = dt.getFullYear() + "-" + ('0' + month).slice(-2) + "-" + ('0' + dt.getDate()).slice(-2) + " " + ('0' + dt.getHours()).slice(-2) + ":" + ('0' + dt.getMinutes()).slice(-2);
                return dtFormat;
            }
        });
    </script>
</body>
</html>
