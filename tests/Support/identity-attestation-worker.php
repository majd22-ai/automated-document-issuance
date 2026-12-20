<?php

use App\Models\IdentityCardAttestation;
use App\Models\User;
use App\Services\IdentityAttestations;
use Illuminate\Contracts\Console\Kernel;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->environment('testing') || config('database.default') !== 'mysql' || ! str_ends_with(config('database.connections.mysql.database'), '_testing')) {
    exit(2);
}
// Local-only simulation is exercised exclusively after the isolated test DB guard.
$app['env'] = 'local';
config(['identity_card.simulation_enabled' => true]);
while (microtime(true) < (float) $argv[4]) {
    usleep(1000);
}
try {
    $actor = User::findOrFail($argv[1]);
    $attestation = IdentityCardAttestation::findOrFail($argv[2]);
    $payload = ['decision' => $argv[3], 'reason' => 'TEST-only concurrent decision', 'verification_method' => 'fingerprint'];
    if ($argv[3] === 'approved' && data_get($attestation->recipient_scope, 'employee_id')) {
        $confirmToken = 'TEST-CONFIRM-TOKEN';
        session()->put('neighborhood_confirmation.'.$attestation->id, [
            'actor' => $actor->id,
            'revision' => $attestation->form->revision,
            'expires' => time() + 300,
            'token_hash' => hash('sha256', $confirmToken),
        ]);
        $payload['confirmation_token'] = $confirmToken;
    }
    app(IdentityAttestations::class)->decide($actor, $attestation, $payload);
    echo json_encode(['result' => 'saved']);
} catch (HttpExceptionInterface $error) {
    if ($error->getStatusCode() !== 409) {
        exit(3);
    }
    echo json_encode(['result' => 'blocked']);
} catch (Throwable $error) {
    fwrite(STDERR, get_class($error));
    exit(1);
}
