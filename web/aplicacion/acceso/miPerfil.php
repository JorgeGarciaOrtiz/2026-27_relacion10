<?php

// Incluyo la cabecera (sesión y objetos $acl y $acceso) y la plantilla de la aplicación
include_once(dirname(__FILE__) . "/../../cabecera.php");

// Si no hay un usuario validado, lo mandamos al login
if (!$acceso->hayUsuario()) {

    // Guardo la página a la que quería entrar para volver después del login
    $_SESSION["volver"] = $_SERVER["REQUEST_URI"];

    // Mando al usuario al login y paro la ejecución de la página
    header("Location: /aplicacion/acceso/login.php");
    exit;
}

// Variable con el título
$titulo = "Mi perfil";

// Ruta de navegación de la página
$ubicacion = [
    "Inicio" => "../../index.php",
    $titulo => ""
];

// ==========================================================
// CONTROLADOR
// ==========================================================

/** @var string $servidor */
/** @var string $usuario */
/** @var string $contrasenia */
/** @var string $basedatos */

// Me conecto a la base de datos
$bd = mysqli_connect($servidor, $usuario, $contrasenia, $basedatos);

// Si no se ha podido conectar:
if (!$bd) {
    // Muestro una página de error y paro
    paginaError("No se ha podido conectar a la base de datos");
    exit;
}

// Uso utf8 para que salgan bien las tildes y la ñ
$bd->set_charset("utf8");

// Preparo la consulta para buscar al usuario conectado por su nick
$nick = $bd->escape_string($acceso->getNick());
$sentencia = "select * from usuarios where nick='$nick'";

// Envío la consulta y guardo el resultado con las filas encontradas del usuario que ha iniciado sesión
$consulta = mysqli_query($bd, $sentencia);

// Si la consulta ha fallado:
if (!$consulta) {
    // Muestro una página de error y paro
    paginaError("Se ha producido un error en base de datos");
    exit;
}

// Cojo la fila del usuario
$fila = $consulta->fetch_assoc();

// Si no existe el usuario:
if (!$fila) {
    // Muestro una página de error y paro
    paginaError("No se encuentra el usuario");
    exit;
}

// Consigo el código del usuario en la ACL, para luego cambiar su nombre y contraseña
$codAcl = $acl->getCodUsuario($fila["nick"]);

// Creo un array para meter los posibles errores
$errores = [];

// Creo el array con los datos del formulario
$datos = [
    "nombre" => $fila["nombre"],
    "direccion" => $fila["direccion"]
];

// Si se ha pulsado el botón de modificar:
if (isset($_POST["modificar"])) {

    // Inicializamos el nombre con el valor inicial del array de datos
    $nombre = $datos["nombre"];

    // Si el nombre ha llegado desde el formulario:
    if (isset($_POST["nombre"])) {

        // Asigno el valor del formulario a la variable para el nombre
        $nombre = $_POST["nombre"];

        // Le quito los espacios de los extremos
        $nombre = trim($nombre);
    }

    // Si es muy largo dará error
    if (!validaCadena($nombre, 50, "")) {
        $errores["nombre"][] = "El nombre tiene como máximo 50 caracteres";
    }

    // Si está vacío dará error
    if ($nombre === "") {
        $errores["nombre"][] = "El nombre es obligatorio";
    }

    // Guardamos el nombre para mostrarlo en el formulario
    $datos["nombre"] = $nombre;

    // ==========================================================

    // Inicializamos las contraseñas vacías
    $contrasena = "";
    $contrasena2 = "";

    // Si las contraseñas han llegado desde el formulario:
    if (isset($_POST["contrasena"])) {
        $contrasena = $_POST["contrasena"];
    }
    if (isset($_POST["contrasena2"])) {
        $contrasena2 = $_POST["contrasena2"];
    }

    // Es opcional, pero si se pone y no coinciden dará error
    if ($contrasena !== "" && $contrasena !== $contrasena2) {
        $errores["contrasena"][] = "Las contraseñas no coinciden";
    }

    // ==========================================================

    // Inicializamos la dirección con el valor inicial del array de datos
    $direccion = $datos["direccion"];

    // Si la dirección ha llegado desde el formulario:
    if (isset($_POST["direccion"])) {

        // Asigno el valor del formulario a la variable para la dirección
        $direccion = $_POST["direccion"];

        // Le quito los espacios de los extremos
        $direccion = trim($direccion);
    }

    // Si es muy larga dará error
    if (!validaCadena($direccion, 50, "")) {
        $errores["direccion"][] = "La dirección tiene como máximo 50 caracteres";
    }

    // Guardamos la dirección para mostrarla en el formulario
    $datos["direccion"] = $direccion;

    // ==========================================================

    // Si no ha habido ningún error:
    if (count($errores) === 0) {

        // Protejo los textos para que las comillas no rompan la consulta
        $nombreBD = $bd->escape_string($datos["nombre"]);
        $direccionBD = $bd->escape_string($datos["direccion"]);

        // Preparo la consulta para modificar mis datos
        $sentencia = "update usuarios set nombre='$nombreBD', direccion='$direccionBD' " .
            "where nick='$nick'";

        // Ejecuto la consulta
        $res = mysqli_query($bd, $sentencia);

        // Si ha fallado:
        if (!$res) {
            // Guardo el error
            $errores["general"][] = "Se ha producido un error al modificar el perfil de usuario";
        } else {
            // Actualizo también el nombre en la ACL ya que el nombre tiene que ser el mismo en las dos tablas
            $acl->setNombre($codAcl, $datos["nombre"]);

            // Si la casilla no está vacía, cambio la contraseña; si lo está, se queda la de antes
            if ($contrasena !== "") {
                $acl->setContrasenia($codAcl, $contrasena);
            }

            // Actualizo la sesión para que salga el nombre nuevo arriba, es como hacer un relogin pero sin la contraseña
            $acceso->registrarUsuario($fila["nick"], $datos["nombre"], $acl->getPermisos($codAcl));

            // Recargo la página y paro
            header("Location: miPerfil.php");
            exit;
        }
    }
}

// ==========================================================
// PLANTILLA
// ==========================================================

// Cabecera de la página
inicioCabecera($titulo);
cabecera();
finCabecera();

// Cuerpo de la página
inicioCuerpo($titulo, $ubicacion);
cuerpo($datos, $errores);
finCuerpo();

// ==========================================================
// VISTA
// ==========================================================

function cabecera() {}

/**
 * Función que muestra el cuerpo de la página.
 *
 * @param array $datos Datos que se muestran en el formulario
 * @param array $errores Errores de validación
 */
function cuerpo(array $datos, array $errores)
{
    // Si hay errores, los mostramos todos (campo => mensaje)
    if ($errores) {
        echo "<div class='error'>";
        foreach ($errores as $clave => $valor) {
            foreach ($valor as $error)
                echo "$clave => $error<br>" . PHP_EOL;
        }
        echo "</div><br>";
    }

    // Muestro el formulario
    formulario($datos);
}

/**
 * Función que muestra el formulario para modificar el perfil
 *
 * @param array $datos Datos que se muestran en el formulario
 */
function formulario(array $datos)
{
?>
    <!-- Formulario para modificar el perfil -->
    <form action="" method="post">

        <label for="nombre">Nombre: </label>
        <input type="text" name="nombre" id="nombre" value="<?= htmlspecialchars($datos["nombre"]) ?>"><br>

        <label for="direccion">Dirección: </label>
        <input type="text" name="direccion" id="direccion" value="<?= htmlspecialchars($datos["direccion"]) ?>"><br>

        <label for="contrasena">Contraseña: </label>
        <input type="password" name="contrasena" id="contrasena"><br>

        <label for="contrasena2">Repetir Contraseña: </label>
        <input type="password" name="contrasena2" id="contrasena2"><br>

        <input type="submit" name="modificar" value="Modificar">
    </form>
<?php
}
