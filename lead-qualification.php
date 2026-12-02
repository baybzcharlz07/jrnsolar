<?php
declare(strict_types=1);
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '')===__FILE__) { http_response_code(404); exit; }
function jrn_qualification(array $input): array {
    $text=static fn(string $key):string=>isset($input[$key])&&is_string($input[$key])?trim($input[$key]):'';
    if ($text('qualification_version')!=='1' && $text('installation_timeline')==='' && $text('payment_plan')==='') { return []; }
    $maps=[
        'installation_timeline'=>['this_month'=>'Within this month','one_to_three_months'=>'Within 1–3 months','exploring'=>'Just asking / exploring — no installation plans yet'],
        'payment_plan'=>['full_payment'=>'Full payment','financing'=>'Installment / financing','guidance'=>'Not sure yet — I’d like guidance'],
        'financing_type'=>['bank'=>'Bank loan','gsis'=>'GSIS loan','other'=>'Other financing','guidance'=>'I’d like guidance'],
        'bank_status'=>['yes'=>'Yes','no'=>'Not yet — I’d like guidance']
    ];
    $result=[];
    foreach (['installation_timeline','payment_plan'] as $key) {
        if (!isset($maps[$key][$text($key)])) { throw new InvalidArgumentException('Please select your installation timeline and payment plan.'); }
        $result[$key]=$maps[$key][$text($key)];
    }
    $result['financing_type']='';$result['bank_status']='';$result['bank_name']='';
    if ($text('payment_plan')==='financing') {
        if (!isset($maps['financing_type'][$text('financing_type')])) { throw new InvalidArgumentException('Please select the financing option you are considering.'); }
        $result['financing_type']=$maps['financing_type'][$text('financing_type')];
        if ($text('financing_type')==='bank') {
            if (!isset($maps['bank_status'][$text('bank_status')])) { throw new InvalidArgumentException('Please tell us whether you have a bank in mind.'); }
            $result['bank_status']=$maps['bank_status'][$text('bank_status')];
            if ($text('bank_status')==='yes') {
                $name=$text('bank_name');
                if (strlen($name)>100 || preg_match('/[\x00-\x1F]/',$name)) { throw new InvalidArgumentException('Please enter a bank name of 100 characters or fewer.'); }
                $result['bank_name']=$name;
            }
        }
    }
    $result['qualification_version']='1';
    return $result;
}
