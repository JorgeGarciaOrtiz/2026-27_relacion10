<?php

define("RUTABASE", dirname(__FILE__));
define("MODO_TRABAJO", "desarrollo");

if (MODO_TRABAJO == "produccion")
    error_reporting(0);
else
    error_reporting(E_ALL);

spl_autoload_register(function ($clase) {
    $ruta = RUTABASE . "/aplicacion/clases/";
    $fichero = $ruta . "$clase.php";
    $fichero2 = RUTABASE . "/scripts/clases/$clase.php";

    if (file_exists($fichero)) {
        require_once($fichero);
    } else if (file_exists($fichero2)) {
        require_once($fichero2);
    } else {
        throw new Exception("La clase $clase no se ha encontrado.");
    }
});

// Incluyo la plantilla y la librería de validación de la aplicación
include_once(RUTABASE . "/aplicacion/plantilla/plantilla.php");
include_once(RUTABASE . "/scripts/librerias/validacion.php");
// Incluyo los datos de conexión a la base de datos (sacados del .env)
include_once(RUTABASE . "/aplicacion/config/acceso_bd.php");

// Desactivo las excepciones de mysqli para controlar yo los errores
mysqli_report(MYSQLI_REPORT_OFF);

// Inicio la sesión para poder usar $_SESSION
session_start();

// Creo el objeto ACL: guarda los usuarios, los roles y los permisos en la base de datos
$acl = new ACLBD($servidor, $usuario, $contrasenia, $basedatos);

// Si todavía no hay roles en la BD, creo los roles iniciales
if (!$acl->dameRoles()) {

    // Role comprador: permiso 8 (comprar)
    $acl->anadirRole("comprador", [8 => true]);

    // Role administrativo: permisos 8 (comprar) y 9 (CRUDS menos usuarios)
    $acl->anadirRole("administrativo", [8 => true, 9 => true]);

    // Role administrador: permisos 9 (CRUDS) y 10 (usuarios)
    $acl->anadirRole("administrador", [9 => true, 10 => true]);

    // Usuario administrador inicial para poder entrar al CRUD
    $acl->anadirUsuario("Jorge García", "jorge", "jorge1234", $acl->getCodRole("administrador"));
}

// Creo el objeto Acceso: guarda quién está conectado en este momento
$acceso = new Acceso();