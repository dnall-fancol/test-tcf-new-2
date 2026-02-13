<%@ control language="C#" autoeventwireup="true" inherits="EmailMarketing_EmailSpamNote, App_Web_emailspamnote.ascx.9a67a2de" %>

<style type="text/css">    
    .EmailSpamNote
    {
    	border:3px solid gray;
    	padding:10px;
    	width:300px;
    	white-space:pre-wrap;
    }
</style>

<table class="EmailSpamNote" style="display:none;">
    <tr>
        <td >
            <span class="form-prompt">Subject and Body Span Score</span>
        </td>
    </tr>
    <tr>
        <td>
            <span class="formtext">
                You may use links below to verify the<br />
                email will not be blocked due low subject<br />
                or body SPAM score. It is recommended<br />
                NOT to use phrases such as ‘Free’.
            </span>
        </td>
    </tr>
    <tr>
        <td style="padding-top:15px;">
            <span class="form-prompt">Your email subject:</span>
        </td>
    </tr>
    <tr>
        <td>
            <asp:Label ID="lblEmailSubject" runat="server"></asp:Label>
        </td>
    </tr>
    <tr>
        <td style="padding-top:25px;">
            <a href="javascript:void(0);">www.somelinkOne.com</a><br />
            <a href="javascript:void(0);">www.somelinkTwo.com</a>
        </td>
    </tr>
</table>