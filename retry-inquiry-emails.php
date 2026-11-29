<?php
// Run only through a Hostinger cron job; never through a web browser.
declare(strict_types=1);
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
require __DIR__.'/campaign-common.php';
require __DIR__.'/email-notifications.php';
session_write_close();
$processed=0;
foreach (glob(jrn_notification_dir().'/JRN-*.json') ?: [] as $file) {
    $state=json_decode((string)file_get_contents($file),true);
    if (is_array($state) && (($state['status'] ?? '')==='sent' || (int)($state['next_attempt'] ?? 0)>time() || (int)($state['attempts'] ?? 0)>=10)) { continue; }
    $reference=basename($file,'.json');
    try { jrn_deliver_notification($reference); } catch (Throwable $error) { error_log('JRN email retry unavailable'); }
    if (++$processed>=100) { break; }
}
echo "Inquiry email queue checked.\n";
