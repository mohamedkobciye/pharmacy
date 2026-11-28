<?php
/**
 * SMS provider configuration.
 * Keep real credentials outside version control when deploying.
 * Supported provider modes in the adapter: custom HTTP JSON and Twilio.
 */
if (!defined('HMS_SMS_PROVIDER')) define('HMS_SMS_PROVIDER', 'custom');
if (!defined('HMS_SMS_API_URL')) define('HMS_SMS_API_URL', '');
if (!defined('HMS_SMS_API_KEY')) define('HMS_SMS_API_KEY', '');
if (!defined('HMS_SMS_SENDER_ID')) define('HMS_SMS_SENDER_ID', 'HMS');
if (!defined('HMS_SMS_TWILIO_ACCOUNT_SID')) define('HMS_SMS_TWILIO_ACCOUNT_SID', '');
if (!defined('HMS_SMS_TWILIO_AUTH_TOKEN')) define('HMS_SMS_TWILIO_AUTH_TOKEN', '');
if (!defined('HMS_SMS_TWILIO_FROM')) define('HMS_SMS_TWILIO_FROM', '');
