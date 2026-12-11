# Generals Taekwondo Gym: enrollment system

A small PHP and MySQL app that follows the gym's real process: inquiry, 3-day trial, decision, enrollment and payment, then belt tests. It runs on XAMPP with no extra installs.

## Set it up

1. Copy this whole `generals-tkd` folder into `C:\xampp\htdocs\`.
2. Open the XAMPP Control Panel and start **Apache** and **MySQL**.
3. Go to `http://localhost/phpmyadmin`, pick the **Import** tab, and import `schema.sql`. That creates the `generals_tkd` database, three starter programs, and one staff login.
4. Open `http://localhost/generals-tkd/`.

If your Apache runs on another port (8080, for example), use that port in the address.

The database settings live at the top of `lib.php`. XAMPP's default is user `root` with an empty password, which is what the file already uses.

## Pages

| Page | Who | What it does |
| --- | --- | --- |
| `index.php` | Parents | Landing page, programs, and the online trial form. Checks the age (5 to 17) and suggests the matching program. |
| `account.php` | Parents | Create an account (username, email, password) or sign in. |
| `portal.php` | Parents | "My children": status, belt, recent tests and payments for every child on the account. Can also add an earlier guest enrollment by its reference code. |
| `track.php` | Guests | Reference code plus email shows belt, test results and payments, no account needed. |
| `admin.php` | Staff | Sign-in, summary counts, filters, search, and a form for walk-in and chat inquiries. |
| `student.php` | Staff | One student: decision (enroll or decline), uniform and gear, payments, belt tests, follow-up notes. |
| `staff.php` | Staff | Add or remove staff accounts, change your own password, and see all parent accounts. |

Staff sign-in: `admin` / `General@2026`. Change it before real use, from the **Accounts** link in the staff header. Passwords are stored as hashes, never as plain text. Only staff can create staff accounts. Parents sign themselves up.

If you imported an earlier version of `schema.sql`, run the `users` table and the `ALTER TABLE students` statement from the bottom of the file once.

## How it maps to the process

- **Trial** lasts 3 days from the start date. Once it ends and the parent hasn't been marked as enrolled or declined, the student shows as *Decision due*. That covers the "no follow-up after the trial" gap.
- **Unpaid this month** lists enrolled students with no monthly payment recorded for the current month.
- **Belts** only change when a belt test is recorded as passed, matching the rule that belts move after an official rank evaluation.
- **Parents** see results through `track.php`, so staff stop repeating updates in chats.

## Things to adjust

- Fees and schedules in `schema.sql` are placeholders. Edit them in the `programs` table.
- The belt ladder is the `BELTS` list in `lib.php`.
- Currency is the peso. Change `peso()` in `lib.php` if needed.
- Attendance tracking isn't included. The analysis mentions it, but it wasn't part of the enrollment flow.
