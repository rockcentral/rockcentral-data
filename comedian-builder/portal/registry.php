<?php
declare(strict_types=1);
require_once __DIR__.'/bootstrap.php';
function cpSeedSites(): void {
    // Stable randomly issued IDs: never derived from person names or URLs.
    $sites = [
        ['6f7b14de-1b85-495d-8092-607a2442d901','richard-morton','Richard Morton','https://rockcentralpromotions.com/performers/richard-morton/','/performers/richard-morton/','richard','pilot',['Richard','richard']],
        ['c0fc3789-cdc2-4277-a9f7-75672b06d920','kevin-daniel','Kevin Daniel','https://rockcentralpromotions.com/kevin/','/kevin/','pending','pending',['kevin']],
        ['ef861064-c383-4c86-bcf5-d0827df6f814','dawn-bailey','Dawn Bailey','','','pending','pending',[]],
        ['f63a3c4c-6d47-43ae-a987-0c082b3a71bd','anthony-williams','Anthony Williams','https://anthonywilliamscomedy.com/','/anthony/','pending','pending',['anthony']],
    ];
    $db=cpDb();$db->beginTransaction();
    try {
        $s=$db->prepare('INSERT OR IGNORE INTO sites(id,slug,name,public_url,hosted_path,adapter,status) VALUES(?,?,?,?,?,?,?)');
        $a=$db->prepare('INSERT OR IGNORE INTO site_aliases(alias,site_id) VALUES(?,?)');
        foreach($sites as [$id,$slug,$name,$url,$path,$adapter,$status,$aliases]){
            $s->execute([$id,$slug,$name,$url,$path,$adapter,$status]);
            foreach($aliases as $alias)$a->execute([$alias,$id]);
        }
        $db->commit();
    }catch(Throwable $e){$db->rollBack();throw $e;}
}
function cpSites(): array {return cpDb()->query('SELECT * FROM sites ORDER BY name')->fetchAll();}
function cpSite(string $idOrSlug): ?array {
    $q=cpDb()->prepare('SELECT * FROM sites WHERE id=? OR slug=? COLLATE NOCASE');$q->execute([$idOrSlug,$idOrSlug]);
    return $q->fetch()?:null;
}
function cpAliasSite(string $alias): ?array {
    $q=cpDb()->prepare('SELECT s.* FROM site_aliases a JOIN sites s ON s.id=a.site_id WHERE a.alias=? COLLATE NOCASE');$q->execute([$alias]);return $q->fetch()?:null;
}
function cpVerifiedHostSite(string $host): ?array {
    $q=cpDb()->prepare('SELECT s.* FROM site_domains d JOIN sites s ON s.id=d.site_id WHERE d.host=? COLLATE NOCASE AND d.verified_at IS NOT NULL');$q->execute([strtolower($host)]);return $q->fetch()?:null;
}
function cpAssignHost(string $siteId,string $host,bool $verified=false): void {
    if(!cpSite($siteId))throw new RuntimeException('Unknown site');
    $host=strtolower(trim($host));
    if(!preg_match('/^(?=.{1,253}$)[a-z0-9](?:[a-z0-9.-]*[a-z0-9])$/D',$host) || str_contains($host,'..'))throw new RuntimeException('Invalid host');
    cpDb()->prepare('INSERT INTO site_domains(host,site_id,verified_at) VALUES(?,?,?)')->execute([$host,$siteId,$verified?gmdate('Y-m-d H:i:s'):null]);
}
