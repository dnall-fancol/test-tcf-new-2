<%@ WebHandler Language="C#" Class="UploadFileQQ" %>

using System;
using System.Web;
using XMPieDashboard;
using System.Web.Script.Serialization;
using System.Collections.Generic;


/// <summary>
/// Handle File Upload from Jquery QQ control
/// </summary>

//http://stackoverflow.com/questions/3697758/need-help-debugging-xhr-based-ajax-image-upload-with-asp-net-mvc2

public class UploadFileQQ : IHttpHandler, System.Web.SessionState.IRequiresSessionState
{

	public void ProcessRequest(HttpContext context)
    {
		if (string.IsNullOrEmpty(context.Request["AspSessionId"]) || context.Request.Files.Count <= 0)
		{
			context.Response.Write("Error on file upload");
			return;
		}

		string fileName = "";
		
		try
		{
			HttpPostedFile file = context.Request.Files[0];
			double maxSize = MaxFileSize; // x MB
			if (file.ContentLength > maxSize * 1024 * 1024)
			{
				context.Response.Write(string.Format("Unable to insert image because the selected file exceeds the maximum size of {0} MB", maxSize));
				return;
			}
			
			string tmpFile = file.FileName;
			fileName = tmpFile.Substring(tmpFile.LastIndexOf("\\") + 1);
			string filePathTmp = GetFilePath(context, ref fileName);

			//Save file:
			file.SaveAs(filePathTmp);

			//Save in session:
			System.Web.SessionState.HttpSessionState session = HttpContext.Current.Session;
			string key = "UploadImages";
			List<string> lstFiles = null;
			if (session[key] != null)
				lstFiles = (List<string>)session[key];
			else
				lstFiles = new List<string>();

			lstFiles.Add(fileName);

			session[key] = lstFiles;
		}
		catch (Exception ex)
		{
			string msg = ex.Message;
			context.Response.Write((new JavaScriptSerializer()).Serialize(new { error = msg }));
			return;
		}

		context.Response.Write("ok" + fileName);
		return;

	}

	/// <summary>Return file temp path, with Session ID</summary>
	private string GetFilePath(HttpContext context, ref string fileName)
	{
		//Directory:
		string AspSessionId = context.Request["AspSessionId"];
		string directoryTmp = HttpContext.Current.Request.PhysicalApplicationPath + "TempUpload\\" + AspSessionId;
		if (!System.IO.Directory.Exists(directoryTmp))
			System.IO.Directory.CreateDirectory(directoryTmp);
		
		//File Path:	
		fileName = fileName.Replace("+", "$"); //Escapeing the file name in JS OnInsertImageOk(), + is problematic: http://stackoverflow.com/questions/1453218/is-enabling-double-escaping-dangerous
		string filePathTmp = directoryTmp + "\\" + fileName;

		return filePathTmp;
	}

	/// <summary>Max file size in MB</summary>
	private static double m_MaxFileSize = -1;
	public static double MaxFileSize
	{
		get
		{
			if (m_MaxFileSize < 0)
			{
				double ret = -1;
				string key = "StaticImagesMaxFileSize";
				string confValue = System.Configuration.ConfigurationManager.AppSettings[key];
				if (double.TryParse(confValue, out ret))
					m_MaxFileSize = ret;
				else
					m_MaxFileSize = 2; //Defualt 2 MB
			}
			return m_MaxFileSize;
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