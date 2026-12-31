<?php

declare(strict_types=1);

namespace App\Modules\Accommodation\Http\Controllers;

use App\Modules\Accommodation\Actions\SaveRoom;
use App\Modules\Accommodation\Http\Requests\RoomRequest;
use App\Modules\Accommodation\Models\Accommodation;
use App\Modules\Accommodation\Models\Room;
use App\Modules\Event\Models\Event;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * Chambres d'un logement et leurs occupants.
 */
final class RoomController
{
    /**
     * Ajoute une chambre.
     */
    public function store(RoomRequest $request, Event $event, Accommodation $accommodation, SaveRoom $save): JsonResponse
    {
        $room = $save->handle($accommodation, null, $request->string('name')->value(), $request->integer('beds'), $request->participantIds());

        return response()->json(['data' => ['id' => $room->id]], 201);
    }

    /**
     * Remplace une chambre et ses occupants.
     */
    public function update(RoomRequest $request, Event $event, Accommodation $accommodation, Room $room, SaveRoom $save): Response
    {
        $save->handle($accommodation, $room->id, $request->string('name')->value(), $request->integer('beds'), $request->participantIds());

        return response()->noContent();
    }

    /**
     * Supprime une chambre ; ses occupants n'ont plus de lit dans ce logement.
     */
    public function destroy(Event $event, Accommodation $accommodation, Room $room): Response
    {
        $room->delete();

        return response()->noContent();
    }
}
