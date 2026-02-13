<%@CodePage = 65001 %>
<%

option explicit
'on error resume next
Response.Expires = -1 ' Not always relevent, but is a good default

'sample call
'http://localhost/XMPieWSAPI/ASPBridge/InteractiveCampaign/InsertADORsValuesForRecipient.asp?Username=xmpie\xmp&Password=xmp&inAccountName=&inCampaignName=&inICPName=ThankU&inADORNames=FIRST_NAME&inADORValues=MyName&inRecipientID=1

dim wsBody

wsBody = _
"<?xml version=""1.0"" encoding=""utf-8""?>" & _
"<soap:Envelope xmlns:xsi=""http://www.w3.org/2001/XMLSchema-instance"" xmlns:xsd=""http://www.w3.org/2001/XMLSchema"" xmlns:soap=""http://schemas.xmlsoap.org/soap/envelope/"">" & _
"	<soap:Header>" & _
"		<XMPUser xmlns=""XMPieWSAPI"">" & _
"			<Username>" & Request("Username") & "</Username>" & _
"			<Password>" & Request("Password") & "</Password>" & _
"		</XMPUser>" & _
"	</soap:Header>" & _
"	<soap:Body>" & _
"		<InsertADORsValuesForRecipient xmlns=""XMPieWSAPI"">" & _
"			<inAccountName>" & Request("inAccountName") & "</inAccountName>" & _
"			<inCampaignName>" & Request("inCampaignName") & "</inCampaignName>" & _
"			<inICPName>" & Request("inICPName") & "</inICPName>" & _
"			<inADORNames>"

dim i
for i = 1 to Request("inADORNames").Count
    wsBody = wsBody & _
"				<string>" & Request("inADORNames")(i) & "</string>"
next

wsBody = wsBody & _
"			</inADORNames>" & _
"			<inADORValues>"

for i = 1 to Request("inADORValues").Count
    wsBody = wsBody & _
"				<string>" & Request("inADORValues")(i) & "</string>"
next

wsBody = wsBody & _
"			</inADORValues>"

if Request("inRecipientID").Count > 0 then
    wsBody = wsBody & _
"			<inRecipientID>" & Request("inRecipientID") & "</inRecipientID>"
end if

wsBody = wsBody & _
"		</InsertADORsValuesForRecipient>" & _
"	</soap:Body>" & _
"</soap:Envelope>"

dim objXMLHTTP
set objXMLHTTP = Server.CreateObject("WinHTTP.WinHTTPRequest.5.1")

objXMLHTTP.Open "POST", "http://localhost/XMPieWSAPI/InteractiveCampaign.asmx", false

objXMLHTTP.setRequestHeader "Host", "localhost"
objXMLHTTP.setRequestHeader "Content-Type", "text/xml; charset=utf-8"
objXMLHTTP.setRequestHeader "Content-Length", Len(wsBody)
objXMLHTTP.setRequestHeader "SOAPAction", "XMPieWSAPI/InsertADORsValuesForRecipient"

objXMLHTTP.send wsBody

Response.ContentType = "text/xml"
Response.Write objXMLHTTP.responsetext
Response.End

%>
