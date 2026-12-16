<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Simule des requêtes venant de la PWA : Sanctum active alors la session (mode SPA).
        $this->withHeaders([
            'Origin' => 'http://localhost:5173',
            'Referer' => 'http://localhost:5173/',
            'Accept' => 'application/json',
            // Un navigateur envoie toujours cet en-tête ; la PWA y met la langue choisie.
            'Accept-Language' => 'fr',
        ]);
    }

    /** Repasse en visiteur entre deux requêtes d'un même test (comme après POST /auth/logout). */
    protected function asVisitor(): static
    {
        session()->flush();
        $this->app['auth']->forgetGuards();

        return $this;
    }
}
