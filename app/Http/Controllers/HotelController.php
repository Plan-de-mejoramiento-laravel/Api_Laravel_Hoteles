<?php
namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreHotelRequest;
use App\Models\Hotel;
use App\Models\Room; // Asegúrate de importar el modelo Room
use Illuminate\Http\Request;

class HotelController extends Controller
{
    public function index()
    {
        return response()->json(Hotel::with('rooms')->get());
    }

    public function store(StoreHotelRequest $request)
    {
        $validated = $request->validated();
        
        $hotel = Hotel::create([
            'name' => $validated['name'],
            'address' => $validated['address'],
            'city' => $validated['city'],
            'nit' => $validated['nit'],
            'max_rooms' => $validated['max_rooms'],
        ]);
        
        // **CORRECCIÓN:** Usar saveMany para asociar las habitaciones.
        $rooms = [];
        foreach ($validated['rooms'] as $roomData) {
            $rooms[] = new Room($roomData);
        }
        $hotel->rooms()->saveMany($rooms);

        return response()->json([
            'message' => 'Hotel creado exitosamente.',
            'hotel' => $hotel->load('rooms')
        ], 201);
    }

    public function show(Hotel $hotel)
    {
        return response()->json($hotel->load('rooms'));
    }

    public function update(StoreHotelRequest $request, Hotel $hotel)
    {
        $validated = $request->validated();
        
        $hotel->update([
            'name' => $validated['name'],
            'address' => $validated['address'],
            'city' => $validated['city'],
            'nit' => $validated['nit'],
            'max_rooms' => $validated['max_rooms'],
        ]);
        
        $hotel->rooms()->delete();
        
        // **CORRECCIÓN:** Usar saveMany en el update también.
        $rooms = [];
        foreach ($validated['rooms'] as $roomData) {
            $rooms[] = new Room($roomData);
        }
        $hotel->rooms()->saveMany($rooms);

        return response()->json([
            'message' => 'Hotel actualizado exitosamente.',
            'hotel' => $hotel->load('rooms')
        ]);
    }

    public function destroy(Hotel $hotel)
    {
        $hotel->delete();

        return response()->json([
            'message' => 'Hotel eliminado exitosamente.'
        ]);
    }
}