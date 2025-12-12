// app/Models/Wallet.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Encryption\Encrypter;

class Wallet extends Model
{
    protected $fillable = [
        'user_id', 'address', 'private_key_encrypted', 'balance', 'currency'
    ];

    protected $hidden = [
        'private_key_encrypted'
    ];

    protected $casts = [
        'balance' => 'decimal:8'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function decryptPrivateKey($userPassword)
    {
        $encrypter = new Encrypter(hash('sha256', $userPassword), 'AES-256-CBC');
        return $encrypter->decrypt($this->private_key_encrypted);
    }
}