<?php

namespace Controllers;

use Model\Usuario;
use MVC\Router;
use Classes\Email;


class LoginController
{

    public static function login(Router $router)
    {
        $alertas = [];

        $auth = new Usuario();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $auth = new Usuario($_POST);

            $alertas = $auth->validarLogin();

            if (empty($alertas)) {
                //COMPRAR QUE EXISTE USUARIO
                ///** @var \Model\Usuario $usuario */ //CELIMINAR EL ERROR EN METODO comprobarPasswordAndVerificado
                $usuario = Usuario::where('email', $auth->email);

                if ($usuario) {
                    //VERIFICAR PASSWORD Y QUE ESTE CONFIRMADA LA CUENTA
                    if ($usuario->comprobarPasswordAndVerificado($auth->password)) {
                        //AUTENTICAR EL USUARIO
                        session_start();
                        $_SESSION['id'] = $usuario->id;
                        $_SESSION['nombre'] = $usuario->nombre . " " . $usuario->apellido;
                        $_SESSION['email'] = $usuario->email;
                        $_SESSION['login'] = true;

                        //REDIRECIONAMIENTO
                        if ($usuario->admin) {
                            $_SESSION['admin'] = $usuario->admin ?? null;
                            header('Location: /admin');
                        } else {
                            header('Location: /cita');
                        }
                    }
                } else {
                    Usuario::setAlerta('error', 'Usuario no encontrado');
                }
            }
        }

        $alertas = Usuario::getAlertas();
        $router->render('auth/login', [
            'alertas' => $alertas,
            'auth' => $auth
        ]);
    }

    public static function logout()
    {
        session_start();
        $_SESSION = [];
        header('Location: /');
    }

    public static function olvide(Router $router)
    {
        $alertas = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $auth = new Usuario($_POST);
            $alertas =  $auth->validarEmail();

            if (empty($alertas)) {
                //VERIFICAR QUE EXISTA EL EMAIL
                ///** @var \Model\Usuario $usuario */ //CELIMINAR EL ERROR EN METODO comprobarPasswordAndVerificado
                $usuario = Usuario::where('email', $auth->email);

                if ($usuario && $usuario->confirmado === "1") {
                    //GENERAR TOKEN
                    $usuario->crearToken();
                    $usuario->guardar();

                    //ENVIAR EMAIL CON EL TOKEN

                    $email = new Email($usuario->email, $usuario->nombre, $usuario->token);

                    $email->enviarEmail('olvide');

                    //ALERTA EXITO
                    Usuario::setAlerta('exito', 'Revisá tu email.');
                } else {
                    Usuario::setAlerta('error', 'El usuario no existe o no esta confirmado');
                }
            }
        }

        $alertas = Usuario::getAlertas();
        $router->render('auth/olvide-password', [
            'alertas' => $alertas
        ]);
    }

    public static function recuperar(Router $router)
    {
        $alertas = [];
        $error = false;

        $token = s($_GET['token'] ?? null);

        //BUSCAR USUARIO POR EL TOKEN
        $usuario = Usuario::where('token', $token);

        if (empty($usuario)) {
            Usuario::setAlerta('error', 'Token no válido');
            $error = true;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            //LEER EL NUEVO PASSWORD Y GUARDARLO
            $password = new Usuario($_POST);
            $alertas = $password->validarPassword();

            if (empty($alertas)) {
                $usuario->password = null;


                $usuario->password = $password->password;
                $usuario->hashPassword();
                $usuario->token = null;
                $resultado = $usuario->guardar();

                if ($resultado) {
                    header('Location: /');
                }
            }
        }


        $alertas = Usuario::getAlertas();
        $router->render('auth/recuperar-password', [
            'alertas' => $alertas,
            'error' => $error
        ]);
    }

    public static function crear(Router $router)
    {
        $usuario = new Usuario;

        //ALERTAS VACIAS
        $alertas = [];


        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $usuario->sincronizar($_POST);
            $alertas =  $usuario->validarNuevaCuenta();
            //REVISAR QUE ALERTAS ESTE VACION
            if (empty($alertas)) {
                //VERIFICAR QUE EL USUARIO NO ESTE REGISTRADO
                $resultado = $usuario->existeUsuario();

                if ($resultado->num_rows) {
                    $alertas = Usuario::getAlertas();
                } else {
                    //NO ESTA REGISTRADO - ALMACENAR EN BD
                    //HASHEAR PsASSWORD
                    $usuario->hashPassword();

                    //GENERAR TOKEN
                    $usuario->crearToken();

                    //ENVIAR EMAIL
                    $email = new Email($usuario->email, $usuario->nombre, $usuario->token);
                    $email->enviarEmail('crear');

                    //CREAR EL USUARIO
                    $resultado = $usuario->guardar();
                    if ($resultado) {
                        header('Location: /mensaje');
                    }
                    //debuguear($usuario);
                }
            }
        }
        $router->render('auth/crear-cuenta', [
            'usuario' => $usuario,
            'alertas' => $alertas
        ]);
    }

    public static function mensaje(Router $router)
    {
        $router->render('auth/mensaje');
    }

    public static function confirmar(Router $router)
    {
        $alertas = [];
        $token = s($_GET['token']);

        $usuario =  Usuario::where('token', $token);

        if (empty($usuario)) {
            //MOSTRAR MENSAJE DE ERROR
            Usuario::setAlerta('error', 'Token no válido');
        } else {
            //MODIFIAR USUARIO CONFIRMADO
            $usuario->confirmado = "1";
            $usuario->token = null;
            $usuario->guardar();

            Usuario::setAlerta('exito', 'Cuenta comprobada correctamente');
        }

        //OBTENER ALERTAS
        $alertas = Usuario::getAlertas();

        //RENDERIZAR LA VISTA
        $router->render('auth/confirmar-cuenta', [
            'alertas' => $alertas
        ]);
    }
}
