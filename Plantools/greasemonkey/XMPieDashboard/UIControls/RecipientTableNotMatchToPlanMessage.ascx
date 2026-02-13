<%@ control language="C#" autoeventwireup="true" inherits="UIControls_RecipientTableNotMatchToPlanMessage, App_Web_recipienttablenotmatchtoplanmessage.ascx.ccb98de5" %>

<div id="lblRecipientTableNotMatchToPlanMessage" class="ErrorText">
The selected Recipients table doesn’t match the plan’s schema. Please reselect or <a class="Link" id="aMapTableFields" href="#">map table fields</a>.
</div>

<input type="hidden" runat="server" id="hfAccountID" />
<input type="hidden" runat="server" id="hfCampaignID" />
<input type="hidden" runat="server" id="hfDataSourceID" />
<input type="hidden" runat="server" id="hfRecipientTableId" />
<input type="hidden" runat="server" id="hfRecipientTableName" />

<script language="javascript" type="text/javascript">
$(document).ready(function () 
{
    $("#aMapTableFields").click(function () 
    {
        OpenMapTableFieldsWindow($.$("hfAccountID").val(), 
                                 $.$("hfCampaignID").val(),
                                 $.$("hfDataSourceID").val(),
                                 $.$("hfRecipientTableId").val(),
                                 $.$("hfRecipientTableName").val());
    });
});

function OpenMapTableFieldsWindow(inAccountID, inCampaignID, inDataSourceID, inRecipientTableId, inRecipientTableName) 
{
    OpenAddRecipientTableWithLoadingDiv(inAccountID, inCampaignID, inDataSourceID, 
        inRecipientTableId, inRecipientTableName, "HideRecipientTableNotMatchToPlanMessage", false); 
}
</script>