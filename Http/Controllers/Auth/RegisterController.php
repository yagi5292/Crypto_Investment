// app/Http/Controllers/Auth/RegisterController.php
namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Elliptic\EC;
use kornrunner\Keccak;

class RegisterController extends Controller
{
    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'terms' => 'required',
        ]);

        return DB::transaction(function () use ($request) {
            // Create user
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
            ]);

            // Generate Ethereum wallet
            $wallet = $this->generateEthereumWallet($request->password);
            
            // Create wallet for user
            Wallet::create([
                'user_id' => $user->id,
                'address' => $wallet['address'],
                'private_key_encrypted' => $wallet['encrypted_private_key'],
                'balance' => 0,
            ]);

            // Send email verification
            $user->sendEmailVerificationNotification();

            return response()->json([
                'message' => 'User registered successfully',
                'user' => $user,
                'wallet_address' => $wallet['address']
            ], 201);
        });
    }

    private function generateEthereumWallet($password)
    {
        $ec = new EC('secp256k1');
        $keyPair = $ec->genKeyPair();
        $privateKey = $keyPair->getPrivate('hex');
        $publicKey = $keyPair->getPublic('hex');
        
        // Generate address
        $publicKeyBytes = hex2bin(substr($publicKey, 2));
        $hash = Keccak::hash($publicKeyBytes, 256);
        $address = '0x' . substr($hash, -40);
        
        // Encrypt private key with user password
        $encrypter = new \Illuminate\Encryption\Encrypter(
            hash('sha256', $password), 'AES-256-CBC'
        );
        $encryptedPrivateKey = $encrypter->encrypt($privateKey);

        return [
            'address' => $address,
            'encrypted_private_key' => $encryptedPrivateKey,
            'public_key' => $publicKey
        ];
    }
}