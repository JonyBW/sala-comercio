<?php
// Un evento del mercado. Cambia algunos parámetros de MERCADO_NORMAL durante una ronda.
class EventoMercado
{
    private $codigo;
    private $nombre;
    private $icono;
    private $descripcion;
    private $cambios;     // [parámetro => valor nuevo]
    private $favorece;
    private $perjudica;

    public function __construct($codigo, $datos)
    {
        $this->codigo = $codigo;
        $this->nombre = $datos['nombre'];
        $this->icono = $datos['icono'];
        $this->descripcion = $datos['descripcion'];
        $this->cambios = $datos['cambios'];
        $this->favorece = $datos['favorece'];
        $this->perjudica = $datos['perjudica'];
    }

    public static function buscar($codigo)
    {
        if ($codigo === null || !isset(EVENTOS_MERCADO[$codigo])) {
            return null;
        }
        return new EventoMercado($codigo, EVENTOS_MERCADO[$codigo]);
    }

    public static function todos()
    {
        $eventos = [];
        foreach (array_keys(EVENTOS_MERCADO) as $codigo) {
            $eventos[] = self::buscar($codigo);
        }
        return $eventos;
    }

    // Parámetros del mercado de una ronda: los normales con los cambios del evento (si hay)
    public static function parametros($evento)
    {
        return $evento ? array_merge(MERCADO_NORMAL, $evento->getCambios()) : MERCADO_NORMAL;
    }

    // ---- Getters ----
    public function getCodigo() { return $this->codigo; }
    public function getNombre() { return $this->nombre; }
    public function getIcono() { return $this->icono; }
    public function getDescripcion() { return $this->descripcion; }
    public function getCambios() { return $this->cambios; }
    public function getFavorece() { return $this->favorece; }
    public function getPerjudica() { return $this->perjudica; }
}
