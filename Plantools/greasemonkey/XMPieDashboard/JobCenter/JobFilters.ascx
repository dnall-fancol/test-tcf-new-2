<%@ control language="C#" autoeventwireup="true" inherits="JobCenter_JobFilters, App_Web_jobfilters.ascx.8f9e57d2" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="uc2" %>
   <uc2:TopBlueDiv ID="JobFilterTopBlueDiv" runat="server" TitleText="Job Filters" />
 	<asp:table width="100%" cellspacing="0" cellpadding="0" runat="server" id="table1">
      <asp:TableRow> 
        <asp:TableCell CssClass="treetop-normal" ColumnSpan="3">
          <asp:table cellspacing="0" cellpadding="0" runat="server" id="table2"> 
            <asp:TableRow VerticalAlign="Middle">
              <asp:TableCell ID="TableCell1" runat="server"><img style="border-width:0" src="/XMPieDashboard/Images/JobCenter/jobfilter.gif" alt=""/></asp:TableCell>
              <asp:TableCell ID="TableCell2" CssClass="FilterText" ColumnSpan="2" runat="server"><asp:Label ID="JobStatusFilterLabel" runat="server" Text="Job By Status"></asp:Label></asp:TableCell>
            </asp:TableRow>
          </asp:table>
        </asp:TableCell>
      </asp:TableRow>
      <asp:TableRow id="AllJobsRow" CssClass="NonSelectedLine" runat="server"> 
        <asp:TableCell CssClass="FilterText TreeBranch" ><img src="/XMPieDashboard/Images/CampaignComponents/file-tree-branch.gif" width="16" height="22" alt=""/></asp:TableCell>
        <asp:TableCell CssClass="FilterText TreeIcon" ><img style="border-width:0" id="itemIcon1" src="/XMPieDashboard/Images/JobCenter/status-all.gif" width="24" height="22" alt=""/></asp:TableCell>
        <asp:TableCell CssClass="FilterText"><asp:HyperLink ID="AllJobsHyperLink" runat="server" NavigateUrl="" Text="All Jobs"></asp:HyperLink></asp:TableCell>
      </asp:TableRow>
      <asp:TableRow id="WaitingJobsRow" CssClass="NonSelectedLine" runat="server"> 
        <asp:TableCell CssClass="FilterText TreeBranch" ><img src="/XMPieDashboard/images/CampaignComponents/file-tree-branch.gif" width="16" height="22" alt=""/></asp:TableCell>
        <asp:TableCell CssClass="FilterText TreeIcon" ><img style="border-width:0" id="itemIcon2" src="/XMPieDashboard/images/JobCenter/status-waiting.gif" width="24" height="22" alt=""/></asp:TableCell>
        <asp:TableCell CssClass="FilterText"><asp:HyperLink ID="WaitingJobsHyperLink" runat="server" NavigateUrl="" Text="Waiting Jobs"></asp:HyperLink></asp:TableCell>
      </asp:TableRow>
      <asp:TableRow id="InProcessJobsRow" CssClass="NonSelectedLine" runat="server"> 
        <asp:TableCell CssClass="FilterText TreeBranch" ><img src="/XMPieDashboard/images/CampaignComponents/file-tree-branch.gif" width="16" height="22" alt=""/></asp:TableCell>
        <asp:TableCell CssClass="FilterText TreeIcon" ><img style="border-width:0" id="itemIcon3" src="/XMPieDashboard/images/JobCenter/status-inprocess.gif" width="24" height="22" alt=""/></asp:TableCell>
        <asp:TableCell CssClass="FilterText"><asp:HyperLink ID="InProcessJobsHyperLink" runat="server" NavigateUrl="" Text="Jobs In Progress"></asp:HyperLink></asp:TableCell>
      </asp:TableRow>
      <asp:TableRow id="SuspendedJobsRow" CssClass="NonSelectedLine" runat="server"> 
        <asp:TableCell CssClass="FilterText TreeBranch" ><img src="/XMPieDashboard/images/CampaignComponents/file-tree-branch.gif" width="16" height="22" alt=""/></asp:TableCell>
        <asp:TableCell CssClass="FilterText TreeIcon" ><img style="border-width:0" id="Img3" src="/XMPieDashboard/images/JobCenter/status-suspended.gif" width="24" height="22" alt=""/></asp:TableCell>
        <asp:TableCell CssClass="FilterText"><asp:HyperLink ID="SuspendedJobsHyperLink" runat="server" NavigateUrl="" Text="Suspended Jobs"></asp:HyperLink></asp:TableCell>
      </asp:TableRow>      
      <asp:TableRow id="DeployedJobsRow" CssClass="NonSelectedLine" runat="server"> 
        <asp:TableCell CssClass="FilterText TreeBranch" ><img src="/XMPieDashboard/images/CampaignComponents/file-tree-branch.gif" width="16" height="22" alt=""/></asp:TableCell>
        <asp:TableCell CssClass="FilterText TreeIcon" ><img style="border-width:0" id="itemIcon4" src="/XMPieDashboard/images/JobCenter/status-ondemand.png" width="24" height="22" alt=""/></asp:TableCell>
        <asp:TableCell CssClass="FilterText"><asp:HyperLink ID="DeployedJobsHyperLink" runat="server" NavigateUrl="" Text="Online Jobs"></asp:HyperLink></asp:TableCell>
      </asp:TableRow>
      <asp:TableRow id="CompletedJobsRow" CssClass="NonSelectedLine" runat="server"> 
        <asp:TableCell CssClass="FilterText TreeBranch" ><img src="/XMPieDashboard/images/CampaignComponents/file-tree-branch.gif" width="16" height="22" alt=""/></asp:TableCell>
        <asp:TableCell CssClass="FilterText TreeIcon" ><img style="border-width:0" id="Img1" src="/XMPieDashboard/images/JobCenter/status-completed.gif" width="24" height="22" alt=""/></asp:TableCell>
        <asp:TableCell CssClass="FilterText"><asp:HyperLink ID="CompletedJobsHyperLink" runat="server" NavigateUrl="" Text="Completed Jobs"></asp:HyperLink></asp:TableCell>
      </asp:TableRow>
      <asp:TableRow id="FailedJobsRow" CssClass="NonSelectedLine" runat="server"> 
        <asp:TableCell CssClass="FilterText TreeBranch" ><img src="/XMPieDashboard/images/CampaignComponents/file-tree-branch.gif" width="16" height="22" alt=""/></asp:TableCell>
        <asp:TableCell CssClass="FilterText TreeIcon" ><img style="border-width:0" id="Img2" src="/XMPieDashboard/images/JobCenter/status-failed.gif" width="24" height="22" alt=""/></asp:TableCell>
        <asp:TableCell CssClass="FilterText"><asp:HyperLink ID="FailedJobsHyperLink" runat="server" NavigateUrl="" Text="Failed Jobs"></asp:HyperLink></asp:TableCell>
      </asp:TableRow>
      <asp:TableRow id="AbortedJobsRow" CssClass="NonSelectedLine" runat="server"> 
        <asp:TableCell CssClass="FilterText TreeBranch"><img src="/XMPieDashboard/images/CampaignComponents/file-tree-lastbranch.gif" width="16" height="22" alt=""/></asp:TableCell>
        <asp:TableCell CssClass="FilterText TreeIcon"><img style="border-width:0" id="itemIcon5" src="/XMPieDashboard/images/JobCenter/status-aborted.gif" width="24" height="22" alt=""/></asp:TableCell>
        <asp:TableCell ID="TableCell3" CssClass="FilterText" runat="server"><asp:HyperLink ID="AbortedJobsHyperLink" runat="server" NavigateUrl="" Text="Aborted Jobs"></asp:HyperLink></asp:TableCell>
      </asp:TableRow>
      <asp:TableRow ID="accountTitleRow" runat="server"> 
        <asp:TableCell CssClass="treetop-normal" ColumnSpan="3">
          <asp:table cellspacing="0" cellpadding="0" runat="server" id="table3"> 
            <asp:TableRow VerticalAlign="Middle">
              <asp:TableCell ID="TableCell4" runat="server"><img style="border-width:0" src="/XMPieDashboard/Images/JobCenter/jobfilter.gif" alt=""/></asp:TableCell>
              <asp:TableCell ID="TableCell5" CssClass="FilterText" ColumnSpan="2" runat="server"><asp:Label ID="AccountTitleLabel" runat="server" Text="Job By Account"></asp:Label></asp:TableCell>
            </asp:TableRow>
          </asp:table>
        </asp:TableCell>
      </asp:TableRow>
    </asp:table>
    <asp:datalist id="AccountDataList" runat="server" ItemStyle-CssClass="FilterText" CellSpacing="0" CellPadding="0" Width="100%">
		    <ItemTemplate>
                <asp:Image ID="BranceImage" runat="server" ImageUrl="/XMPieDashboard/images/CampaignComponents/file-tree-branch.gif" width="16" height="22" style="vertical-align:middle"/>
                <asp:Image ID="AccountImage" runat="server" style="border-width:0;vertical-align:middle" ImageUrl="/XMPieDashboard/images/ListIcons/list-account.gif" width="15" height="13"/>
                <asp:HyperLink ID="AccountJobsHyperLink" runat="server" style="vertical-align:middle; "></asp:HyperLink>
		    </ItemTemplate>
    </asp:datalist>
