<?php
$update = json_decode(file_get_contents('php://input'), true);
$msg = trim(mb_strtolower($update['data']['body']?? ''));
$from = $update['data']['from']?? '';
$chatId = $update['data']['chatId']?? $from;
$isGroup = str_ends_with($chatId, '@g.us');
$token = 'jmi2lbcq2lsb8se8';

$dados = file_exists('dados.json')? json_decode(file_get_contents('dados.json'), true) : [
    'carteira'=>[],
    'casais'=>[],
    'filhos'=>[],
    'roubo'=>[],
    'grupos'=>[]
];

// Inicializa usuário e grupo
if(!isset($dados['carteira'][$from])) $dados['carteira'][$from] = 100;
if(!isset($dados['filhos'][$from])) $dados['filhos'][$from] = [];
if(!isset($dados['roubo'][$from])) $dados['roubo'][$from] = null;
if($isGroup &&!isset($dados['grupos'][$chatId])) {
    $dados['grupos'][$chatId] = ['aberto'=>true, 'admins'=>[$from]];
}

$reply = "Olá eu sou Labubupromax 😎\nUse -ajuda pra ver comandos";

// Verifica se é admin do grupo
function isAdmin($chatId, $user, $dados){
    return isset($dados['grupos'][$chatId]['admins']) && in_array($user, $dados['grupos'][$chatId]['admins']);
}

// 1. CONTROLE DE GRUPO - FECHAR E ABRIR
if($isGroup && ($msg == '-grupo f' || $msg == '-grupo a')){
    if(!isAdmin($chatId, $from, $dados)){
        $reply = "❌ Só admin pode usar esse comando";
    } else {
        if($msg == '-grupo f'){
            $dados['grupos'][$chatId]['aberto'] = false;
            $reply = "🔒 Grupo fechado! Só admins podem usar comandos agora";
        } else {
            $dados['grupos'][$chatId]['aberto'] = true;
            $reply = "🔓 Grupo aberto! Todos podem usar comandos";
        }
    }
}

// 2. BLOQUEIO SE GRUPO FECHADO
if($isGroup &&!$dados['grupos'][$chatId]['aberto'] &&!isAdmin($chatId, $from, $dados) && $msg!= '-ajuda'){
    $reply = "🔒 Grupo fechado. Só admins usam comandos agora";
    goto enviar;
}

// 3. CARTEIRA
if($msg == '-carteira'){
    $filhos = count($dados['filhos'][$from]);
    $reply = "💰 Carteira de $from\nGold: {$dados['carteira'][$from]} 🪙\nFilhos: $filhos 👶";
}

// 4. DUPLA + FILHOS
if($msg == '-dupla'){
    if(isset($dados['casais'][$from])){
        $parceiro = $dados['casais'][$from];
        $filhosCasai = array_merge($dados['filhos'][$from], $dados['filhos'][$parceiro]??[]);
        $listaFilhos = $filhosCasai? "\nFilhos: ".implode(', ', $filhosCasai)." 👶" : "\nSem filhos ainda";
        $reply = "💕 Casal: $from ❤️ $parceiro$listaFilhos";
    } else {
        $reply = "Você não tem dupla ainda. Use -casar @pessoa";
    }
}

// 5. CASAR
if(str_starts_with($msg, '-casar')){
    $parceiro = explode(' ', $msg)[1]?? '';
    if($parceiro){
        $dados['casais'][$from] = $parceiro;
        $dados['casais'][$parceiro] = $from;
        $reply = "💍 $from e $parceiro agora são um casal!";
    }
}

// 6. ADOTAR FILHO
if(str_starts_with($msg, '-adotar')){
    $nomeFilho = trim(str_replace('-adotar', '', $msg));
    if($nomeFilho &&!in_array($nomeFilho, $dados['filhos'][$from])){
        $dados['filhos'][$from][] = $nomeFilho;
        $reply = "👶 $from adotou $nomeFilho! Parabéns pai/mãe!";
    } else {
        $reply = "Use assim: -adotar Joãozinho";
    }
}

// 7. INTERAÇÕES ENGRAÇADAS
$interacoes = ['-chutar','-beijar','-abraçar','-lavarlouça','-matar','-comer'];
foreach($interacoes as $cmd){
    if(str_starts_with($msg, $cmd)){
        $alvo = trim(str_replace($cmd, '', $msg));
        $alvo = $alvo? $alvo : 'ninguém';
        $respostas = [
            '-chutar' => "🦵 $from chutou $alvo com força!",
            '-beijar' => "😘 $from deu um beijo em $alvo!",
            '-abraçar' => "🤗 $from abraçou $alvo bem forte!",
            '-lavarlouça' => "🧽 $from obrigou $alvo a lavar a louça!",
            '-matar' => "💀 $from deu game over em $alvo! RIP",
            '-comer' => "🍖 $from comeu $alvo kkk"
        ];
        $reply = $respostas[$cmd];
    }
}

// 8. ROUBAR
if(str_starts_with($msg, '-roubar')){
    $alvo = explode(' ', $msg)[1]?? '';
    if($alvo && $alvo!= $from){
        $chance = rand(1, 100);
        if($chance > 50){
            $roubo = rand(10, 50);
            $dados['carteira'][$from] += $roubo;
            $dados['carteira'][$alvo] -= $roubo;
            $dados['roubo'][$alvo] = $from;
            $reply = "💸 $from roubou $roubo gold de $alvo!";
        } else {
            $perda = rand(10, 30);
            $dados['carteira'][$from] -= $perda;
            $reply = "🚨 Deu ruim! Você foi pego e perdeu $perda gold!";
        }
    }
}

// 9. VINGAR
if($msg == '-vingar'){
    if($dados['roubo'][$from]){
        $ladrão = $dados['roubo'][$from];
        $recuperado = rand(20, 60);
        $dados['carteira'][$from] += $recuperado;
        $dados['carteira'][$ladrão] -= $recuperado;
        $dados['roubo'][$from] = null;
        $reply = "⚔️ VINGANÇA! Você recuperou $recuperado gold de $ladrão!";
    } else {
        $reply = "Ninguém te roubou ainda";
    }
}

// 10. TOP 5 RICOS
if($msg == '-top'){
    arsort($dados['carteira']);
    $top = array_slice($dados['carteira'], 0, 5, true);
    $texto = "🏆 TOP 5 RICOS:\n";
    $i = 1;
    foreach($top as $user => $gold){
        $texto.= "$i. $user - $gold 🪙\n";
        $i++;
    }
    $reply = $texto;
}

// 11. DAILY
if($msg == '-daily'){
    $hoje = date('Y-m-d');
    if(!isset($dados['daily'][$from]) || $dados['daily'][$from]!= $hoje){
        $dados['daily'][$from] = $hoje;
