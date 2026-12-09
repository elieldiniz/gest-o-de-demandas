<?php

namespace App\Http\Resources;

use App\Models\Demand;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Demand
 */
class DemandResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'type' => $this->type?->name,
            'type_id' => $this->demand_type_id,
            'status' => [
                'id' => $this->status->id,
                'name' => $this->status->name,
                'slug' => $this->status->slug,
                'is_open' => $this->status->is_open,
                'color_bg' => $this->status->color_bg,
                'color_fg' => $this->status->color_fg,
                'color_dot' => $this->status->color_dot,
            ],
            'priority' => $this->priority ? [
                'id' => $this->priority->id,
                'name' => $this->priority->name,
                'slug' => $this->priority->slug,
                'color_bg' => $this->priority->color_bg,
                'color_fg' => $this->priority->color_fg,
                'color_dot' => $this->priority->color_dot,
            ] : null,
            'assignee' => $this->assignee?->name,
            'assignee_id' => $this->assignee_id,
            'requester' => $this->requester,
            'due_date' => $this->due_date?->toDateString(),
            'created_at' => $this->created_at?->toDateString(),
            'origin' => $this->origin,
            'jira_status' => $this->jira_status,
            'is_overdue' => $this->is_overdue,
        ];
    }
}
