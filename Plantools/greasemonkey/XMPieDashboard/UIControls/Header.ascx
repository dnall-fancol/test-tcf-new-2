<%@ control language="C#" autoeventwireup="true" inherits="Header, App_Web_header.ascx.ccb98de5" %>

<script type="text/javascript">

    // a jQuery object wrapping the selected navigation 'button' element
    var $selectedLink;



    $(document).ready(function ()
    {
        if ($('#CustomButtonList').find('li').size() == 0)
        {
            $('#CustomHeaderCell').hide();
        }
        var $bannerDiv = $('#bannerDiv');
        var $CustomButtonList = $('#CustomButtonList');
        var $CustomHeaderCell = $('#CustomHeaderCell');
        var $headerCells = $('#nav .HeaderCell');
        $headerCells.each(function ()
        {
            var $this = $(this);
            if ($this.children().size() == 0 || $this.css('display') == 'none')
            {
                $this.remove();
            } else
            {
                $this.after($('<div class="divider" >|</div>'));
            }
        });

        // get selected link value from server via hidden field, the element and add the classs selected to it    
        if ($('#<%= SelectedNavigationLink.ClientID %>').val() != "")
        {
            $selectedLink = $('.' + $('#<%= SelectedNavigationLink.ClientID %>').val());
            $selectedLink.addClass('selected');

            var $title = $selectedLink.find('span');
            $title.removeClass('HeaderTextLabel').addClass('selectedHeaderTextLabel');

            $('#headerTitle').text($title.text());

            $selectedLink.css('font-weight:bold');
            $selectedLink.next().css('visibility', 'hidden');
            $selectedLink.prev().css('visibility', 'hidden');
        }

        $('.HeaderCell').hover(
            function ()
            {
                var $headerCell = $(this);
                if ($headerCell.hasClass('selected'))
                {
                    return;
                }

                $headerCell.next().css('visibility', 'hidden');
                $headerCell.prev().css('visibility', 'hidden');

                $headerCell.addClass('hover');

            },

            function ()
            {
                var $headerCell = $(this);
                if ($headerCell.hasClass('selected'))
                {
                    return;
                }
                $headerCell.removeClass('hover');

                if (!$headerCell.next().next().hasClass('selected'))
                {
                    $headerCell.next().css('visibility', 'visible');
                }

                if (!$headerCell.prev().prev().hasClass('selected'))
                {
                    $headerCell.prev().css('visibility', 'visible');
                }
            });

        $CustomHeaderCell.click(

                function ()
                {
                    if ($CustomButtonList.is(':visible'))
                    {
                        $CustomButtonList.animate({ opacity: 'hide' }, 'slow');
                        $CustomHeaderCell.removeClass('selected');
                        $('.selectedHeaderTextLabel', $CustomHeaderCell)
                            .removeClass('selectedHeaderTextLabel').addClass('HeaderTextLabel');
                        $CustomHeaderCell.next().css('visibility', 'visible');
                        $CustomHeaderCell.prev().css('visibility', 'visible');
                    } else
                    {
                        $CustomButtonList.stop(true, true).animate({ opacity: "show" }, "fast");
                        //alert($('#CustomHeaderCell').offset().left + ' ' + $bannerDiv.offset().left);
                        $CustomButtonList.css('left', $CustomHeaderCell.offset().left);
                        $CustomHeaderCell.addClass('selected').removeClass('hover');
                        $('.HeaderTextLabel', $CustomHeaderCell)
                            .removeClass('HeaderTextLabel').addClass('selectedHeaderTextLabel');
                    }
                }
            );
        $('#CustomButtonList li').hover(
            function ()
            {
                $(this).css('background-color', '#ffffff');
            },
            function ()
            {
                $(this).css('background-color', '#caeda9');
            }
        );



    });
    
</script>

<script language="javascript" type="text/javascript">
	function LogoutConfirm(logoutConfirmation)
	{
		if (confirm(logoutConfirmation) == true) 
			return true; 
		else 
			return false; 
	}
	
	function OpenCustomButtonLocation (location) {
        window.open( location, '_blank', ''); 
        $('#CustomHeaderCell').trigger('click');
        return false;
    }
	
	function OpenExeButton(inButtonID)
	{
		window.frames.ExecuteCustomButton.navigate('/XMPieDashboard/Settings/CustomButtonRunExe.aspx?CustomButtonID=' + inButtonID);	
	}

	function OnExeExecutionComplete(target,inStatus)
	{
		if(!inStatus)
			alert("Error in executing button target. make sure the target is valid : " + target);
	}		
</script>

<iframe id="ExecuteCustomButton" name="ExecuteCustomButton" height="0" width="0" frameborder="0" style="display:none;"></iframe>

<div id="bannerDiv" class="ContainerRelative">
    <div style="float:left; width:100%;">
    <div id="leftBannerDiv"></div>
    <div id="mainBannerDiv">
        <div id="nav">
            <asp:HiddenField ID="SelectedNavigationLink" runat="server" />
            <asp:HiddenField ID="MonitorToolStatusRefreshInterval" ClientIDMode="Static" runat="server" />
            <div style="height:66px;">
			    <div class="divider" >|</div>
    		    
                <div class="HeaderCell Users ">
                    <asp:HyperLink ID="UserHyperlink" runat="server" NavigateUrl="/XMPieDashboard/User/UserList.aspx" 
                            ToolTip="User List" CssClass="HeaderLink">				        
				        <asp:Label ID="Label2" runat="server" Text="Users" CssClass="HeaderTextLabel"></asp:Label>
			        </asp:HyperLink>
                </div>                       
    		    
                <div class="HeaderCell Accounts ">
                    <asp:HyperLink ID="AccountHyperlink" runat="server" ToolTip="Account List" 
                            NavigateUrl="/XMPieDashboard/Account/AccountList.aspx" CssClass="HeaderLink">	                        			        
				        <asp:Label ID="lblOrders" runat="server" Text="Accounts" CssClass="HeaderTextLabel"></asp:Label>
			        </asp:HyperLink>
                </div>            
    		    
                <div class="HeaderCell Campaign">
                    <asp:hyperlink id="RecentCampaignHyperlink" runat="server" ToolTip="Recent Campaign" 
                            NavigateUrl="/XMPieDashboard/Campaign/CampaignRecent.aspx" CssClass="HeaderLink">
				        <asp:Label ID="Label1" runat="server" Text="Campaign" CssClass="HeaderTextLabel"></asp:Label>
			        </asp:hyperlink>
                </div>  
                
                <div class="HeaderCell JobCenter">
                    <asp:hyperlink id="JobCenterHyperlink" runat="server" ToolTip="Job Center" CssClass="HeaderLink">
		                <asp:Label ID="lblReports" runat="server" Text="Job Center" CssClass="HeaderTextLabel"></asp:Label>
		            </asp:hyperlink>
		        </div>
    		    		    
                <div class="HeaderCell Balance">
			        <asp:hyperlink id="ProductionUnitsBalanceHyperlink" runat="server" ToolTip="Production Units Balance" 
			                NavigateUrl="/XMPieDashboard/Production/ProductionUnitsBalance.aspx" CssClass="HeaderLink">					    
				        <asp:Label ID="lblPresets" runat="server" Text="Balance" CssClass="HeaderTextLabel"></asp:Label>
			        </asp:hyperlink>
		        </div>

                <div id="MonitorToolsDiv" class="HeaderCell MonitorTools">
			        <asp:hyperlink id="MonitorToolsHyperlink" ClientIDMode="Static" runat="server" ToolTip="Monitor Tools" 
			                NavigateUrl="/XMPieDashboard/Monitoring/MonitorTool.aspx" CssClass="HeaderLink">					    
				        <asp:Label ID="LabelMonitorTools" runat="server" Text="Monitor" CssClass="HeaderTextLabel"></asp:Label>
			        </asp:hyperlink>
		        </div>
                
                <div class="HeaderCell Settings">
			        <asp:hyperlink id="SettingsHyperlink" runat="server" 
			                NavigateUrl="/XMPieDashboard/Settings/DestinationList.aspx" 
			                ToolTip="Settings" CssClass="HeaderLink">
				        <asp:Label ID="Label3" runat="server" Text="Settings" CssClass="HeaderTextLabel"></asp:Label>
			        </asp:hyperlink>
		        </div>            

                <div class="HeaderCell ServerSettings">
                    <asp:hyperlink id="ServerSettingsHyperlink" runat="server" 
                            NavigateUrl="/XMPieDashboard/ServerSettings/PathLocatorList.aspx" 
				            ToolTip="Server Settings" CssClass="HeaderLink">                 
				        <asp:Label ID="Label4" runat="server" Text="Settings" CssClass="HeaderTextLabel"></asp:Label>
			        </asp:hyperlink>
		        </div>   
    		    
                <div id="CustomHeaderCell" class="HeaderCell Custom "   >
                    <a class="HeaderLink"><span class="HeaderTextLabel">Custom</span></a>                
		        </div>		         

    		       
		    </div>
        </div> 
	    <div id="loggedContainer">
        <div class="loggedBox">
                <p>
                    <asp:label ID="lblLoggedIn" runat="server" CssClass="hide"
                        Text="Logged in as:"></asp:label>
	                <asp:Label id="ActiveUserLabel" runat="server" ></asp:Label>       
                </p>
                <p>
                    <asp:HyperLink ID="HyperlinkHelp" runat="server" Target="_blank"
                            NavigateUrl="/XMPieDashboard/Help/uProduce User Guide.pdf" ToolTip="Help" > 
                        <asp:Label ID="Label5" runat="server" Text="Help" 
                            CssClass="smallerLabel"></asp:Label>
                    </asp:HyperLink>  
                    <asp:Hyperlink id="HyperlinkLogout" runat="server" 
                            NavigateUrl="/XMPieDashboard/Login.aspx?action=logout" ToolTip="Logout">                       
                            
                        <asp:Label ID="lblLogout" runat="server" Text="Logout" 
                            CssClass="smallerLabel"></asp:Label>
                    </asp:Hyperlink>
                </p>	
            </div>
            <a id="home" href="http://www.xmpie.com"></a>
        </div>
        </div>
    </div>
</div>

<div id="CustomButtonList">
    <div id="CustomButtons" runat="server">
    </div>
</div>
<div>
    <div id="headerTitle" >
    
    </div>
</div>

<script type="text/javascript">
    $(function ()
    {
        var refreshInterval = $("#MonitorToolStatusRefreshInterval").val();
        if (parseInt(refreshInterval) > 0)
        {
            RefreshMonitorStatus();
            window.setInterval(RefreshMonitorStatus, refreshInterval); // every hour
        }
    });

    function RefreshMonitorStatus()
    {
        // check monitor tool status
        $.ajax({
            type: "POST",
            url: "/xmpiedashboard/Monitoring/MonitorToolsWM.aspx/GetMonitorToolStatus",
            data: "{'userID':'" + -1 + "'}",
            contentType: "application/json; charset=utf-8",
            dataType: "json",
            success: function (msg)
            {
                MonitorToolSetStatus(msg.d);
            },
            error: function (xhr)
            {
             //   alert('error status: ' + xhr.status + " msg: " + xhr.responseText);
               if ((xhr.status === 401) || (xhr.status === 402))
                    window.location = '/XMPieDashboard/Login.aspx';
            }
        });
    }

    function MonitorToolSetStatus(status)
    {
        if (status != null)
        {
            $(".MonitorTools").removeClass('MonitorTools0 MonitorTools1 MonitorTools2');
            $(".MonitorTools").addClass('MonitorTools' + status);
        }
    }
</script>