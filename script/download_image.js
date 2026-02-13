var $main_table = $('#main_table');
var $image_filters = $('#image_filters');
var $images_wrap = $('.img-down');
var $images_num_wrap = $('#images_num_wrap');
var $images_rows = $images_wrap.find('.tr-down');

var page_name_title = 'Download Images';
var show_img = [];

var updateRows = function () {
    $images_rows.show();
    var filter_statuses = {};

    $('.image_filter_input').each(function () {
        var $that_input = $(this);
        filter_statuses[$that_input.attr('id')] = $that_input.is(':checked');
    });

    $main_table.trigger('update');
    update_num_images();
};

$(document).ready(function () {
    var $image_filter_wrap = $('<div><label class="main_label">Search by Image Name:</label></div>');

    $image_filter_wrap.append('<span><input type="text" id="search_image_name" placeholder="Search" value=""><a id="searchIN" class="searchIN" style="border: #ccc 1px solid; padding: 2px; margin-left: -4px; cursor: pointer"><img src="../images/magnify.gif" title="Search by Image Name"></a></span>');

    $image_filters.append($image_filter_wrap)

    $('.image_filter_input, #card_id_filter, #tpia_pu_status_filter').change(updateRows);

    if (_preload_component) {
        $('#projects option[value=' + _project_id + ']').attr('selected', 'selected');
        $('#projects').change();
    }

    $main_table.tablesorter({
        widgets: ['zebra'],
    });

    $("#selectall").on("change", function () {
        $(".checkbox-case").prop("checked", this.checked);
    });

    $(".checkbox-case").on("click", function () {
        if ($(".checkbox-case").length == $(".checkbox-case:checked").length) {
            $("#selectall").prop("checked", true);
        } else {
            $("#selectall").prop("checked", false);
        }
    });

    $('#component_select').change(function () {
        $('.img-down').empty();
        $('#project_info_holder').append('<img width="14" src="../images/spinner.gif"/>');

        $.each(show_img, function (i, item) {
            item.abort();
        });
        if ($('#component_select').val() != 0) {
            window.location = "downloadImage.php?project_id=" + $('#project_licensor_select option:selected').val() + "&subset_id=" + $('#component_select').val();
        }
    });

    $('#searchIN').click(function () {
        window.location = "downloadImage.php?project_id=" + $('#project_licensor_select option:selected').val() + "&subset_id=" + $('#component_select').val() + "&image=" + $('#search_image_name').val();
    });

    $('#downloadSelect').click(function () {
        $.confirm({
            title: 'Confirm Download Selected',
            // content: '',
            type: 'succes',
            typeAnimated: true,
            columnClass: 'small',
            buttons: {
                cancel: function () {
                },
                addInQueue: {
                    text: 'Download Images',
                    btnClass: 'btn-red',
                    action: function () {
                        $("body").addClass("opacity-3");
                        $("body").addClass("opacity-3");
                        $(".loader").removeClass("dnone");

                        var dimg = '';
                        var down_img = [];
                        $('.checkbox-case:checked').each(function (index) {
                            dimg = $(this).attr("id").replace("img_", "d_");
                            down_img.push(dimg);

                        });
                        download_img(down_img, 1);
                        $("body").removeClass("opacity-3");
                        $("body").removeClass("opacity-3");
                        $(".loader").addClass("dnone");
                    }
                }
            }
        });
    });

    $('#select_subset_board').click(function () {
        //$reload_page = false;
        $('#component_select').empty();

        if ($('#select_subset_board u').text() == '(Show Boards Instead)') {
            $('#select_subset_board u').text('(Show Subsets Instead)');
            $('#component_select_label_wrap').text('Board');
            getBoards();
        } else {
            $('#select_subset_board u').text('(Show Boards Instead)');
            $('#component_select_label_wrap').text('Subset');
            getSubsets();
        }
    });

    update_num_images();
});

function update_num_images() {
    var total_images = $images_rows.length;
    var showing_images = $images_wrap.find('.tr-image').length;
    $images_num_wrap.text('Showing ' + showing_images + ' of ' + total_images + ' images.');
}

function download_img(down_img, i) {
    if (down_img.length > 0) {
        var temp = down_img[0];
        var filteredArray = down_img.filter(item => item !== temp);
        $('#' + temp).attr('target', '_blank');
        document.getElementById(temp).click();
        if (filteredArray.length > 0) {
            console.log(temp);
            console.log(filteredArray);
            i++;
            setTimeout(download_img(filteredArray, i), i * 5000);
        }
    }
}