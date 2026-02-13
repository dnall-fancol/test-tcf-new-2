1. Create Database named 'cumulus_mirror_topps_production'
2. Let Cumulus add tables, then pause mirror rebuild from Cumulus admin.
3. Add Image Billing Tables (from file 'create_image_billing_tables.sql')
4. Add User Defined Functions (from folder 'UserDefinedFunctions') which are accessed by Stored Procedures
5. Add Stored Procedures (from folder 'StoredProcedures') which are accessed by Triggers
6. Add Triggers (from folder 'Triggers')
7. Add Indexes (from file 'indexes.txt')
8. Resume mirror rebuild from Cumulus admin.
9. Done

