# Church colour and church-year colours (2026-12-17)

Branch `church-year`.
- Migration `2027_01_01_100001_church_colour`: `churches.colour` (nullable `#RRGGBB`) and `church_year` (false).
- `App\Domain\Church\ChurchYear`: `season($day)` (Western seasons; Easter by the Gregorian algorithm, Advent = the
  fourth Sunday before Christmas) and `accent($church)` (the season colour when the switch is on, else the church
  colour, else null for Zoe's own), worked out in the church's time zone.
- The colour is in `/api/shell` (`church.colour`, `church.season`), `/api/public`, `/my-api/info` and `/api/church`
  (`accent`). `ChurchDetails` saves `colour` and `church_year` (audited as church.details_changed).
- Web: `ZionexProvider colour=` in `App.tsx` (shell, then public info) and `my/MyApp.tsx` (info). There is a colour
  picker and a switch on Church details. The season colours live on the server, so `web/src` holds no hex values.
- Tests: `tests/Feature/ChurchColourTest.php` (2) and `web/src/ChurchColour.test.tsx` (1).
- Not done: the member app's install colour (manifest theme_color) stays slate; Orthodox (Julian) Easter is not
  offered.
