<?php

date_default_timezone_set('America/Sao_Paulo');

$config = require 'config.php';
$temas = require 'temas.php';

require "gerar_mensagem.php";
require 'phpmailer/PHPMailer.php';
require 'phpmailer/SMTP.php';
require 'phpmailer/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$tema = $temas[array_rand($temas)];

$mensagem = gerarMensagem(
    $tema,
    $config["gemini_api_key"]
);

$assunto = "Mensagem do dia";

$html = "
<h2>{$tema}</h2>
<p>".nl2br($mensagem)."</p>
<hr>
<small>Mensagem gerada automaticamente com apoio de IA e compartilhada com carinho para inspirar atitudes positivas no nosso dia a dia.</small>
";

$mail = new PHPMailer(true);

try {

    $mail->isSMTP();
    $mail->Host       = $config["smtp"]["host"];
    $mail->SMTPAuth   = true;
    $mail->Username   = $config["smtp"]["usuario"];
    $mail->Password   = $config["smtp"]["senha"];
    $mail->Port       = $config["smtp"]["porta"];
    $mail->CharSet    = "UTF-8";

    $mail->setFrom(
        $config["responsavel"]["email"],
        $config["responsavel"]["nome"]
    );

    $mail->Subject = $assunto;

    $mail->isHTML(true);
    $mail->Body    = $html;

    enviarParaLista($mail, $config["destinatarios"]);

    logEnvio("Envio realizado com sucesso. Tema: ".$tema);

    echo "SCRIPT_FINALIZADO\n";
    exit(0);

} catch (Exception $e) {

    logEnvio("Erro no envio: ".$mail->ErrorInfo);

    echo "SCRIPT_ERRO\n";
    exit(1);

}



function enviarParaLista($mail, $destinatarios)
{

    $limiteBcc = 15;

    if(count($destinatarios) <= $limiteBcc){

        $mail->addAddress($mail->Username);

        foreach ($destinatarios as $email) {
            $mail->addBCC($email);
        }

        $mail->send();

    } else {

        foreach ($destinatarios as $email) {

            $mail->clearAddresses();
            $mail->clearBCCs();

            $mail->addAddress($email);

            $mail->send();

            sleep(1);
        }

    }

}


function logEnvio($mensagem)
{

    $pasta = __DIR__."/logs";

    if(!is_dir($pasta)){
        mkdir($pasta, 0777, true);
    }

    $arquivo = $pasta."/envio_".date("Y-m-d").".log";

    $linha = "[".date("H:i:s")."] ".$mensagem.PHP_EOL;

    file_put_contents($arquivo, $linha, FILE_APPEND);
}