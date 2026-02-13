<?php
ini_set("max_execution_time", "160");
set_time_limit(160);

// if(isset($_POST['file']))
// {

    // var_dump($_FILES);
        // if($_POST['foldername']!="")
        // {
        //         $foldername=$_POST['foldername'];
        //         if(!is_dir($foldername))
        //                 mkdir($foldername);
        //         foreach($_FILES['files']['name'] as $i=>$name)
        //         {
        //                 if(strlen($_FILES['files']['name'][$i]) > 1)
        //                 {
        //                     var_dump($name);
        //                         // move_uploaded_file($_FILES['files']['tmp_name'][$i],$foldername.'/'.$name);
        //                 }
        //         }
        //         echo "Folder is uploaded successfully ..";
        // }
        // else
        // echo "Folder uploaded Failed!!";
// }


?>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <title>TCF :: Cropster Notes</title>
    <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css">
    <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css">
    <link rel="stylesheet" type="text/css" media="all" href="../css/subset_images_styles.css">
    <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css" media="screen">
    <link rel="stylesheet" type="text/css" media="all" href="../script/tablesorter-2.17.3/css/theme.default.css">
    <link rel="stylesheet" href="../css/subset_images_info.css">
    <style>
        #main_content li {
            padding: 1px 2px;
        }
        
        .btn {
                display: inline-block;
                font-weight: 400;
                color: rgb(33, 37, 41);
                text-align: center;
                vertical-align: middle;
                user-select: none;
                background-color: transparent;
                font-size: 1rem;
                line-height: 1.5;
                border-width: 1px;
                border-style: solid;
                border-color: transparent;
                border-image: initial;
                padding: 0.375rem 0.75rem;
                border-radius: 0.25rem;
                text-decoration: none !important;
                transition: color 0.15s ease-in-out 0s, background-color 0.15s ease-in-out 0s, border-color 0.15s ease-in-out 0s, box-shadow 0.15s ease-in-out 0s;
            }
            .btn-dark {
                color: #343a40 !important;
                background-color: transparent;
                background-image: none;
                border-color: #343a40;
            }
            .btn-dark:hover {
                color: #fff !important;
                background-color: #343a40;
                border-color: #343a40;
            }
            .alert-message{
                margin-top: 10px;
                font-weight: 600;
            }
            .d-none{display: none;}
    </style>
</head>

<body>
    <div id="contatiner">
        <div id="header">
            <div id="logo">
                <img src="../images/logo.png" title="Topps Card Factory">
            </div>
        </div>
        <div id="top_nav" class="nav_down bar_nav">
        </div>
        <div id="content">
            <div id="main_content" class="fullwidth">
                <h5>
                    Tree Report

                    <span id="project_info_holder">



                    <form method="post" id="form" enctype="multipart/form-data" action="https://toppscardfactory.rex3.com/treeReport.php">
                        Choose Directory:  <input type="file" id="files" name="dir_upload[]" webkitdirectory multiple />
                        <!-- <input type="submit" value="Upload"/> -->
                        
                        <a id="downloadCSV" class="btn btn-dark" style="margin-left: 20px;">
                            <img src='../images/download_xls.png' title='Download CSV Report' style='width: 20px; vertical-align: sub;'/>
                            Download CSV Report
                        </a>
                    </form>


                    

                    </span>

                </h5>

                <div class="alert-message d-none"></div>
                <h3 class="folder-title"></h3>
               
                <table id="main_table" class="tablesorter tablesorter-default dataTable" role="grid">
                    <thead>
                        <tr class="tablesorter-headerRow" role="row">
                            <th>#</th>
                            <th>Image</th>
                            <th>Type</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody id="images_wrap" aria-live="polite" aria-relevant="all">
                    </tbody>
                </table>
                <div>
                    <ul id="list"></ul>
                <?php 
                // echo '<pre>';
                //     var_dump($_FILES['dir_upload']['name']);
                 ?>
                </div>
            </div>
            <div id="dmsubset_holder_33867"></div>
        </div>
        
    </div>
    <div id="footer">
       
        <p>Powered by <a href="http://www.rex3.com">Rex3</a></p>
        <div id="header_search_input_wrap" style="display: none;">
            <input type="text" id="header_search_input">
            <ul id="header_search_results"></ul>
        </div>
    </div>

    <script src="../script/jquery-1.9.1.min.js"></script>
    <script src="../script/jquery-migrate-1.2.1.min.js"></script>

    <script type="text/javascript">
        $( document ).ready(function() {
            
            $('#files').on('change',function(e){
                var files = e.target.files;
                // console.log(files);
                var folder = [];
                var totals = 0;
                var pos = '';
                var title = '';
                var tr = '';
                var L1 = 0;
                var L2 = 0;
                var L3 = 0;
                var j = 1;
                

                for (let i=0; i<files.length; i++) {
                    var path = files[i].webkitRelativePath;
                    var result = path.split("/");                   
                    //    console.log(result);
                    console.log($.inArray(".DS_Store", result) != -1);
                    // if(result[1] != '.DS_Store'){
                    if($.inArray(".DS_Store", result) != false){
                        if(result[1] != '.DS_Store'){
                            if(title == ''){ title = result[0];}

                            var image_type = '';
                            if (result[2].indexOf('(') == -1) {
                                image_type = result[2].split(" ");
                            }else{     
                                image_type = result[2].split("(");
                            }
                            // console.log(image_type);
                            ty = $.trim(image_type[0]);
                            
                            if(ty == 'L1') L1++;
                            if(ty == 'L2') L2++;
                            if(ty == 'L3') L3++;
                            totals++;
                            tr = tr+'<tr><td>'+(j)+'</td><td>'+result[3]+'</td><td>'+image_type[0]+'</td><td>'+result[1]+'</td></tr>';
                            j++;
                        }
                    }
                    // console.log(totals);
                    // console.log(L1);
                    // console.log(L2);
                    // console.log(L3);
                     
                    
                }

                
                tr = tr+'<tr><td><b>Total:</b> '+(j-1)+'</td><td><b>L1:</b> '+L1+'</td><td><b>L2:</b> '+L2+'</td><td><b>L3:</b> '+L3+'</td></tr>';
                    $('.folder-title').html(title);  
                    $('#images_wrap').find('tr').remove().end().append(tr); 
            });

            
            
            // $('#searchIN').click(function () {
            //     console.log('aa');
            //     $.ajax({
            //         type: "GET",
            //         async: true,
            //         url: "_actionCropsterNotes.php",
            //         data: "function=search&option="+$('#search_image_name').val(),
            //         dataType: "text",
            //         success: function(msg) {
            //             // console.log(msg);
            //             $('#images_wrap').find('tr').remove().end().append(msg);                              
            //         }
            //     });
            // });

            


        });

        $('#downloadCSV').click(function(event) {
            event.preventDefault();
            var titles = [];
            var data = [];

            /*
            * Get the table headers, this will be CSV headers
            * The count of headers will be CSV string separator
            */
            $('.dataTable th').each(function() {
                titles.push($(this).text());
            });
console.log(titles);
            /*
            * Get the actual data, this will contain all the data, in 1 array
            */
            $('.dataTable td').each(function() {
                data.push($(this).text());
            });
            
            /*
            * Convert our data to CSV string
            */
            var CSVString = prepCSVRow(titles, titles.length, '');
            CSVString = prepCSVRow(data, titles.length, CSVString);

            /*
            * Make CSV downloadable
            */
            var downloadLink = document.createElement("a");
            var blob = new Blob(["\ufeff", CSVString]);
            var url = URL.createObjectURL(blob);
            downloadLink.href = url;
            downloadLink.download = "Images_Report.csv";

            /*
            * Actually download CSV
            */
            document.body.appendChild(downloadLink);
            downloadLink.click();
            document.body.removeChild(downloadLink);

            $('.alert-message').removeClass('d-none');
            $('.alert-message').html('<center><font color="#FF0000"><big><strong>Your Report was downloaded.</strong></big></font></center>');  
            setTimeout(function() { 
                $('.alert-message').addClass('d-none');
            }, 10000);

        });

   /*
    * Convert data array to CSV string
    * @param arr {Array} - the actual data
    * @param columnCount {Number} - the amount to split the data into columns
    * @param initial {String} - initial string to append to CSV string
    * return {String} - ready CSV string
    */
    function prepCSVRow(arr, columnCount, initial) {
    var row = ''; // this will hold data
    var delimeter = ','; // data slice separator, in excel it's `;`, in usual CSv it's `,`
    var newLine = '\r\n'; // newline separator for CSV row

    /*
    * Convert [1,2,3,4] into [[1,2], [3,4]] while count is 2
    * @param _arr {Array} - the actual array to split
    * @param _count {Number} - the amount to split
    * return {Array} - splitted array
    */
    function splitArray(_arr, _count) {
        var splitted = [];
        var result = [];
        _arr.forEach(function(item, idx) {
        if ((idx + 1) % _count === 0) {
            splitted.push(item);
            result.push(splitted);
            splitted = [];
        } else {
            splitted.push(item);
        }
        });
        return result;
    }
    var plainArr = splitArray(arr, columnCount);
    // don't know how to explain this
    // you just have to like follow the code
    // and you understand, it's pretty simple
    // it converts `['a', 'b', 'c']` to `a,b,c` string
    plainArr.forEach(function(arrItem) {
        arrItem.forEach(function(item, idx) {
        row += item + ((idx + 1) === arrItem.length ? '' : delimeter);
        });
        row += newLine;
    });
    return initial + row;
    }

    </script>
    
</body>

</html>
