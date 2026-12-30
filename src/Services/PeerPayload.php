<?php
namespace EveWorkbench\Seat\Services;

// Transport validation for the public Workbench peer v3 envelope. The desktop
// additionally validates every task/job/market record before importing it.
final class PeerPayload
{
    public static function clean(array $v,string $clientId,array $owned,bool $intelAllowed): array
    {
        $allowed=['format','clientId','senderPilotId','label','sequence','generatedAt','expiresAt','tasks','plans','windows','jobs','intel','market'];
        foreach(array_keys($v) as $k)if(!in_array($k,$allowed,true))throw new \InvalidArgumentException('unknown_field');
        if(($v['format']??null)!==3||($v['clientId']??null)!==$clientId||!preg_match('/^[a-f0-9-]{36}$/D',$clientId))throw new \InvalidArgumentException('invalid_envelope');
        if(!is_int($v['sequence']??null)||$v['sequence']<1||$v['sequence']>9007199254740991)throw new \InvalidArgumentException('invalid_sequence');
        if(!is_string($v['label']??null)||!trim($v['label'])||strlen($v['label'])>320)throw new \InvalidArgumentException('invalid_label');
        if(!is_string($v['senderPilotId']??null)||!in_array($v['senderPilotId'],$owned,true))throw new \InvalidArgumentException('pilot_not_owned');
        if(!is_string($v['generatedAt']??null)||!is_string($v['expiresAt']??null)||strlen($v['generatedAt'])>40||strlen($v['expiresAt'])>40)throw new \InvalidArgumentException('invalid_time');
        $generated=strtotime($v['generatedAt']);$expires=strtotime($v['expiresAt']);
        if(!$generated||!$expires||$generated>time()+120||$expires<=time()||$expires<=$generated||$expires-$generated>86400)throw new \InvalidArgumentException('invalid_time');
        foreach(['tasks'=>2000,'plans'=>200,'windows'=>2000,'jobs'=>2000,'intel'=>2000,'market'=>500] as $k=>$max)
            if(!is_array($v[$k]??null)||!array_is_list($v[$k])||count($v[$k])>$max)throw new \InvalidArgumentException('invalid_rows');
        if(!$intelAllowed&&count($v['intel']))throw new \InvalidArgumentException('intel_not_allowed');
        self::noSecrets($v); return $v;
    }
    private static function noSecrets(array $v): void
    {
        foreach($v as $k=>$value){if(is_string($k)&&preg_match('/^(access_?token|refresh_?token|client_?secret|authorization|password|verifier|bearer)$/i',$k))throw new \InvalidArgumentException('credential_not_allowed');if(is_array($value))self::noSecrets($value);}
    }
}
