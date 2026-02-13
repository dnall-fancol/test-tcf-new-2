<?php

// 1) client connects
// 2) client requests crossdomain policy
// 3) client disconnects
// 4) client reconnects with "newconnect" need to connect this way because is no data is recieved on input it is considered an 
// 		inactive socket and disconnected from the server this allows us to manage working connections






		require_once('class.Client.php');
		require_once('class.Clients.php');

class SocketServer{
	private $master;
	private $client;
	//private $currentClientID;
	private $currentSocket;
	private $defaultReadLength = 256;	
	private $changed_sockets;
	private $read_sockets;
	private $clientData;
	public $err;
	
	public $host = '10.224.160.22';// default production machine
	//public $host = '192.168.14.201';// default dev machine
	//public $host = '192.168.14.128';// default local machine
	public $port = 21212;
	
	
	public function __construct() {
		error_reporting(E_ERROR);
		ob_implicit_flush();
		$max = 20;
		
		// Create socket
		$this->master = socket_create(AF_INET,SOCK_STREAM,0) or die("[".date('Y-m-d H:i:s')."] Could not create socket\n");
		
				if (!is_resource($this->master)) {
				    echo 'Unable to create socket: '. socket_strerror(socket_last_error()) .'<br>';
				    exit;
				}
				
				if (!socket_set_option($this->master, SOL_SOCKET, SO_REUSEADDR, 1)) {
				    echo 'Unable to set option on socket: '. socket_strerror(socket_last_error()) .'<br>';
				    exit;
				}
				if (!socket_bind($this->master,$this->host,$this->port) ) {// Bind to socket
				//if (!socket_bind($this->sock,$host,$port) or die("[".date('Y-m-d H:i:s')."] Could not bind to socket..host->".$host." ...port->".$port)) {
					//if (!socket_bind($this->sock, '127.0.0.1', 1223)) {
				    echo 'Unable to bind socket: '. socket_strerror(socket_last_error()) .'<br>';
				    exit;
				}
				$rval = socket_get_option( $this->master, SOL_SOCKET, SO_REUSEADDR);
				if ($rval === false) {
				    echo 'Unable to get socket option: '. socket_strerror(socket_last_error()) .'<br>';
				    exit;
				} else if ($rval !== 0) {
				//    echo 'SO_REUSEADDR is set on socket !' .'<br>';
				}
		// Start listening
		socket_listen($this->master) or die("[".date('Y-m-d H:i:s')."] Could not set up socket listener\n");
		$this->log("Server started at ".$this->host.":".$this->port);

			//		//To set a socket timeout value (assuming you've set it blocking) use:
			//		socket_set_option(
			//		$socket,
			//		SOL_SOCKET,  // socket level
			//		SO_SNDTIMEO, // timeout option
			//		array(
			//		"sec"=>10, // Timeout in seconds
			//		"usec"=>0  // I assume timeout in microseconds
			//		)
			//		);
		
		
		$this->read_sockets  =  array($this->master);
		$this->clientData  =  array($this->master);
		while (true) {
			$this->read_sockets = array_values( $this->read_sockets );
			$this->clientData = array_values( $this->clientData );
			$this->changed_sockets = $this->read_sockets;
			$num_changed_sockets = socket_select($this->changed_sockets, $write = NULL, $except = NULL, NULL);
						//$this->log(' ' );
			foreach($this->changed_sockets as $socket) {
				if ($socket == $this->master) {
					if (($client = socket_accept($this->master)) < 0) {
						$this->log("socket_accept() failed: reason: " . socket_strerror($client) );
						continue;
					} else {
						// new client connection asking for domain policy
						$this->log('new socket connection count->' . count( $this->clientData ) );
						array_push($this->read_sockets, $client);
						array_push($this->clientData, array(name=>'asdf') );
					}
				} else {
				//	$bytes = socket_recv($socket, $buffer, 2048, 0);
					$buffer = $this->readSocket($socket);
							//$this->log('$buffer ' . $buffer );
					$bytes = strlen( $buffer );
					$index = array_search($socket, $this->read_sockets);
					//$this->currentClientID = $index;
					$this->currentSocket = $socket;
					if ($bytes == 0) {
						// user disconnected so remove them from the list
						$this->log('0 bytes so disconnecting from user ' . $index );
						
						$this->processData( $index );
						$this->close( $socket );
						unset($this->clientData[$index]);
						unset($this->read_sockets[$index]);
					}else{
						
						
						if ('<policy-file-request/>'==substr($buffer, 0, 22)){
							// crossdomain policy request so supply it and drop the the connection
							$this->log( '<policy-file-request/>'  );
							$this->sendDomainPolicy($socket);
							unset($this->clientData[$index]);
//							$this->array_delete($this->clientData,$index);
							unset($this->read_sockets[$index]);
//							$this->array_delete($this->read_sockets,$index);
							socket_close($socket);
						}else{
							//	$allclients = $this->read_sockets;
							//	array_shift($allclients);
							if( substr( $buffer,0,3) == 'GET' ) {
								
								
				//			$tmp = split( " ", $buffer );
				//			$tmp = $tmp[1];
				//			if( $tmp ){
				//				$tmp = split( '=', $tmp );
				//				$this->log('bbbb ' . $tmp[1] );
				//				echo 'asdf';
				//				//socket_write( $this->currentClientID,('asdfasdfasdfasdfsdf' . chr(0) ) );
				//			}
								
								// request from browser need to disconnect socket
								//$this->disconnect( $i );
									unset($this->clientData[$index]);
//									$this->array_delete($this->clientData,$index);
									unset($this->read_sockets[$index]);
//									$this->array_delete($this->read_sockets,$index);
									socket_close($socket);
							}else{
								
									$buf = json_decode( trim( $buffer ), true );
								
									if( $this->isServerFunc($buf,$index, $socket )){
										//$this->log("isServerFunc issued");
										continue;
									}
										//$this->log("not server func");
									if( $this->isUserFunc($buf ,$index, $socket)){
										//$this->log("isUserFunc issued");
										continue;
									}
								//$this->isServerFunc(json_decode( trim($buffer), true),$index);
							}
						}
					}
				}
			}
			//$this->log('end '  );
			//exit;
		}
	}

	private function isServerFunc( $input, $index, $socket ){
		//	if( $input["servercommand"]['type'] != "PING"){
		//		$this->log( "servercommand[type] " . $input["servercommand"]['type'] );
		//	}
			switch ($input["servercommand"]['type']){
				case( 'FLUSH' ):// remove saved data
					$this->clientData[$index]['data'] = null;
					$response['cmd'] = 'FLUSH';
					$response['data'] = 'Data Flushed';
					$this->broadCastSingle( $socket, $response );
					//$this->broadCastSingle( $this->read_sockets[$index], $response );
					return true;
				case( 'EXITALL' ):// Disconnect all requested
					// still needs work disconnect users then unset array element
					$this->broadCastCurrentUser( "Kicking all users" );
					$this->log("Disconnected client #".$index);
					//$this->log('$this->master ' . count( $this->master )  );
					//$this->log('$this->clientData ' . count( $this->clientData )  );
					//$this->log('$this->read_sockets ' . count( $this->read_sockets )  );
					//foreach($this->changed_sockets as $socket) {
					for($i = count( $this->read_sockets ) ; $i >= 0 ; $i-- ) {
						//$this->log('i ' . $i  );
						$response['cmd'] = 'EXITALL';
						$response['data'] = "GOODBYE!!!!";
						$this->broadCastSingle( $this->read_sockets[$i], $response );
						$this->disconnect( $this->read_sockets[$i] );
					}
					return true;
				case( 'EXIT' ):// Disconnect requested
					$response['cmd'] = 'EXIT';
					$response['data'] = "GOODBYE!!!!";
					$this->broadCastCurrentUser( $response );
					$this->disconnect( $socket );
					$this->log("Disconnected client #".$index);
					$this->sendALL( "Client Disconnected -- " . $index );
					return true;
				case( "PING"):
					$response['cmd'] = 'PONG';
					$response['data'] = "";
					$this->broadCastSingle( $socket, $response );
					return true;
				case( 'TERM' ):// Server termination requested
					$this->log("Terminated server (requested by client #".$index.")");
					$response['cmd'] = 'term';
					$response['data'] = "Terminated!";
					$this->broadCastSingle( $this->currentClientID, $response );
					$this->close( $this->master );
					exit();
					return true;
				case( 'newconnect' ):// new connection
					
					// TODO: add ip and username to client array
					socket_getpeername($socket, $connectip, $port);
					$this->log( 'newconnect ' .$input["servercommand"]['data'] . '  id ' . $connectip . '  port ' . $port );
					//$this->clientData[$index] = $input;
					//print_r( $this->clientData);
					return true;
				default:
					break;
			}
		return false;
	}	
	
	private function isUserFunc( $input, $index ){
				$this->log('isUserFunc index ' . $index );
				// $this->log(json_encode($this->clientData[$index]['data'], 1));
		if( $input['usercommand'])
		//$this->log($input["usercommand"]['type'] );
					//$this->log('isUserFunc index ' . print_r($input) );
			switch ($input["usercommand"]['type']){
				case( 'SAVEIMAGE' ):// recieved image data so tmp store it // used for V2 
					//$this->log('SAVEIMAGE');
					
					$aVars = $this->clientData[$index]['data'];
					$aVars[count($aVars)-1]['data']['image'] = $input["usercommand"]['image'];
					$this->clientData[$index]['data'] = $aVars;
					
					
					//$this->clientData[$index]['image'] = $input["usercommand"]['image'];
					$response['cmd'] = 'SAVEDIMAGE';
					$response['data'] = 'error code if any should be set here';
					//$this->log('SAVEIMAGE2 '. print_r($response ));
					$this->broadCastCurrentUser( $response );
					//$this->broadCastSingle( $socket, $response );
					return true;
			
				case( 'SAVEDDATA' ):// recieved cropster data so save it in the tmp array
					//$this->log( 'SAVEDDATA'  );
					//echo print_r($input["usercommand"]['data']);
					$aVars = $this->clientData[$index]['data'];
					//var_dump($aVars);
					$aVars[count($aVars)]['data'] = $input["usercommand"]['data'];
					$this->clientData[$index]['data'] = $aVars;
					
			
//		$this->log( var_dump( $input["usercommand"]) );
//		if( $input["usercommand"]['data']['image'] ){
//			$this->log( 'V3 data/image' );
//			//var_dump( 'image ' . $input["usercommand"]['image'] );
//		}else{
//			$this->log( 'V2 data only' );
//		}
					//$this->log('SAVEDDATA 2' . $input["usercommand"]['data']);
			//		$this->clientData[$index]['data'] = $input["usercommand"]['data'];
					$response['cmd'] = 'SAVEDDATA';
					$response['data'] = 'error code if any should be set here';
					$this->broadCastCurrentUser( $response );
					//$this->broadCastSingle( $this->read_sockets[$index], $response );
					return true;
					
				case( 'PROCESS' ):
					//$this->log( 'PROCESS 1'  );
					
					
					$this->processData( $index );
				//	if( $this->clientData[$index]['data'] ){
				//		$this->log( 'PROCESS 2'  );
				//		$processed = $this->onData( $this->clientData[$index] );
				//		$this->clientData[$index]['data'] = null;
				//		if( $processed['data'] ){
				//			$this->broadCastCurrentUser( $processed );
				//		}else{
				//			$processed['cmd'] = 'PROCESSEDDATA';
				//			$processed['data'] = 'error code if any should be set here';
				//			$this->broadCastCurrentUser( $processed );
				//		}
				//	}
					return true;
				default:
					break;
		}
		return false;
	}
	
	public function processData( $index ){
		if( $this->clientData[$index]['data'] ){
			//$this->log( 'processData 1'  );
			$processed = $this->onData( $this->clientData[$index] );
			//$processed['cmd'] = 'DATAWRITTEN';
			$this->clientData[$index]['data'] = null;
			if( $processed['data'] ){
				//$this->log( 'processData 2'  );
				$this->broadCastCurrentUser( $processed );
			}else{ // probably should take this out now
				//$this->log( 'processData 3'  );
				$processed['cmd'] = 'PROCESSEDDATA';
				$processed['data'] = 'error code if any should be set here';
				$this->broadCastCurrentUser( $processed );
			}
		}
		
	}
	protected function sendALL( $json ){
		$this->log("sendALL ". $json );
	//	print_r( $json );
		// broken need to work on this
		// need to update this to work on the clients array
//		for($i=0;$i<count($this->read_sockets);$i++){
//			$this->broadCastSingle( $this->read_sockets[$i], $json );
//			//socket_write( $this->client[$p]['sock'], $s );
//		}

		
		//$this->clientData  =  array($this->master);
		// send this to all the clients in the $clients array (except the first one, which is a listening socket)
		foreach ($this->read_sockets as $send_sock) {
			
			// if its the listening sock or the client that we got the message from, go to the next one in the list
			if ($send_sock == $this->master )//|| $send_sock == $read_sock)
				continue;
				
			// write the message to the client -- add a newline character to the end of the message
			$this->broadCastSingle( $send_sock, $json );
			//socket_write($send_sock, $data."\n");
		} // end of broadcast foreach



}

	protected function broadCastCurrentUser( $json ){
	//	$this->log("broadCastCurrentUser ". $this->currentClientID );
		$this->broadCastSingle( $this->currentSocket, $json );
	}
	private function broadCastSingle( $who, $json ){
		//$this->log("broadCastSingle " );
		//$this->log( "who " . $who );
		//$this->log( "broadCastSingle " . json_encode( $json ) . chr(0) );
		socket_write( $who,json_encode( $json ) . chr(0)  );
		//socket_write( $this->client[$who]['sock'],json_encode( $what ).$id.chr(0) );
	}
	
	
	
	
	
	
	
	
	
	
	
	

	private function disconnect( $s  ){
		$index = array_search($s, $this->read_sockets);
		$this->processData( $index );
		$this->close( $s );
		//$this->broadCastALL( "Client #".$i. " has disconnected." );
		unset($this->clientData[$index]);
//						$this->array_delete($this->clientData,$index);
		unset($this->read_sockets[$index]);
//						$this->array_delete($this->read_sockets,$index);
	}
	
	private function readSocket( $socket ){
		//$this->log("readSocket"  );
		// read socket untill null char is found
		$str = @socket_read( $socket, 2048 );
		$lastChar = (substr( $str, strlen( $str )-1,1 ) );
		if( ord( $lastChar ) != 0 ){
			if( ord( $lastChar ) != 10 ){
				$str .= $this->readSocket( $socket );
			}
		}
		return $str;
			// maybe this is a better way of reading the socket
			//		while($buffer=@socket_read($sock,512,PHP_NORMAL_READ)){
			//		    echo $buffer;
			//		}
			//		if(socket_last_error($sock) == 104) {
			//		    echo "Connection closed";
			//		}
	}
	
	private function close( $s ){
		//Sockets should be first shutdown and then closed.
		// Sample: Closing sockets gracefully
		socket_shutdown($s, 2);
	//	socket_close($this->client[$id]['sock']);
		socket_close($s);
		//		Lingering will sometimes not work when you're working with non-blocking sockets. Even if the
		//		socket is set to linger and you keep tying to close until the socket doesn't return an error
		//		and the resource is no longer identifiable as type 'Socket', the socket may STILL close
		//		without sending everything. Therefore, in the event that you are using non-blocking sockets
		//		(which is preferable if you care at all about signaling), you should set the socket as
		//		blocking (socket_set_block()) before calling to close it. This will allow everything to flush
		//		before it returns.
	}
	
	protected function onData( $data ){
		// function to be overridden
		// data is a json obj 
		//$response['cmd'] = 'DATASAVED';
		//$response['data'] = $data;
		//$this->broadCastSingle( $this->read_sockets[$index], $response );
		return $data;
	}

	protected function log($msg){
										// override me
								//			if (ob_get_level() == 0)
								//				ob_start();
								//			for ($i = 0; $i<10; $i++){
								//				echo $msg;
								//				echo str_pad('',4096)."\n";   
								//				ob_flush();
								//				flush();
								//				sleep(2);
								//			}
								//			ob_end_flush();
	}

	private function sendDomainPolicy( $who ){
		//$this->log('sendDomainPolicy ' );
		socket_write( $who, $this->domainPolicy() );
	}

	protected function domainPolicy( ){
		//$this->log("domainPolicy"  );
		$s = "<?xml version=\"1.0\" encoding=\"UTF-8\" ?><cross-domain-policy xmlns:xsi=\"http://www.w3.org/2001/XMLSchema-instance\" xsi:noNamespaceSchemaLocation=\"http://www.adobe.com/xml/schemas/PolicyFileSocket.xsd\"><allow-access-from domain=\"*\" to-ports=\"*\"  /></cross-domain-policy>";
		//return $s;
		return $s.chr(0);
		//return $s.$id.chr(0);
	}
	
	
	
	
	
	
	
	

}








?>




