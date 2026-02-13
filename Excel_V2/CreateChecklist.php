<?php include('../includes/doctype.php'); ?>
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
    <div id="main_content" class="fullwidth">

        <h2>Create A Checklist</h2>

        <div style="clear: both; margin-top: 15px; margin-bottom: 15px;">
            <input style='display: none;' class="change_dept" type="checkbox" id="preview" checked="checked" /> Preview Checklist

            <span id="doc_type_wrapper" style="margin-left: 15px;">
                as
                <input class="change_dept" style="margin-left: 15px;" type="radio" name="doc_type"
                       value="Excel" checked="checked" /> Excel
                <input class="change_dept" style="margin-left: 15px;" type="radio" name="doc_type" value="CSV" /> CSV
                <input class="change_dept" style="margin-left: 15px;" type="radio" name="doc_type" value="licensing" /> Licensing
                <input class="change_dept" style="margin-left: 15px;" type="radio" name="doc_type"
                       value="Estate-LicensorSampleListing" /> Estate-Licensor Sample Listing
            </span>

            <br />

            <!--<input class="change_dept" style="margin-top: 10px;" type="checkbox"
                    id="send_to_topps" /> Send Checklist to Topps.com-->
        </div>

        <select id="project" class="change_dept">
            <option value="0">Select Project</option>
            <?php
                $res_p = mysql_query("SELECT id, code, name FROM projects ORDER BY code");
                while($project = mysql_fetch_assoc($res_p)) {
                    echo "<option value='{$project['id']}'>{$project['code']} :: {$project['name']}</option>";
                }
            ?>
        </select>

        <div style="clear: both; margin-top: 15px;">
            <button id="submit_form" style="display: none;">Submit</button>
            <img id="loading" src="../images/spinner.gif" style="width: 16px; display: none"/>
        </div>

        <div id="results" style="clear: both; margin-top: 15px;"></div>
    </div>
</div>
<script type="text/javascript">
    $(document).ready(function() {

        function can_submit() {

            if($('#project').val() == 0) return false;

            if(!$('#preview').is(':checked')
                && !$('#send_to_topps').is(':checked')) {
                return false;
            }

            return true;
        }

        $('.change_dept').change(function() {

            if(!$('#preview').is(':checked'))
                $('#doc_type_wrapper').fadeOut();
            else
                $('#doc_type_wrapper').fadeIn();

            if(can_submit())
                $('#submit_form').fadeIn('slow');
            else
                $('#submit_form').fadeOut('fast');
        });

        $('#submit_form').click(function() {

            if(!can_submit()) {
                alert('Please check your settings.');
                return false;
            }

            $('#loading').show();
            $('#submit_form').hide();
            $('#results').empty();
            $('#email_sent_notifier').remove();

            var project_id = $('#project').val();
            var file_type = $('input:radio[name=doc_type]:checked').val().toLowerCase();
            var q_str = "";

            if($('#preview').is(':checked'))
                q_str += "&preview=1";

            if($('#send_to_topps').is(':checked'))
                q_str += "&send_to_topps=1";

            if(file_type == 'csv')
                q_str += "&csv=1";
            else if(file_type == 'licensing')
                q_str += "&licensing=1";
            else if(file_type == 'estate-licensorsamplelisting') {
                window.open('../Dashboard/LicensorFinishedCards.php?project_id='+project_id+'&download_on_load=1');
                $('#loading').hide();
                $('#submit_form').show();
                return;
            }

            $.ajax({
                type: "POST",
                url: "CreateChecklist_output.php",
                data: "username=<?php echo $User->username; ?>&project_id="+project_id+q_str,
                dataType: "json",
                success: function(data) {
                    //console.log(data);
                    $('#loading').hide();
                    $('#submit_form').show();
                    if(data.email_sent && data.email_sent === true) {
                        $('#results').append('<span id="email_sent_notifier" style="color: green; font-weight: 900;">Email Sent</span>');
                    }

                    if(data.to_dl_file && data.to_dl_file != "") {
                        window.location = data.to_dl_file;
                    }
                }
            });
        });
    });
</script>
<?php include('../includes/footer.php'); ?>