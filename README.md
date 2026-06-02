# Clinic / Nurse Inventory System

## Default Login
- Username: `admin`
- Password: `admin123`

## Setup for new installation
1. Copy `nurse_inventory_system` folder to `C:\wamp64\www\`.
2. Open phpMyAdmin.
3. Import `sql/setup.sql`.
4. Open: `http://localhost/nurse_inventory_system/login.php`.

## Upgrade existing installation
If you already imported an older version, import this file in phpMyAdmin:

`sql/upgrade_priority_features.sql`

This adds:
- Audit trail / activity logs
- Employee masterlist
- Medicine batch/supplier/expiry date
- Medicine transaction history previous/new stock

## Added Priority Features
1. **Audit Trail / Activity Logs**
   - Tracks create, update, delete, restock, and consultation actions.
   - Admin only: `Audit Logs` menu.

2. **Medicine Transaction History**
   - Tracks ADD, DEDUCT, RETURN, and ADJUST.
   - Shows previous stock and new stock.

3. **Dashboard Charts**
   - Monthly consultations
   - Top diagnosis
   - Top medicines used
   - Low stock, expiry, missing data indicators

4. **Expiration Monitoring**
   - Batch number
   - Supplier
   - Expiry date
   - Expired / expiring soon alerts

5. **Employee Masterlist Integration**
   - Employee masterlist module
   - Employee No. auto-fill in consultation entry
   - Consultation entry auto-adds new employees when employee no. is used

## Notes
- Medicines used in consultations cannot be deleted to protect history.
- Deleting a consultation returns deducted medicine stock.
- Excel export uses `.xls` HTML format for easy opening in Microsoft Excel.
