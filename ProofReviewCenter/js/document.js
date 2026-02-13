function doc() {
    this.id = 0;
    this.name = "";
    this.uploaded_name = "";
    this.returned_name = "";
    this.pages = [];
    this.version = 1;
    this.document_type_id = 1;
    this.project = {};
    this.published = 0;
    this.assigned_to = 0;
    this.downloaded_by = 0;
    this.downloaded_by_user = {};
    this.returned = 0;
    this.dt_returned = '';
    this.subset_selecter = $('<select multiple class="page_subset_chooser"></select>');
    this.return_errors = [];
    this.previous_version_ids = [];

    this.setup_design = function() {
        this.get_project_from_name();
        this.get_available_components_and_subsets();
        this.parse_upload_data_response();
    }

    this.add_page = function(new_page) {
        var page = $('<div id="page_'+new_page.guid+'" class="page"></div>')
                            .append('<div class="page_number">Page '+new_page.page_number+'</div>')
                            .append('<div class="page_thumbnail"><img src="'+new_page.image+'"/></div>')
                            .append($(this.subset_selecter).clone());

        $('#page_wrapper').append(page);

        $.each(new_page.categories, function() {
            var that = this;
            $('#page_'+new_page.guid).find('.page_subset_chooser option').each(function(){
                if (this.value == that.category_id) {
                    $("#page_"+new_page.guid+" option[value='"+that.category_id+"']").attr('selected', 'selected');
                    return false;
                }
            });
        });

        this.pages.push(new_page);
    }

    this.remove_page = function(to_delete_gui_id) {
        $.each(this.pages, function(page_key, page) {
             if(page.guid == to_delete_gui_id) {
                 this.pages.remove(page_key);
                 $('#page_'+page.guid).remove();
                 return false;
             }
        });
    }

    this.verify_before_save = function() {
        var errors = [];

        $.each(this.pages, function() {
            if(this.categories.length == 0) {
                errors.push('Page '+this.page_number+' has no subsets selected');
            }
        });

        return errors;
    }

    this.return_to_rex = function() {
        this.returned = 1;

        $.ajax({
            type: "POST",
            url: "../ProofReviewCenter/class.DesignMaster.php",
            data: "return_document_to_rex_no_upload="+this.id,
            dataType: "json",
            success: function(data) {

            }
        });
    }

    this.change_assignment = function(new_assignment_id) {
        this.assigned_to = new_assignment_id;
        change_assignment_shared(this.id, this.assigned_to, 'redirect_dm_list', this.document_type_id);
    }

    this.find_page = function(page_id) {
        var page = false;

        $.each(this.pages, function() {
            if(this.id == page_id) {
                page = this;
                return false;
            }
        });

        return page;
    }

    this.check_if_returnable = function() {
        this.return_errors.length = 0;
        var that = this;

        if(this.returned == 1) {
            this.return_errors.push('This file has already been returned');
        }

        $.each(this.pages, function() {
            var that_page = this;

            if(this.status == 'P') {
                that.return_errors.push('Please make a decision on page '+this.page_number);
            }

            if(this.status == 'R' && this.annotations.length == 0) {
                that.return_errors.push('Please provide an annotation for page '+this.page_number);
            }

            /*if(this.status == 'A' && this.annotations.length > 0) {
                that.return_errors.push('Approved pages cannot have annotations. Please review page '+this.page_number);
            }*/

            /*if(!this.possible_panel_config || !this.possible_panel_config.panel_code) {
                that.return_errors.push('Please setup panel options for page '+this.page_number);
            }*/

            var star_error = false;

            $.each(this.annotations, function() {
                if(this.star == 1 && star_error == false) {
                    that.return_errors.push('Please remove stars on page '+that_page.page_number);
                    star_error = true;
                }
            });
        });
    }

    this.save = function() {
        var encoded_pages = JSON.stringify(this.pages);
        var that = this;

        $.ajax({
            type: "POST",
            url: "../includes/class.Document.php",
            data: "create_document=1&doc_project_id="+this.project.id+"&doc_name="+this.name+"&doc_uploaded_name="+this.uploaded_name+"&doc_version="+this.version+"&document_type_id="+this.document_type_id+"&doc_pages="+encoded_pages+"",
            dataType: "json",
            success: function(data) {
                that.id = data.id;
                $('#loading_create').fadeOut('fast');
                $('#create_wrapper').slideUp('fast');
                $('#project_final').html('You are uploading design master files for: '+that.project.code+' - '+that.project.name);
                $('#file_final').html('File name: '+that.uploaded_name);
                $('#finalize_proofset').fadeIn();
            }
        });
    }

    this.subset_select_edit = function(page_guid, selected_arr) {
        var that = this;
        $.each(this.pages, function(k,v) {
            if(v.guid == page_guid) {
                that.pages[k].remove_all_selected_categories();
                $.each(selected_arr, function(k_,v_) {
                    that.pages[k].add_selected_category(v_);
                });
                return false;
            }
        });
    }

    this.parse_upload_data_response = function() {
        var that = this;

        if(upload_data_response['pages'].length == 0) {
            $('#create_wrapper').empty().append('This design master could not be parsed. Please contact support.');
            return;
        }

        $.each(upload_data_response['pages'], function() {
            var new_page = new document_page();
            new_page.guid = guidGenerator();
            new_page.image = this.image;
            new_page.page_number = this.page_number;
            new_page.cumulus_record_id = (this.cumulus_record_id) ? this.cumulus_record_id : 0;

            $.each(this.suggested_categories, function() {
                new_page.add_selected_category(this);
            });

            that.add_page(new_page);
        });
    }

    this.get_project_from_name = function() {
        var project_, name_ = this.name;

        $.each(available_projects, function() {
            if(name_.indexOf(this.code) !== -1) {
                project_ = this;
                return false;
            }
        });

        this.project = project_;
    }

    this.get_available_components_and_subsets = function() {
        var that = this;

        $.ajax({
            type: "POST",
            url: "../includes/class.Document.php",
            data: "get_available_components_and_subsets="+this.project.id,
            dataType: "json",
            async: false,
            success: function(data) {
                that.project.components = data;

                $.each(that.project.components, function() {
                    $(that.subset_selecter).append('<option disabled value="'+this.id+'">'+this.name+'</option>');
                    $.each(this.subsets, function() {
                        $(that.subset_selecter).append('<option value="'+this.id+'">'+this.name+'</option>');
                    });
                });
            }
        });
    }

    this.load_document = function(document_id) {
        var that = this;

        $.ajax({
            type: "POST",
            url: "../includes/class.Document.php",
            data: "load_document="+document_id,
            dataType: "json",
            async: false,
            success: function(data) {

                if(data.no_doc_found) {
                    $('#content').empty().append('No document could be found.');
                    return;
                }

                that.id = data.id;
                that.document_type_id = data.document_type_id;
                that.published = data.published;
                that.assigned_to = data.assigned_to;
                that.downloaded_by = data.downloaded_by;
                that.downloaded_by_user = data.downloaded_by_user;
                that.project = data.project;
                that.name = data.name;
                that.version = data.version;
                that.uploaded_name = data.uploaded_name;
                that.returned_name = data.returned_name;
                that.returned = data.returned;
                that.dt_returned = data.dt_returned;

                $.each(data.pages, function() {
                    var new_page = new document_page();
                    new_page.set_properties(this);

                    that.pages.push(new_page);
                });
            }
        });
    }

    this.load_previous_versions = function() {
        var previousVersions = [];
        $.each(this.previous_version_ids, function() {
            var prevDoc = new doc();
            prevDoc.load_document_from_dm(this);
            previousVersions.push(prevDoc);
        });
        return previousVersions;
    }

    this.load_document_from_dm = function(document_id) {
        var that = this;

        $.ajax({
            type: "POST",
            url: "../ProofReviewCenter/class.DesignMaster.php",
            data: "load_dm="+document_id,
            dataType: "json",
            async: false,
            success: function(data) {
                if(data.no_doc_found) {
                    $('#content').empty().append('No document could be found.');
                    return;
                }

                that.id = data.id;
                that.document_type_id = data.document_type_id;
                that.published = data.published;
                that.assigned_to = data.assigned_to;
                that.downloaded_by = data.downloaded_by;
                that.downloaded_by_user = data.downloaded_by_user;
                that.project = data.project;
                that.name = data.name;
                that.version = data.version;
                that.uploaded_name = data.uploaded_name;
                that.returned_name = data.returned_name;
                that.returned = data.returned;
                that.dt_returned = data.dt_returned;
                that.uploaded_by = data.uploaded_by;

                that.previous_version_ids = data.previous_version_ids;

                $.each(data.pages, function() {
                    var new_page = new document_page();
                    new_page.set_properties(this);

                    that.pages.push(new_page);
                });
            }
        });
    }

    this.format_dt = function(dt) {
        var Date_ = moment(dt);
        return Date_.format('M/D/YYYY');
    }
}