<?php
class Pedido
{
 private $descripcion;
 private $tipo;
 private $producto;
 private $unidades;
 private $observaciones;
 public function __construct($descripcion, $tipo, $producto,
 $unidades, $observaciones)
 {
 $this->descripcion = $descripcion;
 $this->tipo = $tipo;
 $this->producto = $producto;
 $this->unidades = $unidades;
 $this->observaciones = $observaciones;
 }
 public function guardar()
 {
 $_SESSION['pedidos'][] = $this;
 }
 public function obtenerDatos()
 {
 return [
 'descripcion' => $this->descripcion,
 'tipo' => $this->tipo,
 'producto' => $this->producto,
 'unidades' => $this->unidades,
 'observaciones' => $this->observaciones
 ];
 }
 public function coincide($texto, $tipo)
 {
 $contenido = $this->descripcion . ' ' . $this->producto
 . ' ' . $this->observaciones;
 $coincideTexto = $texto === ''
 || stripos($contenido, $texto) !== false;
 $coincideTipo = $tipo === '' || $this->tipo === $tipo;
 return $coincideTexto && $coincideTipo;
 }
 public static function buscar($pedidos, $texto, $tipo)
 {
 return array_filter($pedidos, function ($pedido)
 use ($texto, $tipo) {
 return $pedido->coincide($texto, $tipo);
 });
 }
}
