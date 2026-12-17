# The first set-up

## 8.1 First sign-in

Open Zoe at `https://<its address>/app/` and sign in with the super admin's e-mail and password. Zoe asks you to set
up a **second step** straight away: scan the code with an authenticator app (Microsoft Authenticator, Google
Authenticator and the like) and type the code it shows, or add a **passkey** (your phone's or computer's own lock).
Keep the **recovery codes** it shows in a safe place.

**Why:** a stolen password alone then cannot open the church's records. Every staff member does the same at their
first sign-in.

## 8.2 Church → Set-up

The set-up page walks through:

1. **Licence** (Chapter 7).
2. **Church details**: the name members see, logo, address and contacts, and the **church colour** (optional).
   Zoe uses it for buttons, links and the menu, and darkens or lightens it where needed so words stay readable in
   light and dark. Leave it empty for Zoe's sky blue.
   **Follow the church year** (off at first) changes that colour with the seasons: purple in Advent and Lent, gold at
   Christmas, Epiphany and Easter, red in Holy Week and at Pentecost, green the rest of the year. The dates follow
   the Western church calendar, in the church's own time zone. **Why off at first:** many churches do not keep the
   church year; those that do can turn it on in one click, and turning it off brings back their own colour.
3. **Structure**: head office and the places under it (areas, districts, assemblies, branches), as your church
   calls them. Each staff member later works at one place, and sees what belongs to it.
4. **Departments**: ministries and groups (youth, women, choir, ushering…).
5. **Role titles**: your church's own names for the roles (for example "Presiding elder" or "Church secretary").
6. **Your second step** (8.1).
7. **Test e-mail**: sends you a message, to prove Zoe can send e-mail (sign-in codes, member links and receipts need it).

**Why the structure first:** what each person may see follows the place they are given. Setting it up before adding
staff saves moving everyone later.

## 8.3 E-mail for Zoe

Zoe sends e-mail through your e-mail provider. Put its SMTP details in the settings file (`.env`): `MAIL_MAILER=smtp`,
`MAIL_HOST`, `MAIL_PORT` (usually 587), `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` and `MAIL_FROM_NAME`.
Then, in the `server` folder, run `php artisan optimize` (on Windows: `C:\ZionEXZoe\php\php.exe artisan optimize`)
and send the test e-mail again.

**Why `optimize`:** Zoe reads its settings once and keeps them; this makes it read them again.

## 8.4 Staff and roles

**People → Staff → Add**: name, e-mail, a first password, the role and the place. Staff change the password and set
up their second step at their first sign-in. Some of the roles:

| Role | Can |
|---|---|
| Super admin, Owner | Everything. |
| Church administrator | The structure, staff and roles, members, attendance, events, messages, projects, property and media. Not giving and accounts, pastoral care, the licence or the backups. |
| IT administrator | Staff accounts, the licence and the backups, and **nothing else**: no members, giving or care records. |
| Pastor, District pastor, Area head | Their places' members, groups, attendance, care and messages. |
| Secretary, Data entry clerk | Members and attendance. |
| Finance officer / approver, Auditor | Giving and the cash book; approving payments; reading for audit. |

**People → Roles** shows exactly what each role may do, and lets you add your own.

**Why an IT administrator who sees nothing:** the person who keeps the computer running often is not the person who
should read members' giving or pastoral notes.
