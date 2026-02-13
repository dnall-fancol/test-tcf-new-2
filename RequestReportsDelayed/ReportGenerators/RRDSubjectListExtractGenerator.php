<?php

require_once('RRDReportGeneratorAbstract.php');

class RRDSubjectListExtractGenerator extends RRDReportGeneratorAbstract
{
    public function generate()
    {
        $settings = $this->getSettings();

        if (isset($settings['project_code']) && strlen(trim($settings['project_code'])) > 0) {
            $codeWhere = " projects.code = '{$settings['project_code']}' ";
            $this->fileNameAppend = "PROJECT_{$settings['project_code']}";
        } else if (isset($settings['cy']) && strlen(trim($settings['cy'])) > 0) {
            $codeWhere = " projects.code like '{$settings['cy']}%' ";
            $this->fileNameAppend = "CY{$settings['cy']}";
        } else {
            $codeWhere = " projects.code like '" . date('y') . "%' ";
            $this->fileNameAppend = "CURYEAR";
        }

        $res = mysql_query("select projects.code as project_code,
               projects.name                  as project_name,
               projects.active                as active_project,
               projects.shipped_product,
               components.name                as component_name,
               subsets.name                   as subset_name,
               cards.topps_card_id,
               subset_panels.panel_code,
               subset_panels.num_images_front as panel_num_images_front,
               subset_panels.num_images_back  as panel_num_images_back,
               card_types.name                as card_type,
               card_subject_auto_types.name   as auto_type,
               card_subject_relic_types.name   as relic_type,
               card_subjects.subject_number,
               card_subjects.plate_number,
               card_subjects.card_number,
               card_subjects.first_name,
               card_subjects.last_name,
               card_subjects.team,
               card_subjects.position,
               card_subjects.card_title,
               card_subjects.form,
               card_subjects.orientation,
               card_subjects.board,
               card_subjects.inactive,
               card_subjects.legal,
               card_subjects.rex_var_1,
               card_subjects.rex_var_2,
               card_subjects.rex_var_3,
               card_subjects.rex_var_4,
               card_subjects.rex_var_5,
               card_subjects.rex_var_6,
               card_subjects.rex_var_7,
               card_subjects.rex_var_8,
               card_subjects.rex_var_9,
               card_subjects.rex_var_10,
               card_subjects.rex_var_11,
               card_subjects.rex_var_12,
               card_subjects.rex_var_13,
               card_subjects.rex_var_14,
               card_subjects.rex_var_15,
               card_subjects.rex_var_16,
               card_subjects.rex_var_17,
               card_subjects.rex_var_18,
               card_subjects.rex_var_19,
               card_subjects.rex_var_20,
               card_subjects.rex_var_21,
               card_subjects.rex_var_22,
               card_subjects.rex_var_23,
               card_subjects.rex_var_24,
               card_subjects.rex_var_25,
               card_subjects.alternate,
               card_subjects.exclude_from_checklist,
               card_subjects.pickup_image_front,
               card_subjects.pickup_image_back,
               card_subjects.pickup_variable_front,
               card_subjects.pickup_variable_back,
               card_subjects.pickup_card_front,
               card_subjects.pickup_card_back,
               card_subjects.date_added,
               card_subjects.do_not_compose,
               card_subjects.total_card_quantity,
               card_subjects.sell_sheet_image,
               card_subjects.inscription,
               card_subjects.box_image,
               card_subjects.quantity_1,
               card_subjects.quantity_2,
               card_subjects.quantity_3,
               card_subjects.quantity_4,
               card_subjects.quantity_5,
               card_subjects.quantity_6,
               card_subjects.quantity_7,
               card_subjects.quantity_8,
               card_subjects.quantity_9,
               card_subjects.quantity_10,
               card_subjects.quantity_11,
               card_subjects.quantity_12,
               card_subjects.quantity_13,
               card_subjects.quantity_14,
               card_subjects.quantity_15,
               card_subjects.quantity_16,
               card_subjects.quantity_17,
               card_subjects.quantity_18,
               card_subjects.quantity_19,
               card_subjects.quantity_20,
               card_subjects.alternate_quantity_1,
               card_subjects.alternate_quantity_2,
               card_subjects.alternate_quantity_3,
               card_subjects.alternate_quantity_4,
               card_subjects.alternate_quantity_5,
               card_subjects.alternate_quantity_6,
               card_subjects.alternate_quantity_7,
               card_subjects.alternate_quantity_8,
               card_subjects.alternate_quantity_9,
               card_subjects.alternate_quantity_10,
               card_subjects.topps_subject_id,
               card_subjects.auto_total,
               card_subjects.quantity_base,
               card_subjects.quantity_parallel_1,
               card_subjects.quantity_parallel_2,
               card_subjects.quantity_parallel_3,
               card_subjects.quantity_parallel_4,
               card_subjects.quantity_parallel_5,
               card_subjects.quantity_parallel_6,
               card_subjects.quantity_parallel_7,
               card_subjects.quantity_parallel_8,
               card_subjects.quantity_parallel_9,
               card_subjects.quantity_parallel_10,
               card_subjects.quantity_parallel_11,
               card_subjects.quantity_parallel_12,
               card_subjects.quantity_parallel_13,
               card_subjects.quantity_parallel_14,
               card_subjects.quantity_parallel_15,
               card_subjects.quantity_parallel_16,
               card_subjects.quantity_parallel_17,
               card_subjects.quantity_parallel_18,
               card_subjects.quantity_parallel_19,
               card_subjects.quantity_parallel_20,
               card_subjects.quantity_parallel_21,
               card_subjects.quantity_parallel_22,
               card_subjects.quantity_parallel_23,
               card_subjects.quantity_parallel_24,
               card_subjects.quantity_parallel_25,
               card_subjects.quantity_parallel_26,
               card_subjects.quantity_parallel_27,
               card_subjects.quantity_parallel_28,
               card_subjects.quantity_parallel_29,
               card_subjects.quantity_parallel_30,
               card_subjects.quantity_parallel_31,
               card_subjects.quantity_parallel_32,
               card_subjects.quantity_parallel_33,
               card_subjects.quantity_parallel_34,
               card_subjects.quantity_parallel_35,
               card_subjects.quantity_parallel_36,
               card_subjects.quantity_parallel_37,
               card_subjects.quantity_parallel_38,
               card_subjects.quantity_parallel_39,
               card_subjects.quantity_parallel_40,
               card_subjects.quantity_parallel_41,
               card_subjects.quantity_parallel_42,
               card_subjects.quantity_parallel_43,
               card_subjects.quantity_parallel_44,
               card_subjects.quantity_parallel_45,
               card_subjects.quantity_parallel_46,
               card_subjects.quantity_parallel_47,
               card_subjects.quantity_parallel_48,
               card_subjects.quantity_parallel_49,
               card_subjects.quantity_parallel_50,
               (select proof_sets.date_published
                from proof_sets
                         inner join proof_set_pages on proof_sets.id = proof_set_pages.proof_set_id
                         inner join proof_set_types on proof_sets.proof_set_type = proof_set_types.id
                where proof_set_pages.card_panel_id = card_panels.id
                  and proof_sets.date_published != '0000-00-00 00:00:00'
                  and proof_sets.licensor_num = 0
                  and (proof_set_types.name = 'subset' or proof_set_types.name = 'board')
                order by proof_sets.id DESC
                limit 1)                      AS lastest_regular_proofset_on,
               (select proof_sets.date_published
                from proof_sets
                         inner join proof_set_pages on proof_sets.id = proof_set_pages.proof_set_id
                         inner join proof_set_types on proof_sets.proof_set_type = proof_set_types.id
                where proof_set_pages.card_panel_id = card_panels.id
                  and proof_sets.date_published != '0000-00-00 00:00:00'
                  and proof_sets.licensor_num = 0
                  and proof_set_types.name = 'imposed'
                order by proof_sets.id DESC
                limit 1)                      AS last_imposed_proofset,
               (CASE
                    WHEN card_panels.board != 0 THEN
                        (select topps_daily_schedule_cell_parts.raw_value
                         from topps_daily_schedule_cell_parts
                                  inner join topps_daily_schedule_cells
                                             on topps_daily_schedule_cell_parts.cell_id = topps_daily_schedule_cells.id
                                  inner join topps_daily_schedule_rows
                                             on topps_daily_schedule_cells.row_id = topps_daily_schedule_rows.id
                         where topps_daily_schedule_rows.manually_hidden = 1
                           and topps_daily_schedule_rows.project_id = projects.id
                           and topps_daily_schedule_rows.board = card_panels.board
                           and (topps_daily_schedule_cell_parts.raw_value like '%shipped%' or
                                topps_daily_schedule_cell_parts.raw_value like '%gcp%' or
                                topps_daily_schedule_cell_parts.raw_value like '%files sent%')
                         order by topps_daily_schedule_cell_parts.id desc
                         limit 1)
                    ELSE
                        (select topps_daily_schedule_cell_parts.raw_value
                         from topps_daily_schedule_cell_parts
                                  inner join topps_daily_schedule_cells
                                             on topps_daily_schedule_cell_parts.cell_id = topps_daily_schedule_cells.id
                                  inner join topps_daily_schedule_rows
                                             on topps_daily_schedule_cells.row_id = topps_daily_schedule_rows.id
                         where topps_daily_schedule_rows.manually_hidden = 1
                           and topps_daily_schedule_rows.subset_id = subsets.id
                           and (topps_daily_schedule_cell_parts.raw_value like '%shipped%' or
                                topps_daily_schedule_cell_parts.raw_value like '%gcp%' or
                                topps_daily_schedule_cell_parts.raw_value like '%files sent%')
                         order by topps_daily_schedule_cell_parts.id desc
                         limit 1)
                   END)                       AS shipped_note
        from card_subjects
                 left join card_subject_auto_types on card_subject_auto_types.id = card_subjects.auto_type_id
                 left join card_subject_relic_types on card_subject_relic_types.id = card_subjects.relic_type_id
                 inner join card_panels on card_panels.id = card_subjects.card_panel_id
                 inner join subset_panels on subset_panels.id = card_panels.subset_panel_id
                 inner join card_types on card_types.id = subset_panels.card_type_required
                 inner join cards on cards.id = card_panels.card_id
                 inner join subsets on subsets.id = cards.subset_id
                 inner join components on components.id = subsets.component_id
                 inner join projects on projects.id = components.project_id
        where
            {$codeWhere}
        order by projects.code,
                 components.name,
                 subsets.name,
                 cards.topps_card_id,
                 card_subjects.subject_number,
                 card_subjects.plate_number
        
        ");

        $this->outputCsv($res);
    }
}