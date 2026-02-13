<%@ page language="C#" autoeventwireup="true" inherits="JobCenter_JobResults, App_Web_jobresults.aspx.8f9e57d2" stylesheettheme="Default" culture="auto:en-US" uiculture="auto:en-US" %>

<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>


<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">

<html xmlns="http://www.w3.org/1999/xhtml" >
<head id="Head1" runat="server">
    <meta http-equiv="Content-Type" content="text/html"  />
    <script src="/XMPieDashboard/Handlers/LoadScripts.ashx?Scripts=jQuery/jQuery-Latest.min%2cXMPiEScripts.min&BuildNum=<!-- #include virtual='/XmpieDashboard/BuildNumber.txt' -->" language="javascript" type="text/javascript"></script>
    <title></title>

    <script src="../Scripts/jQuery/jQuery-Latest.min.js" type="text/javascript"></script>    
    <script type="text/javascript" language="JavaScript">
        var SelectedRowId = -1;
        function selectDataListLine(datalistId, rowId)
        {
            if(SelectedRowId != rowId)
            {
                if (SelectedRowId > -1)
                    document.getElementById(datalistId).rows[SelectedRowId].className = '';
                document.getElementById(datalistId).rows[rowId].className = 'ListtextSelected';
                
                SelectedRowId = rowId;
            }
        }
        
        function SetHeightAndWidth() {
            // get jQuery objects
            var $Left = $('#LeftDiv');
            var $Right = $('#RightDiv');

            var windowHeight = $(window).height();
            var windowWidth = $(window).width();

            $Left.height(windowHeight);            
            $Right.height(windowHeight);            
            $Left.width(250);

            if (windowWidth > 250) {
                $Right.width(windowWidth-251);
            } 
        }  
              
        $(document).ready(function() {
            SetHeightAndWidth();
            $(window).resize( function () {
                SetHeightAndWidth();
            });             
        });

        
    </script>
</head>
<body id="JobResultsBody">
    <form id="form1" runat="server">
        <div id="LeftDiv" >    
            <xmpie:TopBlueDiv ID="JobDetailsTopBlueDiv" runat="server" />
            <table border="0" cellspacing="2" cellpadding="0">
                   <tr> 
                        <td>
                            <asp:Label ID="IDTitleLabel" runat="server" CssClass="smallJobInfoBold" Text="ID:"></asp:Label>                
                        </td>
                        <td>
                            <asp:Label ID="IDLabel" runat="server" CssClass="smallJobInfo"></asp:Label>                
                        </td>
                    </tr>    
                    <tr> 
                        <td>
                            <asp:Label ID="TypeTitleLabel" runat="server" CssClass="smallJobInfoBold" Text="Type:"></asp:Label>                
                        </td>
                        <td>
                            <asp:Label ID="TypeLabel" runat="server" CssClass="smallJobInfo"></asp:Label>                
                        </td>
                    </tr>
                    <tr>  
                        <td>
                            <asp:Label ID="StatusTitleLabel1" runat="server" CssClass="smallJobInfoBold" Text="Status:"></asp:Label>                
                        </td>
                        <td>
                            <asp:Label ID="StatusLabel" runat="server" CssClass="smallJobInfo"></asp:Label>                
                        </td> 
                    </tr> 
                     <tr>
                        <td>
                            <asp:Label ID="RecordsProcessedTitleLabel" runat="server" CssClass="smallJobInfoBold" Text="Records Processed:"></asp:Label>                
                        </td>
                        <td>
                            <asp:Label ID="RecordsProcessedLabel" runat="server" CssClass="smallJobInfo"></asp:Label>                
                        </td> 
                     </tr> 
                     <tr> 
                        <td>
                            <asp:Label ID="StartedTitleLabel" runat="server" CssClass="smallJobInfoBold" Text="Started:"></asp:Label>                
                        </td>
                        <td>
                            <asp:Label ID="StartedLabel" runat="server" CssClass="smallJobInfo"></asp:Label>                
                        </td>   
                     </tr>
                     <tr> 
                        <td>
                            <asp:Label ID="SubmittedTitleLabel" runat="server" CssClass="smallJobInfoBold" Text="Submitted:"></asp:Label>                
                        </td>
                        <td>
                            <asp:Label ID="SubmittedLabel" runat="server" CssClass="smallJobInfo"></asp:Label>              
                        </td> 
                     </tr> 
                     <tr>         
                        <td>
                            <asp:Label ID="StationTitleLabel" runat="server" CssClass="smallJobInfoBold" Text="Station:"></asp:Label>                
                        </td>
                        <td>
                            <asp:Label ID="StationLabel" runat="server" CssClass="smallJobInfo"></asp:Label>                
                        </td>   
                    </tr>
                    <tr> 
                        <td>
                            <asp:Label ID="OutputSizeTitleLabel" runat="server" CssClass="smallJobInfoBold" Text="Output Size:"></asp:Label>                
                        </td>
                        <td>
                            <asp:Label ID="OutputSizeLabel" runat="server" CssClass="smallJobInfo"></asp:Label>                
                        </td> 
                    </tr>                                                     
                </table>
            <xmpie:TopBlueDiv ID="JobResultTopBlueDiv" runat="server" />
            <asp:datalist id="JobResultList" runat="server" OnItemDataBound="JobResultList_ItemDataBound"
                           ItemStyle-CssClass="listtext"  CellSpacing="2">
		        <ItemTemplate>
                    <asp:LinkButton id="SelectButton" Text="Select" CommandName="Select" runat="server" style="display:none" />            
                    <asp:HyperLink ID="JobResultHyperLink" runat="server" target="JobResult"></asp:HyperLink>
		        </ItemTemplate>
	        </asp:datalist>    
        </div>
        <div id="RightDiv" >
            <div id="GridDiv" >
                <iframe id="JobResult" name="JobResult" width="100%" height="100%"></iframe>
            </div>
        </div>
    </form>
</body>
</html>