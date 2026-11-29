> **Expo SDK 58 upgrade:** Read `START_HERE_SDK58.md` first. Node.js 22.13+ required.

# Richsonic ServiceHub — XAMPP + React Native Expo

## Included
- `api/`: PHP 8+ PDO/MySQL JSON API, bearer-token login, user/admin roles, jobs, history, GPS and authenticated photo upload
- `api/schema.sql`: full MySQL database schema
- `app/`: Expo React Native Android app, login/register, dashboards, job creation, GPS, photo picker, admin status updates

## Local installation
1. Start Apache + MySQL in XAMPP.
2. In phpMyAdmin SQL editor run `api/schema.sql`.
3. Copy `api` to `C:\xampp\htdocs\richsonic_api`.
4. Copy `config.example.php` to `config.php` and set DB credentials. Do NOT upload config.example.php to public sites.
5. Visit `http://localhost/richsonic_api/index.php?action=health`.
6. Run `ipconfig` to find your laptop Wi-Fi IPv4 address.
7. Set `app/config.js` API_URL to `http://YOUR_IPV4/richsonic_api/index.php`.
8. In `app`, run `npm install`, `npx expo install --fix`, then `npx expo start --clear`.
9. Use Expo Go on an Android phone on the same Wi-Fi network. Allow Apache through Windows Firewall on private networks only.
10. Register a user. To promote a trusted account to admin, use SQL Editor: `UPDATE users SET role='admin' WHERE email='your-admin-email@example.com';` Never provide admin promotion through a public registration endpoint.

## Online deployment
1. Purchase PHP 8+ hosting with MySQL, HTTPS, file uploads, and PDO MySQL support.
2. Create a production database/user in the hosting panel. Import schema.sql (change database selection in SQL file if hosting provider assigns a different database name).
3. Upload `api` contents to your desired HTTPS path; create a secure `config.php` with production credentials. Remove `config.example.php` and `schema.sql` from the public web root after setup.
4. Verify `https://your-domain.example/richsonic_api/index.php?action=health`.
5. Update `app/config.js` to the HTTPS API endpoint. Rebuild APK after changing this URL.
6. Run `npm install -g eas-cli`, `eas login`, `eas build:configure`, `eas build -p android --profile preview`.
7. Download the resulting APK and install it on Android. For Play Store, use the production AAB build and Play Console.

## Security and limitations
- Development starter: review/test before real customer deployment. HTTPS mandatory for public deployment.
- API uses 30-day bearer tokens stored in Expo SecureStore, and PHP password_hash/password_verify.
- Admin role is assigned by a trusted database administrator, not self-registration.
- Private photos are protected via authenticated PHP endpoint. The included UI uploads photos but does not yet display them in a gallery.
- No email verification, password reset, rate limiting, push notifications, or offline sync. Add these before a large-scale rollout.
- Backend job listing is limited to the most recent 300 records; add pagination for scale.
- Back up the database and uploaded files regularly; configure file size limits and hosting permissions.
- For production, place uploaded files outside the web root if your hosting allows it; otherwise keep `.htaccess` denial and verify direct URLs return 403.
- This is an implementation starter, not an independently device-tested release.
