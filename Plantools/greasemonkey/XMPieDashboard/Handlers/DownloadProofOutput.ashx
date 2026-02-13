<%@ WebHandler Language="C#" Class="DownloadProofOutput" %>

using System;
using System.Web;

public class DownloadProofOutput : IHttpHandler, System.Web.SessionState.IRequiresSessionState
{
    public void ProcessRequest (HttpContext context) 
    {
        string jobID = "";
        int fileIndex = 0;
        
        if (!String.IsNullOrEmpty(context.Request["JobID"]))
            jobID = context.Request["JobID"].ToString();
        
        if (!String.IsNullOrEmpty(context.Request["FileIndex"]))
            Int32.TryParse(context.Request["FileIndex"], out fileIndex);

        XMPieWSAPI.OutputResult[] outputResultsArray = XMPieDashboard.Job.GetOutputFiles(jobID);
        string outputFileFullPath = outputResultsArray[fileIndex].m_FilePath;
        DownloadProofFile(context, jobID, outputFileFullPath, fileIndex, true);
    }

    private void DownloadProofFile(HttpContext context, string inJobID, string inOutputFileFullPath, int inFileIndex, bool inIsInline)
    {
        string outputFileName = XMPieDashboard.Utils.GetFileNameFromFullPath(inOutputFileFullPath);
        string outputPath = XMPieDashboard.Utils.GetFilePathFromFullPath(inOutputFileFullPath);

        string macTypeHex = "";
        string macCreatorHex = "";
        string mimeType = "";

        XMPieDashboard.Job job = XMPieDashboard.Job.Get(inJobID);
        if (job != null)
        {
            switch (job.OutputType)
            {
                case XMPieDashboard.Output.scOutputTypeHtml:
                    mimeType = "text/html";
                    break;

                case XMPieDashboard.Output.scOutputTypeSms:
                case XMPieDashboard.Output.scOutputTypeTxt:
                    mimeType = "text/plain";
                    break;

                case XMPieDashboard.Output.scOutputTypeJpg:
                    mimeType = "image/jpeg";
                    break;

                case XMPieDashboard.Output.scOutputTypePdf:
                    mimeType = "application/pdf";
                    break;

                default:
                    mimeType = "application/pdf";
                    break;
            }
            
            XMPieWSAPIFileIOComponent.Downloadable.Job jobDownloader = new XMPieWSAPIFileIOComponent.Downloadable.Job(XMPieDashboard.WSFileIOComponentUtils.GetUproduceInformation());
            XMPieDashboard.WSFileIOComponentUtils.DownloadStreamChunks(context.Response, jobDownloader, inJobID, inFileIndex, outputFileName, mimeType, macTypeHex, macCreatorHex, inIsInline);
        }
    }
 
    public bool IsReusable 
    {
        get {
            return false;
        }
    }

}