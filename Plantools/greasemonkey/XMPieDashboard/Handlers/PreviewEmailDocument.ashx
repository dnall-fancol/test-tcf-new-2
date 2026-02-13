<%@ WebHandler Language="C#" Class="PreviewEmailDocument" %>

using System;
using System.Web;
using XMPieDashboard;

public class PreviewEmailDocument : IHttpHandler, System.Web.SessionState.IReadOnlySessionState
{   
    public void ProcessRequest (HttpContext context) 
    {
        string accountName = "";
        string campaignName = "";
        string portName = "";
        bool previewDocumentID = false;
        string documentID = "";
        int recipientNumber = 0;
        bool isHtmlDocument = true;
        GetProperties(context, out accountName, out campaignName, out portName, out previewDocumentID, out documentID, out recipientNumber, out isHtmlDocument);

        string documentContent = "";
        
        //when preview document id is false, save the document content in the session
        if (!previewDocumentID)
        {
            if (context.Session[Consts.scSessionKeyDocumentContent + context.Session.SessionID] != null)
            {
                documentContent = context.Session[Consts.scSessionKeyDocumentContent + context.Session.SessionID].ToString();

                //clear the session
                context.Session[Consts.scSessionKeyDocumentContent + context.Session.SessionID] = null;
                context.Session.Remove(Consts.scSessionKeyDocumentContent + context.Session.SessionID);
            }
        }

        string recipientID = "";
        string documentBody = "";
        string errorMessage = "";
        bool getRecipientIdResult = false;
        bool previewResult = false;

        try
        {
            //get recipient ID from recipient number
            string[] recipientIDs = XMPieWeb.Port.GetRecipientIDsForRange(accountName, campaignName, portName, recipientNumber, recipientNumber, true, false, null);
            if (recipientIDs != null && recipientIDs.Length > 0)
                recipientID = recipientIDs[0];
            getRecipientIdResult = true;
        }
        catch 
        {
            errorMessage = "The Port failed to retrieve recipient data.\nTo fix the issue, see the Port’s error message in uProduce Job Center.\nAlternatively, connect to a different Port.";
            getRecipientIdResult = false;
        }

        string htmlContent = "";

        if (!getRecipientIdResult)
        {
            context.Response.Clear();
            context.Response.ContentType = "text/html";
            context.Response.Write(ConvertTextToHtml(errorMessage));
            return;
        }

        try
        {
            if (previewDocumentID)
            {
                previewResult = XMPieWeb.Document.PreviewEmailDocumentId(accountName, campaignName, portName, documentID, isHtmlDocument,
                    recipientID, out documentBody, out errorMessage);
            }
            else
            {
                previewResult = XMPieWeb.Document.PreviewEmailDocument(accountName, campaignName, portName, documentContent, isHtmlDocument,
                    recipientID, out documentBody, out errorMessage);
            }
        }
        catch
        {
            previewResult = false;
        }

        if (previewResult)
        {
            if (isHtmlDocument)
            {
                htmlContent = documentBody;
            }
            else
            {
                htmlContent = ConvertTextToHtml(documentBody);
            }
        }
        else
        {
            htmlContent = ConvertTextToHtml("Failed to preview email document. error message: " + errorMessage);
        }

        context.Response.Clear();
        context.Response.ContentType = "text/html";
        context.Response.Write(htmlContent);
    }

    private string ConvertTextToHtml(string inText)
    {
        string html = System.Web.HttpUtility.HtmlEncode(inText);
        html = html.Replace("\n", "<br />");
        html = html.Replace("\r", "");
        html = "<!DOCTYPE html PUBLIC '-//W3C//DTD XHTML 1.0 Transitional//EN' 'http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd'><html><body>" + html + "</body></html>";
        return html;
    }

    private void GetProperties(HttpContext context,
        out string outAccountName,
        out string outCampaignName,
        out string outPortName,
        out bool outPreviewDocumentID,
        out string outDocumentID,
        out int outRecipientNumber,
        out bool outIsHtmlDocument)
    {
        outAccountName = "";
        outCampaignName = "";
        outPortName = "";
        outPreviewDocumentID = false;
        outDocumentID = "";
        outRecipientNumber = 0;
        outIsHtmlDocument = true;

        if (context.Request["AccountName"] != null)
            outAccountName = context.Request["AccountName"].ToString();

        if (context.Request["CampaignName"] != null)
            outCampaignName = context.Request["CampaignName"].ToString();

        if (context.Request["PortName"] != null)
            outPortName = context.Request["PortName"].ToString();

        //when this propety is true, preview the content that in the document id (in case it is no
        if (context.Request["PreviewDocumentID"] != null)
            outPreviewDocumentID = context.Request["PreviewDocumentID"].ToString() == "1";

        if (context.Request["DocumentID"] != null)
            outDocumentID = context.Request["DocumentID"].ToString();

        if (context.Request["RecipientNumber"] != null)
            Int32.TryParse(context.Request["RecipientNumber"].ToString(), out outRecipientNumber);

        if (context.Request["IsHTMLDocument"] != null)
            outIsHtmlDocument = context.Request["IsHTMLDocument"].ToString() == "1";
    }
 
    public bool IsReusable 
    {
        get 
        {
            return false;
        }
    }

}