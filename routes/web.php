<?php

use App\Http\Controllers\BookingController;
use App\Http\Controllers\FlightController;
use App\Http\Controllers\HomeController;
use App\Models\Flight;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('flights', [FlightController::class, 'index'])->name('flights.index');
Route::get('flights/{flightNumber}', [FlightController::class, 'show'])->name('flights.show');
Route::get('flights/booking/{flightNumber}', [BookingController::class, 'booking'])->name('booking');
Route::get('flights/booking/{flightNumber}/choose-seat', [BookingController::class, 'chooseSeat'])->name('booking.chooseSeat');
Route::post('flights/booking/{flightNumber}/confirm-seat', [BookingController::class, 'confirmSeat'])->name('booking.confirmSeat');

Route::get('flights/booking/{flightNumber}/passenger-Detail', [BookingController::class, 'passengerDetails'])->name('booking.passengerDetails');
Route::post('flights/booking/{flightNumber}/save-passenger-Detail', [BookingController::class, 'savePassengerDetails'])->name('booking.savePassengerDetails');

Route::get('flights/booking/{flightNumber}/checkout', [BookingController::class, 'checkout'])->name('booking.checkout');
Route::post('flights/booking/{flightNumber}/payment', [BookingController::class, 'payment'])->name('booking.payment');
Route::get('/booking-success', [BookingController::class, 'Success'])->name('booking.success');

Route::get('check-booking', [BookingController::class, 'checkBooking'])->name('booking.check');
Route::post('check-booking', [BookingController::class, 'show'])->name('booking.show');