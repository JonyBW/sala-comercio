<?php
// Guarda y carga la partida de un juego en un archivo JSON (cada juego tiene el suyo).
// Usa bloqueo (flock) para que dos equipos que confirman a la vez no se pisen.
//
// Uso:  $almacen = new Almacen(ARCHIVO_PARTIDA, 'Partida');
//       $partida = $almacen->leer();
//       $almacen->modificar(function ($partida) { ... });
class Almacen
{
    private $archivo;   // ruta del JSON
    private $clase;     // clase de la partida (tiene que tener toArray() y fromArray())

    public function __construct($archivo, $clase)
    {
        $this->archivo = $archivo;
        $this->clase = $clase;
    }

    public function getArchivo() { return $this->archivo; }
    public function getClase() { return $this->clase; }

    // Solo lectura. Devuelve la partida o null si no hay ninguna.
    public function leer()
    {
        if (!is_file($this->archivo)) {
            return null;
        }
        $fp = fopen($this->archivo, 'r');
        flock($fp, LOCK_SH);
        $datos = json_decode(stream_get_contents($fp), true);
        flock($fp, LOCK_UN);
        fclose($fp);
        return $this->crearPartida($datos);
    }

    // Lee, deja que $cambio modifique la partida y la vuelve a guardar, todo bloqueado.
    // $cambio recibe la partida (o null). Si devuelve una partida nueva, esa sustituye a la guardada.
    // Devuelve lo mismo que devuelva $cambio.
    public function modificar(callable $cambio)
    {
        $carpeta = dirname($this->archivo);
        if (!is_dir($carpeta)) {
            mkdir($carpeta, 0775, true);
        }
        $fp = fopen($this->archivo, 'c+');
        flock($fp, LOCK_EX);

        $partida = $this->crearPartida(json_decode(stream_get_contents($fp), true));
        $resultado = $cambio($partida);
        if ($resultado instanceof $this->clase) {
            $partida = $resultado;
        }

        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, $partida ? json_encode($partida->toArray(), JSON_UNESCAPED_UNICODE) : '{}');
        fflush($fp);
        flock($fp, LOCK_UN);
        fclose($fp);
        return $resultado;
    }

    private function crearPartida($datos)
    {
        $clase = $this->clase;
        return (is_array($datos) && $datos) ? $clase::fromArray($datos) : null;
    }
}
