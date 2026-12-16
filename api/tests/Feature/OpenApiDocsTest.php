<?php

test('docs UI returns 200', function () {
    $this->get('/docs/api')->assertOk();
});

test('spec endpoint returns valid JSON with the expected paths', function () {
    $response = $this->getJson('/docs/api.json');

    $response->assertOk();

    $spec = $response->json();

    expect($spec)->toHaveKey('openapi')
        ->toHaveKey('info')
        ->toHaveKey('paths')
        ->toHaveKey('components');

    expect($spec['info']['title'])->toBe('PingBoard API');
    expect($spec['info']['version'])->toBe('1.0.0');

    $paths = array_keys($spec['paths']);
    expect($paths)->toHaveCount(10);

    $expectedPaths = [
        '/register',
        '/login',
        '/logout',
        '/user',
        '/monitors',
        '/monitors/{monitor}',
        '/monitors/{monitor}/checks',
        '/monitors/{monitor}/incidents',
        '/monitors/{monitor}/alert-channels',
        '/monitors/{monitor}/alert-channels/{alertChannel}',
    ];

    foreach ($expectedPaths as $path) {
        expect($paths)->toContain($path);
    }
});

test('spec includes security scheme for Sanctum cookie auth', function () {
    $spec = $this->getJson('/docs/api.json')->json();

    expect($spec['components']['securitySchemes'])->toHaveKey('apiKey');

    $scheme = $spec['components']['securitySchemes']['apiKey'];
    expect($scheme['type'])->toBe('apiKey');
    expect($scheme['in'])->toBe('cookie');
    expect($scheme['name'])->toBe('XSRF-TOKEN');
});

test('resource schemas have correct field types', function () {
    $spec = $this->getJson('/docs/api.json')->json();
    $schemas = $spec['components']['schemas'];

    expect($schemas)->toHaveKey('MonitorResource');
    expect($schemas['MonitorResource']['properties']['state']['enum'])
        ->toBe(['unknown', 'up', 'down']);

    expect($schemas)->toHaveKey('AlertChannelResource');
    expect($schemas['AlertChannelResource']['properties']['type']['enum'])
        ->toBe(['webhook', 'email']);

    expect($schemas['CheckResource']['properties']['status_code']['type'])
        ->toContain('null');
    expect($schemas['CheckResource']['properties']['error']['type'])
        ->toContain('null');
    expect($schemas['IncidentResource']['properties']['resolved_at']['type'])
        ->toContain('null');
});

test('timestamp fields have date-time format', function () {
    $spec = $this->getJson('/docs/api.json')->json();
    $schemas = $spec['components']['schemas'];

    $timestampFields = [
        ['MonitorResource', 'created_at'],
        ['MonitorResource', 'updated_at'],
        ['CheckResource', 'checked_at'],
        ['IncidentResource', 'started_at'],
        ['IncidentResource', 'resolved_at'],
        ['AlertChannelResource', 'created_at'],
        ['AlertChannelResource', 'updated_at'],
        ['UserResource', 'created_at'],
    ];

    foreach ($timestampFields as [$resource, $field]) {
        expect($schemas[$resource]['properties'][$field])
            ->toHaveKey('format', 'date-time');
    }
});

test('endpoints with path parameters include 404 response', function () {
    $spec = $this->getJson('/docs/api.json')->json();

    $pathsWithParams = [
        '/monitors/{monitor}',
        '/monitors/{monitor}/checks',
        '/monitors/{monitor}/incidents',
        '/monitors/{monitor}/alert-channels',
        '/monitors/{monitor}/alert-channels/{alertChannel}',
    ];

    foreach ($pathsWithParams as $path) {
        foreach ($spec['paths'][$path] as $method => $operation) {
            expect($operation['responses'])->toHaveKey(404);
        }
    }
});

test('update alert channel request shows both webhook and email target variants', function () {
    $spec = $this->getJson('/docs/api.json')->json();
    $schemas = $spec['components']['schemas'];

    expect($schemas)->toHaveKey('UpdateAlertChannelRequest');

    $target = $schemas['UpdateAlertChannelRequest']['properties']['target'];
    expect($target)->toHaveKey('anyOf');

    $formats = array_map(fn ($item) => $item['format'] ?? null, $target['anyOf']);
    expect($formats)->toContain('uri');
    expect($formats)->toContain('email');
});

test('checks and incidents endpoints do not include unreachable 403', function () {
    $spec = $this->getJson('/docs/api.json')->json();

    $endpoints = [
        '/monitors/{monitor}/checks',
        '/monitors/{monitor}/incidents',
    ];

    foreach ($endpoints as $path) {
        foreach ($spec['paths'][$path] as $method => $operation) {
            expect($operation['responses'])->not->toHaveKey(403);
        }
    }
});
