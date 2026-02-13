<%@ control language="C#" autoeventwireup="true" inherits="DataSource_RecipientTables, App_Web_recipienttables.ascx.82cb3b16" %>


<div class="contRecipientTables">

	<div class="titleRecipientTables">
		Recipient tables:
	</div>

	<% if (RecipientTables == null || RecipientTables.Tables[0].Rows.Count<=0){ %> 
		<div>
			No Recipient List table was defined for this Data Source. <br />
            <% if (!IsCheckedout) 
               { %>
			To define a Recipients table, click Add tables.
            <% } %>
		</div>
		<br />
	<%} %>

    <% if (!IsCheckedout)
       { %>
	<div class="subtitleRecipientTables">
		<div class="subCont1">
			<input type="button" style="height:21px;" onmouseout="changeButton(this, 'Button110')" onmouseover="changeButton(this, 'ButtonOver110')" class="Button110" id="btnAddTables" onclick="OpenAddRecipientTable();" value="Add Tables" />
		</div>

<%--		<div class="lnk subCont2">
			Refresh Status
		</div>--%>
	</div>
    <% } %>

<% if (RecipientTables != null && RecipientTables.Tables[0].Rows.Count>0){ %> 
	<div class="clear2 contTblRecipientTables">
		<table border="0" cellspacing="0" cellpadding="0" class="tblRecipientTables">
		<tbody>
			<tr class="Header">
				<td class="tdName">
					Name
				</td>
                <% if (XMPieDashboard.WebConfigManager.GetAppSettingsShowRecipientsCountValue()){ %>
				<td class="tdRecords">
					Records
				</td>
                <% } %>
				<td class="tdMap">
					Match to Plan
				</td>
                <% if (!IsCheckedout)
                   {%>
				<td class="tdDelete">
					&nbsp;
				</td>
                <% } %>
			</tr>

			<% foreach (System.Data.DataRow curRow in RecipientTables.Tables[0].Rows){ %>
					<tr RecipientTableID="<%=curRow["RecipientTableID"]%>">
						<td name="tdName" class="tdName">
							<%=curRow["TableName"]%>
						</td>
                        <% if (XMPieDashboard.WebConfigManager.GetAppSettingsShowRecipientsCountValue()) { %>
						<td name="tdRecipientsCount">
						</td>
						<td name="tdMatchToPlan">
							<div class="floatLeft" style="width:30px;height:18px;">
								<div style="height:18px;" class="ImportSubscriberSuccessDiv Hid" name="iconV">&nbsp;</div>
								<div style="height:18px;" class="ErrorIconDiv Hid" name="iconX">&nbsp;</div>
								&nbsp;
							</div>
							<div onclick="EditRecTable('<%=curRow["RecipientTableID"]%>','<%=Uri.EscapeDataString(curRow["TableName"].ToString())%>');" class="lnkMapRecTable floatLeft lnk">Map</div> 
						</td>
                        <% } if (!IsCheckedout) {%>
						<td class="tdDelete">
							&nbsp;
							<span class="lnk" onclick="DeleteRecTable('<%=curRow["RecipientTableID"]%>','<%=curRow["TableName"]%>');">Delete</span>
						</td>
                        <% } %>
					</tr>
				<%}%>
		</tbody>
		</table> 


		<input type="button" id="btnDeleteRecTbl" class="Hid" runat="server" onserverclick="BtnDelete_Click" value="Delete"  />

	</div>
</div>
<%} %>


<input id="hidDelTableId" runat="server" value="" type="hidden" />


<script type="text/javascript" language="javascript">

	var PlanID = '<%=PlanID%>';
	$(document).ready(function () {
		$("*[name=tdRecipientsCount]").each(function () {
			if (IsShowRecipientsCount()) {
				var tableName = $.trim($(this).closest("tr").find("*[name=tdName]").html());
				GetRecipientCount($(this), tableName);
			}

			GetTableMatch($(this).closest("tr"));
		});
	});

    function IsShowRecipientsCount()
    {
        return ('<%= XMPieDashboard.WebConfigManager.GetAppSettingsShowRecipientsCountValue() %>'.toLowerCase() == 'true');
    }

    function GetRecipientCount($tdRecipientsCount, inSelectedRecipientTable)
    {
        if (IsShowRecipientsCount())
        {
            if (inSelectedRecipientTable != null && inSelectedRecipientTable.length > 0)
            {
                GetRecipientsCountAsync('<%= PlanID %>', '<%= DataSourceID %>', inSelectedRecipientTable, 
                    function(inData, inTextStatus) {GetRecipientsCount_Succeeded(inData, inTextStatus, $tdRecipientsCount)}, 
                    function(inXMLHttpRequest, inTextStatus, inErrorThrown) { $tdRecipientsCount.html(""); });
            }
        }
    }

    function GetRecipientsCount_Succeeded(inData, inTextStatus, $tdRecipientsCount)
    {
        if (inData != null && typeof(inData.count) != "undefined")
        {
            $tdRecipientsCount.html(inData.count);
        }
        else
        {
            $tdRecipientsCount.html("");
        }
    }

	function OpenAddRecipientTable(RecipientTableId,RecipientTableName)
	{
        OpenAddRecipientTableWithLoadingDiv(AccountID, CampaignID, DataSourceID, 
            RecipientTableId, RecipientTableName, null, false); 
	}

	function EditRecTable(RecipientTableId, RecipientTableName) {
		OpenAddRecipientTable(RecipientTableId,RecipientTableName);
	}

	function DeleteRecTable(RecipientTableId, TableName) {
		if (!confirm("Delete table " + TableName + " ?"))
			return;

		$("*[id$=hidDelTableId]").val(RecipientTableId);
		$("*[id$=btnDeleteRecTbl]").click();
	}

	function GetTableMatch(curTr) {
		var RecipientTableID = curTr.attr("RecipientTableID")
		GetRecipientsMatchAsync(PlanID, DataSourceID, RecipientTableID,
                    function (inData, inTextStatus) {
                    	tdMatchToPlan = curTr.find("*[name=tdMatchToPlan]");

                    	if (typeof (inData.result) != "undefined" && inData.result.toLowerCase() == "true")
                    		tdMatchToPlan.find("*[name=iconV]").removeClass("Hid");
                    	else
                    		tdMatchToPlan.find("*[name=iconX]").removeClass("Hid");
                    },
                    function (inXMLHttpRequest, inTextStatus, inErrorThrown) { });
    }

				   
	function GetRecipientsMatchAsync(inPlanID, inDataSourceID, RecipientTableID, inCallback, inErrorHandler)
	{
		var url = "/XMPieDashboard/Handlers/AjaxHandler.ashx";

		var postData = {'Method': 'IsRecipientTableMatchPlan', 
						'PlanID': inPlanID,
						'DataSourceID': inDataSourceID,
						'RecipientTableID': RecipientTableID
						};
                        
		GetAsynchJSON(url, postData, inCallback, inErrorHandler);
	}
</script>