<?php
/**
 * Per-server configuration - COPY THIS to config.local.php on each machine
 * and fill in that server's values. config.local.php must NEVER be uploaded
 * from one environment to another, and should never be committed anywhere
 * public: it holds the live database password.
 *
 * If config.local.php is absent the system falls back to safe defaults
 * (debug OFF), so a missing file can never turn a public server chatty.
 */

/* ---- Database -------------------------------------------------------- */
/* On most shared hosting the host stays 'localhost' and the panel gives you
   a prefixed user and database name, e.g. 'myacct_hms'. */
define('DB_SERVER', 'localhost');
define('DB_USER',   'REPLACE_WITH_DB_USER');
define('DB_PASS',   'REPLACE_WITH_DB_PASSWORD');
define('DB_NAME',   'REPLACE_WITH_DB_NAME');

/* ---- Debugging ------------------------------------------------------- */
/* true  = show raw error messages, file names and line numbers in the browser.
   false = show only the friendly message; full detail still goes to the
           PHP error log. ALWAYS false on a public server. */
define('HMS_DEBUG', false);
