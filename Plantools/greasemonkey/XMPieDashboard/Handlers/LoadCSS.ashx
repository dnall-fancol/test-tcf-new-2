<%@ WebHandler Language="C#" Class="LoadCSS" %>

using System;
using System.Web;
using XMPieDashboard;

/// <summary>
/// Returns several (or one) css files with compression if available
/// </summary>

public class LoadCSS : IHttpHandler
{
    public void ProcessRequest(HttpContext context)
    {
        context.Response.ContentType = "text/css";
        context.Response.Cache.SetCacheability(HttpCacheability.Public);
        context.Response.Cache.SetExpires(DateTime.Now.AddMonths(2));
        context.Response.Cache.SetValidUntilExpires(true);
        
        // Get compressed stream if possible
        System.IO.Stream outputStream = Utils.GetOutputStream(context);

        using (System.IO.StreamWriter outputWriter = new System.IO.StreamWriter(outputStream))
        {
            System.Text.StringBuilder sb = new System.Text.StringBuilder();
            foreach (string parameter in context.Request["Css"].Split(new char[] { ',' }))
            {
                sb.AppendLine(System.IO.File.ReadAllText(context.Server.MapPath("~/Styles/" + parameter + ".css")));
            }
            outputWriter.WriteLine(sb.ToString());
        }
        context.Response.End();
    }

    public bool IsReusable
    {
        get
        {
            return false;
        }
    }

}