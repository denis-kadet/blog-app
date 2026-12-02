<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class PostCollection extends ResourceCollection
{
    /**
     * Transform the resource collection into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array<string, mixed>
     */
    public function toArray($request)
    {
        return [
            'items' => $this->collection,
            'pagination' => $this->pagination($request),
        ];
    }

    /**
     * Данные для постраничной навигации. null, если пагинации нет.
     *
     * @return array<string, int>|null
     */
    private function pagination(Request $request): ?array
    {
        $paginator = $this->resource;

        if (!$paginator instanceof \Illuminate\Contracts\Pagination\Paginator) {
            return null;
        }

        return [
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
        ];
    }
}
