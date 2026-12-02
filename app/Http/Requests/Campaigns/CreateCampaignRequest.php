<?php

namespace App\Http\Requests\Campaigns;

use App\Models\Campaign;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\Rules\Exists;

class CreateCampaignRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', Campaign::class);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'agent_id' => [
                'required',
                'integer',
                (new Exists('agents', 'id'))
                    ->where('status', 'active')
                    ->where('direction', 'outbound')
                    ->whereNull('deleted_at'),
            ],
            'outbound_number' => ['required', 'string', 'regex:/^\+[1-9]\d{1,14}$/'],
            'contacts_file' => [
                'required',
                File::types(['csv', 'xlsx'])
                    ->max((int) config('campaigns.max_upload_kilobytes')),
            ],
        ];
    }
}
