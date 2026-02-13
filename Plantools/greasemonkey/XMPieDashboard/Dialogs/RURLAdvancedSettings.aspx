<%@ page language="C#" masterpagefile="~/DashboardNoHeaderMaster.master" autoeventwireup="true" inherits="General_RURLAdvancedSettings, App_Web_rurladvancedsettings.aspx.c5a128b7" stylesheettheme="default" %>

<asp:Content ID="Content1" ContentPlaceHolderID="MainContentPlaceHolder" Runat="Server">
<div id="pnlMain" style="width:100%;height:100%;overflow:auto;">
    <div id="pnlContent" style="height:220px;">
        <div style="padding:10px;">
            <span class="black-form-prompt">Handling duplicate Recipient Key values</span>
            <a class="HelpButton" target="_blank" href="<%=XMPieDashboard.OnlineHelp.Instance.GetHelpFilePathBySectionID("020")%>"></a>
        </div>
        <div style="padding-left:30px; padding-top:5px;">
            <div>
                <div style="width:140px; float:left;" class="form-prompt"><span>Add numeric suffix:</span></div>
                <div style="float:left;">
                <select id="ddlNumericSuffix" class="blackformtext">
                    <option value="3" selected="selected">3</option>
                    <option value="4">4</option>
                    <option value="5">5</option>
                    <option value="6">6</option>
                </select>
                </div>
                <span style="padding-left:5px;" class="formtext">digits</span>
            </div>
            <div style="padding-top:10px; clear:both;">
                <div style="width:140px; float:left;" class="form-prompt"><span>Suffix separator:</span></div>
                <div style="float:left;">
                <select id="ddlSuffixSeparator" class="blackformtext">
                    <option value="">No Separator</option>
                    <option value=".">.  (Period)</option>
                    <option value="-">-  (Dash)</option>
                    <option value="_">_  (Underscore)</option>
                </select>
                </div>
            </div>
        </div>
        <div style="padding-top:20px; padding-left:10px; clear:both;">
            <span class="black-form-prompt">Modifying the Plan INSERT Expression</span>
            <a class="HelpButton" target="_blank" href="<%=XMPieDashboard.OnlineHelp.Instance.GetHelpFilePathBySectionID("021")%>"></a>
        </div>
        <input type="hidden" id="hfEmptyInsertExpression" value="<%= InsertExpressionEmpty %>" />
        <div style="padding-left:30px; padding-top:5px; clear:both;" class="formtext">
            <div><input type="radio" id="rbModifiyInsertExpression" checked="checked" name="insertExpression" value="1" />Modify the INSERT expression to match the Recipient Key Format</div>
            <div>
                <input type="radio" id="rbKeepInsertExpression" name="insertExpression" value="0" />Keep the existing INSERT expression
                <a id="aViewInsertExpression" href="javascript:void(0);" class="WebWizardLink" style="padding-left:5px;">View</a>                  
            </div>
            <iframe id="iframeDownloadInsertExpression" width="0" height="0" frameborder="0"></iframe>
        </div>
    </div>
    <div id="pnlButtons" class="WebWizardButtonsDiv">
        <input type="button" id="btnSave" value="Save" style="height:21px;" class="WizardBlueButton" onmouseover="changeButton(this, 'WizardBlueButtonOver')" onmouseout="changeButton(this, 'WizardBlueButton')" />
        <input type="button" id="btnCancel" value="Cancel" style="height:21px; margin-left:10px;" class="WizardButton CloseRURLAdvancedSettings" onmouseover="changeButton(this, 'WizardButtonOver')" onmouseout="changeButton(this, 'WizardButton')"/>
    </div>
</div>

<script type="text/javascript" language="javascript" src="../Scripts/PagesJS/RURLAdvancedSettings.min.js?BuildNum=<!-- #include virtual='/XmpieDashboard/BuildNumber.txt' -->"></script>

<script type="text/javascript">
$(document).ready(function()
{ 
    RURLAdvancedSettings_InitControls();
    RURLAdvancedSettings_InitEvents(<%= PlanID %>);
});
</script>
</asp:Content>

