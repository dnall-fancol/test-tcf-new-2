<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Vendors.php');
$vendorsTable = new Vendors();
$vendors = $vendorsTable->fetchAll();
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
		<title>Edit Retouch Vendors</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/jquery.tablesorter.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../ObjectManagementTools/ui/styles.css"/>
        <style type="text/css">
            #listing_wrap { width: 270px; float: left; }
            #edit_vendor { display: none; float: left; width: 300px; margin-left: 40px; }
            .input_wrap { clear: both; display: block; margin-bottom: 5px; float: right; }
            .input_wrap label { margin-right: 10px; }
            #add_vendor { padding: 0px !important; }
            #save_vendor { clear: both; float: right; padding: 1px 12px !important; }
        </style>
	</head>
<body>
 <div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <h4>Edit Retouch Vendors</h4>

            <div id="listing_wrap">
                <table cellpadding="0" cellspacing="0" id="listing">
                    <thead>
                        <tr>
                            <th>Company</th>
                        </tr>
                    </thead>
                    <tbody id="listing_wrapper"></tbody>
                </table>

                <a class="button2" href="javascript:;" id="add_vendor">Add Vendor</a>
            </div>

            <div id="edit_vendor">
                <span class="input_wrap" style="display: none;"><input type="hidden" id="vendor_id"/></span>
                <span class="input_wrap"><label>Company:</label> <input type="text" id="vendor_company"/></span>
                <span class="input_wrap"><label>Address 1:</label> <input type="text" id="vendor_address1"/></span>
                <span class="input_wrap"><label>Address 2:</label> <input type="text" id="vendor_address2"/></span>
                <span class="input_wrap"><label>City:</label> <input type="text" id="vendor_city"/></span>
                <span class="input_wrap"><label>State:</label> <input type="text" id="vendor_state"/></span>
                <span class="input_wrap"><label>Zip:</label> <input type="text" id="vendor_zip"/></span>
                <span class="input_wrap"><label>Country:</label> <input type="text" id="vendor_country"/></span>
 
                <a class="button2" href="javascript:;" id="save_vendor">Save</a>
            </div>
        </div>
</div>
<script type="text/javascript">
    var vendors = <?php echo json_encode($vendors->toArray()); ?>;

    $(document).ready(function() {
        $.each(vendors, function() {
            add_to_table(this);
        });
    });

    function find_vendor(id, return_index) {
        var vendor = null;
        var return_index = return_index || false;

        $.each(vendors, function(k,v) {
            if(id == v.id) {
                if(return_index)
                    vendor = k;
                else
                    vendor = v;

                return false;
            }
        });

        if(return_index && vendor === null)
            vendor = -1;

        return vendor;
    }

    function add_to_table(vendor) {
        var tr = $('<tr id="vendorid_'+vendor.id+'"></tr>')
            .append('<td><a href="javascript:;" class="edit_vendor">'+vendor.company+'</a></td>');

        $('#listing_wrapper').append(tr);
    }

    $('.edit_vendor').live('click', function() {
        var vendor_id = $(this).parent().parent().attr('id').split('_').pop();
        var vendor = find_vendor(vendor_id);

        if(vendor) {
            $.each(vendor, function(k,v) {
                $('#vendor_'+k).val(''+v);
            });

            $('#save_vendor').text('Save');
            $('#edit_vendor').show();
        }
    });

    $('#add_vendor').live('click', function() {
        $('.input_wrap').find('input').val('');
        $('#save_vendor').text('Add this vendor');
        $('#edit_vendor').show();
    });

    $('#save_vendor').live('click', function() {
        var vendor = {};

        $('.input_wrap').find('input').each(function() {
            var key = $(this).attr('id').split('_');
            key.remove(0);
            key = key.join("_");
            vendor[key] = $(this).val();
        });

        vendor = encodeURIComponent(JSON.stringify(vendor));

        $.ajax({
            type: "POST",
            url: "../Dashboard/DashMiscInfo.php",
            data: "update_vendor="+vendor,
            dataType: "json",
            success: function(data) {
                var vendor_index = find_vendor(data.id, true);

                if(vendor_index != -1) {
                    vendors[vendor_index] = data;
                    $('#vendorid_'+data.id).find('.edit_vendor').text(data.company);
                } else {
                    vendors.push(data);
                    add_to_table(data);
                }
            }
        });

        $('#edit_vendor').hide();
    });

    Array.prototype.remove = function(from, to) {
      var rest = this.slice((to || from) + 1 || this.length);
      this.length = from < 0 ? this.length + from : from;
      return this.push.apply(this, rest);
    };
</script>
<?php include('../includes/footer.php'); ?>