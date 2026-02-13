<%@ WebHandler Language="C#" Class="AjaxHandler" %>

using System;
using System.Web;
using XMPieDashboard;

public class AjaxHandler : IHttpHandler, System.Web.SessionState.IReadOnlySessionState
{
    public void ProcessRequest(HttpContext inContext)
    {
        if (inContext.Session["UserID"] == null)
        {
            inContext.Response.ContentType = "application/json";
            inContext.Response.Clear();
            string jsonResult = String.Format("{{\"result\":\"false\", \"reason\":\"session timeout\"}}");
            inContext.Response.Write(jsonResult);
            return;
        }
        
        switch (inContext.Request["Method"])
        {
			case "GetCompatibleTables": AjaxWrapper.GetCompatibleTables(inContext); break;
			case "GetCompatibleTables_IsReadyForWeb": AjaxWrapper.GetCompatibleTables(inContext, true); break;
            case "GetCompatibleTablesForHosting": AjaxWrapper.GetCompatibleTablesForHosting(inContext); break;
            case "GetProgress": AjaxWrapper.GetProgress(inContext); break;
            case "ControlLoader": AjaxWrapper.ControlLoader(inContext); break;
            case "GetDataSourceType": AjaxWrapper.GetDataSourceType(inContext); break;
            case "ValidateFriendlyURL": AjaxWrapper.ValidateFriendlyURL(inContext); break;
            case "IsResourceLockedByAnotherUser": AjaxWrapper.IsResourceLockedByAnotherUser(inContext); break;
            case "ValidateFieldsInRecipientKeyFormat": AjaxWrapper.ValidateFieldsInRecipientKeyFormat(inContext); break;
            case "GetRecipientsCount": AjaxWrapper.GetRecipientsCount(inContext); break;
            case "GetRecipientsCountForPort": AjaxWrapper.GetRecipientsCountForPort(inContext); break;
            case "IsCampaignNameExist": AjaxWrapper.IsCampaignNameExist(inContext); break;
            case "IsDataSourceNameExist": AjaxWrapper.IsDataSourceNameExist(inContext); break;
            case "IsDocumentNameExist": AjaxWrapper.IsDocumentNameExist(inContext); break;
            case "GetRURLWizardServerName": AjaxWrapper.GetRURLWizardServerName(inContext); break;
            case "GetCreditStatus": AjaxWrapper.GetCreditStatus(inContext); break;
            case "ReactivateLicense": AjaxWrapper.ReactivateLicense(inContext); break;
            case "ValidateAddRURLUsage": AjaxWrapper.ValidateAddRURLUsage(inContext); break;
            case "IsHostedDataSourceUsedByPort": AjaxWrapper.IsHostedDataSourceUsedByPort(inContext); break;
            case "GetCreditStoreURL": AjaxWrapper.GetCreditStoreURL(inContext); break;
            case "ValidateCampaignHasPlan": AjaxWrapper.ValidateCampaignHasPlan(inContext); break;
            case "IsAccountHasPorts": AjaxWrapper.IsAccountHasPorts(inContext); break;
			case "IsCampaignHasPorts": AjaxWrapper.IsCampaignHasPorts(inContext); break;
			case "GetCreateFromCPKGResult": AjaxWrapper.GetCreateFromCPKGResult(inContext); break;
            case "IsFileBasedDataSource": AjaxWrapper.IsFileBasedDataSource(inContext); break;
            case "IsLocalDataSource": AjaxWrapper.IsLocalDataSource(inContext); break;
            case "IsLocalDataSourceAdaptedForWeb": AjaxWrapper.IsLocalDataSourceAdaptedForWeb(inContext); break;
            case "GetRecipientTables": AjaxWrapper.GetRecipientTables(inContext); break;
            case "GetRecipientTablesReadyForWeb": AjaxWrapper.GetRecipientTablesReadyForWeb(inContext); break;
			case "GetFirstRecipientField": AjaxWrapper.GetFirstRecipientField(inContext); break;
			case "IsRecipientTableMatchPlan": AjaxWrapper.IsRecipientTableMatchPlan(inContext); break;
            case "GetWebDocumentsDropDownValues": AjaxWrapper.GetWebDocumentsDropDownValues(inContext); break;
            case "GetDocumentContentTypeAndStorageType": AjaxWrapper.GetDocumentContentTypeAndStorageType(inContext); break;
            case "GetDocumentCheckedOutUser": AjaxWrapper.GetDocumentCheckedOutUser(inContext); break;
            case "CheckOutDocument": AjaxWrapper.CheckOutDocument(inContext); break;
            case "SaveOnlineEditorDocumentContentInSession": AjaxWrapper.SaveOnlineEditorDocumentContentInSession(inContext); break;
            case "GetURLDocumentInfo": AjaxWrapper.GetURLDocumentInfo(inContext); break;
            case "GetRecipientIDForRecipientNumber": AjaxWrapper.GetRecipientIDForRecipientNumber(inContext); break;
            default: break;
        }
    }

    public bool IsReusable
    {
        get
        {
            return false;
        }
    }
}