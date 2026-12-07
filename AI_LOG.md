# AI_LOG.md: AI usage log (CS 3203 final exam)

Assistant used: Claude (Anthropic). Open-book exam: AI assistants are allowed.

## Prompts used

| # | Prompt (summary) | What the AI produced |
|---|---|---|
| 1 | Read the exam paper (photos) and list what each task and Part B requires; ask me all prerequisites before writing code | Task summary and a list of questions (stack, database, accounts, product decisions) |
| 2 | Questions answered step by step: PHP + InfinityFree + MySQL; accounts ready; XAMPP, Git and VS Code installed; accepted the proposed defaults (English UI, 14 places, 30 seeded reports, night 20:00-05:00, anti-abuse measures, Leaflet map) | Final scope decisions |
| 3 | Generate the full MVP as a zip (schema, seed, three API endpoints, responsive front end, README, AI_LOG) | The code in this repository |

## What I changed in the generated code

> TODO (to fill in honestly before submitting): list every change you made yourself.
> Examples to check and document:
> - [ ] Verified / corrected the GPS coordinates of the 14 places in `db/seed.sql`
> - [ ] Replaced `YOUR-SITE` and `YOUR_GITHUB_USERNAME` in `README.md`
> - [ ] Adjusted the styles or texts in `css/style.css` / `index.html`
> - [ ] Anything I fixed during local or production testing (bug, message, constraint...)

## Review notes

- The business rules were checked against the paper: median over 90 days rounded to 50 FCFA, fallback formula, price range 100 to 10,000, origin different from destination.
- Secrets: none in the code; database credentials come from `.env` (ignored by Git).
