<%@ control language="C#" autoeventwireup="true" inherits="Production_ProductionPrintPolicies, App_Web_productionprintpolicies.ascx.cbb1f105" %>
<div class="ProductionSectionPadding">
<asp:HiddenField ID="SectionOpen" runat="server" Value="0"/>
<div id="PoliciesTitlePanel" runat="server" class="ProductionSectionTitle">
	<img id="PoliciesImage" src="/XMPieDashboard/images/plus.gif" alt="" runat="server" style="vertical-align:middle"/>
	<asp:Label ID="PoliciesTitleLabel" runat="server" Text="Policies" CssClass="SectionTitle"></asp:Label>
</div>
<asp:Panel id="PoliciesPanel" runat="server" class="ProductionSectionClosed" style="display:none">
    <table border="0" cellspacing="4" cellpadding="0">
        <tr valign="middle"> 
            <td>
                <asp:Label id="FontsPolicyLabel" Text="When fonts are missing:" runat="server" CssClass="form-prompt"></asp:Label>
            </td>
            <td>
                <asp:DropDownList id="FontsPolicyDropDownList" runat="server" CssClass="formtext" style="width:100px"></asp:DropDownList> 
            </td> 
        </tr>
        <tr valign="middle"> 
            <td>
                <asp:Label id="AssetsPolicyLabel" Text="When a record has missing Assets:" runat="server" CssClass="form-prompt"></asp:Label>
            </td>
            <td>
                <asp:DropDownList id="AssetsPolicyDropDownList" runat="server" CssClass="formtext" style="width:100px"></asp:DropDownList> 
            </td> 
        </tr>
        <tr valign="middle"> 
            <td>
                <asp:Label id="StylePolicyLabel" Text="When a record has a missing style:" runat="server" CssClass="form-prompt"></asp:Label>
            </td>
            <td>
                <asp:DropDownList id="StylePolicyDropDownList" runat="server" CssClass="formtext" style="width:100px"></asp:DropDownList> 
            </td> 
        </tr>
        <tr valign="middle"> 
            <td>
                <asp:Label id="OverflowPolicyLabel" Text="When a record has text overflow:" runat="server" CssClass="form-prompt"></asp:Label>
            </td>
            <td>
                <asp:DropDownList id="OverflowPolicyDropDownList" runat="server" CssClass="formtext" style="width:100px"></asp:DropDownList> 
            </td> 
        </tr>
        <tr valign="middle" id="OutputSizePolicyTR" runat="server"> 
            <td>
                <asp:Label id="OutputSizePolicyLabel" Text="When a file size is 2GB or more:" runat="server" CssClass="form-prompt"></asp:Label>
            </td>
            <td>
                <asp:DropDownList id="OutputSizePolicyDropDownList" runat="server" CssClass="formtext" style="width:100px"></asp:DropDownList> 
            </td> 
        </tr>
        <tr valign="middle"> 
            <td>
                <asp:Label id="FlatteningPolicyLabel" Text="When transparency (X-DOT) is required:" runat="server" CssClass="form-prompt"></asp:Label>
            </td>
            <td>
                <asp:DropDownList id="FlatteningPolicyDropDownList" runat="server" CssClass="formtext"></asp:DropDownList> 
            </td> 
        </tr>
     </table>
</asp:Panel>
</div>

<script language="javascript" type="text/javascript">
function PoliciesDivChangeEnablement(inFormatName, inFlatteningPolicyDropDownList)
{
    $("#<%= OutputSizePolicyTR.ClientID %>").showIf(inFormatName != 'PDFVT1');
    
 	if (inFormatName == 'EPS')
 	    inFlatteningPolicyDropDownList.disabled = true;
 	else
 	    inFlatteningPolicyDropDownList.disabled = false;
}
</script>