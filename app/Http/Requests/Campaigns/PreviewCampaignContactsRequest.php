<?php

namespace App\Http\Requests\Campaigns;

use App\Models\Campaign;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rules\File;

class PreviewCampaignContactsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', Campaign::class);
    }

    public function rules(): array
    {
        return [
            'contacts_file' => [
                'required',
                File::types(['csv', 'xlsx'])
                    ->max((int) config('campaigns.max_upload_kilobytes')),
            ],
        ];
    }
}
