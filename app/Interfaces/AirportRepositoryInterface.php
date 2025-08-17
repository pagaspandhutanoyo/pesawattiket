<?php

namespace App\Interfaces;

interface AirportRepositoryInterface
{
    public function getAllAirports();
    public function getAirportBySlug($slug);
    public function getAirportByIataCode($IataCode);
    // public function createAirline(array $data);
    // public function updateAirline($id, array $data);
    // public function deleteAirline($id);
}