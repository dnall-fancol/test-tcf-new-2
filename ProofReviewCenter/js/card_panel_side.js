function card_panel_side() {

    this.get_cps_display_row = function() {
        var cps_div = $('<div class="card_panel_side_wrapper '+this.proof_group_name_no_space+'" id="'+this.unique_str+'"></div>')
                            .append('<span class="cps_info"><input class="cps_chk" type="checkbox"/></span>')
                            .append('<span class="topps_card_id">'+this.topps_card_id+'</span>')
                            .append('<span class="card_panel_code">'+this.card_panel_code+'</span>')
                            .append('<span class="card_panel_side">'+this.card_panel_side+'</span>')
                            .append('<span class="cps_proof_status '+this.status+'">'+this.status_str+'</span>');

        let $subsetsBoardsFilterInput = $('#subsets_boards');
        const subsetBoardOptionVal = $subsetsBoardsFilterInput.val();

        var color = '';
        var partial_proof = '';
        if (subsetBoardOptionVal) {
            if (anno_center && this.status === 'NP' && this.hasOwnProperty('dt_created') && this.dt_created) {
                let dateCreated = new Date(this.dt_created).toLocaleDateString('en-US', {
                    month: 'numeric',
                    day: 'numeric',
                    year: '2-digit'
                })

                let displayDtCreated = ''

                if (anno_center.hasOwnProperty('job_jacket_department_name')
                    && anno_center.job_jacket_department_name
                    && anno_center.job_jacket_department_name !== 'Production') {
                    displayDtCreated = 'display_dt_created'
                }

                cps_div.append(`<span class="card_dt_created ${displayDtCreated}">Created ${dateCreated}</span>`)
            }

            if (subsetBoardOptionVal.startsWith('board_')) {
                if($.inArray(this.subset_id, partial_proof_subsets) >= 0 /*&& this.status != "NP"*/){
                    color = 'style="color:red;"';
                    partial_proof = '<img id="" class="partial_proof_subsets" title="Partial Proof Subset" style="margin-bottom: -5px;" width="18" height="16" src="../images/work.png">';
                }
                cps_div.append('<span class="cps_subset_group" '+color+'>'+this.subset_name+'</span>'+partial_proof);
            } else if (subsetBoardOptionVal.startsWith('subset_') && this.hasOwnProperty('board') && +this.board) {
                if($.inArray(this.subset_id, partial_proof_subsets) >= 0 /*&& this.status != "NP"*/){
                    color = 'style="color:red;"';
                    partial_proof = '<img id="" class="partial_proof_subsets" title="Partial Proof Subset" style="margin-bottom: -5px;" width="18" height="16" src="../images/work.png">';
                }
                cps_div.append('<span class="cps_subset_group">Board '+this.board+'</span>'+partial_proof); //DEV
            } else if (subsetBoardOptionVal.startsWith('team_') && this.hasOwnProperty('subset_name') && this.subset_name) {
                cps_div.append(`<span class="cps_subset_group">${this.subset_name}</span>`);
            } else if (subsetBoardOptionVal.startsWith('subset_') && this.hasOwnProperty('team') && this.team) {
                cps_div.append(`<span class="cps_subset_group">${this.team}</span>`);
            }
        }

        var side_disp = (this.card_panel_side == 'F' || this.card_panel_side == 'FR') ? 'FR' : 'BK';//DEV

        if (this.do_not_proof_side_id) {
            cps_div.append('<span class="card_do_not_proof" data-card-do-not-proof="' + this.do_not_proof_side_id + '">Do Not Proof</span>')
        }

        cps_div.append('<span class="card_active_status">' + this.get_active_status_str() + '</span>')
            .append('<span class="cps_licensor">' + this.get_licensor_img() + '</span>');

        if (user_role == 1 && side_disp != 'BK') {
            cps_div
                .append('<span class="cps_rampage"><input class="rampage_chk ram_' + this.project_code + '_' + this.topps_card_id + '_' + side_disp + '" data-img="' + this.project_code + '_' + this.topps_card_id + '_' + side_disp + '" type="checkbox" >No assets proceed w/o</span>');
        }

        var anno_div = $('<ol class="annotations"></ol>');

        $.each(this.annotations, function() {
            anno_div.append(this.get_row());
        });

        var cps_com_div = $('<ol class="cps_comments"></ol>');

        $.each(this.comments, function() {
            cps_com_div.append(this.get_row());
        });

        cps_div.append(anno_div);
        cps_div.append(cps_com_div);
        return cps_div;
    }

    this.get_licensor_img = function() {
        if(anno_center && anno_center.project_code) {
            var side_disp = (this.card_panel_side == 'F' || this.card_panel_side == 'FR') ? 'FR' : 'BK';
            var cpDispLic = (this.card_panel_code == 'A') ? '' : this.card_panel_code;
            
            var image_name_pu = this.project_code+'_'+this.topps_card_id+cpDispLic+this.card_panel_code+this.card_panel_side;
            if(this.card_panel_code == cpDispLic){
                image_name_pu =  this.project_code+'_'+this.topps_card_id+this.card_panel_code+this.card_panel_side;
            }

            //DEV1
            var paint_path = "../Dashboard/ShowLicensorPDF.php?name="+this.project_code+'_'+this.topps_card_id+cpDispLic+'_'+side_disp+'&subset='+this.project_code+'_'+this.subset_name.replace(/ /g, '_');
            paint_path = '"' + paint_path + '", "Show Licensor PDF", "menubar=0,resizable=1,width=920,height=850"'; 
            return "<a class=\"view_licensor\" href=\"../Dashboard/ShowLicensor.php?name="+this.project_code+'_'+this.topps_card_id+cpDispLic+'_'+side_disp+"\"><img class='view_licensor_img' title='View licensor' width=\"12\" height=\"12\" src=\"../images/eye2.png\"/></a> <img onclick='window.open("+paint_path+")' class=\"view_licensor_pdf\" title='View licensor' width=\"17\" height=\"17\" style='margin-bottom: -5px;' src=\"../images/paint.png\"/> <img id='"+image_name_pu+"' class='popup_img_PU' title='Pick Up' style=\"margin-bottom: -5px;\" width=\"24\" height=\"20\" src=\"../images/pu.png\"  onclick=\"PUScript('"+image_name_pu+"', '"+this.unique_str+"')\"/>";
        }
        return "";
    }

    this.get_anno_by_id = function(id) {
        var located = null;

        $.each(this.annotations, function() {
            if(this.id == id) {
                located = this;
                return false;
            }
        });

        return located;
    }

    this.add_annotations = function() {
        var that = this;
        $.each(this.annotations, function(k,v) {
            that.annotations[k] = $.extend({}, new card_panel_side_annotation(), v);
            that.annotations[k].add_comments();
            that.annotations[k].add_stets();

            if(categories_used_in_group && v.category_id)
                categories_used_in_group[v.category_id] = true;

            if(annotation_templates_used_in_group && v.template_id)
                annotation_templates_used_in_group[v.template_id] = true;
        });
    }

    this.add_comments = function() {
        var that = this;

        $.each(this.comments, function(k,v) {
            that.comments[k] = $.extend({}, new card_panel_side_comment(), v);
        });
    }

    this.add_annotation = function(new_anno) {
        var new_ = $.extend({}, new card_panel_side_annotation(), new_anno);
        this.annotations.push(new_);
        return new_;
    }

    this.get_active_status_str = function() {
        if(this.card_active)
            return "";
        else
            return "Inactive";
    }

    this.get_never_composed_str = function() {
        if(this.composed)
            return "";
        else
            return "Never Composed";
    }
}