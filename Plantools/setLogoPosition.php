<?php
    require_once('../login/loginChecker.php');
	require_once('../includes/class.CardVariables.php');
	require_once('../includes/class.Components.php');
    
    //14MTSB New Base
    $subId = 5494;
    
    //Panel A
    $subPanelId = 6536;

    //Logo Position
    $logoPosition = 'top_right';
	
    $logoPositionOptions = array();
    $logoPositionOptions['top_left']   = 'LOGO_TL.png';
    $logoPositionOptions['top_right']  = 'LOGO_TR.png';
	
    $cardVariablesClass = new CardVariables();
	$subsetVariablesClass = new SubsetVariables();
	$cardPanelsClass = new CardPanels();
	$cardsClass = new Cards();
	$subsetPanelsClass = new SubsetPanels();
	$projectsClass = new Projects();
	$subsetsClass = new Subsets();
	$componentsClass = new Components();
	
    $cardsList = array();
    
    if($_POST){
        if(isset($_POST['cardids'])){
            $pattern = '/\d{4}/';
            preg_match_all($pattern, $_POST['cardids'], $cardsList); 
            
            echo "<pre>";
            echo print_r($cardsList);
            echo "</pre>";
            
            $cardsList = $cardsList[0];
            echo "There are ".count($cardsList)."cards in this list<br/>";
            
            if(count($cardsList)>0){
                foreach($cardsList as $tcId){
                    $tcId = (int)$tcId;

                    if ($tcId) {
                        $card = $cardsClass->fetchByToppsIdAndSubset($tcId,$subId);
                        $cardPanel = $cardPanelsClass->fetchByCardIdAndSubPanelId($card->id,$subPanelId);
                        $cardPanel->logo_position_front = $logoPositionOptions[$logoPosition];
                        $cardPanel->save();

                        echo $tcId." - Logo Position > ".$logoPositionOptions[$logoPosition]."<br/>";
                    }
                }
            }
        }
    }
?>
<form method="post" >
    <textarea name="cardids"><?php if(isset($_POST['cardids'])) echo $_POST['cardids']; ?></textarea>
    <input type="submit" value="Submit">
</form>

