<?php

require_once('Zend/Paginator.php');

class Paginator extends Zend_Paginator
{
	//in the future we should update this to parse any data like the factory method
	//but for now only Zend_Paginator_Adapter_DbTableSelect will be supoorted
	public function __construct($data)
	{
		if (is_array($data)) {
			$adapter = 'Array';
		} else if ($data instanceof Zend_Db_Table_Select) {
			$adapter = 'DbTableSelect';
		} else if ($data instanceof Zend_Db_Select) {
			$adapter = 'DbSelect';
		} else if ($data instanceof Iterator) {
			$adapter = 'Iterator';
		} else if (is_integer($data)) {
			$adapter = 'Null';
		} else {
			$type = (is_object($data)) ? get_class($data) : gettype($data);
			
			/**
			 * @see Zend_Paginator_Exception
			 */
			require_once 'Zend/Paginator/Exception.php';
			
			throw new Zend_Paginator_Exception('No adapter for type ' . $type);
		}
        
        $pluginLoader = self::getAdapterLoader();
        
        $adapterClassName = $pluginLoader->load($adapter);
		
		parent::__construct(new $adapterClassName($data));
	}

	public function displayNavigation($prependToQuerystring = '')
	{
		//get pages
		$pages = $this->getPages();
		
		//fix $appendToQuerystring
		if (strlen($prependToQuerystring) > 0) {
			//replace ? with & if it begins with ?
			if (substr($prependToQuerystring, 0, 1) == '?' || substr($prependToQuerystring, 0, 1) == '&') {
				$prependToQuerystring = substr($prependToQuerystring, 1);
			}
			//replace page value if in qstring
			if (strstr($prependToQuerystring, 'page=') !== false) {
				$tmp = explode('&', $prependToQuerystring);
				$prependToQuerystring = '';
				foreach ($tmp as $val) {
					if (substr($val, 0, 5) != 'page=') {
						$prependToQuerystring .= '&' . $val;
					}
				}
				unset($tmp);
				//remove leading &
				$prependToQuerystring = substr($prependToQuerystring, 1);
			}
			//append & if not already
			if (substr($prependToQuerystring, -1, 1) != '&') {
				$prependToQuerystring .= '&';
			}
		}
	?>
		<style>
		#paginatorNavigationContainer a {
			text-decoration: none;
		}
		#paginatorCurrentPage {
			font-weight: bold;
			text-decoration: underline;
		}
		</style>
		<div id="paginatorNavigationContainer">
		<a href="?<?php echo $prependToQuerystring; ?>page=<?php echo $pages->first; ?>">First</a> 
		<a href="?<?php echo $prependToQuerystring; ?>page=<?php echo $pages->previousRange; ?>">-10</a> 
		<a href="?<?php echo $prependToQuerystring; ?>page=<?php echo $pages->previous; ?>">Prev</a> 
		<?php foreach ($pages->pagesInRange as $pageNum) { ?>
			<a href="?<?php echo $prependToQuerystring; ?>page=<?php echo $pageNum; ?>">
				<span <?php if ($pageNum == $pages->current) echo ' id="paginatorCurrentPage" '; ?>><?php echo $pageNum; ?></span>
			</a> 
		<?php } ?>
		<a href="?<?php echo $prependToQuerystring; ?>page=<?php echo $pages->next; ?>">Next</a> 
		<a href="?<?php echo $prependToQuerystring; ?>page=<?php echo $pages->nextRange; ?>">+10</a> 
		<a href="?<?php echo $prependToQuerystring; ?>page=<?php echo $pages->last; ?>">Last</a></div>
	<?php
	}
	
	public function displaySummary()
	{
		//get pages
		$pages = $this->getPages();
	?>
		<div id="paginatorSummaryContainter">
			Page <?php echo $pages->current; ?> of <?php echo $pages->pageCount; ?> | Records <?php echo $pages->firstItemNumber; ?>-<?php echo $pages->lastItemNumber; ?> of <?php echo $pages->totalItemCount; ?>
		</div>
	<?php
	}
	
	public function getPages()
	{
		return $this->_fixPaginatorPages(parent::getPages());
	}

	private function _fixPaginatorPages(stdClass $pages)
	{
		if (!isset($pages->previous)) {
			$pages->previous = $pages->first;
		}
		if (!isset($pages->next)) {
			$pages->next = $pages->last;
		}
		if (!isset($pages->previousRange)) {
			$pages->previousRange = max($pages->first, $pages->firstPageInRange - (count($pages->pagesInRange) /2) -1);
		}
		if (!isset($pages->nextRange)) {
			$pages->nextRange = min($pages->last, $pages->lastPageInRange + (count($pages->pagesInRange) /2));
		}
		
		return $pages;
	}
	
} //Paginator
?>