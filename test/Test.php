<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class Test extends TestCase
{
    private string $baseUrl = 'http://127.0.0.1:8095';

    /**
     * Envía una petición JSON usando cURL y guarda/envía cookies de sesión si se indica.
     */
    private function peticion(
        string $metodo,
        string $ruta,
        array $datos = [],
        ?string $cookieFile = null
    ): array {
        $ch = curl_init($this->baseUrl . $ruta);

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST  => $metodo,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Accept: application/json',
            ],
        ]);

        if ($metodo !== 'GET') {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($datos));
        }

        if ($cookieFile !== null) {
            curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
            curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
        }

        $cuerpo = curl_exec($ch);
        $codigo = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

        return [
            'status' => $codigo,
            'body'   => json_decode((string) $cuerpo, true) ?? [],
            'raw'    => (string) $cuerpo,
        ];
    }

    private function crearYLoguearUsuario(): array
    {
        $usuario = uniqid('user_', true);
        $clave   = 'Clave1234!';
        $cookie  = tempnam(sys_get_temp_dir(), 'cookie_');

        $reg = $this->peticion('POST', '/api/register', [
            'username' => $usuario,
            'password' => $clave,
        ]);
        $this->assertSame(201, $reg['status']);

        $login = $this->peticion('POST', '/api/login', [
            'username' => $usuario,
            'password' => $clave,
        ], $cookie);
        $this->assertSame(200, $login['status']);

        return ['username' => $usuario, 'cookie' => $cookie];
    }

    // -------------------------------------------------------------------------
    // Prueba 1: Comprueba que un usuario nuevo con datos válidos se registra con código 201.
    public function test1RegistroCorrecto(): void
    {
        $res = $this->peticion('POST', '/api/register', [
            'username' => uniqid('user_', true),
            'password' => 'Clave1234!',
        ]);

        $this->assertSame(201, $res['status']);
    }

    // -------------------------------------------------------------------------
    // Prueba 2: Comprueba que datos inválidos devuelven 400 y no exponen errores SQL.
    public function test2RegistroDatosInvalidosSinTrazasSql(): void
    {
        $res = $this->peticion('POST', '/api/register', [
            'username' => '',
            'password' => '123',
        ]);

        $this->assertSame(400, $res['status']);
        $this->assertStringNotContainsStringIgnoringCase('SQLSTATE', $res['raw']);
        $this->assertStringNotContainsStringIgnoringCase('SELECT ', $res['raw']);
    }

    // -------------------------------------------------------------------------
    // Prueba 3: Comprueba que registrar dos veces el mismo usuario devuelve 409.
    public function test3RegistroUsuarioDuplicado(): void
    {
        $usuario = uniqid('user_', true);

        $primero = $this->peticion('POST', '/api/register', [
            'username' => $usuario,
            'password' => 'Clave1234!',
        ]);
        $this->assertSame(201, $primero['status']);

        $duplicado = $this->peticion('POST', '/api/register', [
            'username' => $usuario,
            'password' => 'Clave1234!',
        ]);
        $this->assertSame(409, $duplicado['status']);
    }

    // -------------------------------------------------------------------------
    // Prueba 4: Comprueba que iniciar sesión con credenciales válidas devuelve 200.
    public function test4LoginCorrecto(): void
    {
        $usuario = uniqid('user_', true);
        $clave   = 'Clave1234!';
        $cookie  = tempnam(sys_get_temp_dir(), 'cookie_');

        $this->peticion('POST', '/api/register', [
            'username' => $usuario,
            'password' => $clave,
        ]);

        $res = $this->peticion('POST', '/api/login', [
            'username' => $usuario,
            'password' => $clave,
        ], $cookie);

        $this->assertSame(200, $res['status']);
        @unlink($cookie);
    }

    // -------------------------------------------------------------------------
    // Prueba 5: Comprueba que una contraseña incorrecta en el login devuelve 401.
    public function test5LoginIncorrecto(): void
    {
        $usuario = uniqid('user_', true);
        $this->peticion('POST', '/api/register', [
            'username' => $usuario,
            'password' => 'Clave1234!',
        ]);

        $res = $this->peticion('POST', '/api/login', [
            'username' => $usuario,
            'password' => 'ContraseñaMala',
        ]);

        $this->assertSame(401, $res['status']);
    }

    // -------------------------------------------------------------------------
    // Prueba 6: Comprueba que listar elementos sin sesión abierta devuelve 401.
    public function test6ListarItemsSinSesionDevuelve401(): void
    {
        $res = $this->peticion('GET', '/api/items');

        $this->assertSame(401, $res['status']);
    }

    // -------------------------------------------------------------------------
    // Prueba 7: Comprueba que crear un elemento justo en el límite máximo permitido devuelve 201.
    public function test7CrearItemLongitudLimiteExacta(): void
    {
        $u = $this->crearYLoguearUsuario();

        // Ajusta 100 al límite máximo real de título en tu controlador
        $tituloLimite = str_repeat('a', 100);

        $res = $this->peticion('POST', '/api/items', [
            'title' => $tituloLimite,
            'text'  => 'Texto válido',
        ], $u['cookie']);

        $this->assertSame(201, $res['status']);
        @unlink($u['cookie']);
    }

    // -------------------------------------------------------------------------
    // Prueba 8: Comprueba que superar en 1 carácter el límite devuelve 400 sin trazas SQL.
    public function test8CrearItemUnCaracterMasDelLimiteDevuelve400(): void
    {
        $u = $this->crearYLoguearUsuario();

        // 101 caracteres si el límite es 100
        $tituloPasado = str_repeat('a', 101);

        $res = $this->peticion('POST', '/api/items', [
            'title' => $tituloPasado,
            'text'  => 'Texto válido',
        ], $u['cookie']);

        $this->assertSame(400, $res['status']);
        $this->assertStringNotContainsStringIgnoringCase('SQLSTATE', $res['raw']);
        @unlink($u['cookie']);
    }

    // -------------------------------------------------------------------------
    // Prueba 9: Comprueba que un usuario no puede editar un elemento de otro usuario.
    public function test9UsuarioNoPuedeEditarItemDeOtroUsuario(): void
    {
        $userA = $this->crearYLoguearUsuario();
        $userB = $this->crearYLoguearUsuario();

        $creado = $this->peticion('POST', '/api/items', [
            'title' => 'Item de A',
            'text'  => 'Contenido de A',
        ], $userA['cookie']);
        $this->assertSame(201, $creado['status']);

        $idItemA = $creado['body']['id'] ?? null;
        $this->assertNotNull($idItemA);

        $intentoB = $this->peticion('PUT', "/api/items/{$idItemA}", [
            'title' => 'Hackeado por B',
            'text'  => 'Intento no autorizado',
        ], $userB['cookie']);

        $this->assertContains($intentoB['status'], [403, 404]);
        @unlink($userA['cookie']);
        @unlink($userB['cookie']);
    }

    // -------------------------------------------------------------------------
    // Prueba 10: Comprueba que no se puede borrar lo ajeno y sí se borra lo propio (204).
    public function test10UsuarioNoPuedeBorrarItemAjenoYSiElPropio(): void
    {
        $userA = $this->crearYLoguearUsuario();
        $userB = $this->crearYLoguearUsuario();

        $creado = $this->peticion('POST', '/api/items', [
            'title' => 'Borrar item',
            'text'  => 'Prueba borrado',
        ], $userA['cookie']);
        $this->assertSame(201, $creado['status']);
        $idItemA = $creado['body']['id'];

        $borrarAjeno = $this->peticion('DELETE', "/api/items/{$idItemA}", [], $userB['cookie']);
        $this->assertContains($borrarAjeno['status'], [403, 404]);

        $borrarPropio = $this->peticion('DELETE', "/api/items/{$idItemA}", [], $userA['cookie']);
        $this->assertSame(204, $borrarPropio['status']);

        @unlink($userA['cookie']);
        @unlink($userB['cookie']);
    }
}