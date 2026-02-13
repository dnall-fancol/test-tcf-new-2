<?php
class Clients {
	var $clientList;
	var $activeClients;
	var $max = 20;
	
	//var $sockets;

  function Clients($sockets) {
	$this->clientList = array();
	$this->activeClients = array();
			$read = array();
			$read[0] = $this->sock;
   // $this->sockets = array();

    foreach ($sockets as $socket) {
      $this->add($socket);
    }
  }

  
			
			
			
  function add($add_socket) {
			for($i = 0;$i<$this->max;$i++){
				if($this->client[$i]['sock'] != null){
					$read[$i+1] = $this->client[$i]['sock'];
				}
			}
			
    array_push($this->clientList,$add_socket);
  }

  function remove($remove_socket) {
    $clients = array();

    foreach ($this->clientList as $socket) {
      if($remove_socket != $socket){
        $clients[] = $socket;
      }
    }
    $this->clientList = $clients;
  }

  function getActiveSockets( ) {
    $read = $this->sockets;
    socket_select($read,$write = NULL,$except = NULL,$timeout = NULL);
    return $read;
  }

	private function readSocket( $sockID ){
		//$this->log("readSocket"  );
		// read socket untill null char is found
		// 
		$str = @socket_read($this->client[$sockID]['sock'], 1024 );
		//$this->log( '$readSocket  ' . $str );
		$lastChar = (substr( $str, strlen( $str )-1,1 ) );
		if( ord( $lastChar ) != 0 && substr( $str,0,3) != 'GET'){
				//$this->log("readSocket4 start " . $str . " end" );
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
	
	
	
	
  function can_write( ) {
    $write = $this->sockets;
    socket_select($read = NULL,$write,$except = NULL,$timeout = NULL);
    return $write;
  }
}
?>