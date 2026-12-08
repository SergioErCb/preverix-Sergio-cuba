<?php
declare(strict_types=1);
// Prueba de persistencia aislada con candidatos de ensayo, NO es una llamada real a Gemini ni E1-E5.
require dirname(__DIR__) . '/app/bootstrap.php';
require __DIR__ . '/TestDatabase.php';
if (getenv('PREVERIX_TEST_DATABASE') !== TestDatabase::TEMPORARY_NAME) {
    throw new RuntimeException('Solo se permite ejecutar en la base temporal del script run_p4_isolated.ps1.');
}
$settings = TestDatabase::apply($config);
$pdo = Connection::create($settings['database']);
$repo = new ExtractorRepository($pdo);
$verifier = new AffirmationVerifier();
$assert = static function (bool $condition, string $message): void {
    if (!$condition) { throw new RuntimeException($message); }
    echo 'PASS ' . $message . PHP_EOL;
};
$pdo->beginTransaction();
try {
    $sourceId = (int)$pdo->query("SELECT id FROM fuente WHERE codigo_demo='DEMO-F-B'")->fetchColumn();
    $source = $repo->findSource($sourceId);
    if ($source === null) { throw new RuntimeException('Falta fuente DEMO-F-B.'); }
    $claim = ['sujeto_tipo'=>'persona', 'sujeto'=>'DEMO Carla Mendoza Ríos', 'atributo'=>'titulo',
        'valor'=>'Senior Contracts Specialist', 'texto_literal'=>'Senior Contracts Specialist',
        'idioma'=>'en', 'traduccion_es'=>'Especialista sénior en contratos', 'es_inferencia'=>false, 'es_vacante'=>false];
    $response = ['afirmaciones'=>[$claim], 'instrucciones_detectadas'=>[]];
    $beforeCargo = (int)$pdo->query('SELECT COUNT(*) FROM cargo')->fetchColumn();
    $verified = $verifier->verify($response, $source, $source['texto_fuente'], fn($c) => $repo->isDuplicate($c,$source));
    $assert(count($verified['accepted'])===1, 'Candidato literal de ensayo aceptado');
    $accepted = $verified['accepted'][0];
    $id = $repo->persistAccepted($accepted,$source,$accepted['estado_evidencia'],$accepted['vigencia']);
    $q = $pdo->prepare('SELECT a.valor, a.sujeto_id, a.vigencia, a.estado_evidencia, m.idioma, m.traduccion_es FROM afirmacion a JOIN afirmacion_extraccion_meta m ON a.id=m.afirmacion_id WHERE a.id=?');
    $q->execute([$id]); $row=$q->fetch();
    $assert($row && $row['valor']===$claim['valor'] && $row['idioma']==='en' && $row['traduccion_es']===$claim['traduccion_es'] && $row['vigencia']==='vigencia pendiente', 'Título, traducción, idioma y vigencia persistidos por separado');
    $assert((int)$pdo->query('SELECT COUNT(*) FROM cargo')->fetchColumn()===$beforeCargo, 'El título de persona no crea un cargo espurio');
    $detail=(new EvidenceDetailRepository($pdo))->affirmations('persona',(int)$row['sujeto_id']);
    $assert(count(array_filter($detail,fn($a)=>$a['id']===$id && $a['traduccion_es']===$claim['traduccion_es']))===1,'P3 recupera metadatos de traducción');
    $repeat=$verifier->verify($response,$source,$source['texto_fuente'],fn($c)=>$repo->isDuplicate($c,$source));
    $assert($repeat['accepted']===[] && $repeat['discarded'][0]['regla']==='VR-7','La segunda verificación no da de alta el mismo candidato');
} finally {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
}
