// app/Services/CoinMarketCapService.php
namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class CoinMarketCapService
{
    private $apiKey;
    private $baseUrl = 'https://pro-api.coinmarketcap.com/v1/';

    public function __construct()
    {
        $this->apiKey = config('services.coinmarketcap.api_key');
    }

    public function getTopCryptocurrencies($limit = 100)
    {
        return Cache::remember('top_cryptocurrencies', 60, function () use ($limit) {
            $response = Http::withHeaders([
                'X-CMC_PRO_API_KEY' => $this->apiKey,
                'Accept' => 'application/json'
            ])->get($this->baseUrl . 'cryptocurrency/listings/latest', [
                'limit' => $limit,
                'convert' => 'USD'
            ]);

            if ($response->successful()) {
                return collect($response->json()['data'])->map(function ($crypto) {
                    return [
                        'id' => $crypto['id'],
                        'name' => $crypto['name'],
                        'symbol' => $crypto['symbol'],
                        'price' => $crypto['quote']['USD']['price'],
                        'market_cap' => $crypto['quote']['USD']['market_cap'],
                        'volume_24h' => $crypto['quote']['USD']['volume_24h'],
                        'percent_change_1h' => $crypto['quote']['USD']['percent_change_1h'],
                        'percent_change_24h' => $crypto['quote']['USD']['percent_change_24h'],
                        'percent_change_7d' => $crypto['quote']['USD']['percent_change_7d'],
                    ];
                });
            }

            return collect();
        });
    }

    public function getCurrentPrice($symbol)
    {
        return Cache::remember("price_{$symbol}", 30, function () use ($symbol) {
            $response = Http::withHeaders([
                'X-CMC_PRO_API_KEY' => $this->apiKey,
            ])->get($this->baseUrl . 'cryptocurrency/quotes/latest', [
                'symbol' => $symbol,
                'convert' => 'USD'
            ]);

            if ($response->successful()) {
                $data = $response->json()['data'];
                return $data[strtoupper($symbol)]['quote']['USD']['price'];
            }

            return 0;
        });
    }

    public function getHistoricalData($symbol, $days = 30)
    {
        $cacheKey = "historical_{$symbol}_{$days}";
        
        return Cache::remember($cacheKey, 300, function () use ($symbol, $days) {
            $endDate = now()->toDateString();
            $startDate = now()->subDays($days)->toDateString();

            $response = Http::withHeaders([
                'X-CMC_PRO_API_KEY' => $this->apiKey,
            ])->get($this->baseUrl . 'cryptocurrency/quotes/historical', [
                'symbol' => $symbol,
                'convert' => 'USD',
                'time_start' => $startDate,
                'time_end' => $endDate,
                'interval' => 'daily'
            ]);

            if ($response->successful()) {
                return $response->json()['data'];
            }

            return [];
        });
    }
}