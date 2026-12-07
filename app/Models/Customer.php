<?php

namespace App\Models;

use App\Models\Concerns\HasActivityLogs;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string $customer_code
 * @property string $customer_name
 * @property string|null $address
 * @property string|null $city
 * @property string|null $province
 * @property string|null $postal_code
 * @property string|null $country
 * @property string|null $phone
 * @property string|null $email
 * @property string|null $npwp
 * @property string|null $contact_person
 * @property string|null $payment_term
 * @property string $credit_limit
 * @property string|null $notes
 */
class Customer extends Model
{
    use HasActivityLogs;
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'credit_limit' => 'decimal:2',
    ];
}
