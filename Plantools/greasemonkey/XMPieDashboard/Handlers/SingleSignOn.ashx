<%@ WebHandler Language="C#" Class="SingleSignOn" %>

using System;
using System.Web;

public class SingleSignOn : IHttpHandler, System.Web.SessionState.IRequiresSessionState
{
    public void ProcessRequest(HttpContext context)
    {
        HandleSingleSignOn(context);
    }
 
    public bool IsReusable 
    {
        get 
        {
            return false;
        }
    }

    //http://localhost/XMPieDashboard/Handlers/SingleSignOn.ashx?EncryptedParameters=IqbUd2DZ+uXtVDzlHCu+uASB2fyCJ6Pl4qSeS1a2+hg=&Url=%2fXMPieDashboard%2fAccount%2fAccountList.aspx
    //http://localhost/XMPieDashboard/Handlers/SingleSignOn.ashx?EncryptedParameters=IqbUd2DZ+uXtVDzlHCu+uASB2fyCJ6Pl4qSeS1a2+hg=&Url=%2fXMPieDashboard%2fDocument%2fDocumentProcessINDD.aspx%3fAccountID%3d1%26AccountName%3dayelet%26CampaignID%3d4%26CampaignName%3dEDU_Verification%26DocumentID%3d8%26DocumentName%3dEDU_Verification.indd
    //http://localhost/XMPieDashboard/Handlers/SingleSignOn.ashx?EncryptedParameters=IqbUd2DZ+uVFJYfdzLKsrNC2yHquCDVrEKNimpfTP7suo2UJcpbM1w==&Url=%2fXMPieDashboard%2fDocument%2fDocumentProcessINDD.aspx%3fAccountID%3d1%26AccountName%3dayelet%26CampaignID%3d4%26CampaignName%3dEDU_Verification%26DocumentID%3d8%26DocumentName%3dEDU_Verification.indd
    //Username=Ayelet&Passowrd=Ayelet : IqbUd2DZ+uXtVDzlHCu+uASB2fyCJ6Pl4qSeS1a2+hg=
    //Username=XMPie\\Ayelet&Passowrd=Ayelet : IqbUd2DZ+uVFJYfdzLKsrNC2yHquCDVrEKNimpfTP7suo2UJcpbM1w==
    public static void HandleSingleSignOn(System.Web.HttpContext context)
    {
        context.Response.RedirectLocation = "Login.aspx";
        context.Response.AppendHeader("Refresh", "600; URL=/XMPieDashboard/Login.aspx");
        context.Response.Cache.SetExpires(DateTime.UtcNow.AddMinutes(-1));
        context.Response.Cache.SetNoStore();

        string customerName = "";
        string userName = "";
        string password = "";
        string url = "";

        try
        {
			if (!string.IsNullOrEmpty(context.Request["dwusername"]) && !string.IsNullOrEmpty(context.Request["dwpassword"])) //SingleSignOn from Dreamweaver - Not Encrypted
			{
				//DW Example: http://localhost/XMPieDashboard/Handlers/SingleSignOn.ashx?method=emails&dwusername=Rafaelm&dwpassword=12345&accountname=Raf4&campaignname=EDU_203			
				userName = context.Request["dwusername"];
				password = context.Request["dwpassword"];
				if (context.Request["method"] == "emails")
				{
					string relativeUrl = "/EmailMarketing/EmailMarketingList.aspx";
					url = "http://" + context.Request.Url.Host + "/XmpieDashboard" + relativeUrl;
				}
			}
			else //SingleSignOn not from Dreamweaver - Encrypted
			{
				XMPCryptoUtil.CryptoUtil cryptoUtil = new XMPCryptoUtil.CryptoUtil();

				string decryptedCredentials = cryptoUtil.Decrypt(HttpUtility.UrlDecode(context.Request["EncryptedParameters"]));
				int userNameIndex = decryptedCredentials.IndexOf("Username=");
				int passwordIndex = decryptedCredentials.IndexOf("Password=");
				string customerAndUserName = HttpUtility.UrlDecode(decryptedCredentials.Substring(userNameIndex + 9, passwordIndex - userNameIndex - 10));
				customerName = customerAndUserName.IndexOf("\\") > -1 ? customerAndUserName.Substring(0, customerAndUserName.IndexOf("\\")) : "";
				userName = customerAndUserName.IndexOf("\\") > -1 ? customerAndUserName.Substring(customerAndUserName.IndexOf("\\") + 1) : customerAndUserName;
				password = HttpUtility.UrlDecode(decryptedCredentials.Substring(passwordIndex + 9));
				url = HttpUtility.UrlDecode(context.Request["Url"].ToString());
			}
        }
        catch (Exception ex)
        {
            HandleLoginFailure(context);
            return;
        }

        string userID = null;
        try
        {
            userID = XMPieDashboard.User.GetUserID(customerName, userName, password);
        }
		catch (Exception ex)
        {
           HandleLoginFailure(context); 
        }

        try
        {
            if (String.IsNullOrEmpty(userID) || Convert.ToInt32(userID) <= 0)	// login failed
            {
                HandleLoginFailure(context);
            }
            else	// login succeeded
            {
                bool isAdmin = XMPieDashboard.User.IsAdmin(userID, customerName, userName, password);
                HandleLogin(context, customerName, userName, password, userID, isAdmin, url);
            }
        }
		catch (Exception ex)
        {
            //HandleLoginFailure(context);
        }
    }

    private static void HandleLogin(System.Web.HttpContext context,
        string inCustomerName, 
        string inUserName, 
        string inPassword, 
        string inUserID, 
        bool inIsAdmin, 
        string inUrl)
    {
        context.Session["CustomerName"] = inCustomerName;
        context.Session["UserName"] = inUserName;
        context.Session["UserPassword"] = inPassword;
        context.Session["UserID"] = inUserID;
        context.Session["IsAdmin"] = inIsAdmin;
        System.Web.Security.FormsAuthentication.SetAuthCookie(inUserName, true);
        System.Web.Security.FormsAuthentication.RedirectFromLoginPage(inUserName, false);
        try
        {

			//Add Account & Campaign information if needed (DW):
			if (!string.IsNullOrEmpty(context.Request["accountname"]) && !string.IsNullOrEmpty(context.Request["campaignname"]))
			{
				string accountName = context.Request["accountname"];
				string campaignName = context.Request["campaignname"];
				string accountId = XMPieWeb.Account.GetID(accountName);
				string campaignId = XMPieWeb.Campaign.GetID(accountId, campaignName);
				
				inUrl += "?AccountID=" + accountId;
				inUrl += "&AccountName=" + accountName;
				inUrl += "&CampaignID=" + campaignId;
				inUrl += "&CampaignName=" + campaignName;
			}
	
	
			context.Response.Redirect(inUrl, true);
        }
        catch (System.Threading.ThreadAbortException)
        {
        }
    }

    private static void HandleLoginFailure(System.Web.HttpContext context)
    {
        try
        {
            context.Response.Redirect("/XMPieDashboard/Login.aspx", true);
        }
        catch (System.Threading.ThreadAbortException)
        {
        }
    }
}