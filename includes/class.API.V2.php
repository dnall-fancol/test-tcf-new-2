<?php

class API
{
	protected $_error = false;
	protected $_message = "";
	protected $_body = "";
	
	public function setError($message)
	{
		$message = (string) $message;

		if (strlen($message)) 
		{
			$this->_error = true;	
			$this->_message = (string) $message;	
		}
		else
		{
			$this->_error = false;	
			$this->_message = "";	
		}
	}

	public function setMessage($message)
	{
		//force string type
		$this->_message = (string) $message;	
	}

	public function setBody($body)
	{
		//test for valid xml, but use original if test passes
		//libxml_use_internal_errors(true);
		//try{
		$testXML = new SimpleXMLElement($body);
		//}catch(Exception $e){var_dump(libxml_get_errors());exit;}
		
		$this->_body = $body;
	}

	
	public function getError()
	{
		return $this->_error;	
	}

	public function getMessage()
	{
		return $this->_message;	
	}

	public function getBody()
	{
		return $this->_body;	
	}

	
	public function displayResult()
	{
		header('Content-type: text/xml');
		header('Pragma: no-cache');
		
		echo $this->getResult();
	}
	
	public function getResult()
	{
		$xml = "<?xml version=\"1.0\" encoding=\"UTF-8\" ?>";

		$xml .= "<response>";
				
		if ($this->getError())
		{
			$xml .= "<error>1</error>";
			$xml .= "<message>" . API::xmlencode($this->getMessage()) . "</message>";
			$xml .= "<result/>";
		}
		else
		{
			$xml .= "<error>0</error>";
			$xml .= "<message/>";
			//do not encode as body will content tags and should be well formatted
			$xml .= "<result>" . $this->getBody() . "</result>";
		}
		
		$xml .= "</response>";
		
		return $xml;
	}
	
	public static function xmlencode($value)
	{
		$value = str_replace('&', '&amp;', $value);
		$value = str_replace('<', '&lt;', $value);
		$value = str_replace('>', '&gt;', $value);
		$value = str_replace('"', '&quot;', $value);
		$value = str_replace("'", '&apos;', $value);
		
		return $value;
	}
	

}




?>