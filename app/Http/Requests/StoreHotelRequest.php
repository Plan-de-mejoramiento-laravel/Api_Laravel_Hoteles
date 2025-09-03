<?php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Models\Hotel;

class StoreHotelRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        $hotelId = $this->route('hotel');

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('hotels')->ignore($hotelId)],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'nit' => ['required', 'string', 'max:20', Rule::unique('hotels')->ignore($hotelId)],
            'max_rooms' => ['required', 'integer', 'min:1'],
            'rooms' => ['required', 'array'],
            'rooms.*.room_type' => ['required', 'string', Rule::in(['Estandar', 'Junior', 'Suite'])],
            'rooms.*.accommodation' => ['required', 'string', Rule::in(['Sencilla', 'Doble', 'Triple', 'Cuádruple'])],
            'rooms.*.quantity' => ['required', 'integer', 'min:1'],
        ];
    }
     public function messages()
    {
        return [
            'name.unique' => 'Ya existe un hotel con este nombre.',
            'nit.unique' => 'El NIT ya se encuentra registrado.',
            'max_rooms.min' => 'El número máximo de habitaciones debe ser al menos :min.',
            'rooms.required' => 'Debes proporcionar al menos un tipo de habitación para el hotel.',
            'rooms.*.quantity.min' => 'La cantidad de habitaciones debe ser al menos :min.'
        ];
    }
    
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $totalRooms = 0;
            $configuredRooms = collect($this->rooms);
            
            // Validar que la cantidad de habitaciones no supere el máximo
            $totalRooms = $configuredRooms->sum('quantity');
            if ($totalRooms > $this->max_rooms) {
                $validator->errors()->add('rooms', 'La cantidad total de habitaciones (' . $totalRooms . ') no debe superar el máximo permitido por el hotel (' . $this->max_rooms . ').');
            }
            
            // Validar que no existan tipos de habitaciones y acomodaciones repetidas
            $uniqueRooms = $configuredRooms->unique(function ($item) {
                return $item['room_type'] . $item['accommodation'];
            });
            
            if ($uniqueRooms->count() !== $configuredRooms->count()) {
                $validator->errors()->add('rooms', 'No debe existir tipos de habitaciones y acomodaciones repetidas para el mismo hotel.');
            }
            
            // Validar las reglas de acomodación según el tipo de habitación
            foreach ($this->rooms as $key => $room) {
                $type = $room['room_type'];
                $accommodation = $room['accommodation'];

                if ($type === 'Estandar' && !in_array($accommodation, ['Sencilla', 'Doble'])) {
                    $validator->errors()->add("rooms.{$key}.accommodation", "El tipo de habitación '{$type}' solo puede tener acomodaciones 'Sencilla' o 'Doble'.");
                }
                
                if ($type === 'Junior' && !in_array($accommodation, ['Triple', 'Cuádruple'])) {
                    $validator->errors()->add("rooms.{$key}.accommodation", "El tipo de habitación '{$type}' solo puede tener acomodaciones 'Triple' o 'Cuádruple'.");
                }
                
                if ($type === 'Suite' && !in_array($accommodation, ['Sencilla', 'Doble', 'Triple'])) {
                    $validator->errors()->add("rooms.{$key}.accommodation", "El tipo de habitación '{$type}' solo puede tener acomodaciones 'Sencilla', 'Doble' o 'Triple'.");
                }
            }
        });
    }
    
}