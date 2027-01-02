<?php

// Incluyo la cabecera y la plantilla de la aplicación
include_once(dirname(__FILE__) . "/../../cabecera.php");

// Si no hay un usuario validado, lo mandamos al login
if (!$acceso->hayUsuario()) {

    // Guardo la página a la que quería entrar para volver después del login
    $_SESSION["volver"] = $_SERVER["REQUEST_URI"];

    // Mando al usuario al login y paro la ejecución de la página
    header("Location: /aplicacion/acceso/login.php");
    exit;
}

// Si no tiene el permiso 9 (CRUD de productos), muestro un error
if (!$acceso->puedePermiso(9)) {
    paginaError("No tienes permiso para acceder a esta página");
    exit;
}

// Variable con el título
$titulo = "Productos";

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

// Preparo la consulta para buscar los productos con el nombre de su categoría
$sentencia = "select * from cons_productos order by nombre";

// Envío la consulta y guardo el resultado con las filas encontradas de los productos de la tienda
$consulta = mysqli_query($bd, $sentencia);

// Si la consulta ha fallado:
if (!$consulta) {
    // Muestro una página de error y paro
    paginaError("Se ha producido un error en base de datos");
    exit;
}

// Guardo cada fila en un array de productos
$productos = [];
while ($fila = $consulta->fetch_assoc()) {
    $productos[] = $fila;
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
cuerpo($productos);
finCuerpo();

// ==========================================================
// VISTA
// ==========================================================

function cabecera() {}

/**
 * Función que muestra el cuerpo de la página.
 *
 * @param array $productos Productos que se muestran en la tabla
 */
function cuerpo(array $productos)
{
?>
    <!-- Tabla con todos los productos -->
    <table border="1">
        <tr>
            <th>Nombre</th>
            <th>Categoría</th>
            <th>Fabricante</th>
            <th>Unidades</th>
            <th>Precio</th>
            <th>Borrado</th>
            <th>Operaciones</th>
        </tr>

        <!-- Una fila por cada producto -->
        <?php foreach ($productos as $fila) { ?>
            <tr>
                <td><?= htmlspecialchars($fila["nombre"]) ?></td>
                <td><?= htmlspecialchars($fila["categoria"]) ?></td>
                <td><?= htmlspecialchars($fila["fabricante"]) ?></td>
                <td><?= $fila["unidades"] ?></td>
                <td><?= number_format($fila["precio_venta"], 2, ",", ".") ?> €</td>
                <td><?= $fila["borrado"] ? "Sí" : "No" ?></td>

                <!-- Botones para ver, modificar y borrar -->
                <td>
                    <a href="verProducto.php?cod=<?= $fila["cod_producto"] ?>">
                        <img src="/imagenes/24x24/ver.png" alt="Ver" title="Ver">
                    </a>
                    <a href="modificarProducto.php?cod=<?= $fila["cod_producto"] ?>">
                        <img src="/imagenes/24x24/modificar.png" alt="Modificar" title="Modificar">
                    </a>
                    <a href="borrarProducto.php?cod=<?= $fila["cod_producto"] ?>">
                        <img src="/imagenes/24x24/borrar.png" alt="Borrar" title="Borrar">
                    </a>
                </td>
            </tr>
        <?php } ?>
    </table>

    <br>

    <!-- Botón para añadir un producto -->
    <a href="nuevoProducto.php">
        <img src="/imagenes/24x24/nuevo.png" alt="Añadir"> Añadir Producto
    </a>
<?php
}
