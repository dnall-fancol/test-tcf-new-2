<?php
error_reporting(0);
require_once('../includes/config.inc.php');
require_once('../includes/class.CropsterAPI.php');
header("Access-Control-Allow-Origin: *");
//header("Access-Control-Allow-Origin: https://cp-mwa-042.chili-publish-sandbox.online");
$projectId = null;
$cropsterApi = new CropsterAPI(); 

//get theproject id
if (!empty($_REQUEST['projectId']) && filter_var($_REQUEST['projectId'], FILTER_VALIDATE_INT )){
    $projectId = $_REQUEST['projectId'];
    getCardPanelsByProjectId($projectId);
}

if (!$projectId) throw new Exception('Missing parameter: projectId');

function getCardPanelsByProjectId($projectId){
    try{    
        /** */
        $productionURL64 = "http" . ($_SERVER['HTTPS'] == "on" ? "s" : "") . "://" . $_SERVER['SERVER_NAME'] . "/api/getCropsterImage64.php?imageName=";
        //$devURL64 = "https://tcf-test.web2.rex3.com/api/getCropsterImage64.php?imageName=";
        
        //$productionURL = "https://toppscardfactory.rex3.com/api/getCropsterImage.php?imageName=";
        //$devURL = "https://tcf-test.web2.rex3.com/api/getCropsterImage.php?imageName=";
        /** */


        $projectsTable     = new Projects();
        $subsetPanelsTable = new SubsetPanels();
        $subsetsTable      = new Subsets();
        $components        = new Components();
        $cardPanelsTable   = new CardPanels();
        $cardsTable        = new Cards();
        $cars              = new CumulusAssetRecords('cumulus_mirror_topps_production');
        $nameNoExt = $cars->getColumnName("NameNoExt");

        $project = $projectsTable->fetchById($projectId);
        $subsets = $subsetsTable->fetchByProject($projectId,'', null  );
        $aFrames = getFrameListForProject($project);

        $xml=array();
        $xml['project']=array();
        $xml['project']['id'] = utf8_encode( $project->id );
        $xml['project']['code'] = utf8_encode( $project->code );
        //---------------------------

        $xml['cardPanels']=array();
        $j=0;
        $tempSubsets[$j]=array('code' => '#', 'label' => 'Select All');

        $j++;
        //--------------------------
        $imagesPosition=array();

        foreach( $subsets as $subset ){
            $subsetPanels = $subsetPanelsTable->fetchPanelsBySubsetId($subset->id );

            /**
             * Subsets array
             * At the end of this procedure, it is pushed to $xml array.
             */
            $tempSubsets[$j] = array('code' => $subset['name'], 'label' => $subset['name']);

            foreach( $subsetPanels as $subsetPanel ){
                //----->
                $cardPanels = $cardPanelsTable->fetchBySubsetPanelId($subsetPanel->id);
                foreach( $cardPanels as $cardPanel){




                    //---->subsetFront
                    $xmlSubsetFront=array();
                    $xmlSubsetFront['id'] =  utf8_encode( $subset->id );
                    $xmlSubsetFront['name'] = utf8_encode( $subset->name );
                        //---->frames
                        $xmlSubsetFront['frames']=array();
                            $xmlSubsetFront['frames']['vertical']['haveframe']=0;
                            if( in_array($subsetPanel->default_frame_front_vertical, $aFrames ) ){
                                $xmlSubsetFront['frames']['vertical']['haveframe']=1;
                            }                
                            $xmlSubsetFront['frames']['vertical']['CData'] = utf8_encode( $subsetPanel->default_frame_front_vertical  );



                            $xmlSubsetFront['frames']['horizontal']['haveframe']=0;
                            if( in_array($subsetPanel->default_frame_front_horizontal, $aFrames ) ){
                                $xmlSubsetFront['frames']['horizontal']['haveframe']=1;
                            }
                            $xmlSubsetFront['frames']['horizontal']['CData'] = utf8_encode( $subsetPanel->default_frame_front_horizontal  );   
                        //<-----frames     
                    //<----subsetFront        
                    
                    

                    //---->subsetBack
                    $xmlSubsetBack=array();
                    $xmlSubsetBack['id'] =  utf8_encode( $subset->id );
                    $xmlSubsetBack['name'] = utf8_encode( $subset->name );  
                        //----frames
                        $xmlSubsetBack['frames']=array();
                        $xmlSubsetBack['frames']['vertical']['haveframe']=0;
                        if( in_array($subsetPanel->default_frame_back_vertical, $aFrames ) ){
                            $xmlSubsetb['frames']['vertical']['haveframe']=1;
                        }                
                        $xmlSubsetBack['frames']['vertical']['CData'] = utf8_encode( $subsetPanel->default_frame_back_vertical  );
                        
                        
                        $xmlSubsetBack['frames']['horizontal']['haveframe']=0;
                        if( in_array($subsetPanel->default_frame_back_horizontal, $aFrames ) ){
                            $xmlSubsetBack['frames']['horizontal']['haveframe']=1;
                        }
                        $xmlSubsetBack['frames']['horizontal']['CData'] = utf8_encode( $subsetPanel->default_frame_back_horizontal  );        
                        //<----frames
                    //<----subsetBack













                    $card = $cardsTable->fetchById( $cardPanel['card_id'] );

                        $query = "SELECT card_images.*, cumulus_mirror_topps_production.cudbm_assetrecords.record_id AS cum_rec_id, cards.active, cards.do_not_compose
                                    FROM card_images
                                    INNER JOIN card_panels ON card_panels.id = card_images.card_panel_id
                                    INNER JOIN cards ON cards.id = card_panels.card_id
                                    LEFT JOIN cumulus_mirror_topps_production.cudbm_assetrecords ON cumulus_mirror_topps_production.cudbm_assetrecords.{$nameNoExt} = card_images.image_name
                                    WHERE
                                    card_panels.id={$cardPanel['id']}
                                    AND cards.active
                                    AND cards.do_not_compose=''
                                    order by cards.topps_card_id";

                        $rows = mysql_query($query) or die(mysql_error());
    // print_r(mysql_fetch_array($rows));
    // die;
                    if( mysql_num_rows($rows) ){
                        $xmlCardImagesFront = array();
                        $xmlCardImagesBack = array();

                        $imgCounter=0;
                        while( $cardImage = mysql_fetch_array($rows)){
                            if( $cardImage['card_panel_side'] == 'F' ){
                                    $xmlCardImagesFront[$imgCounter]['id'] = utf8_encode( $cardImage['id'] );
                                    $xmlCardImagesFront[$imgCounter]['position'] =  $cardImage['image_position'];

                                    //----------------> images position
                                    /**
                                     * USING < $productionURL > to load/visualize images
                                     */
                                    $xmlCardImagesFront[$imgCounter]['imageName'] = $productionURL64. 
                                        utf8_encode( $project->code )."_" . 
                                        utf8_encode( $card->topps_card_id ).
                                        utf8_encode( $subsetPanel->panel_code ).
                                        'F'.$cardImage['image_position'];                                    
                                    //<----------------

                                    $xmlCardImagesFront[$imgCounter]['hide'] =utf8_encode( $cardImage['hide_from_cropster'] ) ;
                                    if ($cardImage['cum_rec_id']){
                                        $xmlCardImagesFront[$imgCounter]['haveImage'] = $cardImage['cum_rec_id'];
                                    }else{
                                        $xmlCardImagesFront[$imgCounter]['haveImage'] = 0;
                                    }
                                    $xmlCardImagesFront[$imgCounter]['note']= utf8_encode( $cardImage['cropster_notes']);                          
                            }
                            if( $cardImage['card_panel_side'] == 'B' ){
                                    $xmlCardImagesBack[$imgCounter]['id'] = utf8_encode( $cardImage['id'] );
                                    $xmlCardImagesBack[$imgCounter]['position'] = $cardImage['image_position'];

                                    //----------------> images position
                                    /**
                                     * USING < $productionURL > to load/visualize images
                                     */
                                    $xmlCardImagesBack[$imgCounter]['imageName'] = $productionURL64. 
                                        utf8_encode( $project->code )."_" . 
                                        utf8_encode( $card->topps_card_id ).
                                        utf8_encode( $subsetPanel->panel_code ).
                                        'B'.$cardImage['image_position'];  
                                    //<----------------

                                    $xmlCardImagesBack[$imgCounter]['hide'] = utf8_encode( $cardImage['hide_from_cropster'] );
                                    if ($cardImage['cum_rec_id']){
                                        $xmlCardImagesBack[$imgCounter]['haveImage'] = $cardImage['cum_rec_id'];
                                    }else{
                                        $xmlCardImagesBack[$imgCounter]['haveImage'] = 0;
                                    }
                                    $xmlCardImagesBack[$imgCounter]['note'] = utf8_encode( $cardImage['cropster_notes'] );                                                        
                            }
                            $imgCounter++;
                        }

                        // fronts
                        if( $subsetPanel->num_images_front ){
                            $xml['cardpanel']=array();
                                $xml['cardpanel']['num_images'] =              utf8_encode( $subsetPanel->num_images_front );
                                $xml['cardpanel']['subset_panel_code']=        utf8_encode( $subsetPanel->panel_code );
                                $xml['cardpanel']['card_panel_Side']=          utf8_encode( 'F' );
                                $xml['cardpanel']['card_panel_id']=            utf8_encode( $cardPanel['id'] );
                                $xml['cardpanel']['dt_updated']=               utf8_encode( $cardPanel['dt_updated'] );
                                $xml['cardpanel']['card_id']=                  utf8_encode( $cardPanel['card_id'] );
                                $xml['cardpanel']['subset_panel_id']=          utf8_encode( $cardPanel['subset_panel_id'] );
                                $xml['cardpanel']['orientation']=              utf8_encode( $cardPanel['orientation'] );
                                $xml['cardpanel']['updated_by']=               utf8_encode( $cardPanel['updated_by'] );
                                $xml['cardpanel']['topps_card_id']=            utf8_encode( $card->topps_card_id );
                                $xml['cardpanel']['hide']=                     utf8_encode( $cardPanel['cropster_hide_front'] );
                                $xml['cardpanel']['locked']=                   utf8_encode( $cardPanel['cropster_lock_front'] );
                                $xml['cardpanel']['cropped_date']=             utf8_encode( $cardPanel['cropped_date_front'] );
                                $xml['cardpanel']['cropped_by']=               utf8_encode( $cardPanel['cropped_by_front'] );

                                $xml['cardpanel']['id']= $j;
                                

                                $xml['cardpanel']['subset'] = $xmlSubsetFront;
                                unset($xmlSubsetFront);                            

                                $xml['proof_status']=array();
                                    $cps = CardPanelSide::get_card_panel_side($cardPanel['id'], "F"); // $cps will be a CardPanelSide object
                                    $xml['proof_status'] = utf8_encode( $cps->status );
                                    $xml['cardpanel']['proof_status'] = $xml['proof_status'];
                                    unset($xml['proof_status']);

                                $xml['component']=array();
                                    $component = $components->fetchById($subset->component_id);
                                    $xml['component']['id'] = utf8_encode( $component->id );
                                    $xml['component']['name']=array();
                                    $xml['component']['name'] = utf8_encode( $component->name );
                                    $xml['cardpanel']['component'] = $xml['component'];                                
                                    unset($xml['component']);

                                $xml['note'] = array();
                                    $xml['note'] = utf8_encode( $cardPanel['cropster_note_front'] );
                                    $xml['cardpanel']['note'] = $xml['note'];
                                    unset($xml['note']);
                                    
                                $xml['cardimages']['F']=array();
                                $xml['cardimages']['F'] = $xmlCardImagesFront;
                                unset($xmlCardImagesFront);
                                $xml['cardpanel']['cardimages'] = $xml['cardimages']['F'];
                                unset($xml['cardimages']['F']);                           

                                $xml['cardPanels'][$j] = $xml['cardpanel'];
                                $j++;
                        }

                        // backs                    
                        if( $subsetPanel->num_images_back ){
                            $xml['cardpanel'] = array();
                            $xml['cardpanel']['num_images'] =              utf8_encode( $subsetPanel->num_images_back );
                            $xml['cardpanel']['subset_panel_code']=        utf8_encode( $subsetPanel->panel_code );
                            $xml['cardpanel']['card_panel_Side']=          utf8_encode( 'B' );
                            $xml['cardpanel']['card_panel_id']=            utf8_encode( $cardPanel['id'] );
                            $xml['cardpanel']['dt_updated']=               utf8_encode( $cardPanel['dt_updated'] );
                            $xml['cardpanel']['card_id']=                  utf8_encode( $cardPanel['card_id'] );
                            $xml['cardpanel']['subset_panel_id']=          utf8_encode( $cardPanel['subset_panel_id'] );
                            $xml['cardpanel']['orientation']=              utf8_encode( $cardPanel['orientation'] );
                            $xml['cardpanel']['updated_by']=               utf8_encode( $cardPanel['updated_by'] );
                            $xml['cardpanel']['topps_card_id']=            utf8_encode( $card->topps_card_id );
                            $xml['cardpanel']['hide']=                     utf8_encode( $cardPanel['cropster_hide_front'] );
                            $xml['cardpanel']['locked']=                   utf8_encode( $cardPanel['cropster_lock_front'] );
                            $xml['cardpanel']['cropped_date']=             utf8_encode( $cardPanel['cropped_date_front'] );
                            $xml['cardpanel']['cropped_by']=               utf8_encode( $cardPanel['cropped_by_front'] );
                            
                            $xml['cardpanel']['id']= $j;


                            $xml['cardpanel']['subset'] = $xmlSubsetBack;
                            unset($xmlSubsetBack);      

                            $xml['proof_status'] = array();
                                $cps = CardPanelSide::get_card_panel_side($cardPanel['id'], "B"); // $cps will be a CardPanelSide object
                                $xml['proof_status'] = utf8_encode( $cps->status );
                                $xml['cardpanel']['proof_status'] = $xml['proof_status'];
                                unset($xml['proof_status']);                    

                            $xml['component'] = array();
                                $component = $components->fetchById($subset->component_id);
                                $xml['component']['id'] =  utf8_encode( $component->id );
                                $xml['component']['name']=array();
                                $xml['component']['name'] = utf8_encode( $component->name );
                                $xml['cardpanel']['component'] = $xml['component'];                                
                                unset($xml['component']);

                                $xml['note'] = array();
                                $xml['note'] = utf8_encode( $cardPanel['cropster_note_back'] );
                                $xml['cardpanel']['note'] = $xml['note'];
                                unset($xml['note']);

                                $xml['cardimages']['B']=array();
                                $xml['cardimages']['B'] = $xmlCardImagesBack;
                                unset($xmlCardImagesBack);
                                $xml['cardpanel']['cardimages'] = $xml['cardimages']['B'];
                                unset($xml['cardimages']['B']);
                        
                                $xml['cardPanels'][$j] = $xml['cardpanel'];     
                                $j++;                                                          
                        }
                    }            
                }

            }

            
        }

        //sorting the subsets array
        // $sortBy = array_column($tempSubsets, 'label');
        // array_multisort($sortBy, SORT_ASC, $tempSubsets);
        $xml['subsets'] = $tempSubsets;
        unset($tempSubsets);



        unset($xml['cardpanel']);
        unset($xml['cardimages']);
    }catch( Exception $e)
    {
        $xml = '[{"code":0, "label":"Server Response: Error."}]';
    }
    echo json_encode($xml);
}

 function getFrameListForProject( $project ){
    $aFrames = array();
    $projectsTable = new Projects();
    $subsetPanelsTable = new SubsetPanels();
    $subsetsTable = new Subsets();
    $subsets = $subsetsTable->fetchByProject($project->id,'', null  );
    foreach ($subsets as $subset){
        $subsetPanels = $subsetPanelsTable->fetchPanelsBySubsetId( $subset->id );
        foreach( $subsetPanels as $subsetPanel){
            if( haveFrame( $project->code, $subsetPanel->default_frame_front_vertical) ){
                if( !in_array( $subsetPanel->default_frame_front_vertical, $aFrames ) ){
                    $aFrames[] = $subsetPanel->default_frame_front_vertical;
                }
            }
            if( haveFrame( $project->code, $subsetPanel->default_frame_front_horizontal) ){
                if( !in_array($subsetPanel->default_frame_front_horizontal, $aFrames ) ){
                    $aFrames[] = $subsetPanel->default_frame_front_horizontal;
                }
            }
            if( haveFrame( $project->code, $subsetPanel->default_frame_back_vertical) ){
                if( !in_array($subsetPanel->default_frame_back_vertical, $aFrames ) ){
                    $aFrames[] = $subsetPanel->default_frame_back_vertical;
                }
            }
            if( haveFrame( $project->code, $subsetPanel->default_frame_back_horizontal) ){
                if( !in_array($subsetPanel->default_frame_back_horizontal, $aFrames ) ){
                    $aFrames[] = $subsetPanel->default_frame_back_horizontal;
                }
            }
        }
    }
    return $aFrames;
}


function haveFrame( $projectCode, $frameName ){
    if( strlen(trim($frameName)) ){
        if( file_exists(PATH_CROPSTER_FRAMES . '\\' . $projectCode . '\\' . $frameName )){
            return 1;
        }
    }
    return 0;
}
?>


