<?php

namespace App\Http\Requests\Campaigns;

use App\Models\Campaign;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\File;

class CreateCampaignRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', Campaign::class);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120', 'not_regex:/[\x00-\x1F<>]/'],
            'agent_id' => [
                'required',
                'integer',
                (new Exists('agents', 'id'))
                    ->where('status', 'active')
                    ->where('direction', 'outbound')
                    ->whereNull('deleted_at'),
            ],
            'outbound_number' => ['required', 'string', 'max:16', 'regex:/^\+[1-9]\d{1,14}$/'],
            'contacts_file' => [
                'required',
                File::types(['csv', 'xlsx'])
                    ->max((int) config('campaigns.max_upload_kilobytes')),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.not_regex' => 'The campaign name must not contain angle brackets or control characters.',
            'outbound_number.regex' => 'Enter the caller ID in E.164 format, for example +14155550123.',
        ];
    }
}
