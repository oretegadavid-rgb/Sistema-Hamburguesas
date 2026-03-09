<?php
session_start();
header('Content-Type: application/json');

// --- INICIO DEL BYPASS ---
// Como esto es una API llamada por JavaScript, no podemos usar "header('Location: ...')".
// En su lugar, devolvemos un JSON de éxito FALSO.
// El JavaScript de tu página 'pago.php' está esperando esto.
// Al recibir "status: succeeded", él mismo te redirigirá a 'ticket.php'.
echo json_encode([
    'status' => 'succeeded',
    'client_secret' => 'pi_bypass_temporal_12345' // Un ID de mentira
]);
exit; 
// --- FIN DEL BYPASS ---


// El código original de Stripe (ya no se ejecutará gracias a 'exit;')
require 'vendor/autoload.php';

\Stripe\Stripe::setApiKey('sk_test_51QDaQuC0VYH90e3BNdBwmEzU6swRggXm2fYeltVz2dnDOyyTGDExGycezPJaV7tLxjQzi61SueQxsOUcfzXiphDL00agjIhFgq');

$input = json_decode(file_get_contents('php://input'), true);

try {
    $paymentIntent = \Stripe\PaymentIntent::create([
        'amount' => $input['amount'],
        'currency' => 'mxn',
        'payment_method' => $input['payment_method_id'],
        'automatic_payment_methods' => [
            'enabled' => true,
            'allow_redirects' => 'never'
        ],
        'confirm' => true
    ]);

    echo json_encode([
        'status' => $paymentIntent->status,
        'client_secret' => $paymentIntent->client_secret
    ]);

} catch (\Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
