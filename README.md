# Friends Empire: Cricket Team Website

Developed by **Logikaal Technologies**.

Live scoreboard, squad, fixtures, points table and photo gallery, with a Bangla/English toggle and a password-protected admin panel. Built with plain PHP and JSON files, so it needs no database.

---

## বাংলা: সেটআপ গাইড

### যা লাগবে
- PHP 8.1 বা তার নতুন ভার্সন (যেকোনো সাধারণ shared hosting-এ থাকে)

### ধাপগুলো
1. সব ফাইল হোস্টিং-এর `public_html` (বা যেকোনো ফোল্ডারে) আপলোড করুন।
2. `config.example.php` ফাইলটা কপি করে নাম দিন `config.php`।
3. `config.php` খুলে `change-me` এর জায়গায় নিজের শক্ত পাসওয়ার্ড দিন।
4. `data/` আর `uploads/` ফোল্ডারে লেখার অনুমতি (permission 755 বা 775) দিন।
5. ব্রাউজারে সাইট খুলুন, উপরের **অ্যাডমিন** বাটনে চাপ দিয়ে পাসওয়ার্ড দিয়ে লগইন করুন।

### অ্যাডমিন প্যানেল থেকে যা করা যায়
- **লাইভ স্কোর:** দুই দলের নাম, স্কোর, ওভার, কে ব্যাট করছে, ম্যাচের অবস্থা (আসন্ন / লাইভ / শেষ) আর নোট। দর্শকদের পেজ প্রতি ৩ সেকেন্ডে নিজে থেকেই আপডেট হয়।
- **খেলোয়াড়:** নাম, ভূমিকা, জার্সি নম্বর
- **ম্যাচসূচি:** তারিখ, প্রতিপক্ষ, মাঠ, ফলাফল
- **পয়েন্ট টেবিল:** খেলা, জয়, হার, পয়েন্ট, নেট রান রেট (পয়েন্ট অনুযায়ী নিজে থেকেই সাজানো হয়)
- **ছবি:** JPG / PNG / WEBP / GIF, সর্বোচ্চ ৫ MB

### নিজের কম্পিউটারে চালাতে
```bash
php -S localhost:8000
```
তারপর ব্রাউজারে http://localhost:8000 খুলুন।

### নিরাপত্তা
- `config.php`, `data/*.json` আর `uploads/` এর ছবি git-এ যায় না (`.gitignore` দেখুন)।
- `data/.htaccess` বাইরে থেকে JSON ফাইল সরাসরি পড়া বন্ধ রাখে (Apache-এ)। `uploads/.htaccess` সেখানে কোনো PHP ফাইল চালাতে দেয় না।
- Nginx ব্যবহার করলে এই দুই ফোল্ডারের জন্য একই নিয়ম সার্ভার কনফিগে যোগ করুন।

---

## English: Setup guide

### Requirements
- PHP 8.1 or newer (available on any ordinary shared host)

### Steps
1. Upload all files to your host's `public_html` (or any folder).
2. Copy `config.example.php` to `config.php`.
3. In `config.php`, replace `change-me` with a strong password.
4. Make `data/` and `uploads/` writable by PHP (permissions 755 or 775).
5. Open the site, click **Admin** in the header, and log in with that password.

### What the admin panel can do
- **Live score:** team names, scores, overs, who is batting, status (upcoming / live / finished) and a note. Visitors' pages refresh it automatically every 3 seconds.
- **Players:** name, role, jersey number
- **Fixtures:** date, opponent, venue, result
- **Points table:** played, won, lost, points, NRR (sorted by points automatically)
- **Photos:** JPG / PNG / WEBP / GIF, up to 5 MB

### Run locally
```bash
php -S localhost:8000
```
Then open http://localhost:8000.

### Files
| File | Purpose |
|---|---|
| `index.html` | The whole site (Bangla/English, live score polling, admin panel) |
| `api.php` | JSON API: login, live score, players, fixtures, points table, photos |
| `config.php` | Admin password (private, not in git). Created from `config.example.php` |
| `data/` | Saved JSON data (`live.json`, `players.json`, `fixtures.json`, `points.json`, `photos.json`) |
| `uploads/` | Uploaded gallery photos |

### Security notes
- `config.php`, `data/*.json` and uploaded photos are kept out of git (see `.gitignore`).
- `data/.htaccess` blocks direct web access to the JSON files on Apache. `uploads/.htaccess` stops PHP from running in the uploads folder.
- On Nginx, add equivalent rules for those two folders in the server config.
- Admin actions need a login session plus a CSRF token, and failed logins are slowed down.
