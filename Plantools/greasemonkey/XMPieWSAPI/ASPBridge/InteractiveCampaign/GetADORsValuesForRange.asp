<%@CodePage = 65001 %>
<%

option explicit
'on error resume next
Response.Expires = -1 ' Not always relevent, but is a good default

'sample call
'http://localhost/XMPieWSAPI/ASPBridge/InteractiveCampaign/GetADORsValuesForRange.asp?Username=xmpie\xmp&Password=xmp&inAccountName=&inCampaignName=&inICPName=ThankU&inADORNames=FIRST_NAME&inFrom=1&inTo=1&inAsPairs=false&inIncludeTabularAdorsData=false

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
"		<GetADORsValuesForRange xmlns=""XMPieWSAPI"">" & _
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
"			<inFrom>" & Request("inFrom") & "</inFrom>" & _
"			<inTo>" & Request("inTo") & "</inTo>" & _
"			<inAsPairs>" & Request("inAsPairs") & "</inAsPairs>" & _
"			<inIncludeTabularAdorsData>" & Request("inIncludeTabularAdorsData") & "</inIncludeTabularAdorsData>" & _
"		</GetADORsValuesForRange>" & _
"	</soap:Body>" & _
"</soap:Envelope>"

dim objXMLHTTP
set objXMLHTTP = Server.CreateObject("WinHTTP.WinHTTPRequest.5.1")

objXMLHTTP.Open "POST", "http://localhost/XMPieWSAPI/InteractiveCampaign.asmx", false

objXMLHTTP.setRequestHeader "Host", "localhost"
objXMLHTTP.setRequestHeader "Content-Type", "text/xml; charset=utf-8"
objXMLHTTP.setRequestHeader "Content-Length", Len(wsBody)
objXMLHTTP.setRequestHeader "SOAPAction", "XMPieWSAPI/GetADORsValuesForRange"

objXMLHTTP.send wsBody

Response.ContentType = "text/xml"
Response.Write objXMLHTTP.responsetext
Response.End

%>



