UPDATE osle_history
SET sync_date = NOW(),
    note      = CONCAT(osle_history.note, ' - KR OVERRIDE')
WHERE osle_history.sync_date IS NULL
  AND (osle_history.user_id = 1 OR osle_history.user_id = 68)
  AND (osle_history.column_name = 'pickup_image_front' OR osle_history.column_name = 'pickup_image_back')
  AND DATE(osle_history.changed_date) > '2022-01-01'