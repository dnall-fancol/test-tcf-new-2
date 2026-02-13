<%@ WebHandler Language="C#" Class="LoadScripts" %>

using System;
using System.Web;
using XMPieDashboard;

/// <summary>
/// Returns several (or one) javascripts files with compression if available
/// </summary>

public class LoadScripts : IHttpHandler
{
    public void ProcessRequest(HttpContext context)
    {
        context.Response.ContentType = "application/x-javascript";
        context.Response.Cache.SetCacheability(HttpCacheability.Public);
        context.Response.Cache.SetExpires(DateTime.Now.AddMonths(2));
        context.Response.Cache.SetValidUntilExpires(true);

        // Get compressed stream if possible
        System.IO.Stream outputStream = Utils.GetOutputStream(context);

        using (System.IO.StreamWriter outputWriter = new System.IO.StreamWriter(outputStream))
        {
            System.Text.StringBuilder sb = new System.Text.StringBuilder();
            foreach (string parameter in context.Request["Scripts"].Split(new char[] { ',' }))
            {
                sb.AppendLine(System.IO.File.ReadAllText(context.Server.MapPath("~/Scripts/" + parameter + ".js")));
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