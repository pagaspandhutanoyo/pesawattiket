<?php

namespace App\Repositories;

use App\Interfaces\TransactionRepositoryInterface;
use App\Jobs\SendMailTransactionSuccessJob;
use App\Models\Transaction;
use App\Models\TransactionPassenger;
use App\Models\FlightClass;
use App\Models\PromoCode;
use App\Models\TransactionPassengers;
use InvalidArgumentException;

class TransactionRepository implements TransactionRepositoryInterface
{
    public function getTransactionDataFromSession()
    {
        return session()->get('transaction');
    }

    public function saveTransactionDataToSession($data)
    {
        $transaction = session()->get('transaction', []);

        foreach ($data as $key => $value) {
            $transaction[$key] = $value;
        }

        session()->put('transaction', $transaction);
    }

    public function saveTransaction($data)
    {
        // Validasi data required
        $this->validateRequiredData($data);
        
        // Ensure passengers data exists and is properly formatted
        $passengers = isset($data['passengers']) && is_array($data['passengers']) ? $data['passengers'] : [];
        
        if (!is_array($passengers)) {
            $passengers = [$passengers];
        }
        
        if (empty($passengers)) {
            $passengers = $this->generateDefaultPassengers($data);
        }

        $data['passengers'] = $passengers;
        $data['code'] = $this->generateTransactionCode();
        $data['number_of_passengers'] = $this->countPassengers($data['passengers']);

        // Hitung subtotal dan grand total awal
        $data['subtotal'] = $this->calculateSubtotal(
            $data['flight_class_id'] ?? null, 
            $data['number_of_passengers']
        );
        $data['grandtotal'] = $data['subtotal'];

        // Terapkan promo jika ada
        if (!empty($data['promo_code'] ?? '')) {
            $data = $this->applyPromoCode($data);
        }

        // Tambahkan PPN
        $data['grandtotal'] = $this->addPPN($data['grandtotal']);

        // Simpan transaksi dan penumpang
        $transaction = $this->createTransaction($data);
        $this->savePassengers($data['passengers'], $transaction->id);

        session()->forget('transaction');

        return $transaction;
    }

    /**
     * Validasi data yang diperlukan
     */
    private function validateRequiredData($data)
    {
        $requiredFields = ['flight_class_id'];
        
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                throw new InvalidArgumentException("Required field '{$field}' is missing or empty");
            }
        }
    }

    private function generateDefaultPassengers($data)
    {
        // Generate default passenger based on selected seats
        $selectedSeats = $data['selected_seats'] ?? [];
        $defaultPassengers = [];
        
        // Jika tidak ada selected_seats, buat minimal 1 passenger
        if (empty($selectedSeats)) {
            $defaultPassengers[] = [
                'flight_seat_id' => null,
                'name' => 'Default Passenger',
                'date_of_birth' => now()->subYears(25)->format('Y-m-d'),
                'nationality' => 'Indonesia',
            ];
            return $defaultPassengers;
        }
        
        foreach ($selectedSeats as $seatId) {
            $defaultPassengers[] = [
                'flight_seat_id' => $seatId,
                'name' => 'Passenger ' . (count($defaultPassengers) + 1),
                'date_of_birth' => now()->subYears(25)->format('Y-m-d'),
                'nationality' => 'Indonesia',
            ];
        }
        
        return $defaultPassengers;
    }

    private function generateTransactionCode()
    {
        return "BWAGARUDA" . rand(1000, 9999);
    }

    private function countPassengers($passengers)
    {
        return is_array($passengers) ? count($passengers) : 0;
    }

    private function calculateSubtotal($flightClassId, $numberOfPassengers)
    {
        if (!$flightClassId) {
            throw new InvalidArgumentException("Flight class ID is required");
        }
        
        $flightClass = FlightClass::find($flightClassId);
        
        if (!$flightClass) {
            throw new InvalidArgumentException("Flight class not found with ID: {$flightClassId}");
        }
        
        $price = $flightClass->price ?? 0;
        return $price * $numberOfPassengers;
    }

    private function applyPromoCode($data)
    {
        $promoCode = $data['promo_code'] ?? '';
        
        if (empty($promoCode)) {
            return $data;
        }
        
        $promo = PromoCode::where('code', $promoCode)
            ->where('valid_until', '>=', now())
            ->where('is_used', false)
            ->first();

        if ($promo) {
            $discount = 0;
            
            if ($promo->discount_type === 'percentage') {
                $discount = ($data['grandtotal'] ?? 0) * (($promo->discount ?? 0) / 100);
            } else {
                $discount = $promo->discount ?? 0;
            }
            
            $data['discount'] = $discount;
            $data['grandtotal'] = ($data['grandtotal'] ?? 0) - $discount;
            $data['promo_code_id'] = $promo->id;

            // Tandai promo code sebagai sudah digunakan
            $promo->update(['is_used' => true]);
        }

        return $data;
    }

    private function addPPN($grandTotal) 
    {
        $grandTotal = $grandTotal ?? 0;
        $ppn = $grandTotal * 0.11;
        return $grandTotal + $ppn;
    }

    private function createTransaction($data) 
    {
        return Transaction::create($data);
    }

    private function savePassengers($passengers, $transactionId)
    {
        if (!is_array($passengers)) {
            return;
        }
        
        foreach ($passengers as $passenger) {
            if (!is_array($passenger)) {
                continue;
            }
            
            $passenger['transaction_id'] = $transactionId;
            TransactionPassengers::create($passenger);
        }
    }

    public function getTransactionByCode($code)
    {
        return Transaction::where('code', $code)->first();
    }

    public function getTransactionByCodePhone($code, $phone)
    {
        return Transaction::where('code', $code)
            // ->where('email', $email)
            ->where('phone', $phone)
            ->first();
    }
}