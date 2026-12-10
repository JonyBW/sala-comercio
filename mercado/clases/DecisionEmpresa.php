<?php
// Lo que decide una empresa en una ronda: precio, inversión en cada activo y préstamo.
class DecisionEmpresa
{
    private $precio;       // €
    private $inversion;    // [activo => miles de € (0 a INVERSION_MAXIMA)]
    private $prestamo;     // miles de € (de 5 en 5)
    private $confirmada;

    public function __construct($precio, $inversion, $prestamo = 0, $confirmada = false)
    {
        $this->precio = $precio;
        $this->inversion = $inversion;
        $this->prestamo = $prestamo;
        $this->confirmada = $confirmada;
    }

    public static function porDefecto()
    {
        return new DecisionEmpresa(PRECIO_INICIAL, array_fill_keys(array_keys(ACTIVOS), 0));
    }

    // ---- Getters ----
    public function getPrecio() { return $this->precio; }
    public function getInversion() { return $this->inversion; }
    public function getInversionMiles($activo) { return $this->inversion[$activo] ?? 0; }
    public function getInversionEuros($activo) { return $this->getInversionMiles($activo) * 1000; }
    public function getTotalInversion() { return array_sum($this->inversion) * 1000; }
    public function getPrestamo() { return $this->prestamo; }
    public function getPrestamoEuros() { return $this->prestamo * 1000; }
    public function isConfirmada() { return $this->confirmada; }

    // ---- Setters (siempre recortan al rango permitido) ----
    public function setPrecio($precio)
    {
        $this->precio = max(PRECIO_MINIMO, min(PRECIO_MAXIMO, (int) $precio));
    }

    public function setInversion($activo, $miles)
    {
        if (array_key_exists($activo, $this->inversion)) {
            $this->inversion[$activo] = max(0, min(INVERSION_MAXIMA, (int) $miles));
        }
    }

    public function setPrestamo($miles, $maximo)
    {
        $miles = (int) $miles;
        $this->prestamo = max(0, min($maximo, $miles - $miles % 5));
    }

    public function setConfirmada($confirmada) { $this->confirmada = (bool) $confirmada; }

    // Rellena la decisión con lo que llega del formulario
    public function setDesdeFormulario($post, $prestamoMaximo)
    {
        if (isset($post['precio'])) {
            $this->setPrecio($post['precio']);
        }
        foreach (array_keys($this->inversion) as $activo) {
            if (isset($post['inversion'][$activo])) {
                $this->setInversion($activo, $post['inversion'][$activo]);
            }
        }
        if (isset($post['prestamo'])) {
            $this->setPrestamo($post['prestamo'], $prestamoMaximo);
        }
    }

    // Nueva ronda: se mantiene el precio, pero inversiones y préstamo vuelven a 0
    public function reiniciar()
    {
        $this->inversion = array_fill_keys(array_keys($this->inversion), 0);
        $this->prestamo = 0;
        $this->confirmada = false;
    }

    // ---- Guardar / cargar ----
    public function toArray()
    {
        return ['precio' => $this->precio, 'inversion' => $this->inversion,
                'prestamo' => $this->prestamo, 'confirmada' => $this->confirmada];
    }

    public static function fromArray($datos)
    {
        return new DecisionEmpresa($datos['precio'], $datos['inversion'], $datos['prestamo'], $datos['confirmada']);
    }
}
