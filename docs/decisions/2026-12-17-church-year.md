# Church colour and the church-year colours (2026-12-17)

**Found:** the owner settled on 2026-12-13 to keep the church's own colour with contrast checks, and to offer the
church-year colours free, off by default. Zoe had no church colour yet.

**Decided:**
- **An optional church colour on Church details.** The Platform theme (0.9.0) already darkens or lightens any brand
  colour until its text and buttons pass WCAG AA in light and dark, so any colour may be chosen. Empty means Zoe's
  sky blue.
- **The church-year switch replaces the accent with the season's colour.** Turning it off brings back the church's
  own colour. The calendar is Western (Advent, Christmas, Epiphany, Ordinary Time, Lent, Holy Week, Easter,
  Pentecost, Trinity Sunday, Christ the King). Gold stands for white and gold, because a white accent would not show
  on white cards.
  **Why Western only:** it is what Ghanaian Protestant and Catholic churches keep. Orthodox dates can be added if a
  church asks.
- **The server works out the season**, in the church's time zone, and sends only the colour. Every screen (office,
  sign-in page, member app) then shows the same colour without a calendar copy in the browser.
