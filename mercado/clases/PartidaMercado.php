<?php
// La partida de Mercado en juego: ronda, empresas, decisiones, evento, reloj e historial.
class PartidaMercado
{
    const PREPARANDO = 'preparando';   // creada, el profe está generando las empresas
    const JUGANDO = 'jugando';
    const TERMINADA = 'terminada';

    private $ronda;
    private $estado;
    private $empresas;         // [código => Empresa]
    private $decisiones;       // [código => DecisionEmpresa]
    private $eventoPendiente;  // código del evento de esta ronda (o null)
    private $inicioRonda;      // marca de tiempo (time()) en la que empezó la ronda
    private $historial;        // un elemento por ronda cerrada

    public function __construct()
    {
        $this->ronda = 1;
        $this->estado = self::PREPARANDO;
        $this->empresas = [];
        $this->decisiones = [];
        $this->eventoPendiente = null;
        $this->inicioRonda = null;
        $this->historial = [];
    }

    public static function crear()
    {
        $partida = new PartidaMercado();
        foreach (array_keys(EMPRESAS) as $codigo) {
            $partida->empresas[$codigo] = new Empresa($codigo);
            $partida->decisiones[$codigo] = DecisionEmpresa::porDefecto();
        }
        return $partida;
    }

    // ---- Getters ----
    public function getRonda() { return $this->ronda; }
    public function getEstado() { return $this->estado; }
    public function estaPreparando() { return $this->estado === self::PREPARANDO; }
    public function estaJugando() { return $this->estado === self::JUGANDO; }
    public function estaTerminada() { return $this->estado === self::TERMINADA; }
    public function getEmpresas() { return $this->empresas; }
    public function getEmpresa($codigo) { return $this->empresas[$codigo] ?? null; }
    public function getDecisiones() { return $this->decisiones; }
    public function getDecision($codigo) { return $this->decisiones[$codigo] ?? null; }
    public function getHistorial() { return $this->historial; }
    public function getEventoPendiente() { return EventoMercado::buscar($this->eventoPendiente); }
    public function esUltimaRonda() { return $this->ronda >= RONDAS; }

    public function getEmpresasActivas()
    {
        return array_filter($this->empresas, fn($e) => $e->isActiva());
    }

    public function getEmpresaPorToken($token)
    {
        if (!is_string($token) || $token === '') {
            return null;
        }
        foreach ($this->empresas as $empresa) {
            if ($empresa->getToken() !== null && hash_equals($empresa->getToken(), $token)) {
                return $empresa;
            }
        }
        return null;
    }

    public function getUltimaRondaCerrada()
    {
        return $this->historial ? end($this->historial) : null;
    }

    public function getNoticias()
    {
        $ultima = $this->getUltimaRondaCerrada();
        $noticias = [];
        foreach ($ultima['noticias'] ?? [] as $datos) {
            $noticias[] = Noticia::fromArray($datos);
        }
        return $noticias;
    }

    // ---- Reloj ----
    public function getSegundosRestantes()
    {
        if (!$this->estaJugando() || $this->inicioRonda === null) {
            return TIEMPO_RONDA;
        }
        return max(0, $this->inicioRonda + TIEMPO_RONDA - time());
    }

    public function tiempoAgotado()
    {
        return $this->estaJugando() && $this->getSegundosRestantes() <= 0;
    }

    // Todas las empresas generadas y sin quebrar han confirmado
    public function todosConfirmados()
    {
        $generadas = 0;
        foreach ($this->getEmpresasActivas() as $codigo => $empresa) {
            if ($empresa->estaGenerada()) {
                $generadas++;
                if (!$this->decisiones[$codigo]->isConfirmada()) {
                    return false;
                }
            }
        }
        return $generadas > 0;
    }

    // Ganadora: más cuota entre las que no han quebrado; si empatan, más caja menos deuda
    public function getGanadora()
    {
        $activas = $this->getEmpresasActivas();
        if (!$activas) {
            return null;
        }
        uasort($activas, function ($a, $b) {
            return [$b->getCuota(), $b->getCaja() - $b->getDeuda()] <=> [$a->getCuota(), $a->getCaja() - $a->getDeuda()];
        });
        return reset($activas);
    }

    // ---- Acciones ----
    public function setEstado($estado) { $this->estado = $estado; }

    public function setEventoPendiente($codigo)
    {
        $this->eventoPendiente = EventoMercado::buscar($codigo) ? $codigo : null;
    }

    public function empezar()
    {
        $this->estado = self::JUGANDO;
        $this->inicioRonda = time();
    }

    public function generarToken($codigo)
    {
        $empresa = $this->getEmpresa($codigo);
        if (!$empresa) {
            return null;
        }
        if (!$empresa->estaGenerada()) {
            $empresa->setToken(bin2hex(random_bytes(8)));
        }
        return $empresa->getToken();
    }

    public function anadirAlHistorial($entrada) { $this->historial[] = $entrada; }

    public function avanzarRonda()
    {
        $this->ronda++;
        $this->eventoPendiente = null;
        $this->inicioRonda = time();
        foreach ($this->empresas as $codigo => $empresa) {
            $empresa->activarPendientes($this->ronda);
            $this->decisiones[$codigo]->reiniciar();
        }
    }

    // ---- Guardar / cargar ----
    public function toArray()
    {
        $empresas = [];
        foreach ($this->empresas as $codigo => $empresa) {
            $empresas[$codigo] = $empresa->toArray();
        }
        $decisiones = [];
        foreach ($this->decisiones as $codigo => $decision) {
            $decisiones[$codigo] = $decision->toArray();
        }
        return [
            'ronda' => $this->ronda, 'estado' => $this->estado,
            'empresas' => $empresas, 'decisiones' => $decisiones,
            'eventoPendiente' => $this->eventoPendiente, 'inicioRonda' => $this->inicioRonda,
            'historial' => $this->historial,
        ];
    }

    public static function fromArray($datos)
    {
        $partida = new PartidaMercado();
        $partida->ronda = $datos['ronda'];
        $partida->estado = $datos['estado'];
        foreach ($datos['empresas'] as $codigo => $e) {
            $partida->empresas[$codigo] = Empresa::fromArray($e);
        }
        foreach ($datos['decisiones'] as $codigo => $d) {
            $partida->decisiones[$codigo] = DecisionEmpresa::fromArray($d);
        }
        $partida->eventoPendiente = $datos['eventoPendiente'];
        $partida->inicioRonda = $datos['inicioRonda'];
        $partida->historial = $datos['historial'];
        return $partida;
    }
}
