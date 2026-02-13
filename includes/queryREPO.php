
// NUMBER OF TIMES TOPPS CARD ID IS IN PROJECT

SELECT ca.topps_card_id, pr.code, su.name, COUNT(*) AS number_times_in_project
FROM projects pr
INNER JOIN components co ON pr.id = co.project_id
INNER JOIN subsets su ON co.id = su.component_id
INNER JOIN cards ca ON su.id = ca.subset_id
where pr.code='11AGBB'
GROUP BY ca.topps_card_id ORDER BY `number_times_in_project` DESC

// GET DETATILS OF DUPLICATE BY PROJECT / TOPPS CARD ID

SELECT pr.code, su.name, ca.topps_card_id, ca.active
FROM projects pr
INNER JOIN components co ON pr.id = co.project_id
INNER JOIN subsets su ON co.id = su.component_id
INNER JOIN cards ca ON su.id = ca.subset_id
where pr.code='11AGBB' AND ca.topps_card_id='6401'

// ROLLUP IMPOSITION SLOTS - 1 SLOT PER CARD

imposition_id, project_code, card_player, subset_id, topps_card_id, active, panel_code, project_id, rampage_name, orientation, subset_name, proof_by_board, board, card_id, card_panel_id, num_up

SELECT
    isl.imposition_id,
    isl.project_code,
    isl.card_player,
    rdm.subset_id,
    rdm.topps_card_id,
    rdm.active,
    rdm.panel_code,
    rdm.project_id,
    rdm.rampage_name,
    rdm.orientation,
    su.name AS subset_name,
    su.proof_by_board,
    cp.board,
    ca.id AS card_id,
    isl.rdmname AS card_panel_id,
    COUNT(*) AS num_up
FROM imposlots isl
INNER JOIN rdm_files rdm ON isl.rdmname = rdm.id1
INNER JOIN subsets su ON rdm.subset_id = su.id
INNER JOIN subset_panels sp ON su.id = sp.subset_id
                            AND sp.panel_code = rdm.panel_code
INNER JOIN cards ca ON ca.subset_id = su.id
                    AND ca.topps_card_id = rdm.topps_card_id
INNER JOIN card_panels cp ON sp.id = cp.subset_panel_id
                          AND cp.card_id = ca.id
GROUP BY rdm.project_id, isl.rdmname

// USED ROLLED UP IMPOSITION SLOTS TO BRING IN THE STATUSES

SELECT
    isru.imposition_id,
    lcps.panel_side,
    SUM(IF(lcps.status = 'R',1,0)) AS rejected,
    SUM(IF(lcps.status = 'A',1,0)) AS approved,
    SUM(IF(lcps.status = 'P',1,0)) AS pending,
    SUM(IF(lcps.status IS NULL,1,0)) AS not_proofed
FROM _impo_slots_rolled_up isru
INNER JOIN _latest_card_panel_side_status lcps ON lcps.project_id = isru.project_id
                                               AND lcps.topps_card_id = isru.topps_card_id
                                               AND lcps.panel_code = isru.panel_code
WHERE isru.project_code='11AGBB'
GROUP BY isru.imposition_id, lcps.panel_side