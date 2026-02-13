<%@ page language="C#" autoeventwireup="true" inherits="DataSource_RecipientTablesUpdate, App_Web_recipienttablesupdate.aspx.82cb3b16" masterpagefile="~/DashboardNoHeaderMaster.master" stylesheettheme="Default" enablesessionstate="ReadOnly" culture="auto:en-US" uiculture="auto:en-US" %>

<%@ Register Assembly="Telerik.Web.UI" Namespace="Telerik.Web.UI" TagPrefix="telerik" %>
<%@ Register Src="../UIControls/EditButtons.ascx" TagName="EditButtons" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/ValidationSum.ascx" TagName="ValidationSum" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>
         
<asp:content ID="ListContent" contentplaceholderid="MainContentPlaceHolder" runat="server">
    <div class="LoadingDivWithMargin" style="display:none;">
        Processing, please wait...
    </div>

	<%--------------------------------------- Upload ---------------------------------------%>
    <div class="defaultGridDiv" >
	    <xmpie:TopBlueDiv ID="CampaignTopBlueDiv" runat="server" />
		<xmpie:EditButtons ID="EditButtons1" runat="server" />
		<xmpie:StatusBar ID="StatusBar1" runat="server" />
		<xmpie:ValidationSum ID="ValidationSum1" runat="server" />

		<div class="contRecTblUpdate">

			<div id="contError" class="ErrorText Hid">
			</div>
			
			<%--------------------------------- Add Table -------------------------------------%>
				<%	int DsTablesNum = 0;
					if (ViewBag.DsTablesNames != null && ((string[])ViewBag.DsTablesNames).Any())
						DsTablesNum = ((string[])ViewBag.DsTablesNames).Length;
				 %>

			<div id="contRecTblAddTable" class="<%= IsOnEdit ? "Hid" : "" %>">
				<div class="contRecTblUpdateLocateTitle">Locate Recipient Table:</div>



				<%if (DsTablesNum <=0){ %>
					<div>
						No Tables in Data Source
					</div>
				<%}else{ %>
					<div>
						The system identified <%=(DsTablesNum == 1 ? "1 table" : DsTablesNum.ToString() + " tables")%> in the selected data source.<br />
						Locate the Recipient tables using manual and/or auto-search, select the relevant tables and click Add.<br />
						<i>Note: All selected tables (both manually and auto-searched) will be added.</i>
					</div>
					<fieldset id="contRecTblUpdateManual" class="contRecTblUpdateAdd"> <%-- Manual Search --%>
						<legend><b>Manual Search</b></legend>
						<div>
							<div class="contRecTblUpdateAddSubTitle">
								Type in the Recipient Table name or part of it.<br />
								Select the recipients table from the available options: 
							</div>

							<div name="contTableSelect" class="contRecTblUpdateAddSelectCont">
								<span class="contManualTableName">Table name:</span>
								&nbsp;
								<asp:DropDownList ID="ddlDsTables" runat="server" Width="200px"></asp:DropDownList>
							</div>

				            <%if (String.IsNullOrEmpty(ViewBag.AddOnlyOneTable) || ViewBag.AddOnlyOneTable != "1") { %>
							<div name="addRectable" class="lnk Hid" onclick="OnAddAnotherTable();"><b>+</b>&nbsp;Add another table</div>
                            <% }%>
						</div>
					</fieldset>
					<br /><br />
					<fieldset class="contRecTblUpdateAdd"> <%-- Auto Search --%>
						<legend><b>Auto Search</b></legend>
						<div>
							<div class="contRecTblUpdateAddSubTitle">
								The system will look for compatible tables to the plan’s Recipient schema.<br />
								This may take a while.<br />
							</div>

							<div class="contRecTblUpdateAddSelectCont">
								<div id="lnkRunAutoSearch" class="lnk" onclick="OnRunAutoGetCompatible();">Run auto search</div>
							</div>

							<div id="progressFrameGetCompatibleTbls" class="progressFrame Hid" style="width:550px;">
								<div class="progressFrameTop Relative">
									<div id="ProgressBarTxtInfo" class="ProgressBarTxtInfo">
										Looking for recipient tables in: <%=ViewBag.DSName%>
									</div>
								</div>
								<div class="contCpkgUploadProgress">
									<br />
									<div class="processingTitle">Processing...</div>
									<asp:image id="CustomProgress" runat="server" imageurl="~/Images/upload-waiting.gif" />
								</div>
							</div>

							<div id="contResultGetCompatibleTbls" class="contResultGetCompatibleTbls Hid">
								<div>
									<span id="countCompatibleTbls"></span> compatible table<span id="countCompatibleTblManyOrOne"></span> found.
								</div>

								<div id="contSelectAutoTitle">
									Select which you want to add:
									<div>
										<span class="lnk" id="lnkSelectAllAuto">Select All</span>
										&nbsp;&nbsp;
										<span class="lnk" id="lnkClearAllAuto">Clear Selection</span>
									</div>
								</div>

								<div id="contAutoSearchTblSelect">
								</div>
							</div>

						</div>
					</fieldset>
				<%} %>
			</div>
			<%---------------------------------------------------------------------------------%>

			<%--------------------------------- Edit Table ------------------------------------%>
			<div id="contRecTblEditTable" class="<%= IsOnEdit ? "" : "Hid" %>">

				<div class="contRecTableEditDsDetails">
					<div style="padding-bottom:8px;">Data Source: <b><%=ViewBag.DSName%></b></div>
					Table Name: <b><%=RecipientTableName%></b>
				</div>

				<div class="contRecTableEditSubTitle1">
                    <% if (!XMPieDashboard.RecipientTable.IsMatchingToPlan(PlanID, DataSourceID, RecipientTableId)){%>
						<div style="padding-bottom:8px;"><b>Some of fields in the selected table do not match the Plan’s Recipient Schema.</b></div>
                    <% }%>
                    Map the fields in the Recipient Table to the fields in the Plan’s schema.<br />
                    You can either choose a matching field, or, enter a static text in the <b>Match to…</b> column.
				</div>

				<table class="tblRecTableEdit" cellpadding="0" cellspacing="0" >
					<tbody>
						<tr class="Header">
							<td class="td0"></td>
							<td class="td1">Plan’s schema  fields</td>
							<td class="td2">Match to …</td>
							<td class="td3">Sample</td>
						</tr>
						<% if (ViewBag.PlanFields != null){
                             Dictionary<string, string> FirstRecipientFieldsDict = null;
                             if (ViewBag.FirstRecipientFieldsDict != null)
                                 FirstRecipientFieldsDict = (Dictionary<string, string>)ViewBag.FirstRecipientFieldsDict;
             
							XMPieWSAPI.FieldMappingInfo[] Mapping = null;
							if(ViewBag.Mapping!=null)
								 Mapping = ((XMPieWSAPI.FieldMappings)ViewBag.Mapping).m_mappings;

							foreach (XMPieWSAPI.PlanDataField curField in (XMPieWSAPI.PlanDataField[])ViewBag.PlanFields){
								XMPieWSAPI.FieldMappingInfo curMapping = null;
								bool isStaticValue = false;
								if (Mapping != null)
								{
									curMapping = Mapping.FirstOrDefault(o => o.m_PlanFieldName.ToLower() == curField.m_Name.ToLower());
                                    if (curMapping != null)
									    isStaticValue = curMapping.m_MappingType == XMPieWSAPI.EFieldMappingTypes.eConstant;
								}
						%>
								<tr>
									<td>
										<div name="iconV" class="ImportSubscriberSuccessDiv Hid" style="height:22px;">&nbsp;</div>
									</td>
									<td>
										<span name="PlanFieldName"><%=curField.m_Name%></span>
									</td>
									<td>
										<select class="ddlRecTableEdit">
											<option>--- Unmatched ---</option>
											<option value="Static" <%= isStaticValue ? "selected=\"selected\"" : "" %>>--- Replace with Static value ---</option>
											<%  string selDSFieldName = "";
												foreach (XMPieWSAPI.XMPTblColumn curDSField in ViewBag.DsFieldNames){
												bool isSelected = ((curMapping != null && curDSField.m_ColumnName.ToLower() == curMapping.m_MappingValue.ToLower())		// A Mapping is set to this plan Field (select the DS field)
																	|| (curMapping == null && curDSField.m_ColumnName.ToLower() == curField.m_Name.ToLower()));			// A mapping is not set to this plan Field - try auto match by name
												if (isSelected)
													selDSFieldName = curDSField.m_ColumnName;
											%>
												<option <%=isSelected ? "selected=\"selected\"" :"" %> ><%=curDSField.m_ColumnName%></option>
											<%} %>
										</select>
										<div name="contStaticValue" class="tbxRecTableEdit <%= isStaticValue ? "" : "Hid" %>">
											Value: <input name="tbxStaticValue" style="width:150px" value="<%= isStaticValue ? curMapping.m_MappingValue : "" %>" />
										</div>
									</td>
									<td style="width:100%;">
                                         <span name="lblSample">
                                            <% string firstRecipientField = "";
                                               if (FirstRecipientFieldsDict != null && FirstRecipientFieldsDict.ContainsKey(selDSFieldName))
                                               {
												   firstRecipientField = FirstRecipientFieldsDict[selDSFieldName].Trim();
                                                   //cut the text if it is too long (more than 200 characters)
                                                   if (firstRecipientField.Length > 200)
                                                       firstRecipientField = firstRecipientField.Substring(0, 200) + "...";
                                               } 
                                            %>
                                            <%= firstRecipientField %>
                                         </span>
									</td>
								</tr>
						<%}} %>

					</tbody>
				</table>
			</div>
			<%---------------------------------------------------------------------------------%>





		</div> <%-- contRecTblUpdate --%>
    </div>
	<%--------------------------------------- Upload ---------------------------------------%>
	
	<input id="hidData" runat="server" value="" type="hidden" />

<script type="text/javascript" language="javascript" src="../Scripts/UserControlsJS/RecipientTablesUpdate.min.js?BuildNum=<!-- #include virtual='/XmpieDashboard/BuildNumber.txt' -->"></script>
<script type="text/javascript" language="javascript" src="../Scripts/jQuery/Plugins/select2.js?BuildNum=<!-- #include virtual='/XmpieDashboard/BuildNumber.txt' -->"></script>

<script language="javascript" type="text/javascript">

	var msgErrorMatchEdit = "All fields must be matching to the Plan’s Recipient schema";
	var IsOnEdit = '<%= IsOnEdit%>' == 'True';
	var DataSourceID = '<%=DataSourceID%>';
	var PlanID = '<%=PlanID%>';
	var select2PH = "Type in the table’s name";

	$(document).ready(function () {

		$.$("ddlDsTables").select2({ placeholder: select2PH, allowClear: true });

		$("body").css("overflow", "auto"); //Return Scroll

		//Add Rec Table ddl:
		$("#contRecTblAddTable").find('select').change(OnDdlAddTableChange);

		//Edit Match ddl:
		$("#contRecTblEditTable").find('select').change(OnDdlMatchChange).change();
		var CloseAction = '<%=(!string.IsNullOrEmpty(ViewBag.CloseAction) ? ViewBag.CloseAction : "") %>';
		if (CloseAction == "GetRecipientTables") //When closing add table dialog in process, proof, port, etc...
		{
			var selectedRecipientTables = '<%= SelectedRecipientTables %>';
			if (window.opener != null && typeof (window.opener.RecipientTable_AddTables) != "undefined")
				window.opener.RecipientTable_AddTables(selectedRecipientTables);
			window.close();
		}
		else if (CloseAction == "HideRecipientTableNotMatchToPlanMessage") //in case map table dialog is closed after validation table match to plan failed
		{
			window.opener.$("#lblRecipientTableNotMatchToPlanMessage").hide();
			window.close();
		}
		else if (CloseAction != "") {
			window.opener.location.href = window.opener.location.href; //Refresh
			window.close();
		}

		$(".ddlRecTableEdit").change(function () {
			SetFirstRecipientField($(this).closest("tr").find("*[name=lblSample]"), $(this).val());
		});

		$("*[name=tbxStaticValue]").keyup(function () {
			SetFirstRecipientField($(this).closest("tr").find("*[name=lblSample]"), $(this).val());
		});

		//Auto add:
		$("#lnkSelectAllAuto").click(function () {
			$("#contAutoSearchTblSelect").find("input:checkbox").check();
		});

		$("#lnkClearAllAuto").click(function () {
			$("#contAutoSearchTblSelect").find("input:checkbox").check("off");
		});

	});


	function OnEnterNewValueSelect2(value, srcElm) {
		if (value == "")
			return;

		srcElm.close();
		srcElm.selection.find("span").html(value).closest("a").removeClass("select2-default");
		srcElm.select.data("FreeText", value);

		$("*[name=addRectable]").removeClass("Hid");
	}

	

    function SetFirstRecipientField($lblSample, inFieldName)
    {
		var $tbxStaticValue = $lblSample.closest("tr").find("*[name=tbxStaticValue]");
        if ($tbxStaticValue != null && $tbxStaticValue.is(':visible') && $tbxStaticValue.val().length > 0)
        {
            $lblSample.html($tbxStaticValue.val());
            return;
        }

        if (inFieldName == "--- Unmatched ---") //the first option in the DS fields drop down
        {
            $lblSample.html("");
            return;
        }

        var firstRecipientField = "";
        var url = "/XMPieDashboard/Handlers/AjaxHandler.ashx";
        var postData = {'Method': 'GetFirstRecipientField',  
                        'DataSourceID': DataSourceID,
                        'TableName': '<%= RecipientTableName %>',
                        'FieldName': inFieldName};
        GetAsynchJSON(url, postData,
            function(inData, inTextStatus){GetFirstRecipientField_Succeeded(inData, inTextStatus, $lblSample)}, 
            function(inXMLHttpRequest, inTextStatus, inErrorThrown) {});
    }

    function GetFirstRecipientField_Succeeded(inData, inTextStatus, $lblSample)
    {
        var firstRecipientField = "";
        if (typeof(inData.firstRecipientField) != "undefined")
            firstRecipientField = inData.firstRecipientField;

        //cut the text if it is too long (more than 200 characters)
        if (firstRecipientField.length > 200)
            firstRecipientField = firstRecipientField.substr(0, 200) + "...";

        $lblSample.html($.trim(firstRecipientField));
    }
</script>       
</asp:content>




