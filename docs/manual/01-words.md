# Words used in this guide

| Word | What it means |
|---|---|
| **Server** | The computer Zoe runs on. It can be an ordinary office PC. Other computers and phones reach Zoe through it. |
| **Release ZIP** | The file SyncLytics sends you, for example `zionex-zoe-1.2.0-grace-chapel-B7K2M9QX.zip`. It holds Zoe for your church, signed, with everything it needs. |
| **setup.exe** | The Windows installer made from the release ZIP. It asks two questions and does the rest. |
| **Offline pack** | A folder with PostgreSQL, PHP and the web server, made beforehand on a PC with internet, for installing where there is no internet. |
| **Installation code** | A short code that names this installation. You send it to SyncLytics, who send back the licence key. |
| **Licence key** | A long text from SyncLytics that switches Zoe on for your church, with the paid extras you chose. |
| **View only** | Zoe shows everything but saves nothing new. It happens when there is no licence, the licence ended, or Zoe's files were changed. |
| **Backup passphrase** | The secret that locks every backup. Without it a backup cannot be opened, by anybody. |
| **https** | The secure form of a web address. Passwords and members' details cannot be read on the way. Zoe always uses it. |
| **Certificate** | What makes https work. With an internet name Zoe gets a free one by itself; inside the church Zoe makes its own, and each device trusts it once. |
| **Internet name** | An address like `church.example.org`, bought from a domain seller and pointed at the server. Needed for the member app outside the church. |
| **Super admin** | The first staff account. It can do everything and adds the other staff. |
| **IT administrator** | A staff role for the person who looks after accounts, the licence and the backups. It cannot read the church's records. |
| **Second step** | The extra sign-in check every staff member sets up: a code from an authenticator app, or a passkey. |
| **Scheduler** | The part of Zoe that runs on its own every minute: sending messages and receipts, checking payments, the nightly backup. |
| **Terminal** | The black window where commands are typed (on Ubuntu, or PowerShell on Windows). |
