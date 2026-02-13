<?php


exit();



$epshot_path = '//192.168.14.202/main/t/topps/CARDS/14TTRI/14TTRI_RampageHotFolders/14TTRI_AUTOED_CARDS/epshot.dpp';


$epshot = file_get_contents($epshot_path);

//echo $epshot;


$spot_lib = '//192.168.14.202/rampage/Rampage/Spot_Definitions/4074_lic_1';



$context = stream_context_create(array(
    'http' => array(
        'header'  => "Authorization: Basic " . base64_encode("macuser:rex")
    )
));
$data = file_get_contents($spot_lib, false, $context);


echo $data;

?>
