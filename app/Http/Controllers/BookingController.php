<?php

namespace App\Http\Controllers;

use App\Http\Requests\BookingShowRequest;
use App\Http\Requests\StorePassengerDetailRequest;
use App\Interfaces\FlightRepositoryInterface;
use App\Interfaces\TransactionRepositoryInterface;
use App\Models\Transaction;
use App\Models\TransactionPassengers;
use Illuminate\Http\Request;
use Midtrans\Config;
use Midtrans\Snap;

class BookingController extends Controller
{
    private FlightRepositoryInterface $flightRepository;
    private TransactionRepositoryInterface $transactionRepository;

    public function __construct(
        FlightRepositoryInterface $flightRepository,
        TransactionRepositoryInterface $transactionRepository
    ) {
        $this->flightRepository = $flightRepository;
        $this->transactionRepository = $transactionRepository;
    }

    public function booking(Request $request, $flightNumber)
    {
        $data = $request->all();
        
        // Validasi flight_class_id ada
        if (!isset($data['flight_class_id']) || empty($data['flight_class_id'])) {
            return redirect()->route('flights.show', ['flightNumber' => $flightNumber])
                ->with('error', 'Please select a flight class first.');
        }
        
        // Pastikan flight_class_id disimpan di session
        $this->transactionRepository->saveTransactionDataToSession([
            'flight_class_id' => $data['flight_class_id'],
            'flight_number' => $flightNumber
        ]);
        
        return redirect()->route('booking.chooseSeat', ['flightNumber' => $flightNumber]); 
    }

    public function chooseSeat(Request $request, $flightNumber)
    {
        $transaction = $this->transactionRepository->getTransactionDataFromSession();
        if (!$transaction || !isset($transaction['flight_class_id'])) {
            return redirect()->route('booking', ['flightNumber' => $flightNumber])
                ->with('error', 'Please select a class first.');
        }
        $flight = $this->flightRepository->getFlightByFlightNumber($flightNumber);
        $tier = $flight->classes->find($transaction['flight_class_id']);

        return view('pages.booking.choose-seat', compact('transaction', 'flight', 'tier'));
    }

    public function confirmSeat(Request $request, $flightNumber)
    {
        $this->transactionRepository->saveTransactionDataToSession($request->all());
        return redirect()->route('booking.passengerDetails', ['flightNumber' => $flightNumber]); 
    }

    public function passengerDetails(Request $request, $flightNumber)
    {
        $transaction = $this->transactionRepository->getTransactionDataFromSession();
        
        // Validate flight_class_id exists in session
        if (!$transaction || !isset($transaction['flight_class_id'])) {
            return redirect()
                ->route('flights.show', ['flightNumber' => $flightNumber])
                ->with('error', 'Please complete the booking step first.');
        }

        $flight = $this->flightRepository->getFlightByFlightNumber($flightNumber);
        $tier = $flight->classes->find($transaction['flight_class_id']);

        return view('pages.booking.passenger-Detail', compact('transaction', 'flight', 'tier'));
    }

    public function savePassengerDetails(StorePassengerDetailRequest $request, $flightNumber)
    {
        $data = $request->all();
        
        // Ensure passengers data is properly structured
        if (!isset($data['passengers']) || empty($data['passengers'])) {
            return redirect()
                ->route('booking.passengerDetails', ['flightNumber' => $flightNumber])
                ->with('error', 'Please fill in all passenger details.');
        }
        
        // Save passenger data to session
        $this->transactionRepository->saveTransactionDataToSession([
            'passengers' => $data['passengers'],
            'name' => $data['name'] ?? null,
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? ($data['phone_number'] ?? null),
        ]);
        
        return redirect()->route('booking.checkout', ['flightNumber' => $flightNumber]);
    }

    public function checkout($flightNumber)
    {
        $transaction = $this->transactionRepository->getTransactionDataFromSession();
        
        // Validasi flight_class_id ada di session
        if (!$transaction || !isset($transaction['flight_class_id'])) {
            return redirect()->route('booking', ['flightNumber' => $flightNumber])
                ->with('error', 'Please select a class first.');
        }
        
        if (empty($transaction['passengers'])) {
            return redirect()->route('booking.passengerDetails', ['flightNumber' => $flightNumber])
                ->with('error', 'Isi data penumpang terlebih dahulu.');
        }
        
        $flight = $this->flightRepository->getFlightByFlightNumber($flightNumber);
        $tier = $flight->classes->find($transaction['flight_class_id']);

        return view('pages.booking.checkout', compact('transaction', 'flight', 'tier'));
    }

    public function payment(Request $request, $flightNumber)
    {
        $transaction = $this->transactionRepository->getTransactionDataFromSession();
        
        // Validasi flight_class_id ada di session
        if (!$transaction || !isset($transaction['flight_class_id'])) {
            return redirect()->route('booking', ['flightNumber' => $flightNumber])
                ->with('error', 'Please select a class first.');
        }

        // Merge data dari request dengan session
        $data = array_merge($transaction, $request->all());
        
        // Pastikan flight_class_id tetap ada
        if (!isset($data['flight_class_id'])) {
            $data['flight_class_id'] = $transaction['flight_class_id'];
        }

        $this->transactionRepository->saveTransactionDataToSession($data);

        try {
            $transaction = $this->transactionRepository->saveTransaction($data);

            // Set your Merchant Server Key
            \Midtrans\Config::$serverKey = config('midtrans.serverKey');
            // Set to Development/Sandbox Environment (default). Set to true for Production Environment (accept real transaction).
            \Midtrans\Config::$isProduction = config('midtrans.isProduction');
            // Set sanitization on (default)
            \Midtrans\Config::$isSanitized = config('midtrans.isSanitized');
            // Set 3DS transaction for credit card to true
            \Midtrans\Config::$is3ds = config('midtrans.is3ds');

            $params = [
                'transaction_details' => [
                    'order_id' => $transaction->code,
                    'gross_amount' => $transaction->grandtotal,
                ],
            ];

            $paymentUrl = \Midtrans\Snap::createTransaction($params)->redirect_url;

            return redirect($paymentUrl);
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('booking.checkout', ['flightNumber' => $flightNumber])
                ->with('error', $e->getMessage());
        }
    }
    public function success(Request $request)
    {
        $transaction = $this->transactionRepository->getTransactionByCode($request->order_id);

        if (!$transaction) {
            return redirect()->route('home');
        }

        return view('pages.booking.success', compact('transaction'));
    }



    public function checkBooking()
    {
        return view('pages.booking.check-booking');
    }
    public function show(BookingShowRequest $request)
    {
        $transaction = $this->transactionRepository->getTransactionByCodePhone($request->code, $request->phone);

        if (!$transaction) {
            return redirect()->back()->with('error', 'Data Transaksi Tidak Ditemukan');
        }

        return view('pages.booking.detail', compact('transaction'));
    }
}
