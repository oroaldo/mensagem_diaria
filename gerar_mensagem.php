<?php

function gerarMensagem($tema, $apiKey)
{

    $prompt = "
task: mensagem_motivacional
tema: $tema
publico: colegas_trabalho
max: 120

valores:
- atendimento
- empatia
- respeito
- bem estar no trabalho

tom: positivo
linguagem: simples
";

    $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=" . $apiKey;

    $payload = [
        "contents" => [
            [
                "parts" => [
                    ["text" => $prompt]
                ]
            ]
        ]
    ];

    $ch = curl_init($url);

    curl_setopt_array($ch, [

        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,

        CURLOPT_HTTPHEADER => [
            "Content-Type: application/json"
        ],

        CURLOPT_POSTFIELDS => json_encode($payload),

        CURLOPT_TIMEOUT => 30,

        // SSL seguro (caso tenha problema em dev pode alterar)
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 2
    ]);

    $response = curl_exec($ch);

    if (curl_errno($ch)) {

        logErro("Erro CURL: " . curl_error($ch));

        curl_close($ch);

        return mensagemFallback($tema);
    }

    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    curl_close($ch);

    if ($httpCode != 200) {

        logErro("Erro HTTP Gemini: " . $httpCode);

        return mensagemFallback($tema);
    }

    $json = json_decode($response, true);

    if (
        isset($json["candidates"][0]["content"]["parts"][0]["text"])
    ) {

        return trim($json["candidates"][0]["content"]["parts"][0]["text"]);
    }

    logErro("Resposta inesperada Gemini: " . $response);

    return mensagemFallback($tema);
}

function mensagemFallback($tema)
{

    return "Tema do dia: $tema

Pequenas atitudes fazem grande diferença no ambiente de trabalho. Um bom atendimento começa com empatia, respeito e atenção às necessidades das pessoas ao nosso redor.

Hoje é uma ótima oportunidade para praticarmos a escuta, ajudar um colega e tratar cada pessoa com cordialidade. Esses gestos simples contribuem para um ambiente mais saudável e colaborativo.";
}

function logErro($mensagem)
{

    $pasta = __DIR__ . "/logs";

    if (!is_dir($pasta)) {
        mkdir($pasta, 0777, true);
    }

    $arquivo = $pasta . "/erro_" . date("Y-m-d") . ".log";

    $linha = "[" . date("H:i:s") . "] " . $mensagem . PHP_EOL;

    file_put_contents($arquivo, $linha, FILE_APPEND);
}
