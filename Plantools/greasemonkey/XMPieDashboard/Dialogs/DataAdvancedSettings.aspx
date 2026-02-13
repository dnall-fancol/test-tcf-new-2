<%@ page language="C#" masterpagefile="~/DashboardNoHeaderMaster.master" autoeventwireup="true" inherits="General_DataAdvancedSettings, App_Web_dataadvancedsettings.aspx.c5a128b7" stylesheettheme="Default" %>

<asp:Content ID="Content1" ContentPlaceHolderID="MainContentPlaceHolder" Runat="Server">
<div style="width:100%;height:100%;overflow:auto;">
    <div id="DataAdvancedSettingsContentDiv">
        <div id="pnlContent" style="height:210px; overflow:auto;">
            <div style="padding:10px;">
                <span class="black-form-prompt">Recipient Tables to adapt for Web use:</span>
                <a class="HelpButton" target="_blank" href="<%=XMPieDashboard.OnlineHelp.Instance.GetHelpFilePathBySectionID("011")%>"></a>
            </div>
            <div style="padding-top:5px; padding-left:30px;">
                <div>
                    <a id="aSelectAll" href="javascript:void(0);" class="WebWizardLink SelectionLink">Select All</a>
                    <a id="aUnSelectAll" href="javascript:void(0);" class="WebWizardLink SelectionLink" style="padding-left:5px;">Unselect</a>
                </div>
                <div style="padding-top:5px;">
		            <table id="tblRecipientTables" class="WebWizardTable" cellspacing="1" cellpadding="2" border="1" rules="all">
		            </table>
                </div>
                <div id="pnlOneTable" class="blackformtext" style="padding-top:10px; display:none;">
                    No configuration required: this Data Source contain only one table. 
                </div>
            </div>
            <div id="BillingNoteDiv" runat="server" visible="false" style="padding-left:10px; padding-top:20px;" class="blackformtext">
                <b>Note: </b>Billing is based on the number of recipients hosted on uProduce.<br />
                Select only Recipient Tables that will be used in this Campaign. 
                <a href="<%=XMPieDashboard.OnlineHelp.Instance.GetHelpFilePathBySectionID("023")%>" class="HelpItemLink WebWizardLink">Read more...</a>
            </div>
        </div> 
        <div id="pnlButtons" class="WebWizardButtonsDiv">
            <input type="button" id="btnSave" value="Save" style="height:21px;" class="WizardBlueButton" onmouseover="changeButton(this, 'WizardBlueButtonOver')" onmouseout="changeButton(this, 'WizardBlueButton')" />
            <input type="button" id="btnCancel" value="Cancel" style="height:21px; margin-left:10px;" class="WizardButton CloseDataAdvancedSettings" onmouseover="changeButton(this, 'WizardButtonOver')" onmouseout="changeButton(this, 'WizardButton')"/>
        </div>
    </div>
</div>

<script type="text/javascript" language="javascript" src="../Scripts/PagesJS/DataAdvancedSettings.min.js?BuildNum=<!-- #include virtual='/XmpieDashboard/BuildNumber.txt' -->"></script>
</asp:Content>



