<%@ page language="C#" autoeventwireup="true" inherits="Monitoring_tools_XMPieServices, App_Web_xmpieservices.aspx.1b5413a3" %>

<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta http-equiv="Content-Type" content="text/html;charset=utf-8" />
    <title>Services</title>
    <link href="/xmpiedashboard/Styles/jQueryUI_1.8.20/jquery.ui.all.css" rel="stylesheet"
        type="text/css" />
    <link href="/xmpiedashboard/App_Themes/Default/MonitorTool.css" rel="stylesheet"
        type="text/css" />
</head>
<body>
    <div class="toolDiv" id="servicesList">
    </div>
    <script type="text/javascript">
        var monitorToolID = -1;
        var serviceInterval = 120000;

        /***** functions called from templates ****/
        function GetDateTimeString(serverDate)
        {
            var re = /-?\d+/;
            var m = re.exec(serverDate);
            var dt = new Date(parseInt(m[0]))
            var month = dt.getMonth() + 1;
            var dtFormat = dt.getFullYear() + "-" + ('0' + month).slice(-2) + "-" + ('0' + dt.getDate()).slice(-2) + " " + ('0' + dt.getHours()).slice(-2) + ":" + ('0' + dt.getMinutes()).slice(-2);
            return dtFormat;
        }

        function GetServicesDisplayStateClass(displayState)
        {
            displayStateClass = "ui-icon ";
            if (displayState == 1)
                displayStateClass = displayStateClass + "ui-icon-minusthick"
            else
                displayStateClass = displayStateClass + "ui-icon-plusthick"
            return displayStateClass;
        }

        function GetNumJobsDisplay(jobNum, status)
        {
            if ((status == 0) && (jobNum > 0))
            {
                return "(" + jobNum + ")";
            }
            else
                return "";
        }
        /***** end functions called from templates ****/

        function RefreshMonitorServices()
        {
            // check monitor tool status
            $.ajax({
                type: "POST",
                url: "/xmpiedashboard/Monitoring/tools/XMPieMonitorWM.aspx/DoAction",
                data: "{'monitorToolID':'" + monitorToolID + "', 'action': 'refreshJobsNum', 'privateData': ''}",
                contentType: "application/json; charset=utf-8",
                dataType: "json",
                success: function (msg)
                {
                    var servicesInfo = jQuery.parseJSON(msg.d);
                    MonitorToolSetServices(servicesInfo);
                },
                error: function (xhr)
                {
               //     alert('error status: ' + xhr.status + " msg: " + xhr.responseText);
                    if ((xhr.status === 401) || (xhr.status === 402))
                        window.parent.ReportError(xhr);
                }
            });
        }

        function MonitorToolSetServices(servicesInfo)
        {
            if (servicesInfo != null)
            {
                for (serverInd = 0; serverInd < servicesInfo.ServersList.length; serverInd++)
                {
                    serverName = servicesInfo.ServersList[serverInd].ServerName;
                    for (serviceInd = 0; serviceInd < servicesInfo.ServersList[serverInd].ServiceInfoList.length; serviceInd++)
                    {
                        serviceName = servicesInfo.ServersList[serverInd].ServiceInfoList[serviceInd].ServiceName;
                        numJobs = servicesInfo.ServersList[serverInd].ServiceInfoList[serviceInd].NumJobs;
                        $(".NumJobs_" + serviceName, $("#toolSection" + serverName)).text(GetNumJobsDisplay(numJobs, 0));
                    }
                }
                window.parent.SetStatus(monitorToolID, servicesInfo.Status);
                // $("#NumJobs_${ServiceName}
            }
        }
    </script>
    <script id="serverTemplate" type="text/x-jquery-tmpl">
        <div class="toolSection" id="${"toolSection" + ServerName}">
            <div class="toolHeader">
                <div class="${"toolStatus" + Status}"></div>
                <span class="toolHeaderSpan">Server: ${ServerName} - ${GetDateTimeString(ModifiedDate)}</span> <span class="${GetServicesDisplayStateClass(DisplayState)}" data-serverName="${ServerName}">
                </span>
            </div>
             <div class="toolContent" id="serviceList">
             <ul class="ToolServiceList">
                {{tmpl(ServiceInfoList) "#ServiceTemplate"}}
             </ul>
             </div>
        </div>
    </script>
    <script id="ServiceTemplate" type="text/x-jquery-tmpl"> 
        <li class="${"toolStartMode" + StartMode + " toolStartMode"}"   title="${"Service Name: " + ServiceName + "<br />" + DisplayStatus}" >
            <div class="clearBoth"></div> 
            <div class="${"toolStatus" + Status}">
            </div>
            <span>${DisplayName}</span> <span class="NumJobs_${ServiceName} numJobs">${GetNumJobsDisplay(NumJobs, Status)}</span>
        </li>
    </script>
    <script src="/xmpiedashboard/Scripts/jQuery/jquery-1.7.2.min.js" type="text/javascript"></script>
    <script src="/XMPieDashboard/Scripts/jQuery/jQuery.tmpl.min.js" type="text/javascript"></script>
    <script src="/xmpiedashboard/Scripts/jQuery/UI/jquery-ui-1.8.20.min.js" type="text/javascript"></script>
    <script src="/xmpiedashboard/Monitoring/js/utils.js" type="text/javascript"></script>
    <script type="text/javascript">
        $(function ()
        {
            monitorToolID = getParameterByName("monitorToolID");

            // tpl.loadTemplates(['MonitorToolServices', 'MonitorToolService'], function ()
            // {
            $.ajax({
                type: "POST",
                url: "/xmpiedashboard/Monitoring/tools/XMPieMonitorWM.aspx/DoAction",
                data: "{'monitorToolID':'" + monitorToolID + "', 'action': '', 'privateData': ''}",
                contentType: "application/json; charset=utf-8",
                dataType: "json",
                error: function (xhr, status, error)
                {
                    //        alert('error');
                },
                success: function (msg)
                {
                    var servicesInfo = jQuery.parseJSON(msg.d);

                    $("#serverTemplate").tmpl(servicesInfo.ServersList).appendTo("#servicesList");

                    window.parent.SetStatus(monitorToolID, servicesInfo.Status);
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
                    simple_tooltip(".toolStartMode", "tooltip");
                    RefreshMonitorServices();
                    window.setInterval(RefreshMonitorServices, serviceInterval);
                }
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


        });

//        function SetDisplayParams(monitorToolID, serverName, displayState)
//        {
//            var displayData = { 'serverName': serverName, 'displayState': displayState };
//            // check monitor tool status
//            $.ajax({
//                type: "POST",
//                url: "/xmpiedashboard/Monitoring/tools/XMPieMonitorWM.aspx/DoAction",
//                data: "{'monitorToolID':'" + monitorToolID + "', 'action': 'displayData', 'privateData': '" + JSON.stringify(displayData) + "'}",
//                contentType: "application/json; charset=utf-8",
//                dataType: "json",
//                success: function (msg)
//                {
//                    
//                },
//                error: function (xhr)
//                {
//                    //   alert(xhr.responseText);
//                }
//            });
//        }
    </script>
</body>
</html>
