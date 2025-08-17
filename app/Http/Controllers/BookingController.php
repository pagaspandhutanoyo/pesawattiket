<?php

namespace App\Http\Controllers;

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
        $this->transactionRepository->saveTransactionDataToSession($request->all());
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
                ->route('booking', ['flightNumber' => $flightNumber])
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
            'phone' => $data['phone'] ?? ($data['phone_number'] ?? null), // simpan HANYA 'phone'
        ]);
        
        return redirect()->route('booking.checkout', ['flightNumber' => $flightNumber]);
    }

    public function checkout($flightNumber)
    {
        $transaction = $this->transactionRepository->getTransactionDataFromSession();
        if (empty($transaction['passengers'])) {
            return redirect()->route('booking.passengerDetails', ['flightNumber' => $flightNumber])
                ->with('error', 'Isi data penumpang terlebih dahulu.');
        }
        $flight = $this->flightRepository->getFlightByFlightNumber($flightNumber);
        $tier = $flight->classes->find($transaction['flight_class_id']);

        return view('pages.booking.checkout', compact('transaction', 'flight', 'tier'));
    }

    public function payment(Request $request)
    {
        $this->transactionRepository->saveTransactionDataToSession($request->all());

        $transaction = $this->transactionRepository->saveTransaction(
            $this->transactionRepository->getTransactionDataFromSession()
        );

        // Set your Merchant Server Key
        Config::$serverKey = config('midtrans.serverKey');
        Config::$isProduction = config('midtrans.isProduction');
        Config::$isSanitized = config('midtrans.isSanitized');
        Config::$is3ds = config('midtrans.is3ds');

        $params = [
            'transaction_details' => [
                'order_id'      => $transaction->code,
                'gross_amount'  => $transaction->grandtotal,
            ]
        ];

        $paymentUrl = Snap::createTransaction($params)->redirect_url;

        return redirect($paymentUrl);
    }

    public function checkBooking()
    {
        return view('pages.booking.check-booking');
    }
}