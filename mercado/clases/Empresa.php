<?php
// Una empresa de la partida: dinero, activos (marca, innovación...), cuota de mercado e informe.
class Empresa
{
    private $codigo;
    private $caja;
    private $deuda;
    private $precio;
    private $activos;             // [activo => nivel ya activo (0 a 5)]
    private $pendientes;          // inversiones que todavía no se notan: [['activo', 'niveles', 'ronda']]
    private $activa;              // false = ha quebrado
    private $cuota;               // % de mercado de la última ronda
    private $cuotaAnterior;       // % de la ronda anterior (null al empezar)
    private $cajaAnterior;
    private $unidades;
    private $beneficio;           // de la última ronda
    private $beneficioAcumulado;
    private $informe;             // líneas que explican la última ronda
    private $token;               // código secreto del enlace (null = sin generar)

    public function __construct($codigo)
    {
        $this->codigo = $codigo;
        $this->caja = CAJA_INICIAL;
        $this->deuda = 0;
        $this->precio = PRECIO_INICIAL;
        $this->activos = array_fill_keys(array_keys(ACTIVOS), 0);
        $this->pendientes = [];
        $this->activa = true;
        $this->cuota = 100 / count(EMPRESAS);
        $this->cuotaAnterior = null;
        $this->cajaAnterior = null;
        $this->unidades = 0;
        $this->beneficio = 0;
        $this->beneficioAcumulado = 0;
        $this->informe = [];
        $this->token = null;
    }

    // ---- Getters ----
    public function getCodigo() { return $this->codigo; }
    public function getNombre() { return EMPRESAS[$this->codigo]['nombre']; }
    public function getColor() { return EMPRESAS[$this->codigo]['color']; }
    public function getFondo() { return EMPRESAS[$this->codigo]['fondo']; }
    public function getTarjeta() { return EMPRESAS[$this->codigo]['tarjeta']; }
    public function getColorTexto() { return EMPRESAS[$this->codigo]['texto']; }
    public function getCaja() { return $this->caja; }
    public function getDeuda() { return $this->deuda; }
    public function getPrecio() { return $this->precio; }
    public function getActivos() { return $this->activos; }
    public function getActivo($activo) { return $this->activos[$activo] ?? 0; }
    public function getPendientes() { return $this->pendientes; }
    public function isActiva() { return $this->activa; }
    public function getCuota() { return $this->cuota; }
    public function getCuotaAnterior() { return $this->cuotaAnterior; }
    public function getCajaAnterior() { return $this->cajaAnterior; }
    public function getUnidades() { return $this->unidades; }
    public function getBeneficio() { return $this->beneficio; }
    public function getBeneficioAcumulado() { return $this->beneficioAcumulado; }
    public function getInforme() { return $this->informe; }
    public function getToken() { return $this->token; }
    public function estaGenerada() { return $this->token !== null; }

    // Lo máximo que puede pedir de préstamo esta ronda (en miles de €, de 5 en 5)
    public function getPrestamoMaximo()
    {
        $libre = max(0, DEUDA_MAXIMA - $this->deuda) / 1000;
        return min(PRESTAMO_MAXIMO, floor($libre / 5) * 5);
    }

    // ---- Setters ----
    public function setCaja($caja) { $this->caja = round($caja, 2); }
    public function setDeuda($deuda) { $this->deuda = round($deuda, 2); }
    public function setPrecio($precio) { $this->precio = $precio; }
    public function setActiva($activa) { $this->activa = (bool) $activa; }
    public function setCuota($cuota) { $this->cuota = round($cuota, 2); }
    public function setCuotaAnterior($cuota) { $this->cuotaAnterior = $cuota; }
    public function setCajaAnterior($caja) { $this->cajaAnterior = $caja; }
    public function setUnidades($unidades) { $this->unidades = $unidades; }
    public function setInforme($lineas) { $this->informe = $lineas; }
    public function setToken($token) { $this->token = $token; }

    public function setBeneficio($beneficio)
    {
        $this->beneficio = round($beneficio, 2);
        $this->beneficioAcumulado = round($this->beneficioAcumulado + $beneficio, 2);
    }

    // Apunta una inversión que se notará en la ronda $ronda
    public function anadirPendiente($activo, $niveles, $ronda)
    {
        $this->pendientes[] = ['activo' => $activo, 'niveles' => $niveles, 'ronda' => $ronda];
    }

    // Activa las inversiones que ya han madurado (al empezar la ronda $ronda)
    public function activarPendientes($ronda)
    {
        $quedan = [];
        foreach ($this->pendientes as $p) {
            if ($p['ronda'] <= $ronda) {
                $this->activos[$p['activo']] = min(NIVEL_MAXIMO, $this->activos[$p['activo']] + $p['niveles']);
            } else {
                $quedan[] = $p;
            }
        }
        $this->pendientes = $quedan;
    }

    // ---- Guardar / cargar ----
    public function toArray()
    {
        return get_object_vars($this);
    }

    public static function fromArray($datos)
    {
        $empresa = new Empresa($datos['codigo']);
        foreach ($datos as $clave => $valor) {
            $empresa->$clave = $valor;
        }
        return $empresa;
    }
}
