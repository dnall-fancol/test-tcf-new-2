<?php

	require_once('function.VitalsKeys.php');
	require_once('class.DataParsersSupport.php');

	require_once('class.Projects.php');
	require_once('class.Components.php');
	require_once('class.Subsets.php');
	


class XmlTeamsServer extends Zend_Db_Table_Abstract
{
    protected $_name = 'xmlteams_server_dir';
	private $baseXmlUrl = XML_TEAM_BASE_URL;
	protected $_error;
	
	public static $ticket_priority =  array("1" => "HIGH",
											"2" => "MEDIUM",
											"3" => "NORMAL",);

	public function fetchById($id)
	{
		return $this->fetchRow($this->select()->where('id = ?', $id));
	}
	
	public function fetchBaseDirById($id)
	{
		$row = $this->fetchRow($this->select()->where('id = ?', $id));
		if(!$row){
			return false;
		}else{
			return $row->dir;
		}
	}
	
	public function getXmlData($url)
	{
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, $url.'?C=M;O=A');
		curl_setopt($ch, CURLOPT_ENCODING, "gzip");
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_USERPWD, "toppscards:r00k13");
		curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
		$output = curl_exec($ch);
		$info = curl_getinfo($ch);
		//file_put_contents('timestamps.txt',print_r($info,true),FILE_APPEND);
		curl_close($ch);
		return $output;
	}
	
	
	public function crawlServerByProjectId($projectId)
	{
		$projectTable = new Projects();
		$projectCode = $projectTable->fetchById($projectId)->code;
		
		try{
			$xmlUrl = $this->getProjectUrlByProjectCode($projectCode);
		}
		catch(Exception $e){
			if($e->getMessage() == "Project directory is missing"){
				return 'missing';
			}else
			if($e->getMessage() == "Url produced is invalid."){
				return 'invalid';
			}
		}
		return $this->crawlServerDir($xmlUrl);
	}	
	
	public function crawlServerDir($url)
	{
		$filesList=array();
	
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, $url);
		curl_setopt($ch, CURLOPT_ENCODING, "gzip");
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_USERPWD, "toppscards:r00k13");
		curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
		$output = curl_exec($ch);
		$info = curl_getinfo($ch);
		curl_close($ch);
		
		$fileNamePattern = '/(?<=href=").+\.[DOCTXTLSV]+(?=">)/i';
		preg_match_all($fileNamePattern, $output, $filesArray);
		
		foreach($filesArray[0] as $file){
			$filesList[]=$url.$file;
		}
		
		$dirPattern = '/(?<=href=").+\/(?!">Parent Directory)(?=">)/i';
		$search = preg_match_all($dirPattern, $output, $dirArray);
		
		foreach($dirArray[0] as $dir){
			$dirUrl = $url.$dir;
			
			$ch = curl_init();
			curl_setopt($ch, CURLOPT_URL, $dirUrl);
			curl_setopt($ch, CURLOPT_ENCODING, "gzip");
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch, CURLOPT_USERPWD, "toppscards:r00k13");
			curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
			$output = curl_exec($ch);
			$info = curl_getinfo($ch);
			curl_close($ch);
			/*$fileNamePattern = '/(?<=href=").+\.[DOCTXTLSV]+(?=">)/i';
			preg_match_all($fileNamePattern, $output, $filesArray);
			
			foreach($filesArray[0] as $file){
				$filesList[]=$dirUrl.$file;
			
			}*/	
			/************ RECURSIVE *************/
			$filesList = array_merge($filesList, $this->crawlServerDir($dirUrl));
		}
		return $filesList;
	}
	
		
	
	public function crawlServerDirContents($dirContents, $url )
	{
		$filesList=array();
	
		//$fileNamePattern = '/(?<=href=").+\.[DOCTXTLSV]+(?=">)/i';
		$fileNamePattern = '/(?<=href=").+\.[TXT]+(?=">)/i';
		preg_match_all($fileNamePattern, $dirContents, $filesArray);
		
		foreach($filesArray[0] as $file){
			$filesList[]=$url.$file;
		}
		
		$dirPattern = '/(?<=href=").+\/(?!">Parent Directory)(?=">)/i';
		$search = preg_match_all($dirPattern, $dirContents, $dirArray);
		
		unset($dirContents);
		
		$mh = curl_multi_init();
		foreach($dirArray[0] as $index => $dir){
		
			$dirUrl = $url.$dir;

			$vn = 'ch_'.$index;
			${$vn} = curl_init();
			curl_setopt( ${$vn}, CURLOPT_URL, $dirUrl.'?C=M;O=A');
			curl_setopt( ${$vn}, CURLOPT_ENCODING, "gzip");
			curl_setopt( ${$vn}, CURLOPT_RETURNTRANSFER, true);
			curl_setopt( ${$vn}, CURLOPT_USERPWD, "toppscards:r00k13");
			curl_setopt( ${$vn}, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
			
			curl_multi_add_handle($mh, ${$vn});

		}
		
		$running = null;
		do {
			curl_multi_exec($mh, $running);
		} while ($running);
		unset($mh);
		
		foreach($dirArray[0] as $index => $dir){
		
			$dirUrl = $url.$dir;

			$vn = 'ch_'.$index;
			
			$filesList = array_merge($filesList, $this->crawlServerDirContents(curl_multi_getcontent( ${$vn} ),$dirUrl));
			//curl_multi_remove_handle($mh, ${$vn});
			//curl_close( ${$vn} );
			unset( ${$vn} );
		}
		//curl_multi_close($mh);
		//unset($mh);
		
		return $filesList;
	}
	
	
	public function searchForDataByToppsIds($tcIds,$fileList)
	{
		$dataFoundIds = array();
		$teststr='';
		foreach($fileList as $fileUrl){
			$url_parts = pathinfo($fileUrl);
			$folderName= explode("/",$url_parts['dirname']);
			$folderName= $folderName[count($folderName)-1];
			$fileName = $url_parts['basename'];
			$fileExt = $url_parts['extension'];
			$fileData = $this->getXmlData($fileUrl);
			
			$fileType = '';
			
			if(strtoupper($fileExt)=="TXT"){
				$fileDataArray = DataParsersSupport::parseCSV2Array(trim($fileData));
				
				if(stripos($fileName,'vitals')){
					$fileType = 'vitals';
				}else if(stripos($fileName,'stats')){
					$fileType = 'stats';
				}else
				if(strlen(Vitals("HT",$fileDataArray[0]))>0
				|| strlen(Vitals("WT",$fileDataArray[0]))>0
				|| strlen(Vitals("BT",$fileDataArray[0]))>0
				|| strlen(Vitals("TH",$fileDataArray[0]))>0
				|| strlen(Vitals("DR",$fileDataArray[0]))>0
				|| strlen(Vitals("COL",$fileDataArray[0]))>0){
					$fileType = 'vitals';
				}else{
					$fileType = 'stats';
				}
				
				foreach($fileDataArray as $cardData){
					foreach($tcIds as $cardId){
						if(array_key_exists('rex_id',$cardData)){
							if($cardData['rex_id']==$cardId){
								$dataFoundIds[$cardId][$fileType]=true;
							}
						}
					}
				}
			}
		}
		ksort($dataFoundIds);
		return $dataFoundIds;
	}
	
	public function searchForDataBySubsetId($subsetId,$getMissing = false)
	{
		$projectTable = new Projects();
		$componentsTable = new Components();
		$subsetsTable = new Subsets();
		$cardsTable = new Cards();
		
		$componentId = $subsetsTable->fetchById($subsetId)->component_id;
		$projectId = $componentsTable->fetchById($componentId)->project_id;
		$projectCode = $projectTable->fetchById($projectId)->code;
		$cards = $cardsTable->fetchBySubset($subsetId, TRUE);
				
		try{
			$xmlUrl = $this->getProjectUrlByProjectCode($projectCode);
		}
		catch(Exception $e){
			if($e->getMessage() == "Project directory is missing"){
				return 'missing';
				die('');
			}else
			if($e->getMessage() == "Url produced is invalid."){
				return 'invalid';
				die('');
			}
		}
		
		$cardsList = array();	
		foreach($cards as $card)
		{
			$cardsList[]=$card->topps_card_id;
		}
		
		$fileList = $this->crawlServerDir($xmlUrl);
		$dataFound = $this->searchForDataByToppsIds($cardsList,$fileList);
		
		if($getMissing){
			$i = 0;
			foreach($cardsList as $tcId){
				if(array_key_exists($tcId,$dataFound)){
					unset($cardsList[$i]);
				}
				$i++;
			}
			return $cardsList;
		}else{
			return $dataFound;
		}
	}

    /**
     * @param Board $board
     * @param bool $getMissing
     * @return array|string
     */
    public function searchForDataByBoard($board, $getMissing = false)
    {
        $projectTable = new Projects();
        $cardsTable = new Cards();
        $projectCode = $projectTable->fetchById($board->project_id)->code;
        $cards = $cardsTable->fetchByBoard($board->project_id, $board->board_num, TRUE);

        try {
            $xmlUrl = $this->getProjectUrlByProjectCode($projectCode);
        } catch (Exception $e) {
            if ($e->getMessage() == "Project directory is missing") {
                return 'missing';
            } else
                if ($e->getMessage() == "Url produced is invalid.") {
                    return 'invalid';
                }
        }

        $cardsList = array();

        while ($card = mysql_fetch_assoc($cards)) {
            $cardsList[] = $card['topps_card_id'];
        }

        $fileList = $this->crawlServerDir($xmlUrl);
        $dataFound = $this->searchForDataByToppsIds($cardsList, $fileList);

        if ($getMissing) {
            $i = 0;

            foreach ($cardsList as $tcId) {
                if (array_key_exists($tcId, $dataFound)) {
                    unset($cardsList[$i]);
                }

                $i++;
            }

            return $cardsList;
        } else {
            return $dataFound;
        }
    }
	
	/*******************************************************************************
	
				Updated Functions 
	
	
	********************************************************************************/
	
	public function getSubsetCardList($subsetId){
		$result = array();
		$db = Zend_Registry::get('dbCardFactory');
		$queryResult = $db->query("SELECT cs.topps_card_id
										FROM cards cs
										LEFT JOIN subsets sb ON sb.id = cs.subset_id
										LEFT JOIN components cm ON cm.id = sb.component_id
										LEFT JOIN projects pr ON pr.id = cm.project_id
										WHERE subset_id = '{$subsetId}'
										ORDER BY topps_card_id ASC")->fetchAll();
		return $queryResult;
	}
	
	public function getProjectUrlBySubsetId($subsetId){
		$result = array();
		$db = Zend_Registry::get('dbCardFactory');
		$queryResult = $db->query("SELECT pr.code
										FROM subsets sb
										LEFT JOIN components cm ON cm.id = sb.component_id
										LEFT JOIN projects pr ON pr.id = cm.project_id
										WHERE sb.id = '{$subsetId}'
										LIMIT 1")->fetchAll();

		try{
			$xmlUrl = $this->getProjectUrlByProjectCode($queryResult[0]['code']);
		}
		catch(Exception $e){
			$this->_error = $e->getMessage();
			return null;
		}
		return $xmlUrl;
	}
	
	public function getAvailableSubsetData($subsetId)
	{
		$xmlUrl = $this->getProjectUrlBySubsetId($subsetId);
		
		if($xmlUrl != null){
			$cards = $this->getSubsetCardList($subsetId);	
			
			$cardsList = array();	
			foreach($cards as $card){
				$cardsList[]=$card['topps_card_id'];
			}

			$fileList	= $this->crawlServerDir($xmlUrl);
			$subsetData = $this->getCardDataFromFileList($cardsList,$fileList);
			return $subsetData;
		}
		return null;
	}
	
	public function getProjectDataBySubsetId($subsetId)
	{
		$xmlUrl = $this->getProjectUrlBySubsetId($subsetId);
		
		if($xmlUrl != null){
			$fileList	= $this->crawlServerDirContents($this->getXmlData($xmlUrl),$xmlUrl);
			$projectData = $this->getCardDataFromFileList($fileList);
			return $projectData;
		}
		return null;
		
	}
	
	public function getProjectDataById($id)
	{
		$xmlUrl = $this->getProjectUrlByProjectId($id);
		
		if($xmlUrl != null
		&& $xmlUrl != 'missing'
		&& $xmlUrl != 'invalid'){
			$fileList	= $this->crawlServerDirContents($this->getXmlData($xmlUrl),$xmlUrl);
			$projectData = $this->getCardDataFromFileList($fileList);
			return $projectData;
		}
		return null;
	}
	
	public function getProjectUrlByProjectId($id){
		
		$projectTable = new Projects();
		$projectCode = $projectTable->fetchById($id)->code;
		
		try{
			$xmlUrl = $this->getProjectUrlByProjectCode($projectCode);
		}
		catch(Exception $e){
			if($e->getMessage() == "Project directory is missing"){
				return 'missing';
			}else
			if($e->getMessage() == "Url produced is invalid."){
				return 'invalid';
			}
		}
		return $xmlUrl;
	}
	
	public function getProjectUrlByProjectCode($pCode)
	{
		$year = "20".substr($pCode,0,2);
		$code = substr($pCode,2);
		$url = $this->baseXmlUrl . '/toppscards/depot';
		$row = $this->fetchRow($this->select()->where('id = ?', $code));
		
		if(!$row){
			throw new Exception("Project directory is missing");
		}else{
			$url .= "/".$row->sport."/".rawurlencode($row->dir)."/".$year."/";
			if($this->validateUrl($url)){
				return $url;
			}else{
				throw new Exception("Url produced is invalid.");
			}
		}
	}
	
	public function validateUrl($url)
	{
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, $url);
		curl_setopt($ch, CURLOPT_ENCODING, "gzip");
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_USERPWD, "toppscards:r00k13");
		curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);

		$output = curl_exec($ch);
		$info = curl_getinfo($ch);
		curl_close($ch);
		if($info['http_code'].''=='200'){
			return true;
		}else{
			return false;
		}
	}
	

	
	
	public function getCardDataFromFileList($fileList)
	{
		$result	= array(
			'vitals' => array(),
			'stats'	 => array(),
		);
			
		/***********************************************/
		$mh = curl_multi_init();
		foreach($fileList as $index => $fileUrl){
		
			$url_parts	= pathinfo($fileUrl);
			$fileExt	= $url_parts['extension'];
			if(strtoupper($fileExt)=="TXT"){

				$vn = 'ch_'.$index;
				${$vn} = curl_init();
				curl_setopt( ${$vn}, CURLOPT_URL, $fileUrl);
				curl_setopt( ${$vn}, CURLOPT_ENCODING, "gzip");
				curl_setopt( ${$vn}, CURLOPT_RETURNTRANSFER, true);
				curl_setopt( ${$vn}, CURLOPT_USERPWD, "toppscards:r00k13");
				curl_setopt( ${$vn}, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
				
				curl_multi_add_handle($mh, ${$vn});
			}
		}
		
		$running = null;
		do {
			curl_multi_exec($mh, $running);
		} while ($running);
		/***********************************************/
				
		foreach($fileList as $index => $fileUrl){
		
			$url_parts	= pathinfo($fileUrl);
			$folderName	= explode("/",$url_parts['dirname']);
			$folderName	= $folderName[count($folderName)-1];
			$fileName	= $url_parts['basename'];
			$fileExt	= $url_parts['extension'];
			$fileType	= '';
			
			$vn = 'ch_'.$index;
			
			if(strtoupper($fileExt)=="TXT"){
			
				$fileData	= curl_multi_getcontent( ${$vn} );
				//curl_multi_remove_handle($mh, ${$vn});
				//curl_close( ${$vn} );
				unset( ${$vn} );
				//$fileData	= $this->getXmlData($fileUrl);
			    //$fileDataArray = DataParsersSupport::parseCSV2Array(trim($fileData));
				//$fileDataArray = array();
				$fileDataArray = $this->csv2Array(trim($fileData));
				
				if(strlen(Vitals("HT",$fileDataArray[0]))>0
				|| strlen(Vitals("WT",$fileDataArray[0]))>0
				|| strlen(Vitals("BT",$fileDataArray[0]))>0
				|| strlen(Vitals("TH",$fileDataArray[0]))>0
				|| strlen(Vitals("DR",$fileDataArray[0]))>0
				|| strlen(Vitals("COL",$fileDataArray[0]))>0){
					$fileType = 'vitals';
				}else
				if(stripos($fileName,'vitals')){
					$fileType = 'vitals';
				}else{
					$fileType = 'stats';
				}

				foreach($fileDataArray as $cardData){
					if(isset($cardData['rex_id'])){
						$rexId = trim($cardData['rex_id']);
						$result[$fileType][$rexId][$fileName][]=$cardData;
					}
				}
				unset($fileDataArray);
			}
			unset($fileData);
		}
		//curl_multi_close($mh);
		//unset($mh);
		
		return $result;
	}
	
	

	public static function csv2Array($data){
	
		$result = array();
		$find = array(	"end_comma_start" 	=> "/\",\"/i",
						"comma_start"		=> "/,\"/i",
						"end_comma"			=> "/\",/i",
						"comma"				=> "/(?<! ),(?! )/i",
						);
		$data = preg_replace($find, "|", $data);

		$find = array(	"crlf"			=> "/(\r\n){1,}/i",
						"cr_repeating"	=> "/(\r){1,}/i",
						"cr"			=> "/(?<!\r|\n)\r(?!\r|\n)/i",
						"lf_repeating"	=> "/(\n){1,}/i",
						"lf"			=> "/(?<!\r|\n)\n(?!\r|\n)/i",
						);
		$data = preg_replace($find, '\n', $data);

		$rows = explode('\n',$data);
		
		unset($data);
		
		$headers = explode('|',$rows[0]);
		
		unset($rows[0]);
		foreach($rows as $row){
		
			$rowArray = array();
			
			$columns = explode('|',$row);
			foreach($headers as $columnIndex => $header){
				
				$rowArray[$header] = $columns[$columnIndex];
			
			}
			
			$result[] = $rowArray;
			unset($rowArray);
			
		}
		unset($headers);
		unset($rows);
		return $result;
	}
	
	public function getProjectCodeByUrl($url){
	
		$parsedUrl = $this->getProjectInfoFromUrl($url);
		
		$row = $this->fetchRow($this->select()
							->where('sport = ?', $parsedUrl['sport'])
							->where('dir = ?', $parsedUrl['project_dir']));

		$projectCode = substr($parsedUrl['year'], 2,2).$row['id'];
		
		return $projectCode;
	}
	
	public function getProjectInfoFromUrl($url){
		$pattern = '/(?<=DEPOT\/)([^\/]+)\/([^\/]+)\/([^\/]+)\//i';
		preg_match($pattern, $url, $matches);
		
		$result = array(
			'match'			=> $matches[0],
			'sport'			=> $matches[1],
			'project_dir'	=> $matches[2],
			'year'			=> $matches[3],
		);
		return $result;
	}
	
	
}




?>