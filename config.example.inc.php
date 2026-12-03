; <?php exit; // DO NOT DELETE ?>
; DO NOT DELETE THE ABOVE LINE!
; Doing so will expose this configuration file through your web site!
;
; ============================================================================
; Example OJS 3.5.x Configuration File (Safe Template with Dummy Values)
; ============================================================================
; Copy this file to `config.inc.php` on the target environment and replace all
; placeholder values before running or deploying OJS.
; NEVER commit `config.inc.php` with real credentials to version control.
; ============================================================================

[general]
; Generate a strong 32-byte base64 key for Laravel/OJS encryption (e.g. `php tools/generateKey.php` or `base64:...`)
app_key = "base64:REPLACE_WITH_GENERATED_APP_KEY_DO_NOT_USE_THIS_EXAMPLE"

; Set to Off before running the web/CLI installer, On after installation completes
installed = On

; Canonical base URL for the installation
; Local Laragon example: "http://localhost/ojs"
; Production example:    "https://online.werplimited.com"
base_url = "https://online.werplimited.com"

strict = Off
session_cookie_name = OJSSID
session_lifetime = 7
session_samesite = Lax
time_zone = UTC

date_format_short = "Y-m-d"
date_format_long = "F j, Y"
datetime_format_short = "Y-m-d h:i A"
datetime_format_long = "F j, Y - h:i A"
time_format = "h:i A"

allow_url_fopen = Off
restful_urls = Off

; Restrict allowed HTTP Host headers to prevent host-header injection
; Local example:      "[\"localhost\"]"
; Production example: "[\"online.werplimited.com\"]"
allowed_hosts = "[\"online.werplimited.com\"]"

; Set to On only if behind a trusted reverse proxy / load balancer
trust_x_forwarded_for = Off

show_upgrade_warning = On
enable_minified = On
enable_beacon = On
sitewide_privacy_statement = Off
user_validation_period = 28
sandbox = Off

[database]
driver = mysqli
host = localhost
; Use a dedicated least-privilege database user in staging/production (avoid root)
username = ojs_db_user
password = REPLACE_WITH_STRONG_DB_PASSWORD
name = ojs_database
debug = Off

[cache]
web_cache = Off
web_cache_hours = 1

[i18n]
locale = en
connection_charset = utf8

[files]
; CRITICAL: Keep files_dir OUTSIDE the web server document root so manuscripts
; cannot be accessed directly over HTTP.
; Local Windows/Laragon example: "C:/laragon/ojs-files"
; Linux production example:      "/var/ojs-files"
files_dir = "/var/ojs-files"

public_files_dir = public
public_user_dir_size = 5000
umask = 0022

[finfo]
; mime_database_path = /etc/magic.mime

[security]
; Set force_ssl and force_login_ssl to On in staging/production behind HTTPS
force_ssl = On
force_login_ssl = On
session_check_ip = On
encryption = sha1
session_expire_on_close = Off
remember_me_lifetime = 30

; Replace with unique random strings generated for each environment
salt = "REPLACE_WITH_UNIQUE_RANDOM_SALT"
api_key_secret = "REPLACE_WITH_UNIQUE_API_KEY_SECRET"
reset_seconds = 7200

allowed_html = "a[href|target|title],em,strong,cite,code,ul,ol,li[class],dl,dt,dd,b,i,u,img[src|alt],sup,sub,br,p"
allowed_title_html = "b,i,u,sup,sub"

[email]
default = smtp
; Local dev (Mailpit): smtp_server = 127.0.0.1, smtp_port = 1025
; Production: configure authenticated TLS/STARTTLS SMTP relay
smtp_server = smtp.example.com
smtp_port = 587
smtp_auth = tls
smtp_username = "noreply@example.com"
smtp_password = "REPLACE_WITH_SMTP_PASSWORD"
require_validation = On
validation_timeout = 14

[search]
min_word_length = 3
results_per_keyword = 500

[oai]
oai = On
repository_id = "online.werplimited.com"
oai_max_records = 100

[interface]
items_per_page = 25
page_links = 10

[captcha]
; Enable ALTCHA or reCAPTCHA on public-facing environments to prevent spam registrations
recaptcha = off
recaptcha_public_key = "REPLACE_WITH_RECAPTCHA_PUBLIC_KEY"
recaptcha_private_key = "REPLACE_WITH_RECAPTCHA_PRIVATE_KEY"
captcha_on_register = on
captcha_on_login = on
recaptcha_enforce_hostname = On

altcha = off
altcha_hmackey = "REPLACE_WITH_RANDOM_ALTCHA_HMAC_KEY"
altcha_on_register = on
altcha_on_login = on
altcha_on_lost_password = on
altcha_encrypt_number = 10000

[cli]
tar = /bin/tar
xslt_command = ""

[proxy]

[debug]
; Keep all debug options Off in staging and production
show_stacktrace = Off
display_errors = Off
deprecation_warnings = Off
log_web_service_info = Off

[queues]
default_connection = "database"
default_queue = "queue"
job_runner = On
job_runner_max_jobs = 30
job_runner_max_execution_time = 30
job_runner_max_memory = 80
job_runner_cross_request_lock = On
process_jobs_at_task_scheduler = Off
delete_failed_jobs_after = 180

[schedule]
task_runner = On
task_runner_interval = 60
scheduled_tasks_report_error_only = On

[invitations]
expiration_days = 3

[features]
