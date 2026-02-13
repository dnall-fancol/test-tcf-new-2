<%@ control language="C#" autoeventwireup="true" inherits="Production_ProductionTracking, App_Web_productiontracking.ascx.cbb1f105" %>
<%@ Register Assembly="Telerik.Web.UI" Namespace="Telerik.Web.UI" TagPrefix="telerik" %>

<asp:UpdatePanel ID="TrackingUpdatePanel" runat="server">
<ContentTemplate>
<asp:Panel runat="server" id="TrackingMainPanel" CssClass="ProductionSectionPadding">
<asp:HiddenField ID="SectionOpen" runat="server" Value="0"/>
<asp:Panel id="TrackingTitlePanel" runat="server" CssClass="ProductionSectionTitle">
	<img id="TrackingImage" src="/XMPieDashboard/images/minus.gif" alt="" runat="server" style="vertical-align:middle"/>
	<asp:Label ID="TrackingTitleLabel" runat="server" Text="Tracking" CssClass="SectionTitle"></asp:Label>
</asp:Panel>

<asp:Panel id="TrackingPanel" runat="server" CssClass="ProductionSection">

    <asp:Panel runat="server" id="TrackingLicenseMessage" Visible="false">
        <center>
            <br /><asp:Label ID="TrackingLicenseLabel1" runat="server" Text="A Tracking license is not available with your installation of PersonalEffect." CssClass="form-prompt"></asp:Label><br />
            <asp:Label ID="TrackingLicenseLabel2" runat="server" Text="To obtain a Tracking license, please contact support." CssClass="formtext"></asp:Label>
        </center>
        <br />
    </asp:Panel>

    <asp:Panel id="TrackingWithoutLicensePanel" runat="server">
    <table border="0" cellspacing="4" cellpadding="0">

       <asp:Panel ID="ActivateUTrackPanel" runat="server">
       <tr valign="middle"> 
            <td colspan="2">
                <asp:CheckBox ID="ActivateUTrackCheckBox" runat="server" CssClass="form-prompt" text="Activate Tracking" OnCheckedChanged="ActivateUTrack_CheckedChanged" AutoPostBack="true"/>                
                <asp:Label ID="lblTrackingDisabledWarning" runat="server" CssClass="WarningContent" Text="Tracking will not be activated until you check this checkbox" Visible="false" style="margin-left:10px;"></asp:Label>
            </td>            
       </tr> 
       </asp:Panel> 
        <asp:Panel ID="TouchPointPanel" runat="server">
        <tr valign="middle">
            <td colspan="2" style="padding-left:25px; padding-top:5px; padding-bottom:5px;">
                <asp:Label ID="TouchPointLabel" runat="server" Text="Touchpoint:" CssClass="form-prompt"></asp:Label>
                <span class='RedFont'>*</span>
                <asp:DropDownList ID="TouchPointDropDownList" runat="server" CssClass="formtext">
                </asp:DropDownList>
                <asp:LinkButton ID="NewTouchPointLinkButton" runat="server" Text="New"
                   style="padding-left:10px;" CssClass="hyperlinkformtext" 
                   ToolTip="Create a new touchpoint"></asp:LinkButton>
                   <asp:customvalidator runat="server" id="TouchPointCustomValidator" display="None" 
                    clientvalidationfunction="ValidateTouchPoint" 
                    ErrorMessage="Please select a Touchpoint (Tracking section).">
                </asp:customvalidator>  
            </td>
       </tr>
 
       </asp:Panel>
       <asp:Panel ID="TrackLinkClicksPanel" CssClass="TrackLinkClicksPanel" runat="server">
       <tr valign="middle" id="TrackLinkClicksTR"> 
            <td colspan="2" style="padding-left:25px; padding-top:5px; padding-bottom:5px;">
                <asp:CheckBox ID="cbTrackLinkClicks" runat="server" CssClass="form-prompt" text="Track all links found within this E-mail" Checked="true" />                
            </td>            
        </tr> 
        </asp:Panel >   
        <asp:Panel ID="TrackADORsPanel" runat="server">
        <asp:Panel runat="server" id="ConfigureCampaignTrackingPanel">    
        <tr valign="middle" id="TrackADORsTR"> 
            <td colspan="2" style="padding-left:35px" id="TrackADORsTD">      
                <asp:LinkButton ID="ConfigureLinkButton" runat="server" Text="Configure Campaign Tracking" CssClass="hyperlinkformtext" ToolTip="Edit the list of tracked ADORs"></asp:LinkButton>
            </td>            
        </tr> 
        </asp:Panel> 
        <tr valign="top" id="TrackADORsGridTR">            
            <td style="padding-left:35px" id="TrackADORsGridTD">  
            <asp:Panel runat="server" id="TrackADORsGridViewPanel">      
                <div id="TrackADORsGridViewDiv" runat="server" style="width:320px;height:153px;overflow:scroll;border:2px buttonhighlight inset;border-bottom:1px buttonshadow inset;border-right:1px buttonshadow inset;">                  
                    <asp:GridView ID="TrackADORsGridView" runat="server" AutoGenerateColumns="false"
                       AllowSorting="true" OnSorted="TrackADORsGridView_Sorted" 
                       DataKeyNames="Name" DataSourceID="TrackADORsObjectDataSource">
                        <Columns>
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
                    <asp:objectdatasource id="TrackADORsObjectDataSource" runat="server" SelectMethod="GetSingularTrackedADORsList"
                        TypeName="XMPieDashboard.ProductionTracking" SortParameterName="SortExpression"
                        OnSelecting="TrackADORsObjectDataSource_Selecting">
                        <selectparameters>
                            <asp:Parameter name="inCampaignID" Type="string"/>
                        </selectparameters>
                    </asp:objectdatasource>            
               </div>
          </asp:Panel>   
               <asp:Panel runat="server" id="NoTrackedAdorsPanel" Visible="false">
               <div style="margin-bottom:5px;"><i><asp:Label id="NoTrackedAdorsLabel" runat="server" Text="No ADOR Values are configured for tracking in this Campaign."></asp:Label></i></div>                
               <asp:LinkButton ID="NoTrackedAdorsConfigureLinkButton" runat="server" Text="Configure Campaign Tracking"
                    style="text-decoration:underline;" CausesValidation="False"
                    ToolTip="Edit the list of tracked ADORs"></asp:LinkButton>
               <br /><br />
                   <asp:Label ID="lblNoTrackedsADORsWarning" runat="server" class="WarningContent" Text="Do not proceed without configuring the ADORs to include in Tracking Reports"></asp:Label>
               </asp:Panel>
            </td> 
        </tr>   
        <tr valign="middle" runat="server" id="SelectedADORsTR"> 
            <td colspan="2" style="padding-left:35px" id="SelectedADORsTD">
                <b><asp:Label id="SelectedADORs" runat="server" CssClass="form-prompt"></asp:Label></b>               
            </td>
        </tr>
        </asp:Panel>
    </table>
</asp:Panel>

<telerik:radwindowmanager id="Tracking_RadWindowManager" runat="server"
    Skin="XMPie" EnableEmbeddedSkins="false" VisibleOnPageLoad="false" Visible="true" DestroyOnClose="true">
	<windows>
	    <telerik:RadWindow id="TouchPointEditRadWindow" Runat="server" VisibleOnPageLoad="false"
			Width="400px" Height="250px" Modal="true" VisibleStatusbar="false"
			VisibleTitlebar="false" BorderColor="Black"
			OnClientClose="TouchPoint_OnClientClose">
		</telerik:RadWindow>
		<telerik:RadWindow id="ConfigureADORsRadWindow" Runat="server" VisibleOnPageLoad="false"
			Width="400px" Height="400px" Modal="true" VisibleStatusbar="false"
			VisibleTitlebar="false" BorderColor="Black"
			OnClientClose="ConfigureADORs_OnClientClose">
		</telerik:RadWindow>
	</windows>
</telerik:radwindowmanager>

    <asp:HiddenField ID="RadWindowHiddenField" runat="server" Value=""></asp:HiddenField>
    </asp:Panel>
</asp:Panel>

<input type="hidden" id="hfDeliveryProviderID" class="hfTracking_DeliveryProviderID" runat="server" value="0" />
<input type="hidden" id="hfProviderSupportTrackLinkClicks" runat="server" value="0" />

<script language="javascript" type="text/javascript">
$(document).ready(function () 
{
    $.$("cbTrackLinkClicks").click(function () 
    {
        $.$("hfProviderSupportTrackLinkClicks").val(($(this).is(":checked") ? "1" : "0"));
    });
});

//Raised just before the asynchronous postback is sent to the server.
//Sys.WebForms.PageRequestManager.getInstance().add_beginRequest(BeginRequestHandler);
//Raised when request processing is finished.
Sys.WebForms.PageRequestManager.getInstance().add_endRequest(EndRequestHandler);

function BeginRequestHandler(sender, args) 
{
    SetTrackLinkClicksVisibilityByDeliveryProvider($(".hfTracking_DeliveryProviderID").val());
}

function EndRequestHandler(sender, args) 
{
    SetTrackLinkClicksVisibilityByDeliveryProvider($(".hfTracking_DeliveryProviderID").val());
}  

function TouchPoint_OnClientClose(sender, eventArgs) 
{
    window.setTimeout(function() {OnClientCloseForTouchPoint(sender, eventArgs);}, 50); 
}

function ConfigureADORs_OnClientClose() 
{
    window.setTimeout(OnClientCloseForConfigureADORs, 50);
}
    
function OnClientCloseForTouchPoint(sender, eventArgs)
{
    var arg = eventArgs.get_argument();
    var radWindowHiddenField = document.getElementById('<%= RadWindowHiddenField.ClientID %>');
    if (radWindowHiddenField != null && arg != null)
        radWindowHiddenField.value = arg;

    var btnNewTouchPoint = document.getElementById('<%= btnNewTouchPoint.ClientID %>');
    __doPostBack(btnNewTouchPoint.name, '');
}

function OnClientCloseForConfigureADORs() 
{
    var btnConfigureTrackedADORs = document.getElementById('<%= btnConfigureTrackedADORs.ClientID %>');
    __doPostBack(btnConfigureTrackedADORs.name, '');   
}

//This function change tracked ADORs div height and padding if the user control 
//is inside TrackingConfiguration.aspx page (in this case a maximum of 20 ADORs
//is listed instead of 6 ADORs in process, port of send email pages).
function ChangeTrackedADORsDivHeight() 
{
    var activateUTrackCheckBox = document.getElementById('<%= ActivateUTrackCheckBox.ClientID %>');
    var trackedADORsGridDiv = document.getElementById('<%= TrackADORsGridViewDiv.ClientID %>');
    if (trackedADORsGridDiv != null && activateUTrackCheckBox == null) 
    {
        trackedADORsGridDiv.style.height = 260 + "px";
        var trackedADORsGridTD = document.getElementById("TrackADORsGridTD");
        var trackedADORsTD = document.getElementById("TrackADORsTD");
        var selectedADORsTD = document.getElementById('<%= SelectedADORsTD.ClientID %>');
        if (trackedADORsGridTD != null)
            trackedADORsGridTD.style.padding = '0px 0px 0px 0px';
        if (trackedADORsTD != null)
            trackedADORsTD.style.padding = '0px 0px 0px 0px';
        if (selectedADORsTD != null)
            selectedADORsTD.style.padding = '0px 0px 0px 0px';
    }
}

function SetTrackLinkClicksVisibilityByDeliveryProvider(inDeliveryProviderTypeID) {
    $(".hfTracking_DeliveryProviderID").val(inDeliveryProviderTypeID);

    //check if the page supports track link clicks
    var supportTrackLinkClicks = ("<%= SupportTrackLinkClicks %>".toLowerCase() == "true");
    if (!supportTrackLinkClicks)
        return;
    //Do not display track links option is visible if the delivery provider type is SMTP or ExactTarget or 'Prepare for email distribution'
    var isProviderSupportTrackLinkClicks = (inDeliveryProviderTypeID > 0 && inDeliveryProviderTypeID != 1 && inDeliveryProviderTypeID != 2 && inDeliveryProviderTypeID != 3 && inDeliveryProviderTypeID != 6);
    $("#TrackLinkClicksTR").showIf(isProviderSupportTrackLinkClicks == true);
}		

function SetTrackLinkClicksCheckboxByDeliveryProvider(inDeliveryProviderTypeID)
{
    //check if the page supports track link clicks
    var supportTrackLinkClicks = ("<%= SupportTrackLinkClicks %>".toLowerCase() == "true");
    if (!supportTrackLinkClicks)
        return;

    //Check track link clicks checkbox if the delivery provider type is ET Enhanced
    var isProviderSupportTrackLinkClicks = (inDeliveryProviderTypeID > 0 && inDeliveryProviderTypeID != 1 && inDeliveryProviderTypeID != 2);
    $.$("hfProviderSupportTrackLinkClicks").val(isProviderSupportTrackLinkClicks ? "1" : "0");
 //   $.$("cbTrackLinkClicks").prop("checked", (isProviderSupportTrackLinkClicks ? true : false));
}

     function ValidateTouchPoint(source, arguments) 
     {
         var activateUTrackCheckBox = document.getElementById('<%= ActivateUTrackCheckBox.ClientID %>');
         var touchPointDropDownList = document.getElementById('<%= TouchPointDropDownList.ClientID %>');
         var selectedTouchPoint = touchPointDropDownList.options[touchPointDropDownList.selectedIndex].text;

         if ((activateUTrackCheckBox.checked == true) && (selectedTouchPoint == "--Select--"))
             arguments.IsValid = false;
        else
            arguments.IsValid = true;
     }																					
</script>
</ContentTemplate>
<Triggers>
    <asp:AsyncPostBackTrigger ControlID="btnNewTouchPoint" EventName="Click" />
    <asp:AsyncPostBackTrigger ControlID="btnConfigureTrackedADORs" EventName="Click" />
</Triggers>
</asp:UpdatePanel>

<asp:Button ID="btnNewTouchPoint" runat="server" OnClick="btnNewTouchPoint_Click" style="display:none;"/>
<asp:Button ID="btnConfigureTrackedADORs" runat="server" OnClick="btnConfigureTrackedADORs_Click" style="display:none;"/>