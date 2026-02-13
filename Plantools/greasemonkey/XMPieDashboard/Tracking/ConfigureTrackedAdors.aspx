<%@ page language="C#" masterpagefile="~/DashboardNoHeaderMaster.master" autoeventwireup="true" inherits="Tracking_ConfigureTrackedAdors, App_Web_configuretrackedadors.aspx.f616a23e" stylesheettheme="Default" %>
  
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/EditButtons.ascx" TagName="EditButtons" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/ValidationSum.ascx" TagName="ValidationSum" TagPrefix="xmpie" %>
 
<asp:Content ID="Content1" ContentPlaceHolderID="MainContentPlaceHolder" Runat="Server">
    <xmpie:TopBlueDiv ID="TopBlueDiv1" runat="server" />
    <xmpie:EditButtons ID="EditButtons1" runat="server" />
    <xmpie:ValidationSum ID="ValidationSum1" runat="server" />    
    <xmpie:StatusBar ID="StatusBar1" runat="server" />
    <asp:UpdatePanel ID="UpdatePanel1" runat="server">
    <ContentTemplate>
    <table border="0" cellspacing="4" cellpadding="0" width="100%">
        <tr>
            <td>
                <asp:RadioButton ID="TrackAllTextADORsRadioButton" runat="server" 
                  Text="Track all Text ADORs" CssClass="formtext" GroupName="TrackedADORs"
                  OnCheckedChanged="TrackAllTextADORsRadioButton_CheckedChanged"
                  AutoPostBack="true" />
            </td>
        </tr>
        <tr>
            <td style="text-align:left">
                <asp:RadioButton ID="TrackSelectedADORsRadioButton" runat="server" 
                  Text="Track these ADORs:" CssClass="formtext" GroupName="TrackedADORs"
                  OnCheckedChanged="TrackSelectedADORsRadioButton_CheckedChanged"
                  AutoPostBack="true"/>
            </td>
            <td style="text-align:right">
                <asp:LinkButton ID="SelectAllLinkButton" runat="server" 
                  Text="Select All" CssClass="formtext" style="text-decoration:underline" OnClick="SelectAllLinkButton_Click" />&nbsp;
                <asp:LinkButton ID="UnSelectAllLinkButton" runat="server" 
                  Text="Unselect" CssClass="formtext" style="text-decoration:underline" OnClick="UnSelectAllLinkButton_Click" />
            </td>
        </tr>
        <tr>
            <td colspan="2" style="padding-left:2px;">            
             <div id="TrackADORsGridViewDiv" style="width:380px;height:153px;overflow:scroll;border:2px buttonhighlight inset;border-bottom:1px buttonshadow inset;border-right:1px buttonshadow inset;">      
                <asp:GridView ID="TrackADORsGridView" runat="server" AutoGenerateColumns="false"
                   AllowSorting="true" OnSorted="TrackADORsGridView_Sorted" DataKeyNames="Name"
                   DataSourceID="TrackADORsObjectDataSource">
                    <Columns>
                        <asp:TemplateField>
                            <HeaderTemplate>
                                <asp:Label id="TrackLabel" runat="server">Track</asp:Label>
                            </HeaderTemplate>                    
                            <ItemTemplate>
					            <asp:CheckBox id="SelectBox" runat="server" Width="20px" Checked='<%# Eval("IsTracked") %>' onclick="javascript:TrackADORCheckBox_OnClick(this);"></asp:CheckBox>                  
                            </ItemTemplate>
                        </asp:TemplateField>
                        <asp:TemplateField SortExpression="Name">
                            <HeaderTemplate>
					            <asp:ImageButton id="Imagebutton1" runat="server" Height='<%# GetSortHeight("Name") %>' Width='<%# GetSortWidth("Name") %>' ImageAlign="bottom" ImageUrl='<%# GetSortImage("Name") %>' CommandName="sort" CommandArgument="Name">
					            </asp:ImageButton><asp:LinkButton id="Linkbutton1" runat="server" CommandName="sort" CommandArgument="Name">Name</asp:LinkButton>
                            </HeaderTemplate>                    
                            <ItemTemplate>
                                <asp:Label ID="NameLabel" runat="server" Text='<%# Server.HtmlEncode(XMPieDashboard.Utils.GetCroppedText(Convert.ToString(Eval("Name")), 25)) %>' ToolTip='<%# XMPieDashboard.Utils.GetToolTipForCroppedText(Convert.ToString(Eval("Name")), 25) %>'></asp:Label>                    
                            </ItemTemplate>
                       </asp:TemplateField>
                       <asp:TemplateField SortExpression="Type">
                            <HeaderTemplate>
					            <asp:ImageButton id="Imagebutton2" runat="server" Height='<%# GetSortHeight("Type") %>' Width='<%# GetSortWidth("Type") %>' ImageAlign="bottom" ImageUrl='<%# GetSortImage("Type") %>' CommandName="sort" CommandArgument="Type">
					            </asp:ImageButton><asp:LinkButton id="Linkbutton2" runat="server" CommandName="sort" CommandArgument="Type">Type</asp:LinkButton>
                            </HeaderTemplate>                    
                            <ItemTemplate>
                                <asp:Label ID="TypeLabel" runat="server" Text='<%# XMPieDashboard.Utils.GetCroppedText(Convert.ToString(Eval("Type"))) %>' ToolTip='<%# XMPieDashboard.Utils.GetToolTipForCroppedText(Convert.ToString(Eval("Type"))) %>'></asp:Label>                    
                            </ItemTemplate>
                       </asp:TemplateField>
                    </Columns>
                 </asp:GridView>
                 <asp:objectdatasource id="TrackADORsObjectDataSource" runat="server" SelectMethod="GetSingularADORsList"
                        TypeName="XMPieDashboard.PlanUtils" SortParameterName="SortExpression"
                        OnSelecting="TrackADORsObjectDataSource_Selecting">
                        <selectparameters>
                            <asp:Parameter name="inCampaignID" Type="string"/>
                        </selectparameters>
                    </asp:objectdatasource>  
               </div>
            </td>
        </tr>
        <tr valign="middle" runat="server" id="SelectedADORsTR"> 
            <td colspan="2">
                <b><asp:Label id="SelectedADORs" runat="server" CssClass="form-prompt"></asp:Label></b>               
            </td>
        </tr>
        <tr runat="server" id="NoteBRTR">
            <td>&nbsp;</td>
        </tr>    
        <tr valign="middle" runat="Server" id="NoteTitleTR"> 
            <td colspan="2">
                <b><asp:Label id="NoteTitleLabel" runat="server" CssClass="form-prompt" Text="Notes: "></asp:Label></b>
            </td>
        </tr>
        <tr runat="Server" id="NoteTR"> 
            <td colspan="2">
                <asp:BulletedList ID="NoteBulletedList" runat="server" CssClass="formtext" >
                    <asp:ListItem Text="Changes affect all Port and subsequent Jobs.">
                    </asp:ListItem>
                    <asp:ListItem Text="Table ADORs cannot be tracked.">
                    </asp:ListItem>
                </asp:BulletedList>
                <asp:Label ID="Label1" runat="server"></asp:Label>
            </td>
        </tr>
    </table>
    </ContentTemplate>
    </asp:UpdatePanel>
    
    
<script language="javascript" type="text/javascript">      

    var scrollTop;
  
    //Raised just before the asynchronous postback is sent to the server.
    Sys.WebForms.PageRequestManager.getInstance().add_beginRequest(BeginRequestHandler);
    //Raised when request processing is finished.
    Sys.WebForms.PageRequestManager.getInstance().add_endRequest(EndRequestHandler);

    function BeginRequestHandler(sender, args) 
    {
        var trackADORsGridViewDiv = document.getElementById('TrackADORsGridViewDiv');
        if (trackADORsGridViewDiv != null)
            scrollTop = trackADORsGridViewDiv.scrollTop;       
    }

    function EndRequestHandler(sender, args)
    {
        var trackADORsGridViewDiv = document.getElementById('TrackADORsGridViewDiv');
        if (trackADORsGridViewDiv != null)
            trackADORsGridViewDiv.scrollTop = scrollTop;    
    }  
    
    function TrackADORCheckBox_OnClick(source, arguments)
    {
        var trackADORChecked = source.checked;
        var lblSelectedADORs = document.getElementById('<%= SelectedADORs.ClientID %>');

        if (!lblSelectedADORs)
            return;
            
        var selectedADORsText = lblSelectedADORs.innerHTML;
        
        if (selectedADORsText.indexOf('No ADOR selected') > -1 && trackADORChecked)
        {
            lblSelectedADORs.innerHTML = '1 ADOR selected';
        }
        else if (selectedADORsText.indexOf('1 ADOR selected') > -1)
        {
            if (trackADORChecked)
                lblSelectedADORs.innerHTML = '2 ADORs selected';
            else
                lblSelectedADORs.innerHTML = 'No ADOR selected';
        }
        else
        {
            var spaceIndex = selectedADORsText.indexOf(' ADORs selected');
            var trackedADORsNumStr = selectedADORsText.substring(0, spaceIndex);
            var trackedADORsNum = parseInt(trackedADORsNumStr);
            
            if (trackADORChecked)
                trackedADORsNum = trackedADORsNum + 1;
            else
                trackedADORsNum = trackedADORsNum - 1;
           
            if (trackedADORsNum == 1)
                lblSelectedADORs.innerHTML = '1 ADOR selected';
            else
                lblSelectedADORs.innerHTML = trackedADORsNum.toString() + ' ADORs selected';
        }       
    }
      
</script>

</asp:Content>

