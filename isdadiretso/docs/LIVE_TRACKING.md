# Live rider tracking

The customer sees the rider moving on a map; the rider sees the customer's pin, distance and ETA.

## One-time setup (existing database)
Run `database/migrations/2026_12_live_rider_tracking.sql` once in phpMyAdmin
(select the `isdadiretso` database, open the **SQL** tab, paste the file, **Go**).
Fresh installs get the columns from `database/schema.sql` automatically.

## How it works
| Who | Where | What happens |
|---|---|---|
| Rider | Delivery dashboard > order > *Interactive Route Map* | **Show my location** turns on GPS. After the order is marked **picked up**, tick **Share my live location with the customer**. The position is sent to `POST v1/deliveries/{id}/location` about every 5 seconds. **Navigate to customer** opens turn-by-turn directions in Google Maps. |
| Customer | Order page > **Live Rider Tracking** | Polls `GET v1/orders/{id}/tracking` every 5 seconds and moves the rider marker, showing distance and ETA. The page refreshes itself when the delivery status changes. |

Privacy: the position is stored only while the delivery is *picked up / out for delivery*, only the assigned rider can send it, only people who can view the order can read it, and it is erased when the delivery is marked delivered or failed.

## GPS needs HTTPS
Browsers only give a web page the phone's GPS on `https://` pages or on `localhost`.
For a real phone, expose the site over HTTPS, for example:
* `cloudflared tunnel --url http://localhost` (free, no account needed), or
* `ngrok http 80`

Open the HTTPS address it prints on the rider's phone (and on the customer's device).

## Demo without a phone or GPS
1. Admin assigns a rider; seller marks the order packed; rider marks it **picked up**.
2. On the rider's map press **Demo ride (no GPS)**. A test rider drives from the seller to the customer in about 3 minutes.
3. Open the same order as the customer in another browser window and watch the rider move.

Map tiles come from OpenStreetMap, so devices need internet access.
