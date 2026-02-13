<%@ page language="C#" autoeventwireup="true" inherits="Document_DocumentProof, App_Web_documentproof.aspx.49b3123a" masterpagefile="~/DashboardWithLeftDivMaster.master" stylesheettheme="Default" culture="auto:en-US" uiculture="auto:en-US" %>

<%@ MasterType VirtualPath="~/DashboardWithLeftDivMaster.master" %>

<%@ Register Src="../Campaign/CampaignComponents.ascx" TagName="CampaignComponents" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/EditButtons.ascx" TagName="EditButtons" TagPrefix="xmpie" %>
<%@ Register Src="../Production/ProductionRecipient.ascx" TagName="ProductionRecipient"
    TagPrefix="xmpie" %>
<%@ Register Src="../Production/ProductionRecipientRange.ascx" TagName="ProductionRecipientRange"
    TagPrefix="xmpie" %>
<%@ Register Src="../Production/ProductionPrintProduction.ascx" TagName="ProductionPrintProduction"
    TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/ValidationSum.ascx" TagName="ValidationSum" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/RecipientTableNotMatchToPlanMessage.ascx" TagName="RecipientTableNotMatchToPlanMessage" TagPrefix="xmpie" %>

<asp:content ID="Content1" contentplaceholderid="LeftContentPlaceHolder" runat="server">
    <xmpie:CampaignComponents id="CampaignComponentsList" runat="server">
    </xmpie:CampaignComponents>
</asp:content>
<asp:content ID="ListContent" contentplaceholderid="RightContentPlaceHolder" runat="server">
    <xmpie:TopBlueDiv ID="DocTopBlueDiv" runat="server" />
    <xmpie:EditButtons ID="EditButtons1" runat="server" />
    <div id="GridDiv" style="height:100%;overflow:auto;">
        <xmpie:StatusBar ID="StatusBar1" runat="server" />
        <xmpie:RecipientTableNotMatchToPlanMessage ID="ucRecipientTableNotMatchToPlanMessage" runat="server" Visible="false" />
        <xmpie:ValidationSum ID="ValidationSum1" runat="server" />    
        <asp:Panel ID="OutputFormatPanel" runat="server" visible="false" >
	    <table cellSpacing="4" cellPadding="0" border="0">
            <tr valign="middle"> 
                <td style="padding-left:15px;">
                    <asp:Label id="OutputFormatLabel" runat="server" CssClass="form-prompt" text="Proof Format:"></asp:Label>
                </td>
                <td style="padding-left:10px;" colspan="2">
                    <asp:DropDownList id="OutputFormatDropDownList" runat="server" CssClass="formtext">
                    </asp:DropDownList> 
                </td>
            </tr>
            <tr id="SpaceTR" runat="server" class="JpgResolutionTR">
                <td colspan="3">    
                    &nbsp;
                </td>
            </tr>
            <tr id="JpgResolutionTR1" runat="server" class="JpgResolutionTR">
                <td style="padding-left:15px;">
                    <span class="form-prompt">JPG Resolution:</span>
                </td>
                <td style="padding-left:10px;" colspan="2">
                    <asp:RadioButton ID="rbSmallerJpgResolution" CssClass="rbJpgResolution" runat="server" Text="Smaller image (72 DPI)" Checked="True" GroupName="rbJpgResolution" />
                </td>
            </tr>
            <tr id="JpgResolutionTR2" runat="server" class="JpgResolutionTR">
                <td>
                    &nbsp;
                </td>
                <td style="padding-left:10px;" colspan="2">
                    <asp:RadioButton ID="rbLargerJpgResolution" CssClass="rbJpgResolution" runat="server" Text="Larger image (300 DPI)" GroupName="rbJpgResolution" />
                </td>
            </tr>
            <tr id="JpgResolutionTR3" runat="server" class="JpgResolutionTR">
                <td>
                    &nbsp;
                </td>
                <td style="padding-left:10px;">
                    <asp:RadioButton ID="rbCustomJpgResolution" CssClass="rbJpgResolution" runat="server" Text="Custom" GroupName="rbJpgResolution" />
                </td>
                <td style="padding-left:10px;">
                    <asp:TextBox ID="txtCustomJpgResolution" runat="server" CssClass="formtext" Width="50px"></asp:TextBox>
                    <span class="formtext">DPI</span>
                    <asp:customvalidator runat="server" id="cvCustomJpgResolution" ValidateEmptyText="true" 
                        clientvalidationfunction="ValidateCustomJpgResolution" display="None" 
                        OnServerValidate="cvCustomJpgResolution_ServerValidate"
                        ErrorMessage="Please enter a value in JPG Resolution">
                    </asp:customvalidator>  
                </td>
            </tr>			
	    </table>  
	    </asp:Panel>  

        <xmpie:ProductionRecipient ID="ProductionRecipient1" runat="server" />
        <xmpie:ProductionRecipientRange ID="ProductionRecipientRange1" runat="server" />
        <xmpie:ProductionPrintProduction ID="ProductionPrintProduction1" runat="server" Visible="false" />
	</div>
	
<script type="text/javascript" language="javascript">
addOnloadEvent(OnLoadPrintProduction);
    
$(document).ready(function()
{
    var $ddlOutputFormat = $("#<%= OutputFormatDropDownList.ClientID %>");
    SetJpgResolutionVisibility($ddlOutputFormat);
    SetCustomJpgResolutionEnablement();
    
    $ddlOutputFormat.change(function()
    {
        SetJpgResolutionVisibility($ddlOutputFormat);
    });
    
    $(".rbJpgResolution").click(function()
    {
        SetCustomJpgResolutionEnablement();
    });
});

function SetJpgResolutionVisibility($ddlOutputFormat)
{
    var selectedOutputFormat = $ddlOutputFormat.find('option').filter(':selected').val();
    if (typeof(selectedOutputFormat) == "undefined")
        return;
    
    if (selectedOutputFormat.toLowerCase() == "jpg")  //jpg
    {
        $(".JpgResolutionTR").show();
    }
    else
    {
        $(".JpgResolutionTR").hide();
    }
}

function SetCustomJpgResolutionEnablement()
{
    var $rbCustomJpgResolution = $("#<%= rbCustomJpgResolution.ClientID %>");
    if ($rbCustomJpgResolution.is(':checked')) //Custom
    {
        $("#<%= txtCustomJpgResolution.ClientID %>").removeAttr("disabled");
    }
    else
    {
        $("#<%= txtCustomJpgResolution.ClientID %>").attr("disabled", "disabled");
    }
}

function ValidateCustomJpgResolution(source, arguments)
{
    var $ddlOutputFormat = $("#<%= OutputFormatDropDownList.ClientID %>");
    var $rbCustomJpgResolution = $("#<%= rbCustomJpgResolution.ClientID %>");
    var selectedOutputFormat = $ddlOutputFormat.find('option').filter(':selected').val();
        
    if (selectedOutputFormat.toLowerCase() != "jpg" || 
        !$rbCustomJpgResolution.is(':checked')) 
    {
        arguments.IsValid = true;
        return;
    }
        
    var $txtCustomJpgResolution = $("#<%= txtCustomJpgResolution.ClientID %>");
    var customJpgResolution = $.trim($txtCustomJpgResolution.val());
    if (customJpgResolution == "")
    {
        arguments.IsValid = false;
        return;
    } 
         
    if (!isPositiveFloat(customJpgResolution))
    {
        source["errormessage"] = "Please enter a positive real number in JPG Resolution";
        arguments.IsValid = false;
        return;
    } 
        
    arguments.IsValid = true;
}
</script>
</asp:content>
