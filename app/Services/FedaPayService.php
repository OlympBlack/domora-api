<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class FedaPayService
{
    private string $baseUrl;

    private string $secretKey;

    public function __construct()
    {
        $sandbox = config('services.fedapay.env', 'sandbox') === 'sandbox';
        $this->baseUrl = $sandbox
            ? 'https://sandbox-api.fedapay.com/v1'
            : 'https://api.fedapay.com/v1';
        $this->secretKey = (string) config('services.fedapay.secret_key', '');
    }

    /**
     * Create a FedaPay transaction and generate its checkout payment URL.
     *
     * @param  array{amount: int|float, description: string, callback_url?: string, customer: array{firstname: string, lastname: string, email: string}}  $data
     * @return array{id: string, payment_url: string}
     */
    public function createTransaction(array $data): array
    {
        if ($this->secretKey === '' || str_contains($this->secretKey, 'XXXXX')) {
            throw new RuntimeException('La clé secrète FedaPay n’est pas configurée.');
        }

        $response = Http::withToken($this->secretKey)
            ->acceptJson()
            ->post("{$this->baseUrl}/transactions", [
                'description' => $data['description'],
                'amount' => (int) round((float) $data['amount']),
                'currency' => ['iso' => 'XOF'],
                'callback_url' => $data['callback_url'] ?? config('services.fedapay.callback_url'),
                'customer' => $data['customer'],
            ]);

        if ($response->failed()) {
            throw new RuntimeException('Impossible de créer la transaction FedaPay : '.$response->body());
        }

        $transaction = $response->json('v1/transaction') ?? $response->json('data') ?? $response->json();
        $transactionId = (string) ($transaction['id'] ?? '');

        if ($transactionId === '') {
            throw new RuntimeException('Identifiant de transaction FedaPay manquant.');
        }

        $tokenResponse = Http::withToken($this->secretKey)
            ->acceptJson()
            ->post("{$this->baseUrl}/transactions/{$transactionId}/token");

        if ($tokenResponse->failed()) {
            throw new RuntimeException('Impossible de générer le lien de paiement FedaPay.');
        }

        $tokenData = $tokenResponse->json('v1/token') ?? $tokenResponse->json();
        $paymentUrl = (string) ($tokenData['url'] ?? '');

        if ($paymentUrl === '') {
            throw new RuntimeException('URL de paiement FedaPay manquante.');
        }

        return [
            'id' => $transactionId,
            'payment_url' => $paymentUrl,
        ];
    }

    /**
     * Retrieve and return the current status of a FedaPay transaction.
     */
    public function verifyTransaction(string $transactionId): string
    {
        if ($this->secretKey === '' || str_contains($this->secretKey, 'XXXXX')) {
            throw new RuntimeException('La clé secrète FedaPay n’est pas configurée.');
        }

        $response = Http::withToken($this->secretKey)
            ->acceptJson()
            ->get("{$this->baseUrl}/transactions/{$transactionId}");

        if ($response->failed()) {
            throw new RuntimeException('Impossible de vérifier la transaction FedaPay.');
        }

        $transaction = $response->json('v1/transaction') ?? $response->json('data') ?? $response->json();

        return (string) ($transaction['status'] ?? '');
    }
}
