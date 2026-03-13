<?php

namespace Classes;

use PHPMailer\PHPMailer\PHPMailer;

class Email
{

    public $email;
    public $nombre;
    public $token;

    public function __construct($email, $nombre, $token)
    {
        $this->email = $email;
        $this->nombre = $nombre;
        $this->token = $token;
    }

    /*public function enviarConfirmacion()
    {
        //CREAR OBJETO EMAIL
        $mail = new PHPMailer();
        $mail->isSMTP();
        $mail->Host = 'sandbox.smtp.mailtrap.io';
        $mail->SMTPAuth = true;
        $mail->Port = 2525;
        $mail->Username = '8e4ecb4658aa4c';
        $mail->Password = '56a25e1f6a1bb9';

        $mail->setFrom('confirmacion@appsalon.com');
        $mail->addAddress('confirmacion@appsalon.com', 'AppSalon.com');
        $mail->Subject = 'Confirmación de Cuenta';

        //SET HTML
        $mail->isHTML(TRUE);
        $mail->CharSet = 'UTF-8';

        $contenido = "<htm>";
        $contenido .= "<p><strong>Hola " . $this->nombre . "</strong> Has creado tu cuenta en AppSalon, solo debes confirmarla presionando el siguiente enlace.  </p>";
        $contenido .= "<p>Presiona aqui: <a href='http://localhost:3000/confirmar-cuenta?token=" . $this->token . "'>Confirmar Cuenta</a> </p>";
        $contenido .= "<p>Si tú no solicitastes esta cuenta, puedes ignorar el mensaje</p>";
        $contenido .= "</htm>";

        $mail->Body = $contenido;

        //ENVIAR EMAIL
        $mail->send();
    }*/

    public function enviarEmail($accion)
    {
        //CREAR OBJETO EMAIL
        $mail = new PHPMailer();
        $mail->isSMTP();
        $mail->Host = $_ENV['EMAIL_HOST'];
        $mail->SMTPAuth = true;
        $mail->Port = $_ENV['EMAIL_PORT'];
        $mail->Username = $_ENV['EMAIL_USER'];
        $mail->Password = $_ENV['EMAIL_PASS'];

        $mail->setFrom('confirmacion@appsalon.com');
        $mail->addAddress('confirmacion@appsalon.com', 'AppSalon.com');
        if ($accion === 'olvide') {
            $mail->Subject = 'Reestablece tu password';
        } else {
            $mail->Subject = 'Confirmación de Cuenta';
        }
        //SET HTML
        $mail->isHTML(TRUE);
        $mail->CharSet = 'UTF-8';

        $contenido = "<htm>";
        if ($accion === 'olvide') {
            $contenido .= "<p><strong>Hola " . $this->nombre . "</strong>. Has solicitado reestablecer tu password, sigue el siguiente enlace para hacerlo. </p>";
            $contenido .= "<p>Presiona aqui: <a href='" . $_ENV['APP_URL'] . "/recuperar?token=" . $this->token . "'>Reestablecer Password</a> </p>";
        } else {
            $contenido .= "<p><strong>Hola " . $this->nombre . "</strong>. Has creado tu cuenta en AppSalon, solo debes confirmarla presionando el siguiente enlace.  </p>";
            $contenido .= "<p>Presiona aqui: <a href='" . $_ENV['APP_URL'] . "/confirmar-cuenta?token=" . $this->token . "'>Confirmar Cuenta</a> </p>";
        }
        $contenido .= "<p>Si tú no solicitastes este cambio, puedes ignorar el mensaje</p>";
        $contenido .= "</htm>";

        $mail->Body = $contenido;

        //ENVIAR EMAIL
        $mail->send();
    }
}
