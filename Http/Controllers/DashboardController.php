// app/Http/Controllers/DashboardController.php
namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Transaction;
use App\Models\Investment;
use App\Services\CoinMarketCapService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    protected $marketService;

    public function __construct(CoinMarketCapService $marketService)
    {
        $this->middleware(['auth', 'verified', 'twofactor']);
        $this->marketService = $marketService;
    }

    public function index()
    {
        $user = Auth::user();
        
        $portfolio = $this->getUserPortfolio($user);
        $recentTransactions = Transaction::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();
            
        $marketData = $this->marketService->getTopCryptocurrencies(10);
        $performanceData = $this->getPortfolioPerformance($user);

        return view('dashboard.index', compact(
            'portfolio',
            'recentTransactions',
            'marketData',
            'performanceData'
        ));
    }

    private function getUserPortfolio($user)
    {
        return Investment::where('user_id', $user->id)
            ->selectRaw('cryptocurrency, SUM(amount) as total_amount, 
                        AVG(buy_price) as average_price,
                        SUM(amount * buy_price) as total_investment')
            ->groupBy('cryptocurrency')
            ->get()
            ->map(function ($investment) {
                $currentPrice = $this->marketService->getCurrentPrice(
                    $investment->cryptocurrency
                );
                
                $investment->current_value = $investment->total_amount * $currentPrice;
                $investment->profit_loss = $investment->current_value - 
                    ($investment->total_amount * $investment->average_price);
                $investment->profit_loss_percentage = 
                    ($investment->profit_loss / ($investment->total_amount * $investment->average_price)) * 100;
                
                return $investment;
            });
    }

    private function getPortfolioPerformance($user)
    {
        // Get performance data for last 30 days
        $dates = collect();
        for ($i = 30; $i >= 0; $i--) {
            $dates->push(now()->subDays($i)->format('Y-m-d'));
        }

        return $dates->map(function ($date) use ($user) {
            $value = $this->calculatePortfolioValueAtDate($user, $date);
            return [
                'date' => $date,
                'value' => $value
            ];
        });
    }

    private function calculatePortfolioValueAtDate($user, $date)
    {
        // Simplified calculation - in production, you'd use historical prices
        $investments = Investment::where('user_id', $user->id)
            ->whereDate('created_at', '<=', $date)
            ->get();
            
        $total = 0;
        foreach ($investments as $investment) {
            $historicalPrice = $this->marketService->getHistoricalPrice(
                $investment->cryptocurrency,
                $date
            );
            $total += $investment->amount * $historicalPrice;
        }
        
        return $total;
    }
}