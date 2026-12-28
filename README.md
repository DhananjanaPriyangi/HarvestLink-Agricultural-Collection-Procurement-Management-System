<p align="center"><img src="assets/img/logo.png" alt="HarvestLink" width="280"></p>

# HarvestLink: Green-Leaf, Spice and Flower Collection and Payment Portal

> CTEC 31013 Web Programming II · Group Project · University of Kelaniya

HarvestLink replaces the paper ledgers and passbooks of regional buying companies in Sri Lanka with a web portal for
**collecting produce from smallholder farmers, calculating exact net weights, tracking advances and preparing monthly payments**.

**Crops (kg, fresh or dried):** Tea · Cinnamon · Cardamom · Cloves · Butterfly Pea · Hibiscus · Jasmine

**Built with:** HTML5, CSS, pure JavaScript (AJAX), pure PHP (PDO), MySQL, XML + XSD, SVG and video. No PHP or JavaScript libraries.

## Users

| Role | What they do |
|---|---|
| **Smallholder Farmer** | Sees their own weights, rates, advances and monthly balance |
| **Collection Agent** | Follows a route, weighs and records produce, corrects same-day mistakes |
| **Factory Accountant** | Manages farmers, daily rates, routes and advances, then approves the monthly payout |

## What we are going to build

- Login with role-based access, hashed passwords, session timeout and logout
- Farmer, product, route and advance management with search and archiving
- Daily rates with full history
- A 4-step intake form with live net-weight and payout calculation, rechecked on the server
- A farmer passbook with month and crop filters
- AJAX features: instant farmer balance lookup, auto-refreshing rate ticker, live route tracker
- Monthly payout with review, approval and locking
- XML exports (bank transfer file and Tea Board report) checked against XSD schemas
- An interactive SVG collection-zone map and a captioned video guide

**Net weight:** `net = gross − tare − (gross × moisture %) − coarse/foreign kg`. **Payout:** `net × today's rate`.

## What is built so far

| Part | What it does |
|---|---|
| **Login and access control** | Username and password sign-in, each role sent to its own page, other roles' pages blocked on the server, CSRF token, 20-minute idle timeout, 2-minute lockout after 5 wrong passwords |
| **Database** | 8 tables with foreign keys, plus demo data |
| **Role pages** | After sign-in each role opens its own page, which is blank for now. It has a top bar with the logo and a sign-out button. Other roles' pages are blocked on the server |
| **Landing page** | Public home page with the crops, the three roles and a Sign in button |

## How to run it on your computer (XAMPP)

You need [Git](https://git-scm.com/downloads) and [XAMPP](https://www.apachefriends.org/) (Apache, PHP and MySQL).

**1. Get the code into XAMPP's web folder.** The folder must be named `harvestlink`.

```bash
cd C:\xampp\htdocs
git clone https://github.com/<owner>/<repo>.git harvestlink
```

No Git? On GitHub press **Code > Download ZIP**, unzip it, and rename the folder to `harvestlink` inside `C:\xampp\htdocs`.

**2. Start the servers.** Open the **XAMPP Control Panel** and press **Start** next to **Apache** and **MySQL**. Both turn green.

**3. Create the database (first time only).**
1. Open `http://localhost/phpmyadmin`.
2. Click **Import**, choose `C:\xampp\htdocs\harvestlink\sql\schema.sql`, press **Import**.
3. Click **Import** again, choose `sql\seed.sql`, press **Import**.
4. A database named `harvestlink` now appears in the left list.

Importing `schema.sql` again deletes and recreates the database, so only do it for a clean reset.

**4. Open the website:** `http://localhost/harvestlink/`

Press **Sign in** and use a demo account. The password for all of them is `Leaf@1234`.

| Username | Role |
|---|---|
| `accountant1` | Factory Accountant |
| `agent1` | Collection Agent |
| `farmer1`, `farmer2`, `farmer3` | Smallholder Farmer |

**Getting the latest changes later:** run `git checkout main` then `git pull` in the `harvestlink` folder, then press Ctrl+F5 in the browser.

The demo data is fake. No real personal or financial information is stored in this repository.

Wireframe:
https://www.figma.com/design/MMcTUoNLsiH158V6JwS2Oi/HarvestLink?node-id=0-1&t=CtT7vpTYFkWBykav-1
