<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;

it('signale que l\'API et la base repondent', function (): void {
    $this->getJson('/api/v1/health')
        ->assertOk()
        ->assertExactJson(['data' => ['status' => 'ok', 'database' => 'ok']]);
});

it('repond 503 sans divulguer l\'erreur quand la base est indisponible', function (): void {
    DB::shouldReceive('select')->andThrow(new RuntimeException('secret-host refused'));

    $this->getJson('/api/v1/health')
        ->assertServiceUnavailable()
        ->assertExactJson(['data' => ['status' => 'error', 'database' => 'error']]);
});

it('renvoie les erreurs en JSON meme sans en-tete Accept', function (): void {
    $this->get('/inconnu')
        ->assertNotFound()
        ->assertHeader('Content-Type', 'application/json');
});
