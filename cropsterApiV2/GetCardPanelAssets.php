<?php

header("Access-Control-Allow-Origin: *");
header('application/json');

?>
{
    "error": 0,
    "message": "",
    "result": {
        "card_panel": {
            "id": 1234,
            "code": "A",
            "side": "F",
            "topps_card_id": "1001",
            "name": "99ZZZZ_1001AF",
            "component": "Base",
            "subset": "Post Test",
            "assets": {
                "frames": {
                    "default": {
                        "name": "21GPK1_RefrigeratorMagnet_CROP_FRAME.png",
                        "frame": "https://tcf-test.web2.rex3.com/CropsterFrames/99ZZZZ/21GPK1_RefrigeratorMagnet_CROP_FRAME.png",
                        "mask": "https://tcf-test.web2.rex3.com/CropsterFrames/99ZZZZ/21GPK1_RefrigeratorMagnet_CROP_MASK.png",
                        "logos": {
                        	"TL": "https://tcf-test.web2.rex3.com/CropsterFrames/99ZZZZ/21GPK1_RefrigeratorMagnet_LOGO_TL.png",
                        	"TR": "https://tcf-test.web2.rex3.com/CropsterFrames/99ZZZZ/21GPK1_RefrigeratorMagnet_LOGO_TR.png",
                        	"BL": "https://tcf-test.web2.rex3.com/CropsterFrames/99ZZZZ/21GPK1_RefrigeratorMagnet_LOGO_BL.png",
                        	"BR": "https://tcf-test.web2.rex3.com/CropsterFrames/99ZZZZ/21GPK1_RefrigeratorMagnet_LOGO_BR.png"
	                    }
                    }
                },
                "card_images": [
                    {
                        "name": "99ZZZZ_1001AF1",
                        "postion": 1,
                        "subject_name": "Don Johnson",
                        "url": "https://tcf-test.web2.rex3.com/api/getCropsterImage.php?imageName=99ZZZZ_1001AF1"
                    },
                    {
                        "name": "99ZZZZ_1001AF2",
                        "postion": 2,
                        "subject_name": "Philip Michael Thomas",
                        "url": "https://tcf-test.web2.rex3.com/api/getCropsterImage.php?imageName=99ZZZZ_1001AF1"
                    }
                ]
            }
        }
    }
}