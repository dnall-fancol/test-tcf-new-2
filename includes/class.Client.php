<?php


	class Client{

		private $sock;
		private $readlength;
		private $data;
		private $image;
		function Client( $socket ){
			$sock = null;
			$readlength = 1024;
			$data = null;
			$image = null;
			
			
			
			$this->setSocket( socket_accept( $socket ) );
		
			if( isset( $this->sock ) ){
				$this->log( 'set  ' . $this->sock );
			}else{
				$this->log( 'not set  ' . $this->sock );
			}
			
		}
		
		
		function send( $msg ){
				$this->log( 'sending to client ' . $msg );
			socket_write( $this->sock, $msg );
		}
		function getSocket( ){
			return $this->socket;
		}
		function setSocket( $socket ){
			$this->sock = $socket;
		}
		function isConnected( ){
			if( isset( $this->sock ) ){
				return true;
			}else{
				return false;
			}
		}
	
		protected function log($msg){ 
			$msg = "[".date('Y-m-d H:i:s')."] ".$msg;
			print($msg."\r\n<br>");
			flush();
		}
		private function readSocket(  ){
			//$this->log("readSocket"  );
			// read socket untill null char is found
			// 
			$str = @socket_read($this->getSocket(), $this->readlength );
			//$this->log( '$readSocket  ' . $str );
			$lastChar = (substr( $str, strlen( $str )-1,1 ) );
			if( ord( $lastChar ) != 0 && substr( $str,0,3) != 'GET'){
					$this->log("readSocket4 start " . $str . " end" );
					$str .= $this->readSocket( $sockID );
			}
			//$this->log("readSocket5"  );
			return $str;
			
			
			
			
			
				// maybe this is a better way or reading the socket
				//		while($buffer=@socket_read($sock,512,PHP_NORMAL_READ)){
				//		    echo $buffer;
				//		}
				//		if(socket_last_error($sock) == 104) {
				//		    echo "Connection closed";
				//		}
			
			
			
			
		}
	
	}
?>