<?php 
namespace App\Services;

use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;
use GuzzleHttp\Exception\RequestException;

class CohereService{

    private $client;
    private $apiKey;
    private $baseUrl = 'https://api.cohere.ai';

    public function __construct()
    {
        $this->client = new Client();
        $this->apiKey = env('COHERE_API_KEY');
    }

    /* Single embedding for one text */
    public function getEmbedding(string $text): ?array
    {
        try {
            $response = $this->client->post($this->baseUrl . '/v2/embed', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->apiKey,
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'texts' => [$text],
                    'model' => 'embed-english-v3.0', 
                    'input_type' => 'search_document',
                    'embedding_types' => ['float']
                ]
            ]);

            $data = json_decode($response->getBody(), true);
            
            // Cohere v2 API returns embeddings in a different structure
            if (isset($data['embeddings']['float']) && !empty($data['embeddings']['float'])) {
                return $data['embeddings']['float'][0]; // Return first (and only) embedding
            }

            Log::error('Cohere API: Invalid response structure', ['response' => $data]);
            return null;

        } catch (RequestException $e) {
            Log::error('Cohere API Error: ' . $e->getMessage());
            return null;
        }
    }

    /* Batch embedding for bulk data(Excel) */
    public function getBatchEmbeddings(array $texts): array
    {
        if (empty($texts)) {
            return [];
        }

        try {
            // Cohere allows up to 96 texts per request
            $batches = array_chunk($texts, 96);
            $allEmbeddings = [];

            foreach ($batches as $batch) {
                $response = $this->client->post($this->baseUrl . '/v2/embed', [
                    'headers' => [
                        'Authorization' => 'Bearer ' . $this->apiKey,
                        'Content-Type' => 'application/json',
                    ],
                    'json' => [
                        'texts' => $batch,
                        'model' => 'embed-english-v3.0',
                        'input_type' => 'search_document',
                        'embedding_types' => ['float']
                    ]
                ]);

                $data = json_decode($response->getBody(), true);
                
                if (isset($data['embeddings']['float'])) {
                    $allEmbeddings = array_merge($allEmbeddings, $data['embeddings']['float']);
                }

                // Add delay to respect rate limits
                usleep(100000); // 0.1 second delay
            }

            return $allEmbeddings;

        } catch (RequestException $e) {
            Log::error('Cohere Batch API Error: ' . $e->getMessage());
            return [];
        }
    }

    /* Search embedding for single input query */
    public function getSearchEmbedding(string $query): ?array
    {
        try {
            $response = $this->client->post($this->baseUrl . '/v2/embed', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->apiKey,
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'texts' => [$query],
                    'model' => 'embed-english-v3.0',
                    'input_type' => 'search_query', // Important: different input type for queries
                    'embedding_types' => ['float']
                ]
            ]);

            $data = json_decode($response->getBody(), true);
            
            if (isset($data['embeddings']['float']) && !empty($data['embeddings']['float'])) {
                return $data['embeddings']['float'][0];
            }

            return null;

        } catch (RequestException $e) {
            Log::error('Cohere Search API Error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Calculate cosine similarity between two vectors
     */
    public function cosineSimilarity(array $a, array $b): float
    {
        if (empty($a) || empty($b) || count($a) !== count($b)) {
            return 0.0;
        }

        $dotProduct = 0.0;
        $normA = 0.0;
        $normB = 0.0;

        for ($i = 0; $i < count($a); $i++) {
            $dotProduct += $a[$i] * $b[$i];
            $normA += $a[$i] * $a[$i];
            $normB += $b[$i] * $b[$i];
        }

        $normA = sqrt($normA);
        $normB = sqrt($normB);

        if ($normA == 0 || $normB == 0) {
            return 0.0;
        }

        return $dotProduct / ($normA * $normB);
    }
}