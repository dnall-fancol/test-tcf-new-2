<%@ WebHandler Language="C#" Class="DownloadResource" %>

using System;
using System.Web;
using ASPXBridge;

public class DownloadResource : IHttpHandler, System.Web.SessionState.IReadOnlySessionState
{
    public void ProcessRequest(HttpContext inContext)
    {
        string encryptedParamsQueryStr = "EncryptedParameters";
        string jobIDQueryStr = "JobID";
        string documentIDQueryStr = "DocumentID";
        string resourceIDQueryStr = "ResourceID";
        string isInlineQueryStr = "IsInline";
        string enocodedAmp = "amp;";

        //fix problem when ampersand is encoded to &amp; so the query string name start with amp;
        foreach (string queryStr in inContext.Request.QueryString.AllKeys)
        {
            if (queryStr == encryptedParamsQueryStr || queryStr == enocodedAmp + encryptedParamsQueryStr)
                encryptedParamsQueryStr = queryStr;
            else if (queryStr == jobIDQueryStr || queryStr == enocodedAmp + jobIDQueryStr)
                jobIDQueryStr = queryStr;
            else if (queryStr == documentIDQueryStr || queryStr == enocodedAmp + documentIDQueryStr)
                documentIDQueryStr = queryStr;
            else if (queryStr == resourceIDQueryStr || queryStr == enocodedAmp + resourceIDQueryStr)
                resourceIDQueryStr = queryStr;
            else if (queryStr == isInlineQueryStr || queryStr == enocodedAmp + isInlineQueryStr)
                isInlineQueryStr = queryStr;
        }

        int jobID = 0;
        int documentID = 0;
        Int32.TryParse(inContext.Request[jobIDQueryStr], out jobID);
        Int32.TryParse(inContext.Request[documentIDQueryStr], out documentID);

        //EncryptedParameters: DocumentID=xxx or JobID=xxx
        XMPCryptoUtils.CryptoUtil cryptoUtil = new XMPCryptoUtils.CryptoUtil();
        string decryptedParams = cryptoUtil.Decrypt(HttpUtility.UrlDecode(inContext.Request[encryptedParamsQueryStr]));
        int jobIdIndex = decryptedParams.IndexOf("JobID=");
        int documentIdIndex = decryptedParams.IndexOf("DocumentID=");
        string decryptedJobID = "";
        if (jobIdIndex >= 0)
            decryptedJobID = HttpUtility.UrlDecode(decryptedParams.Substring(jobIdIndex + 6));
        string decryptedDocumentID = "";
        if (documentIdIndex >= 0)
            decryptedDocumentID = HttpUtility.UrlDecode(decryptedParams.Substring(documentIdIndex + 11));

        if ((jobID > 0 && jobID.ToString() != decryptedJobID) ||
            (documentID > 0 && documentID.ToString() != decryptedDocumentID))
        {
            throw new Exception("Encrypted Parameters are not valid.");
        }

        bool isMacClient = false;
        try
        {
            isMacClient = ASPXBridgeUtils.IsMacClient(inContext.Request);
        }
        catch { }

        bool isInline = false;
        if (inContext.Request[isInlineQueryStr] != null)
            bool.TryParse(inContext.Request[isInlineQueryStr], out isInline);

        if (jobID > 0)
        {
            XMPieAPIEngine.JobImpl jobImpl = new XMPieAPIEngine.JobImpl();
            string filePath = jobImpl.GetFolderPath(jobID) + "Resources/" + HttpUtility.UrlDecode(inContext.Request[resourceIDQueryStr]);

            try
            {
                ASPXBridge.ASPXBridgeUtils.DownloadBinary(
                    inContext.Response,
                    filePath,
                    null,
                    isInline,
                    isMacClient,
                    null,
                    null);
            }
            catch { }
        }
        else if (documentID > 0)
        {
            XMPieAPIEngine.DocumentImpl docImpl = new XMPieAPIEngine.DocumentImpl();
            string filePath = docImpl.GetFolderPath(documentID) + HttpUtility.UrlDecode(inContext.Request[resourceIDQueryStr]);

            try
            {
                ASPXBridge.ASPXBridgeUtils.DownloadBinary(
                    inContext.Response,
                    filePath,
                    null,
                    isInline,
                    isMacClient,
                    null,
                    null);
            }
            catch { }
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
    
