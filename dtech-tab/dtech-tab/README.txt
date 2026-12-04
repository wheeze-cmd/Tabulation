DTech Multi-Event Dynamic Tabulation System (PHP + MySQL, XAMPP)

SETUP
1. Start Apache and MySQL in the XAMPP Control Panel.
2. Copy this folder to C:\xampp\htdocs\dtech-tab
3. Open http://localhost/phpmyadmin > Import > choose tabulation_database.sql > Go.
   (Creates the dtech_tabulation database, tables, triggers, demo accounts.)
4. If your MySQL root has a password, edit DB_PASS in config.php.
5. Open http://localhost/dtech-tab/

DEMO LOGINS (password for all: "password" - change them)
 admin / scorer / judge1 / judge2 / judge3

WORKFLOW
Admin: New event > build rubric (must total 100%) > add contestants > assign judges > Activate.
Judges: log in, score (auto-saves), "Finalize & Lock Scores".
Admin: watch progress, unlock if needed, Reveal Top 3, print the tabulation sheet.
Stage projector: http://localhost/dtech-tab/display.php (no login, read-only).
Sports: create a Sports_Tournament event, add teams/sections, activate; scorer records Gold/Silver/Bronze (3/2/1 pts).
