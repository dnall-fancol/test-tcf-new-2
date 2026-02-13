<%@CodePage = 65001 %>
<%

option explicit
'on error resume next
Response.Expires = -1 ' Not always relevent, but is a good default

'sample call
'http://localhost/XMPieWSAPI/ASPBridge/Production/AppendCSVXFile.asp?cn=xmpie&un=xmp&pwd=xmp&inMainCSVXFilePath=c:\\merge\\3.csv&inSecondaryCSVXFilePath=c:\\merge\\2.csv

dim wsBody

wsBody = _
"<?xml version=""1.0"" encoding=""utf-8""?>" & _
"<soap:Envelope xmlns:xsi=""http://www.w3.org/2001/XMLSchema-instance"" xmlns:xsd=""http://www.w3.org/2001/XMLSchema"" xmlns:soap=""http://schemas.xmlsoap.org/soap/envelope/"">" & _
"	<soap:Header>" & _
"		<XMPUser xmlns=""XMPieWSAPI"">" & _
"			<Username>" & Request("cn") & "\" & Request("un") & "</Username>" & _
"			<Password>" & Request("pwd") & "</Password>" & _
"		</XMPUser>" & _
"	</soap:Header>" & _
"	<soap:Body>" & _
"		<AppendCSVXFile xmlns=""XMPieWSAPI"">" & _
"			<inMainCSVXFilePath>" & Request("inMainCSVXFilePath") & "</inMainCSVXFilePath>" & _
"			<inSecondaryCSVXFilePath>" & Request("inSecondaryCSVXFilePath") & "</inSecondaryCSVXFilePath>" & _
"		</AppendCSVXFile>" & _
"	</soap:Body>" & _
"</soap:Envelope>"

dim objXMLHTTP
set objXMLHTTP = Server.CreateObject("WinHTTP.WinHTTPRequest.5.1")

objXMLHTTP.Open "POST", "http://localhost/XMPieWSAPI/Production.asmx", false

objXMLHTTP.setRequestHeader "Host", "localhost"
objXMLHTTP.setRequestHeader "Content-Type", "text/xml; charset=utf-8"
objXMLHTTP.setRequestHeader "Content-Length", Len(wsBody)
objXMLHTTP.setRequestHeader "SOAPAction", "XMPieWSAPI/AppendCSVXFile"

objXMLHTTP.send wsBody

Response.ContentType = "text/xml"
Response.Write objXMLHTTP.responsetext
Response.End

%>



