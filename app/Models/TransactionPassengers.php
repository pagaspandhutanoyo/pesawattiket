<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TransactionPassengers extends Model
{
    //
    use HasFactory, SoftDeletes;
    
    protected $table = 'transaction_passengers';
    
    protected $fillable = [
        'transaction_id',
        'flight_seat_id',
        'name',
        'date_of_birth',
        'nationality',
        'phone'
    ];

    public function transactions()
    {
        return $this->belongsTo(Transaction::class);
    }
    public function Seat()
    {
        return $this->belongsTo(FlightSeat::class, 'flight_seat_id');
    }
}
