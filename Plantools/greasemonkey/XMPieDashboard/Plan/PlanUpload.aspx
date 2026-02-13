<%@ page language="C#" autoeventwireup="true" inherits="Plan_PlanUpload, App_Web_planupload.aspx.58f3eb61" masterpagefile="~/DashboardNoHeaderMaster.master" stylesheettheme="Default" enablesessionstate="ReadOnly" culture="auto:en-US" uiculture="auto:en-US" %>

<%@ Register Assembly="Telerik.Web.UI" Namespace="Telerik.Web.UI" TagPrefix="telerik" %>
<%@ Register Src="../UIControls/EditButtons.ascx" TagName="EditButtons" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/ValidationSum.ascx" TagName="ValidationSum" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>
         
<asp:content ID="ListContent" contentplaceholderid="MainContentPlaceHolder" runat="server">
    <xmpie:TopBlueDiv ID="PlanTopBlueDiv" runat="server" />
    <xmpie:EditButtons ID="EditButtons1" runat="server" />
    <xmpie:StatusBar ID="StatusBar1" runat="server" />
    <div id="GridDiv" >
    <xmpie:ValidationSum ID="ValidationSum1" runat="server" />
 	<table border="0" cellspacing="4" cellpadding="0" style="table-layout:fixed;">
        <tr>
            <td style="width:150px">
                <asp:Label ID="PlanFileLabel" runat="server" CssClass="form-prompt" Text="Upload Plan File:"></asp:Label>
                <span class='RedFont'>*</span>
            </td>
            <td>
                 <telerik:RadUpload ID="RadUpload1" runat="server" Width="600px" InputSize="60" 
                                    ControlObjectsVisibility="None"
                                    EnableFileInputSkinning="false" 
                                    FocusOnLoad="true"
                                    AllowedFileExtensions=".plan"/>
                <asp:CustomValidator ID="CustomValidator1" runat="server" display="None" EnableClientScript="False"/>
                <asp:customvalidator runat="server" id="UploadCustomValidator" display="None" 
                                     clientvalidationfunction="ValidateRadUpload1" 
                                     OnServerValidate="UploadCustomValidator_ServerValidate" 
                                     ErrorMessage="The plan file must have a '.plan' extension.">
                </asp:customvalidator>
           </td>
        </tr>
        <tr>
            <td style="width:150px;">&nbsp;</td>
            <td>                
                <telerik:radprogressmanager id="RadProgressManager1" runat="server" />
                <telerik:radprogressarea id="UploadProgress" onclientprogressupdating="UpdateUploadProgress" runat="server" 
                                      DisplayCancelButton="true" Culture="en-us"
                                      ProgressIndicators="TotalProgressPercent,TotalProgress, TimeElapsed, TimeEstimated, TotalProgressBar, CurrentFileName, RequestSize" />
                <telerik:radprogressarea runat="server" id="ServerProgress" onclientprogressupdating="UpdateServerProgress">
                    <progresstemplate>
                        <div class="ProgressAreaDiv" style="text-align:center;">
                            <table class="ProgressAreaTable" style="margin:auto">
                                <tr>
                                    <td>
                                        <asp:label id="Processing" runat="server" Text="Processing..."></asp:label>
                                    </td>
                                 </tr> 
                                 <tr>                                   
                                    <td>
                                        <asp:image id="CustomProgress" runat="server" imageurl="~/Images/upload-waiting.gif" />
                                    </td>
                                 </tr> 
                            </table>
                        </div>
                    </progresstemplate>
                </telerik:radprogressarea>
            </td> 
          </tr>
        </table>
        <asp:HiddenField ID="hfCheckinIncompatiblePlan" runat="server" Value="0" />
        <asp:Button ID="btnCheckinIncompatiblePlan" runat="server" OnClick="btnCheckinIncompatiblePlan_Click" style="display:none;" />
     </div>
<script language="javascript" type="text/javascript">

function ValidateRadUpload1(source, arguments)
{
    var radUpload = $find('<%= RadUpload1.ClientID %>');   
    var fileInputs = radUpload.getFileInputs(); 

    if (fileInputs[0].value.length == 0) 
    {
        arguments.IsValid = false;
        source['errormessage'] = "Plan file must be entered.";
    }
    else
    {
       arguments.IsValid = radUpload.validateExtensions();
       source['errormessage'] = "The plan file must have a '.plan' extension.";
    }
}

</script>       
</asp:content>




