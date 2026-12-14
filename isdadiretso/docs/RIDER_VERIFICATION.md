# Rider sign-up and license verification

## One-time setup (existing database)
Run `database/migrations/2026_12_rider_verification.sql` once in phpMyAdmin (SQL tab of the `isdadiretso` database).
Riders that already exist stay verified. Fresh installs get the columns from `database/schema.sql`.
The folder `storage/private/rider-ids/` must be writable by Apache (it is on XAMPP by default).

## Flow
1. **Rider** opens *Login > Apply as a rider* (`index.php?page=register-rider`), fills in personal information, license number,
   license expiry date and uploads a photo of the driver's license, then submits.
2. The account is created as **pending**. The rider cannot log in or receive deliveries yet, and every admin gets a notification.
3. **Admin** opens *Rider Verification* in the admin menu, clicks **View driver's license**, compares the photo with the details,
   ticks the confirmation box and presses **Approve rider** (or **Reject** with a reason).
4. Approved: the account becomes active and the rider can log in. Rejected: the rider sees the reason when trying to log in.

## Privacy and safety
* The license photo is stored in `storage/private/rider-ids/` (blocked from direct web access) as a re-encoded JPEG.
* Only administrators can view it, through `GET v1/admin/riders/{id}/license-photo`. Every view is written to the audit log.
* Expired licenses cannot be approved. Duplicate license numbers and e-mails are rejected.
* An admin cannot activate a pending rider from the Users table; the application must be reviewed first.
