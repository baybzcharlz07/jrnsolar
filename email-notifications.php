<?php
// Internal helpers only. SMTP credentials are loaded from outside public_html.
declare(strict_types=1);
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }
function jrn_mail_config(): ?array {
    $path=private_dir().'/mail-config.php';
    if (!is_file($path)) { return null; }
    $config=require $path;
    if (!is_array($config) || empty($config['password']) || $config['password']==='REPLACE_WITH_MAILBOX_PASSWORD') { return null; }
    return ['username'=>'ralp@jrnsolar.com','recipient'=>'ralp@jrnsolar.com','password'=>(string)$config['password']];
}
function jrn_notification_dir(): string {
    $dir=private_dir().'/email-notifications';
    if (!is_dir($dir) && !mkdir($dir,0700,true) && !is_dir($dir)) { throw new RuntimeException('Notification storage unavailable'); }
    return $dir;
}
function jrn_read_lead(string $reference): ?array {
    $file=private_dir().'/campaign-leads.jsonl';
    $handle=fopen($file,'r+b');
    if (!$handle) { throw new RuntimeException('Lead storage unavailable'); }
    if (!flock($handle,LOCK_EX)) { fclose($handle); throw new RuntimeException('Lead storage unavailable'); }
    try { while (($line=fgets($handle))!==false) { $lead=json_decode($line,true); if (is_array($lead) && ($lead['reference'] ?? '')===$reference) { return $lead; } } }
    finally { flock($handle,LOCK_UN); fclose($handle); }
    return null;
}
function jrn_send_lead_mail(array $lead,array $config): void {
    require_once __DIR__.'/jrn-mailer-Exception.php';
    require_once __DIR__.'/jrn-mailer-PHPMailer.php';
    require_once __DIR__.'/jrn-mailer-SMTP.php';
    $mail=new \PHPMailer\PHPMailer\PHPMailer(true);
    $mail->isSMTP();
    $mail->Host='smtp.hostinger.com';
    $mail->Port=465;
    $mail->SMTPSecure=\PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
    $mail->SMTPAuth=true;
    $mail->Username=$config['username'];
    $mail->Password=$config['password'];
    $mail->SMTPDebug=0;
    $mail->Timeout=8;
    $mail->Timelimit=15;
    $mail->CharSet='UTF-8';
    $mail->setFrom($config['username'],'JRN Solar Website');
    $mail->addAddress($config['recipient'],'Ralph');
    $reference=(string)$lead['reference'];
    $mail->Subject='New solar inquiry | '.$reference;
    $mail->MessageID='<'.strtolower($reference).'.inquiry@jrnsolar.com>';
    $rows=['Reference'=>$reference,'Received (Philippine time)'=>(new DateTimeImmutable((string)$lead['created_at']))->setTimezone(new DateTimeZone('Asia/Manila'))->format('d M Y, g:i A'),'Name'=>$lead['name'],'Phone'=>$lead['phone'],'Location'=>$lead['city'],'Monthly bill'=>$lead['bill'],'Property type'=>$lead['property'] ?: 'Not specified','System interest'=>$lead['system'] ?: 'Not sure yet'];
    foreach (['installation_timeline'=>'Installation timeline','payment_plan'=>'Payment plan','financing_type'=>'Financing preference','bank_status'=>'Bank already in mind','bank_name'=>'Preferred bank'] as $key=>$label) { if (!empty($lead[$key])) { $rows[$label]=$lead[$key]; } }
    $html='';$plain="New JRN Solar inquiry\n\n";
    foreach ($rows as $label=>$value) { $html.='<tr><th align="left" style="padding:10px;border-bottom:1px solid #dce4eb">'.esc($label).'</th><td style="padding:10px;border-bottom:1px solid #dce4eb">'.esc($value).'</td></tr>'; $plain.=$label.': '.$value."\n"; }
    $phone=(string)$lead['phone'];$dial=preg_replace('/[^0-9+]/','',$phone);
    $mail->isHTML(true);
    $mail->Body='<html><body style="font-family:Arial,sans-serif;color:#082c55"><h1 style="font-size:24px">New solar inquiry</h1><p>A customer has requested a callback. Their inquiry is saved on your website hosting.</p><p><a href="tel:'.esc($dial).'" style="display:inline-block;background:#ffb800;color:#082c55;padding:14px 20px;text-decoration:none;font-weight:bold">Call '.esc($phone).'</a></p><table style="border-collapse:collapse;width:100%;max-width:650px">'.$html.'</table><p style="font-size:12px;color:#627181">Customer details are provided for this inquiry. Keep this email within the team responsible for following up. This notification address is your own mailbox; replying to this email does not contact the customer.</p></body></html>';
    $mail->AltBody=$plain."\nCall: ".$phone."\nReplying to this email does not contact the customer.\n";
    $mail->send();
}
function jrn_deliver_notification(string $reference,?callable $transport=null): string {
    if (!preg_match('/^JRN-[A-F0-9]{12}$/D',$reference)) { throw new InvalidArgumentException('Invalid inquiry reference'); }
    $file=jrn_notification_dir().'/'.$reference.'.json';
    $handle=fopen($file,'c+b');
    if (!$handle) { throw new RuntimeException('Notification storage unavailable'); }
    chmod($file,0600);
    if (!flock($handle,LOCK_EX|LOCK_NB)) { fclose($handle); return 'busy'; }
    try {
        $raw=stream_get_contents($handle);$state=$raw!==''?json_decode($raw,true):null;
        if (!is_array($state)) { $state=['reference'=>$reference,'status'=>'pending','attempts'=>0,'next_attempt'=>0]; }
        if ($state['status']==='sent') { return 'sent'; }
        if ((int)$state['next_attempt']>time() || (int)$state['attempts']>=10) { return $state['status']; }
        $config=jrn_mail_config();
        if ($config===null) { $state['status']='awaiting_configuration'; }
        else {
            $state['attempts']++;$state['last_attempt']=gmdate('c');
            try {
                $lead=jrn_read_lead($reference);
                if (!$lead) { throw new RuntimeException('Lead not found'); }
                ($transport ?? 'jrn_send_lead_mail')($lead,$config);
                $state['status']='sent';$state['sent_at']=gmdate('c');$state['next_attempt']=0;
            } catch (Throwable $error) {
                $state['status']='pending';$state['next_attempt']=time()+min(3600,300*(2**min(4,$state['attempts']-1)));
                // Never log SMTP replies, credentials, or customer details.
                error_log('JRN inquiry email pending: '.$reference);
            }
        }
        $encoded=json_encode($state,JSON_THROW_ON_ERROR)."\n";
        rewind($handle);if (!ftruncate($handle,0) || fwrite($handle,$encoded)!==strlen($encoded) || !fflush($handle)) { throw new RuntimeException('Notification state unavailable'); }
        return $state['status'];
    } finally { flock($handle,LOCK_UN);fclose($handle); }
}
