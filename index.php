<?php
require_once __DIR__ . '/Pedido.php';
session_start();
$productos = [
 'teclado' => 'Teclado inalámbrico',
 'mouse' => 'Mouse óptico',
 'monitor' => 'Monitor de 24 pulgadas'
];
$tipos = ['Despacho a domicilio', 'Retiro en tienda'];
// Compras previas simuladas del cliente para esta demostración.
$comprados = ['teclado', 'mouse'];
$_SESSION['pedidos'] ??= [];
$_SESSION['resenas'] ??= [];
$_SESSION['token'] ??= bin2hex(random_bytes(16));
function dato($origen, $nombre) {
 return isset($origen[$nombre]) && is_string($origen[$nombre])
 ? trim($origen[$nombre]) : ''; }
function e($texto) {
 return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF
-8');
}
function registrarResena($producto, $calificacion, $comentario,
 $comprados) {
 if (!in_array($producto, $comprados, true)) {
 throw new InvalidArgumentException(
 'Solo puedes reseñar productos de tus compras anteriores.');

}
 if ($calificacion === false || $calificacion < 1
 || $calificacion > 5) {
 throw new InvalidArgumentException(
 'La calificación debe ser un número entero entre 1 y 5.');

}
 if ($comentario === '' || strlen($comentario) > 1000) {
 throw new InvalidArgumentException(
 'Escribe una reseña breve y revisa su extensión.');

}

$_SESSION['resenas'][$producto] = [
 'calificacion' => $calificacion,
 'comentario' => $comentario
 ]; }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
 try {
 if (!hash_equals($_SESSION['token'], dato($_POST, 'token'))) {
 throw new InvalidArgumentException(
 'El formulario venció. Actualiza la página e inténtalo.');

}
 $accion = dato($_POST, 'accion');
 $producto = dato($_POST, 'producto');
 if ($accion === 'pedido') {
 $descripcion = dato($_POST, 'descripcion');
 $tipo = dato($_POST, 'tipo');
 $unidades = filter_var(dato($_POST, 'unidades'),
 FILTER_VALIDATE_INT);
 $observaciones = dato($_POST, 'observaciones');
 if ($descripcion === '' || strlen($descripcion) > 240
 || strlen($observaciones) > 1000) {
 throw new InvalidArgumentException(
 'Revisa la descripción y el largo de los textos.');

}
 if (!isset($productos[$producto])
 || !in_array($tipo, $tipos, true)) {
 throw new InvalidArgumentException(
 'Selecciona un producto y un tipo de pedido válidos.');

}
 if ($unidades === false || $unidades < 1
 || $unidades > 50) {
 throw new InvalidArgumentException(
 'Las unidades deben ser un entero entre 1 y 50.');

}
 $pedido = new Pedido($descripcion, $tipo,
 $productos[$producto], $unidades, $observaciones);
 $pedido
->guardar();
 $mensaje = 'Pedido registrado correctamente.';
 } elseif ($accion === 'resena') {
 $calificacion = filter_var(dato($_POST, 'calificacion'),
 FILTER_VALIDATE_INT);
 registrarResena($producto, $calificacion,
 dato($_POST, 'comentario'), $comprados);
 $mensaje = 'Reseña guardada correctamente.';
 } else {
 throw new InvalidArgumentException('Acción no válida.');

}
 $_SESSION['aviso'] = ['texto' => $mensaje, 'tipo' => 'exito'];
 } catch (InvalidArgumentException $error) {
$_SESSION['aviso'] = [
 'texto' => $error
->getMessage(), 'tipo' => 'error'
 ];

}
 header('Location: index.php', true, 303);
 exit; }
$aviso = $_SESSION['aviso'] ?? null;
unset($_SESSION['aviso']);
$busqueda = dato($_GET, 'busqueda');
$tipoFiltro = dato($_GET, 'tipo_filtro');
if (!in_array($tipoFiltro, $tipos, true)) {
 $tipoFiltro = ''; }
$resultados = Pedido::buscar($_SESSION['pedidos'],
 $busqueda, $tipoFiltro);
?>
<!DOCTYPE html>
<html lang="es">
<head>
 <meta charset="UTF
-8">
 <meta name="viewport" content="width=device
-width, initial
-scale=1">
 <title>Mi tienda | Pedidos y reseñas</title>
 <link rel="stylesheet" href="estilos.css">
</head>
<body>
<header>
 <div class="contenedor">
 <p class="etiqueta">PROGRAMACIÓN WEB II · SEMANA 4</p>
 <h1>Mi tienda</h1>
 <p>Registra tus pedidos y comparte tu opinión.</p>
 </div>
</header>
<main class="contenedor">
 <p class="nota">Demostración con datos de ejemplo. Los pedidos y
 las reseñas se guardan temporalmente en la sesión.</p>
 <?php if ($aviso): ?>
 <p role="status" class="aviso <?= e($aviso['tipo']) ?>">
 <?= e($aviso['texto']) ?>
 </p>
 <?php endif; ?>
 <div class="columnas">
 <section class="panel" id="registro">
 <h2>1. Registrar un pedido</h2>
 <form action="index.php" method="post">
 <input type="hidden" name="accion" value="pedido">
 <input type="hidden" name="token"
 value="<?= e($_SESSION['token']) ?>">
 <label for="descripcion">Descripción del pedido</label>
 <input id="descripcion" name="descripcion" required
 maxlength="120" placeholder="Ej.: Equipo para estudiar">
 <label for="tipo">Tipo de pedido</label>
 <select id="tipo" name="tipo" required>
 <?php foreach ($tipos as $tipo): ?>
 <option value="<?= e($tipo) ?>"><?= e($tipo) ?></option>
 <?php endforeach; ?>
 </select>
 <label for="producto">Producto</label>
 <select id="producto" name="producto" required>
 <?php foreach ($productos as $id => $nombre): ?>
 <option value="<?= e($id) ?>"><?= e($nombre) ?></option>
 <?php endforeach; ?>
 </select>
 <label for="unidades">Unidades</label>
 <input id="unidades" name="unidades" type="number"
 min="1" max="50" value="1" required>
 <label for="observaciones">Observaciones (opcional)</label>
 <textarea id="observaciones" name="observaciones"
 maxlength="500" rows="3"></textarea>
 <button type="submit">Registrar pedido</button>
 </form>
 </section>
 <section class="panel" id="opiniones">
 <h2>2. Calificar una compra</h2>
 <p>Compras anteriores de ejemplo: Teclado inalámbrico y
Mouse óptico. Puedes actualizar tu reseña.</p>
 <form action="index.php" method="post">
 <input type="hidden" name="accion" value="resena">
 <input type="hidden" name="token"
 value="<?= e($_SESSION['token']) ?>">
 <label for="producto_resena">Producto comprado</label>
 <select id="producto_resena" name="producto" required>
 <?php foreach ($comprados as $id): ?>
 <option value="<?= e($id) ?>">
 <?= e($productos[$id]) ?>
 </option>
 <?php endforeach; ?>
 </select>
 <label for="calificacion">Calificación</label>
 <select id="calificacion" name="calificacion" required>
 <?php for ($nota = 1; $nota <= 5; $nota++): ?>
 <option value="<?= $nota ?>"><?= $nota ?> de 5</option>
 <?php endfor; ?>
 </select>
 <label for="comentario">Reseña del producto</label>
 <textarea id="comentario" name="comentario" required
 maxlength="500" rows="4"></textarea>
 <button type="submit">Guardar reseña</button>
 </form>
 </section>
 </div>
 <section class="panel" id="pedidos">
 <h2>3. Buscar mis pedidos</h2>
 <form action="index.php#pedidos" method="get" class="buscador">
 <div>
 <label for="busqueda">Producto, descripción u observación</label>
 <input id="busqueda" name="busqueda"
 value="<?= e($busqueda) ?>" placeholder="Ej.: teclado">
 </div>
 <div>
 <label for="tipo_filtro">Tipo de pedido</label>
 <select id="tipo_filtro" name="tipo_filtro">
 <option value="">Todos los tipos</option>
 <?php foreach ($tipos as $tipo): ?>
 <option value="<?= e($tipo) ?>"
 <?= $tipoFiltro === $tipo ? 'selected' : '' ?>>
<?= e($tipo) ?>
 </option>
 <?php endforeach; ?>
 </select>
 </div>
 <button type="submit">Buscar</button>
 <a href="index.php#pedidos">Ver todos</a>
 </form>
 <p><?= count($resultados) ?> pedido(s) encontrado(s).</p>
 <?php if (!$resultados): ?>
 <p class="vacio">No hay pedidos que coincidan con la búsqueda.</p>
 <?php endif; ?>
 <?php foreach ($resultados as $numero => $pedido): ?>
 <?php $datos = $pedido
->obtenerDatos(); ?>
 <article class="pedido">
 <h3>Pedido #<?= $numero + 1 ?> · <?= e($datos['producto']) ?></h3>
 <p><strong>Descripción:</strong> <?= e($datos['descripcion']) ?></p>
 <p><strong>Tipo:</strong> <?= e($datos['tipo']) ?></p>
 <p><strong>Unidades:</strong> <?= e($datos['unidades']) ?></p>
 <p><strong>Observaciones:</strong>
 <?= e($datos['observaciones'] !== ''
 ? $datos['observaciones'] : 'Sin observaciones') ?></p>
 </article>
 <?php endforeach; ?>
 </section>
 <section class="panel" id="resenas">
 <h2>4. Mis reseñas</h2>
 <?php if (!$_SESSION['resenas']): ?>
 <p class="vacio">Todavía no has publicado reseñas.</p>
 <?php endif; ?>
 <?php foreach ($_SESSION['resenas'] as $id => $resena): ?>
 <article class="pedido">
 <h3><?= e($productos[$id]) ?> ·
 <?= e($resena['calificacion']) ?>/5</h3>
<p><?= nl2br(e($resena['comentario'])) ?></p>
 </article>
 <?php endforeach; ?>
 </section>
</main>
<footer class="contenedor">Catalina Aguilera López · Tarea 4</footer>
</body>
</html>
