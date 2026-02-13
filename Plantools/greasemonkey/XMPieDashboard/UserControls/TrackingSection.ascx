<%@ control language="C#" autoeventwireup="true" inherits="UserControls_TrackingSection, App_Web_trackingsection.ascx.6bb32623" %>
 
<div id="TrackingNotAvailableDiv" runat="server" class="form-prompt" visible="false">
A Tracking license is not available with your installation of PersonalEffect.<br />
To obtain a Tracking license, please contact support.<br />
To continue without tracking, press Finish.
</div>

<div id="TrackingDiv" runat="server">
    <div class="PaddingTop10">
        <span class="form-prompt">Configure Campaign Tracking:</span>
        <a class="HelpButton" target="_blank" href="<%=XMPieDashboard.OnlineHelp.Instance.GetHelpFilePathBySectionID("022")%>"></a>
    </div>
    <div style="padding-left:20px; padding-top:10px;" class="formtext">
        <asp:CheckBox ID="cbActivateTracking" CssClass="cbActivateTracking" runat="server" Text="Activate Tracking: Track page visits and other Web events" Checked="true" />
    </div>
    <div class="WebWizardSection" style="padding-left:50px; padding-top:10px;">
        <div class="form-prompt">
            Select ADORs to include in reports:
        </div>
        <div class="formtext" style="padding-top:10px;">
            Select only the ADORs that will be required for uProduce Marketing Console reports.
        </div>
        <div id="pnlTrackingValidation" class="ErrorMessage" style="display:none;"></div>
        <div style="padding-top:5px;">
            <a id="aSelectAll" class="WebWizardLink" href="javascript:void();">Select All</a>
            <a id="aUnSelectAll" class="WebWizardLink" href="javascript:void();">Unselect</a>
        </div>
        <asp:UpdatePanel ID="TrackedADORsUpdatePanel" runat="server">
        <ContentTemplate>
        <div style="padding-top:2px;">
            <div id="TrackADORsGridViewDiv" class="TrackADORsGridViewDiv">      
                <asp:GridView ID="TrackADORsGridView" runat="server" AutoGenerateColumns="false"
                    AllowSorting="true" OnSorted="TrackADORsGridView_Sorted" DataKeyNames="Name"
                    DataSourceID="TrackADORsObjectDataSource">
                    <Columns>
                        <asp:TemplateField>
                            <HeaderTemplate>
                                <span>Track</span>
                            </HeaderTemplate>                    
                            <ItemTemplate>
                                <input type="checkbox" id="SelectBox" runat="server" class="cbTrackedADOR" value='<%# Eval("Type") %>' checked='<%# Eval("IsTracked") %>' />                 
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
        </div>
        </ContentTemplate>
        </asp:UpdatePanel>
        <div style="padding-top:5px;">
            <b><span id="lblSelectedADORs" class="form-prompt"></span></b>               
        </div>
    </div>          
</div>

<script type="text/javascript" language="javascript" src="../Scripts/UserControlsJS/TrackingSection.min.js?BuildNum=<!-- #include virtual='/XmpieDashboard/BuildNumber.txt' -->"></script>

<script type="text/javascript">
$(document).ready(function()
{           
    TrackingSection_InitControls('<%= cbActivateTracking.ClientID %>');
});

function pageLoad()
{
    TrackingSection_InitEvents('<%= cbActivateTracking.ClientID %>');
}  
</script>


