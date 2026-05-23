<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SemanticSearchResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $note = $this->resource['note'];

        return array_merge(
            (new NoteResource($note))->resolve(),
            [
                'similarity_score' => $this->resource['similarity_score'],
            ]
        );
    }
}
